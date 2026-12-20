import os
import asyncio
import requests
from telegram import Update
from telegram.ext import ApplicationBuilder, CommandHandler, MessageHandler, ContextTypes, filters

BOT_TOKEN = os.getenv("TELEGRAM_BOT_TOKEN", "").strip()
AI_API_URL = os.getenv("AI_API_URL", "http://localhost:8000").rstrip("/")
AI_API_KEY = os.getenv("AI_API_KEY", "").strip()

# Daftar ID Telegram pemilik/staf yang telah diberi izin. Isi sebagai comma-separated IDs.
OWNER_IDS = {
    value.strip()
    for value in os.getenv("TELEGRAM_ALLOWED_OWNER_IDS", "").split(",")
    if value.strip()
}

def call_ai_api(message: str, audience: str):
    response = requests.post(
        f"{AI_API_URL}/api/v1/chat",
        headers={"X-API-Key": AI_API_KEY},
        json={"message": message, "audience": audience},
        timeout=40,
    )
    response.raise_for_status()
    return response.json()

async def start(update: Update, context: ContextTypes.DEFAULT_TYPE):
    await update.message.reply_text(
        "Halo! Saya BakerBot untuk Baker Old Cipendawa. "
        "Silakan tanyakan menu, cara pemesanan, rekomendasi, atau sampaikan keluhan."
    )

async def handle_message(update: Update, context: ContextTypes.DEFAULT_TYPE):
    if not update.message or not update.message.text:
        return
    message = update.message.text.strip()
    if not message:
        await update.message.reply_text("Silakan kirim pertanyaan berupa teks.")
        return
    if len(message) > 500:
        await update.message.reply_text("Pesan terlalu panjang. Maksimal 500 karakter.")
        return

    telegram_user_id = str(update.effective_user.id)
    # Hanya ID yang telah diizinkan pemilik yang memperoleh role internal.
    audience = "owner" if telegram_user_id in OWNER_IDS else "customer"

    try:
        data = await asyncio.to_thread(call_ai_api, message, audience)
        answer = data.get("answer", "Maaf, belum ada jawaban.")
        await update.message.reply_text(answer[:4000])
    except requests.Timeout:
        await update.message.reply_text("Layanan AI terlalu lama merespons. Silakan coba lagi.")
    except requests.HTTPError as exc:
        status = exc.response.status_code if exc.response is not None else "unknown"
        if status in (401, 403):
            reply = "Akses layanan tidak valid. Hubungi administrator toko."
        elif status == 503:
            reply = "Layanan AI sedang tidak tersedia atau mencapai batas penggunaan. Coba lagi nanti."
        else:
            reply = "Permintaan belum dapat diproses. Silakan coba kembali."
        await update.message.reply_text(reply)
    except requests.RequestException:
        await update.message.reply_text("Tidak dapat terhubung ke layanan AI. Coba lagi nanti.")

def main():
    if not BOT_TOKEN:
        raise RuntimeError("TELEGRAM_BOT_TOKEN belum diisi pada environment server.")
    if not AI_API_KEY:
        raise RuntimeError("AI_API_KEY belum diisi pada environment server.")
    app = ApplicationBuilder().token(BOT_TOKEN).build()
    app.add_handler(CommandHandler("start", start))
    app.add_handler(MessageHandler(filters.TEXT & ~filters.COMMAND, handle_message))
    app.run_polling()

if __name__ == "__main__":
    main()
