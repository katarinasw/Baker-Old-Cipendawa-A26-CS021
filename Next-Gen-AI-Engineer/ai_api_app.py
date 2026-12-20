from pathlib import Path
import os, json, hmac, hashlib, threading, re, unicodedata
from collections import deque
from typing import Literal, Optional
from datetime import date, datetime

import numpy as np
import pandas as pd
import joblib
from google import genai
from google.genai import errors as genai_errors
from google.genai import types as genai_types
from dotenv import load_dotenv
from fastapi import FastAPI, Header, HTTPException, Depends, Request, BackgroundTasks, Query
from fastapi.responses import PlainTextResponse
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
import requests

BASE = Path(__file__).resolve().parent
load_dotenv(BASE / ".env")

# Check scikit-learn compatibility before loading persisted joblib models.
import sklearn, xgboost, numpy, pandas, joblib
VERSIONS_FILE = BASE / "model_runtime_versions.json"
if VERSIONS_FILE.exists():
    expected_versions = json.loads(VERSIONS_FILE.read_text(encoding="utf-8"))
    actual_versions = {
        "scikit_learn": sklearn.__version__,
        "xgboost": xgboost.__version__,
        "numpy": numpy.__version__,
        "pandas": pandas.__version__,
        "joblib": joblib.__version__,
    }
    mismatches = {
        name: (expected_versions.get(name), actual)
        for name, actual in actual_versions.items()
        if expected_versions.get(name) and expected_versions.get(name) != actual
    }
    if mismatches:
        raise RuntimeError(
            "Versi runtime tidak cocok dengan artefak model: " + str(mismatches) +
            ". Install requirements_ai_api.txt yang dibuat saat training."
        )

class PortableXGBoostPipeline:
    """Adapter untuk preprocessor Joblib dan Booster XGBoost UBJSON."""

    def __init__(self, preprocessor_path: Path, booster_path: Path):
        self.preprocessor = joblib.load(preprocessor_path)
        self.booster = xgboost.Booster()
        self.booster.load_model(str(booster_path))

    def predict(self, features):
        transformed = self.preprocessor.transform(features)
        matrix = xgboost.DMatrix(transformed)
        return self.booster.predict(matrix)


PORTABLE_PREPROCESSOR_PATH = BASE / "best_stock_forecast_preprocessor.joblib"
PORTABLE_BOOSTER_PATH = BASE / "best_stock_forecast.ubj"

if PORTABLE_PREPROCESSOR_PATH.is_file() and PORTABLE_BOOSTER_PATH.is_file():
    STOCK_MODEL = PortableXGBoostPipeline(
        PORTABLE_PREPROCESSOR_PATH,
        PORTABLE_BOOSTER_PATH,
    )
    STOCK_MODEL_NAME = "best_stock_forecast.ubj"
else:
    # Fallback untuk paket lama yang belum memiliki artefak portable.
    STOCK_MODEL = joblib.load(BASE / "best_stock_forecast.joblib")
    STOCK_MODEL_NAME = "best_stock_forecast.joblib"
INTENT_MODEL = joblib.load(BASE / "intent_classifier.joblib")
SENTIMENT_MODEL = joblib.load(BASE / "sentiment_classifier.joblib")
FEATURES = joblib.load(BASE / "stock_feature_columns.joblib")
HISTORY = pd.read_csv(BASE / "stok_harian_clean_long.csv", parse_dates=["tanggal"])
with open(BASE / "stock_policy_demo.json", encoding="utf-8") as f:
    POLICY = json.load(f)

API_KEY = os.getenv("AI_API_KEY", "").strip()
GEMINI_API_KEY = os.getenv("GEMINI_API_KEY", "").strip()
GEMINI_MODEL = os.getenv("GEMINI_MODEL", "gemini-3.5-flash-lite")
# WhatsApp Cloud API (Meta). Keep every secret in server environment/.env only.
WA_ACCESS_TOKEN = os.getenv("WA_ACCESS_TOKEN", "").strip()
WA_PHONE_NUMBER_ID = os.getenv("WA_PHONE_NUMBER_ID", "").strip()
WA_VERIFY_TOKEN = os.getenv("WA_VERIFY_TOKEN", "").strip()
WA_APP_SECRET = os.getenv("WA_APP_SECRET", "").strip()
WA_GRAPH_API_VERSION = os.getenv("WA_GRAPH_API_VERSION", "v27.0").strip()
WA_PUBLIC_CONTEXT = os.getenv("WA_PUBLIC_CONTEXT", "").strip()
EMBEDDING_MODEL_NAME = os.getenv(
    "EMBEDDING_MODEL_NAME", "sentence-transformers/all-MiniLM-L6-v2"
)
ALLOWED_ORIGINS = [
    value.strip() for value in os.getenv("CORS_ORIGINS", "").split(",") if value.strip()
]

CATEGORY_MAP = {
    "Roti": "Roti Jadi",
    "Cream": "Bahan Isian",
    "Packaging": "Packaging",
}
OUT_OF_SCOPE_TERMS = [
    "cuaca", "ramalan cuaca", "python", "programming", "program komputer",
    "politik", "presiden", "pemilu", "saham", "trading", "crypto", "cryptocurrency",
    "obat", "dokter", "penyakit", "diagnosis", "kalkulus", "integral",
    "sepak bola", "basket", "badminton", "puisi", "lirik lagu", "wisata",
    "tempat wisata", "berita nasional", "perbaiki laptop", "servis laptop",
    "rumah minimalis", "resep masakan"
]

app = FastAPI(
    title="Baker Old AI API",
    version="1.0.0",
    description=(
        "Internal API for H+1 stock forecasting, intent/sentiment classification, "
        "Gemini + RAG assistant, Telegram adapter, and WhatsApp Cloud API webhook. Stock history is restricted to authorized owners."
    ),
    docs_url="/docs",
    redoc_url="/redoc",
    openapi_url="/openapi.json",
)
if ALLOWED_ORIGINS:
    app.add_middleware(
        CORSMiddleware,
        allow_origins=ALLOWED_ORIGINS,
        allow_credentials=False,
        allow_methods=["GET", "POST"],
        allow_headers=["Content-Type", "X-API-Key"],
    )

class ForecastRequest(BaseModel):
    produk: Optional[str] = Field(default=None, min_length=1, max_length=100)

class TextRequest(BaseModel):
    text: str = Field(min_length=1, max_length=500)

class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=500)
    # Field ini hanya boleh diisi oleh backend PHP setelah autentikasi sesi.
    # Jangan izinkan frontend/browser mengirim "owner" secara langsung.
    audience: Literal["customer", "owner"] = "customer"
    public_context: str = Field(default="", max_length=5000)
    live_context: str = Field(default="", max_length=3000)

class ChatResponse(BaseModel):
    intent: str
    confidence: float
    answer: str
    model: str

def require_api_key(x_api_key: Optional[str] = Header(default=None)):
    if not API_KEY:
        raise HTTPException(status_code=503, detail="AI_API_KEY belum dikonfigurasi di server.")
    if x_api_key != API_KEY:
        raise HTTPException(status_code=401, detail="API key tidak valid.")
    return True

@app.get("/api/v1/health")
def health():
    return {
        "status": "ok",
        "service": "baker-old-ai",
        "version": "1.0.0",
        "source_latest_date": str(HISTORY["tanggal"].max().date()),
        "gemini_configured": bool(GEMINI_API_KEY),
    }

@app.get("/api/v1/metadata", dependencies=[Depends(require_api_key)])
def metadata():
    return {
        "items": sorted(HISTORY["produk"].unique().tolist()),
        "source_latest_date": str(HISTORY["tanggal"].max().date()),
        "forecast_target": "saldo stok H+1",
        "inventory_categories": CATEGORY_MAP,
        "limitations": [
            "CSV adalah histori stok, bukan penjualan/demand.",
            "Prediksi hanya tersedia untuk item yang ada di CSV.",
            "Cream adalah bahan isian, bukan varian roti jadi.",
            "Pisang, Box M, dan Box L tidak tercakup dalam dataset.",
        ],
    }

NAMA_HARI = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]
NAMA_BULAN = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
]

def next_features():
    latest_date = HISTORY["tanggal"].max()
    target_date = latest_date + pd.Timedelta(days=1)
    rows = []
    for product, group in HISTORY.sort_values("tanggal").groupby("produk"):
        group = group.sort_values("tanggal")
        qty = group["qty"].astype(float).to_numpy()
        if len(qty) < 14:
            continue
        doy = target_date.dayofyear
        raw_category = str(group["kategori"].iloc[-1])
        rows.append({
            "tanggal": target_date,
            "produk": str(product),
            "kategori": raw_category,
            "kategori_persediaan": CATEGORY_MAP.get(raw_category, "Perlu Konfirmasi"),
            "hari": NAMA_HARI[target_date.weekday()],
            "nama_bulan": NAMA_BULAN[target_date.month - 1],
            "hari_ke": int((target_date - HISTORY["tanggal"].min()).days + 1),
            "minggu_ke": int(target_date.isocalendar().week),
            "bulan": int(target_date.month),
            "akhir_pekan_num": int(target_date.weekday() >= 5),
            "hari_ke_tahun": int(doy),
            "dayofyear_sin": float(np.sin(2 * np.pi * doy / 365.25)),
            "dayofyear_cos": float(np.cos(2 * np.pi * doy / 365.25)),
            "trend_idx": int((target_date - HISTORY["tanggal"].min()).days),
            "qty_lag_1": float(qty[-1]),
            "qty_lag_2": float(qty[-2]),
            "qty_lag_7": float(qty[-7]),
            "qty_lag_14": float(qty[-14]),
            "roll_mean_7": float(np.mean(qty[-7:])),
            "roll_std_7": float(np.std(qty[-7:], ddof=1)),
            "roll_mean_14": float(np.mean(qty[-14:])),
            "roll_std_14": float(np.std(qty[-14:], ddof=1)),
            "stok_saat_ini": float(qty[-1]),
        })
    return pd.DataFrame(rows)

@app.post("/api/v1/stock/forecast", dependencies=[Depends(require_api_key)])
def forecast_stock(payload: ForecastRequest):
    try:
        future = next_features()
        if payload.produk:
            future = future[future["produk"].str.casefold() == payload.produk.casefold()]
            if future.empty:
                raise HTTPException(status_code=404, detail="Produk tidak ditemukan dalam dataset AI.")
        future["prediksi_stok_h1"] = np.maximum(
            0, STOCK_MODEL.predict(future[FEATURES])
        )
        output = []
        for _, row in future.iterrows():
            policy = POLICY.get(row["produk"], {})
            low = float(policy.get("ambang_rendah", 0))
            target = float(policy.get("target_stok_demo", low))
            predicted = float(row["prediksi_stok_h1"])
            if predicted <= low:
                status = "PERLU_PERHATIAN_RESTOCK"
                add_demo = int(np.ceil(max(0.0, target - predicted)))
            elif predicted <= low * 1.20:
                status, add_demo = "WASPADA", 0
            else:
                status, add_demo = "AMAN", 0
            output.append({
                "tanggal_prediksi": row["tanggal"].strftime("%Y-%m-%d"),
                "tanggal_data_terakhir": HISTORY["tanggal"].max().strftime("%Y-%m-%d"),
                "produk": row["produk"],
                "kategori": row["kategori"],
                "kategori_persediaan": row["kategori_persediaan"],
                "stok_saat_ini": float(row["stok_saat_ini"]),
                "prediksi_stok_h1": predicted,
                "status_restock_demo": status,
                "qty_tambah_demo": add_demo,
                "catatan": (
                    "Prediksi saldo stok H+1 dari snapshot CSV. Bukan prediksi penjualan. "
                    "Ambang P10/target P75 adalah kebijakan demo yang harus divalidasi UMKM."
                ),
            })
        return {"model": STOCK_MODEL_NAME, "data": output}
    except HTTPException:
        raise
    except Exception as exc:
        print("Forecast error:", type(exc).__name__)
        raise HTTPException(status_code=500, detail="Gagal membuat prediksi stok. Periksa log server.")

def predict_intent(text: str):
    probabilities = INTENT_MODEL.predict_proba([text])[0]
    classes = INTENT_MODEL.named_steps["classifier"].classes_
    idx = int(np.argmax(probabilities))
    return str(classes[idx]), float(probabilities[idx])

@app.post("/api/v1/intent", dependencies=[Depends(require_api_key)])
def classify_intent(payload: TextRequest):
    try:
        label, confidence = predict_intent(payload.text.strip())
        return {"intent": label, "confidence": confidence}
    except Exception as exc:
        print("Intent error:", type(exc).__name__)
        raise HTTPException(status_code=500, detail="Gagal mengklasifikasikan intent.")

@app.post("/api/v1/sentiment", dependencies=[Depends(require_api_key)])
def classify_sentiment(payload: TextRequest):
    try:
        probabilities = SENTIMENT_MODEL.predict_proba([payload.text.strip()])[0]
        classes = SENTIMENT_MODEL.named_steps["classifier"].classes_
        idx = int(np.argmax(probabilities))
        return {
            "sentiment": str(classes[idx]),
            "confidence": float(probabilities[idx]),
            "note": "Model demo dilatih menggunakan teks sintetis; validasi ulasan nyata diperlukan.",
        }
    except Exception as exc:
        print("Sentiment error:", type(exc).__name__)
        raise HTTPException(status_code=500, detail="Gagal mengklasifikasikan sentimen.")

EMBEDDING = None
COLLECTION = None
GEMINI_CLIENT = None

def get_rag():
    import chromadb
    from sentence_transformers import SentenceTransformer
    global EMBEDDING, COLLECTION
    if EMBEDDING is None:
        EMBEDDING = SentenceTransformer(EMBEDDING_MODEL_NAME)
    if COLLECTION is None:
        client = chromadb.PersistentClient(path=str(BASE / "chroma_db"))
        COLLECTION = client.get_collection("bakerold_stock_history")
    return EMBEDDING, COLLECTION


MONTHS_ID = {
    "januari": 1, "februari": 2, "maret": 3, "april": 4,
    "mei": 5, "juni": 6, "juli": 7, "agustus": 8,
    "september": 9, "oktober": 10, "november": 11, "desember": 12,
}


def normalize_rag_text(value: str) -> str:
    value = unicodedata.normalize("NFKD", str(value)).encode("ascii", "ignore").decode("ascii")
    value = re.sub(r"[^a-z0-9]+", " ", value.lower()).strip()
    return re.sub(r"\s+", " ", value)


def detect_rag_product(question: str) -> Optional[str]:
    normalized_question = " " + normalize_rag_text(question) + " "
    candidates = []
    for product in sorted(HISTORY["produk"].dropna().astype(str).unique(), key=len, reverse=True):
        normalized_product = normalize_rag_text(product)
        # CSV uses the suffix "New"; allow users to use the base product name.
        alias = re.sub(r"\s+new$", "", normalized_product).strip()
        for variant in {normalized_product, alias}:
            if variant and f" {variant} " in normalized_question:
                candidates.append((len(variant), product))
                break
    return max(candidates)[1] if candidates else None


def detect_rag_date(question: str) -> Optional[str]:
    # Keep date separators intact; product normalization removes punctuation separately.
    normalized_question = unicodedata.normalize("NFKD", str(question)).encode("ascii", "ignore").decode("ascii").lower()
    match = re.search(r"\b(20\d{2})[-/](\d{1,2})[-/](\d{1,2})\b", normalized_question)
    if match:
        try:
            return datetime(int(match.group(1)), int(match.group(2)), int(match.group(3))).strftime("%Y-%m-%d")
        except ValueError:
            return None

    month_pattern = "|".join(MONTHS_ID)
    match = re.search(rf"\b(\d{{1,2}})\s+({month_pattern})\s+(20\d{{2}})\b", normalized_question)
    if match:
        try:
            return datetime(
                int(match.group(3)), MONTHS_ID[match.group(2)], int(match.group(1))
            ).strftime("%Y-%m-%d")
        except ValueError:
            return None

    match = re.search(r"\b(\d{1,2})[/-](\d{1,2})[/-](20\d{2})\b", normalized_question)
    if match:
        try:
            return datetime(int(match.group(3)), int(match.group(2)), int(match.group(1))).strftime("%Y-%m-%d")
        except ValueError:
            return None
    return None


def retrieve_history_stock(question: str, top_k: int = 5):
    """
    Prefer exact metadata lookup when both product and date are detected.
    If one filter is detected, semantic search is restricted to that metadata.
    If both are specified but no exact record exists, return [] rather than
    retrieving a different item/date and risking a misleading answer.
    """
    if not question or not question.strip():
        return []

    product = detect_rag_product(question)
    target_date = detect_rag_date(question)
    if os.getenv("STOCK_HISTORY_MODE") == "csv":
        # The repository ships the CSV but no Chroma index.
        if not product and not target_date:
            return []
        rows = HISTORY
        if product:
            rows = rows[rows.produk == product]
        if target_date:
            rows = rows[rows.tanggal == pd.Timestamp(target_date)]
        return [
            (f"Stok historis {r.produk}", dict(produk=r.produk,
                tanggal=str(r.tanggal.date()), qty=int(r.qty), sumber_data=r.sumber_data))
            for r in rows.nlargest(top_k, "tanggal").itertuples()
        ]
    embedding_model, collection = get_rag()
    where = None

    if product and target_date:
        where = {"$and": [{"produk": product}, {"tanggal": target_date}]}
        exact = collection.get(where=where, include=["documents", "metadatas"])
        documents = exact.get("documents") or []
        metadatas = exact.get("metadatas") or []
        if not documents:
            return []
        return list(zip(documents, metadatas))[:top_k]

    if product:
        where = {"produk": product}
    elif target_date:
        where = {"tanggal": target_date}

    n_results = max(1, min(int(top_k), int(collection.count()) or 1))
    query_embedding = embedding_model.encode(
        [question], normalize_embeddings=True
    ).tolist()
    found = collection.query(
        query_embeddings=query_embedding,
        n_results=n_results,
        where=where,
    )
    documents = found.get("documents", [[]])[0] or []
    metadatas = found.get("metadatas", [[]])[0] or []
    return list(zip(documents, metadatas))

def get_gemini_client():
    global GEMINI_CLIENT
    if not GEMINI_API_KEY:
        raise HTTPException(status_code=503, detail="GEMINI_API_KEY belum dikonfigurasi di server.")
    if GEMINI_CLIENT is None:
        GEMINI_CLIENT = genai.Client(
            api_key=GEMINI_API_KEY,
            http_options=genai_types.HttpOptions(
                timeout=55_000,
                retry_options=genai_types.HttpRetryOptions(attempts=1),
            ),
        )
    return GEMINI_CLIENT

@app.post("/api/v1/chat", response_model=ChatResponse, dependencies=[Depends(require_api_key)])
def chat(payload: ChatRequest):
    text = payload.message.strip()
    audience = payload.audience

    if any(term in text.casefold() for term in OUT_OF_SCOPE_TERMS):
        return ChatResponse(
            intent="di_luar_konteks", confidence=1.0,
            answer="Maaf, saya hanya dapat membantu pertanyaan terkait Baker Old Cipendawa.",
            model=GEMINI_MODEL
        )

    try:
        intent, confidence = predict_intent(text)
        if intent == "di_luar_konteks":
            return ChatResponse(
                intent=intent, confidence=confidence,
                answer="Maaf, saya hanya dapat membantu pertanyaan terkait Baker Old Cipendawa.",
                model=GEMINI_MODEL
            )
        if confidence < 0.50:
            return ChatResponse(
                intent=intent, confidence=confidence,
                answer="Maaf, saya belum memahami maksud pertanyaannya. Bisa jelaskan lebih spesifik?",
                model=GEMINI_MODEL
            )

        context_parts = []
        # Pelanggan hanya boleh menggunakan konteks menu publik dan stok live dari DB.
        if audience == "customer":
            if payload.public_context:
                context_parts.append("KONTEKS PUBLIK DARI APLIKASI:\n" + payload.public_context)
            if intent == "cek_ketersediaan":
                if not payload.live_context:
                    return ChatResponse(
                        intent=intent, confidence=confidence,
                        answer=(
                            "Saya belum dapat memastikan stok saat ini. "
                            "Silakan periksa ketersediaan terbaru di website atau hubungi toko."
                        ),
                        model=GEMINI_MODEL
                    )
                context_parts.append("STOK LIVE DARI DATABASE APLIKASI:\n" + payload.live_context)
        else:
            # Peran owner harus ditetapkan backend PHP setelah memverifikasi sesi/akun.
            # Jangan mengirim role owner dari browser secara langsung.
            if intent == "cek_ketersediaan":
                history_records = retrieve_history_stock(text, top_k=5)
                if not history_records:
                    return ChatResponse(
                        intent=intent, confidence=confidence,
                        answer=(
                            "Saya tidak menemukan catatan histori yang cocok dengan item dan/atau "
                            "tanggal yang diminta. Periksa kembali nama item atau tanggal pada data sumber."
                        ),
                        model=GEMINI_MODEL
                    )
                history_context = [
                    f"- {doc} (tanggal={meta.get('tanggal')}; produk={meta.get('produk')}; "
                    f"qty={meta.get('qty')} pcs; sumber={meta.get('sumber_data')})"
                    for doc, meta in history_records
                ]
                context_parts.append(
                    "HISTORI STOK INTERNAL (bukan stok live):\n" + "\n".join(history_context)
                )
            if payload.public_context:
                context_parts.append("KONTEKS KATALOG/FAQ:\n" + payload.public_context)

        context_text = "\n\n".join(context_parts) or "Tidak ada konteks terverifikasi yang tersedia."
        prompt = f"""
Anda Baker AI Assistant untuk Baker Old Cipendawa. Jawab dalam Bahasa Indonesia yang ramah dan ringkas.
Aturan:
- Gunakan hanya fakta dari konteks berikut; jangan mengarang harga, jam buka, bahan, alergen, dan stok.
- Data RAG adalah histori, bukan stok live.
- Informasi stok/penjualan internal hanya boleh dijelaskan untuk audience owner.
- Jika konteks tidak cukup, katakan perlu dikonfirmasi.
- Cream Coffee, Cream Vanilla, dan Cream Pandan adalah bahan isian, bukan varian roti jadi.
- Jangan menyebut Pisang, Box M, atau Box L sebagai item yang tersedia dalam model karena tidak ada pada dataset AI.

AUDIENCE: {audience}
INTENT: {intent}
PERTANYAAN: {text}

KONTEKS:
{context_text}
""".strip()

        client = get_gemini_client()
        response = client.models.generate_content(
            model=GEMINI_MODEL,
            contents=prompt,
        )
        answer = response.text
        if not answer:
            raise HTTPException(status_code=503, detail="Gemini tidak menghasilkan jawaban teks.")
        return ChatResponse(
            intent=intent, confidence=confidence, answer=answer.strip(), model=GEMINI_MODEL
        )
    except HTTPException:
        raise
    except genai_errors.ClientError as exc:
        if exc.code == 429:
            print("Gemini quota/rate limit reached (HTTP 429)")
            raise HTTPException(
                status_code=429,
                detail=(
                    "Kuota atau batas penggunaan Gemini tercapai. "
                    "Periksa kuota/billing atau coba lagi setelah kuota tersedia."
                ),
            ) from exc
        print("Chat/RAG/Gemini error:", type(exc).__name__)
        raise HTTPException(
            status_code=503,
            detail="Layanan AI sedang lambat atau sementara tidak tersedia. Coba lagi nanti."
        ) from exc
    except Exception as exc:
        print("Chat/RAG/Gemini error:", type(exc).__name__)
        raise HTTPException(
            status_code=503,
            detail="Layanan AI sedang lambat, mencapai kuota, atau sementara tidak tersedia. Coba lagi nanti."
        )


# -----------------------------------------------------------------------------
# WhatsApp Business Platform / Cloud API webhook
# -----------------------------------------------------------------------------
# Meta calls GET for webhook verification and POST for inbound messages/statuses.
# The webhook is authenticated by the verify token (GET) and HMAC app secret (POST),
# not by X-API-Key, because Meta cannot attach our private header.
WA_PROCESSED_IDS = deque(maxlen=5000)
WA_PROCESSED_SET = set()
WA_PROCESSED_LOCK = threading.Lock()


def wa_seen_or_remember(message_id: str) -> bool:
    """Return True for a duplicate webhook message ID; keep a bounded in-memory cache."""
    if not message_id:
        return False
    with WA_PROCESSED_LOCK:
        if message_id in WA_PROCESSED_SET:
            return True
        if len(WA_PROCESSED_IDS) == WA_PROCESSED_IDS.maxlen:
            expired = WA_PROCESSED_IDS.popleft()
            WA_PROCESSED_SET.discard(expired)
        WA_PROCESSED_IDS.append(message_id)
        WA_PROCESSED_SET.add(message_id)
        return False


def verify_whatsapp_signature(raw_body: bytes, signature_header: str) -> bool:
    if not WA_APP_SECRET or not signature_header:
        return False
    expected = "sha256=" + hmac.new(
        WA_APP_SECRET.encode("utf-8"), raw_body, hashlib.sha256
    ).hexdigest()
    return hmac.compare_digest(expected, signature_header.strip())


def send_whatsapp_text(recipient: str, message_text: str) -> None:
    if not (WA_ACCESS_TOKEN and WA_PHONE_NUMBER_ID):
        raise RuntimeError("WhatsApp Cloud API belum dikonfigurasi di environment server.")
    url = (
        f"https://graph.facebook.com/{WA_GRAPH_API_VERSION}/"
        f"{WA_PHONE_NUMBER_ID}/messages"
    )
    headers = {
        "Authorization": f"Bearer {WA_ACCESS_TOKEN}",
        "Content-Type": "application/json",
    }
    payload = {
        "messaging_product": "whatsapp",
        "recipient_type": "individual",
        "to": recipient,
        "type": "text",
        "text": {"preview_url": False, "body": (message_text or "Maaf, belum ada jawaban.")[:4096]},
    }
    response = requests.post(url, headers=headers, json=payload, timeout=20)
    response.raise_for_status()


def process_whatsapp_payload(payload: dict) -> None:
    """Process text messages only. Delivery/read status events are safely ignored."""
    try:
        for entry in payload.get("entry", []):
            for change in entry.get("changes", []):
                value = change.get("value", {})
                for message in value.get("messages", []) or []:
                    message_id = str(message.get("id", ""))
                    if wa_seen_or_remember(message_id):
                        continue
                    sender = str(message.get("from", "")).strip()
                    message_type = message.get("type", "")
                    if not sender:
                        continue
                    if message_type != "text":
                        reply = (
                            "Saat ini BakerBot WhatsApp menerima pesan teks terlebih dahulu. "
                            "Silakan ketik pertanyaan tentang produk, ketersediaan, pemesanan, atau keluhan."
                        )
                    else:
                        text_in = str(message.get("text", {}).get("body", "")).strip()
                        if not text_in:
                            reply = "Silakan ketik pertanyaan yang ingin disampaikan."
                        elif len(text_in) > 500:
                            reply = "Pesan terlalu panjang. Mohon kirim maksimal 500 karakter."
                        else:
                            try:
                                result = chat(ChatRequest(
                                    message=text_in,
                                    audience="customer",
                                    public_context=WA_PUBLIC_CONTEXT,
                                    live_context="",
                                ))
                                reply = result.answer
                            except HTTPException as exc:
                                if exc.status_code == 503:
                                    reply = "Layanan AI sedang tidak tersedia. Silakan coba kembali beberapa saat lagi."
                                else:
                                    reply = "Maaf, pesan belum dapat diproses. Silakan coba kembali."
                    try:
                        send_whatsapp_text(sender, reply)
                    except Exception as send_exc:
                        print("WhatsApp send error:", type(send_exc).__name__)
    except Exception as exc:
        # Avoid logging payloads, access tokens, user numbers, or message contents.
        print("WhatsApp webhook processing error:", type(exc).__name__)


@app.get("/webhooks/whatsapp", response_class=PlainTextResponse, include_in_schema=True)
def whatsapp_webhook_verify(
    mode: Optional[str] = Query(default=None, alias="hub.mode"),
    token: Optional[str] = Query(default=None, alias="hub.verify_token"),
    challenge: Optional[str] = Query(default=None, alias="hub.challenge"),
):
    """Meta webhook verification handshake. Configure the same WA_VERIFY_TOKEN in Meta."""
    if not WA_VERIFY_TOKEN:
        raise HTTPException(status_code=503, detail="WA_VERIFY_TOKEN belum dikonfigurasi.")
    if mode == "subscribe" and token and hmac.compare_digest(token, WA_VERIFY_TOKEN):
        return challenge or ""
    raise HTTPException(status_code=403, detail="Verifikasi webhook WhatsApp gagal.")


@app.post("/webhooks/whatsapp", include_in_schema=True)
async def whatsapp_webhook_receive(
    request: Request,
    background_tasks: BackgroundTasks,
):
    """Validate Meta HMAC signature and queue webhook processing."""
    if not WA_APP_SECRET:
        raise HTTPException(status_code=503, detail="WA_APP_SECRET belum dikonfigurasi.")
    raw_body = await request.body()
    signature = request.headers.get("X-Hub-Signature-256", "")
    if not verify_whatsapp_signature(raw_body, signature):
        raise HTTPException(status_code=403, detail="Signature webhook WhatsApp tidak valid.")
    try:
        payload = json.loads(raw_body.decode("utf-8"))
    except (UnicodeDecodeError, json.JSONDecodeError):
        raise HTTPException(status_code=400, detail="Payload webhook bukan JSON valid.")
    background_tasks.add_task(process_whatsapp_payload, payload)
    return {"status": "EVENT_RECEIVED"}

