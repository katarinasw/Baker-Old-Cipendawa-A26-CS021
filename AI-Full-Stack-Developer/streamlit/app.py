import io
import os

import matplotlib.dates as mdates
import matplotlib.pyplot as plt
import numpy as np
import pandas as pd
import seaborn as sns
import streamlit as st

sns.set_theme(style="whitegrid")
st.set_page_config(page_title="Dashboard Stok Baker Old", page_icon="🥐", layout="wide")

DATA_PATH = os.path.join(os.path.dirname(__file__), "stok_harian_clean_long.csv")
KOLOM = ["tanggal", "produk", "kategori", "qty"]

KATEGORI = {
    "Original New": "Roti", "Cokelat New": "Roti", "Keju New": "Roti",
    "Cream Coffee New": "Cream", "Cream Vanilla New": "Cream", "Cream Pandan New": "Cream",
    "Paperbag Satuan New": "Packaging",
}
# nama kolom tanpa spasi/huruf besar -> nama produk (format Title Case maupun snake_case diterima)
KOLOM_PRODUK = {p.lower().replace(" ", "_"): p for p in KATEGORI}
WARNA_KATEGORI = {"Roti": "#1f77b4", "Cream": "#ff7f0e", "Packaging": "#2ca02c"}
HARI = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]
PERSENTIL_KPI = 10
COKELAT_DIVISOR = 20      # Cokelat New diskalakan ke puluhan agar sebanding dengan produk lain
BATAS_SKALA_ASLI = 300    # median Cokelat New di atas ini dianggap masih berskala asli (ribuan)


def tambah_atribut(df):
    df = df.copy()
    df["hari"] = df.tanggal.dt.dayofweek.map(dict(enumerate(HARI)))
    df["bulan"] = df.tanggal.dt.to_period("M")
    return df


@st.cache_data
def load_data():
    df = pd.read_csv(DATA_PATH, usecols=KOLOM, parse_dates=["tanggal"])
    return tambah_atribut(df)


@st.cache_data
def olah_unggahan(isi, nama):
    """Ubah rekap mentah (Excel sheet 'Data' atau CSV) menjadi format long.

    Menerima nama kolom 'Tanggal'/'Original New' maupun 'tanggal'/'original_new'.
    Mengembalikan (DataFrame long, daftar catatan untuk pengguna).
    """
    catatan = []
    if nama.lower().endswith(".xlsx"):
        raw = pd.read_excel(io.BytesIO(isi), sheet_name="Data")
    else:
        raw = pd.read_csv(io.BytesIO(isi), sep=None, engine="python", encoding="utf-8-sig")

    raw.columns = [str(c).strip().lower().replace(" ", "_") for c in raw.columns]
    kurang = [k for k in ["tanggal", *KOLOM_PRODUK] if k not in raw.columns]
    if kurang:
        nama_kurang = ["Tanggal" if k == "tanggal" else KOLOM_PRODUK[k] for k in kurang]
        raise ValueError(f"Kolom tidak ditemukan: {', '.join(nama_kurang)}")

    raw = raw[["tanggal", *KOLOM_PRODUK]].copy()
    if raw.isna().any().any():
        raise ValueError("Ada sel kosong pada tanggal atau jumlah stok.")
    raw["tanggal"] = pd.to_datetime(raw["tanggal"], errors="coerce")
    if raw["tanggal"].isna().any():
        raise ValueError("Ada tanggal yang formatnya tidak dikenali.")
    if raw["tanggal"].duplicated().any():
        raise ValueError("Ada tanggal ganda di dalam file.")
    for kol in KOLOM_PRODUK:
        raw[kol] = pd.to_numeric(raw[kol], errors="coerce")
    if raw[list(KOLOM_PRODUK)].isna().any().any():
        raise ValueError("Ada jumlah stok yang bukan angka.")
    if (raw[list(KOLOM_PRODUK)] < 0).any().any():
        raise ValueError("Ada jumlah stok bernilai negatif.")

    if raw["cokelat_new"].median() > BATAS_SKALA_ASLI:
        raw["cokelat_new"] = (raw["cokelat_new"] / COKELAT_DIVISOR).round()
        catatan.append(f"Cokelat New terdeteksi berskala asli, dibagi {COKELAT_DIVISOR} "
                       "agar sebanding dengan data yang ada.")

    baru = raw.melt(id_vars="tanggal", value_vars=list(KOLOM_PRODUK), var_name="produk", value_name="qty")
    baru["produk"] = baru["produk"].map(KOLOM_PRODUK)
    baru["kategori"] = baru["produk"].map(KATEGORI)
    return tambah_atribut(baru), catatan


def hitung_segmen(df):
    """Segmentasi produk berdasarkan volume (rata-rata qty) dan fluktuasi harian relatif."""
    d = df.sort_values(["produk", "tanggal"]).copy()
    d["selisih"] = d.groupby("produk").qty.diff()
    seg = (d.groupby("produk")
           .agg(volume=("qty", "mean"), std_selisih=("selisih", "std"))
           .reset_index())
    seg["fluktuasi"] = seg.std_selisih / seg.volume * 100
    seg = seg.dropna(subset=["fluktuasi"])
    if seg.empty:
        return seg
    med_v, med_f = seg.volume.median(), seg.fluktuasi.median()

    def segmen(row):
        v = "Volume tinggi" if row.volume >= med_v else "Volume rendah"
        f = "fluktuatif" if row.fluktuasi >= med_f else "stabil"
        return f"{v}, {f}"

    seg["segment"] = seg.apply(segmen, axis=1)
    ringkasan = seg.groupby("segment").agg(
        products=("produk", "count"),
        produk=("produk", lambda s: ", ".join(s)),
        volume=("volume", "sum"),
        avg_fluktuasi=("fluktuasi", "mean"),
    )
    ringkasan["product_pct"] = ringkasan.products / ringkasan.products.sum() * 100
    ringkasan["volume_pct"] = ringkasan.volume / ringkasan.volume.sum() * 100
    return ringkasan.sort_values("volume_pct", ascending=False).reset_index()


# ---------------------------------------------------------------- data & filter
if not os.path.exists(DATA_PATH):
    st.error("File stok_harian_clean_long.csv tidak ditemukan. Letakkan di folder yang sama dengan dashboard.py.")
    st.stop()

main_df = load_data()

st.sidebar.header("Perbarui Data")
unggahan = st.sidebar.file_uploader(
    "Unggah rekap stok (.xlsx atau .csv)", type=["xlsx", "csv"],
    help="Kolom wajib: Tanggal dan 7 kolom produk. Tanggal yang sama akan ditimpa oleh data unggahan.")
if unggahan:
    try:
        baru, catatan = olah_unggahan(unggahan.getvalue(), unggahan.name)
    except Exception as e:
        st.sidebar.error(f"File tidak bisa dipakai. {e}")
    else:
        main_df = pd.concat([main_df, baru], ignore_index=True)
        main_df = (main_df.drop_duplicates(["tanggal", "produk"], keep="last")
                   .sort_values("tanggal").reset_index(drop=True))
        st.sidebar.success(f"{baru.tanggal.nunique()} hari data dimuat (sementara, hilang saat halaman dimuat ulang).")
        for c in catatan:
            st.sidebar.info(c)

st.sidebar.header("Filter")
tgl_min = main_df.tanggal.min().date()
tgl_max = main_df.tanggal.max().date()
rentang = st.sidebar.date_input("Rentang tanggal", value=(tgl_min, tgl_max),
                                min_value=tgl_min, max_value=tgl_max)
semua_produk = [p for p in KATEGORI if p in main_df.produk.unique()]
produk_pilihan = st.sidebar.multiselect("Produk", semua_produk, default=semua_produk)

if not isinstance(rentang, (tuple, list)) or len(rentang) != 2:
    st.info("Pilih tanggal awal dan tanggal akhir pada filter di samping.")
    st.stop()

mulai, akhir = pd.Timestamp(rentang[0]), pd.Timestamp(rentang[1]) + pd.Timedelta(days=1)
df = main_df[
    (main_df.tanggal >= mulai)
    & (main_df.tanggal < akhir)
    & (main_df.produk.isin(produk_pilihan))
]
if df.empty:
    st.warning("Tidak ada data untuk filter yang dipilih.")
    st.stop()

harian = df.groupby("tanggal").qty.sum()
terakhir = df[df.tanggal == df.tanggal.max()]
ambang_kpi = main_df.groupby("produk").qty.quantile(PERSENTIL_KPI / 100)
n_rendah = int((terakhir.qty <= terakhir.produk.map(ambang_kpi)).sum())

# ---------------------------------------------------------------- header & metrik
st.title("🥐 Dashboard Pemantauan Stok Baker Old")
st.caption("Rekap stok harian 7 produk (3 roti, 3 cream, 1 packaging). "
           "Kuantitas Cokelat New diskalakan ke puluhan agar sebanding dengan produk lain.")

k1, k2, k3, k4 = st.columns(4)
k1.metric("Total qty hari terakhir", f"{int(terakhir.qty.sum()):,}")
k2.metric("Rata-rata qty harian", f"{harian.mean():,.0f}")
k3.metric("Jumlah hari data", f"{harian.shape[0]:,}")
k4.metric(f"Produk stok rendah (≤ P{PERSENTIL_KPI})", n_rendah)

tab1, tab2, tab3 = st.tabs(["Produk & Kategori", "Stok Rendah", "Segmentasi Produk"])

# ---------------------------------------------------------------- tab 1
with tab1:
    st.subheader("Produk apa yang punya rata-rata stok harian terbesar?")
    produk_df = (
        df.groupby(["produk", "kategori"])
        .agg(rata_qty=("qty", "mean"), min_qty=("qty", "min"), max_qty=("qty", "max"), std_qty=("qty", "std"))
        .reset_index()
        .sort_values("rata_qty", ascending=False)
    )
    produk_df["share_pct"] = produk_df.rata_qty / produk_df.rata_qty.sum() * 100

    n_produk = len(produk_df)
    if n_produk > 3:
        n_top = st.slider("Jumlah produk teratas yang ditampilkan", 3, n_produk, n_produk)
    else:                                   # slider hanya bermakna jika produk yang dipilih lebih dari 3
        n_top = n_produk
    top_n = produk_df.head(n_top)
    warna = ["#1f77b4" if i < 3 else "#c7c7c7" for i in range(len(top_n))]

    fig, ax = plt.subplots(figsize=(10, 5))
    sns.barplot(data=top_n, x="rata_qty", y="produk", palette=warna, hue="produk", legend=False, ax=ax)
    ax.set_title(f"{len(top_n)} Produk dengan Rata-rata Stok Harian Tertinggi (3 teratas disorot)",
                 fontsize=13, loc="left")
    ax.set_xlabel("Rata-rata qty harian")
    ax.set_ylabel("")
    for i, (v, pct) in enumerate(zip(top_n.rata_qty, top_n.share_pct)):
        ax.text(v, i, f"  {v:,.0f} ({pct:.1f}%)", va="center", fontsize=9)
    ax.set_xlim(0, top_n.rata_qty.max() * 1.25)
    plt.tight_layout()
    st.pyplot(fig)
    plt.close(fig)

    st.subheader("Tren rata-rata stok harian per kategori")
    per_hari_kat = df.groupby(["bulan", "tanggal", "kategori"]).qty.sum().reset_index()
    bulanan = per_hari_kat.groupby(["bulan", "kategori"]).qty.mean().unstack().fillna(0)
    bulanan.index = bulanan.index.to_timestamp()

    fig, ax = plt.subplots(figsize=(11, 5))
    for col in bulanan.columns:
        ax.plot(bulanan.index, bulanan[col], marker="o", markersize=3, linewidth=2,
                color=WARNA_KATEGORI.get(col), label=col)
    ax.set_title("Tren Rata-rata Total Stok Harian per Kategori (per bulan)", fontsize=13, loc="left")
    ax.set_xlabel("Bulan")
    ax.set_ylabel("Rata-rata total qty harian")
    ax.set_ylim(bottom=0)
    ax.xaxis.set_major_formatter(mdates.DateFormatter("%b %y"))
    ax.legend(title="Kategori", bbox_to_anchor=(1.01, 1), loc="upper left")
    plt.tight_layout()
    st.pyplot(fig)
    plt.close(fig)

    with st.expander("Lihat tabel ringkasan produk"):
        st.dataframe(produk_df.head(n_top).round(2))

# ---------------------------------------------------------------- tab 2
with tab2:
    st.subheader("Produk mana yang paling sering berstok rendah belakangan ini?")
    kol_a, kol_b = st.columns(2)
    persentil = kol_a.slider("Batas stok rendah (persentil)", 5, 25, 10,
                             help="Stok dianggap rendah jika qty harian berada di bawah atau sama dengan "
                                  "persentil ini dari data produk tersebut.")
    jendela_hari = kol_b.slider("Jumlah hari terakhir yang dihitung", 7, 60, 30,
                                help="Jendela hari terakhir pada rentang tanggal yang dipilih.")

    ambang = main_df.groupby("produk").qty.quantile(persentil / 100)
    df_r = df.assign(rendah=df.qty <= df.produk.map(ambang))
    tgl_akhir = df_r.tanggal.max()
    jendela = df_r[df_r.tanggal > tgl_akhir - pd.Timedelta(days=jendela_hari)]
    rendah_df = (jendela.groupby("produk")
                 .agg(hari_rendah=("rendah", "sum"), total_hari=("tanggal", "nunique"))
                 .reset_index())
    rendah_df["rendah_pct"] = rendah_df.hari_rendah / rendah_df.total_hari * 100
    rendah_df = rendah_df.sort_values(["rendah_pct", "produk"], ascending=[False, True])

    if rendah_df.hari_rendah.sum() == 0:
        st.success("Tidak ada produk yang berstok rendah pada jendela hari dan filter ini.")
    else:
        rata_pct = rendah_df.rendah_pct.mean()
        warna_r = ["#d62728" if (i < 3 and v > 0) else "#c7c7c7" for i, v in enumerate(rendah_df.rendah_pct)]
        fig, ax = plt.subplots(figsize=(10, 5))
        sns.barplot(data=rendah_df, x="rendah_pct", y="produk", palette=warna_r, hue="produk",
                    legend=False, ax=ax)
        ax.axvline(rata_pct, color="black", linestyle="--", linewidth=1,
                   label=f"Rata-rata semua produk {rata_pct:.1f}%")
        ax.legend(loc="lower right")
        for i, (pct, h, n) in enumerate(zip(rendah_df.rendah_pct, rendah_df.hari_rendah, rendah_df.total_hari)):
            ax.text(max(pct, rata_pct), i, f"  {pct:.1f}% ({h}/{n} hari)", va="center", fontsize=9)
        top = rendah_df.iloc[0]
        ax.set_title(f"{top.produk} paling sering berstok rendah ({top.rendah_pct:.1f}% dari {top.total_hari} hari terakhir)",
                     fontsize=13, loc="left")
        ax.set_xlabel(f"Hari dengan qty ≤ persentil ke-{persentil} produk (%)")
        ax.set_ylabel("")
        ax.set_xlim(0, rendah_df.rendah_pct.max() * 1.35)
        plt.tight_layout()
        st.pyplot(fig)
        plt.close(fig)

    st.subheader("Apakah stok rendah lebih sering terjadi pada hari tertentu?")
    per_hari = (df_r.groupby("hari").rendah.mean().mul(100).reindex(HARI).dropna()
                .rename("rendah_pct").reset_index())
    top_hari = per_hari.loc[per_hari.rendah_pct.idxmax()]
    warna_h = {h: ("#d62728" if h == top_hari.hari else "#c7c7c7") for h in per_hari.hari}
    fig, ax = plt.subplots(figsize=(9, 5))
    sns.barplot(data=per_hari, x="hari", y="rendah_pct", palette=warna_h, hue="hari", legend=False, ax=ax)
    ax.axhline(df_r.rendah.mean() * 100, color="black", linestyle="--", linewidth=1,
               label=f"Rata-rata semua hari {df_r.rendah.mean() * 100:.1f}%")
    for i, v in enumerate(per_hari.rendah_pct):
        ax.text(i, v + 0.2, f"{v:.1f}%", ha="center", fontsize=10)
    ax.set_title(f"Stok rendah paling sering pada hari {top_hari.hari} ({top_hari.rendah_pct:.1f}% data produk-hari)",
                 fontsize=13, loc="left")
    ax.set_xlabel("")
    ax.set_ylabel("Data produk-hari berstok rendah (%)")
    ax.legend(loc="upper right")
    plt.tight_layout()
    st.pyplot(fig)
    plt.close(fig)
    st.caption("Grafik menunjukkan pola pada data yang dipilih, bukan bukti sebab-akibat. "
               "Batas stok rendah dihitung dari persentil data tiap produk, bukan batas minimum resmi UMKM.")

    with st.expander("Lihat status stok pada hari terakhir"):
        status = terakhir[["produk", "qty"]].copy()
        status["batas_stok_rendah"] = status.produk.map(ambang).round(1)
        status["status"] = np.where(status.qty <= status.batas_stok_rendah, "RENDAH", "aman")
        status["produk"] = pd.Categorical(status.produk, categories=list(KATEGORI), ordered=True)
        st.caption(f"Tanggal acuan: {terakhir.tanggal.max():%d-%m-%Y}.")
        st.dataframe(status.sort_values("produk"), hide_index=True)

# ---------------------------------------------------------------- tab 3
with tab3:
    st.subheader("Segmen produk mana yang paling besar kontribusi stoknya?")
    segmen_df = hitung_segmen(df)

    if segmen_df.empty or segmen_df.products.sum() < 3:
        st.info("Pilih minimal 3 produk (dan rentang tanggal yang cukup panjang) untuk membentuk segmen.")
    else:
        st.caption(
            "Volume = rata-rata qty harian produk. Fluktuasi = standar deviasi perubahan harian ÷ rata-rata × 100. "
            "Volume dan fluktuasi dibagi dua kelompok berdasarkan nilai tengah (median) antar produk yang dipilih. "
            "Segmen dihitung ulang sesuai filter."
        )
        panjang = segmen_df.melt(id_vars="segment", value_vars=["product_pct", "volume_pct"],
                                 var_name="ukuran", value_name="persen")
        panjang["ukuran"] = panjang.ukuran.map({"product_pct": "% produk", "volume_pct": "% total stok"})
        teratas = segmen_df.iloc[0]

        fig, ax = plt.subplots(figsize=(10, 5.5))
        sns.barplot(data=panjang, x="persen", y="segment", hue="ukuran",
                    palette={"% produk": "#c7c7c7", "% total stok": "#1f77b4"}, ax=ax)
        for p in ax.patches:
            w = p.get_width()
            if w > 0:
                ax.text(w + 0.5, p.get_y() + p.get_height() / 2, f"{w:.1f}%", va="center", fontsize=9)
        ax.set_title(f"{teratas.segment}: {teratas.product_pct:.0f}% produk, {teratas.volume_pct:.0f}% total stok",
                     fontsize=13, loc="left")
        ax.set_xlabel("Persentase dari total (produk atau stok)")
        ax.set_ylabel("")
        ax.set_xlim(0, panjang.persen.max() * 1.15)
        ax.legend(title="", loc="lower right")
        plt.tight_layout()
        st.pyplot(fig)
        plt.close(fig)

        with st.expander("Lihat tabel ringkasan segmen"):
            st.dataframe(segmen_df.drop(columns="products").round(2))

st.caption("Rekap stok harian UMKM Baker Old. Dashboard ini dibuat untuk proyek capstone.")