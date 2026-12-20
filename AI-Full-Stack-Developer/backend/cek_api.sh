#!/usr/bin/env bash
# Cek otomatis keenam endpoint API Baker Old Cipendawa + Gemini.
#
# Cara pakai (dari folder backend/, server PHP harus sudah hidup):
#   1. Tab terminal A :  /Applications/XAMPP/xamppfiles/bin/php -S localhost:8000
#   2. Tab terminal B :  bash cek_api.sh                # alamat bawaan http://localhost:8000
#                        bash cek_api.sh http://localhost:8080   # bila port berbeda
#
# Skrip ini membaca API_KEY dari config/config.php, jadi tidak perlu mengetik kunci.

ROOT="${1:-http://localhost:8000}"
BASE="$ROOT/api/v1"

if [ ! -f config/config.php ]; then
  echo "Jalankan skrip ini dari folder backend/ (yang berisi folder config/)."; exit 2
fi
KEY=$(grep "define('API_KEY'" config/config.php | sed "s/.*define('API_KEY', *'//; s/'.*//")
if [ -z "$KEY" ]; then
  echo "API_KEY di config/config.php masih kosong, isi dulu."; exit 2
fi

PASS=0; FAIL=0
J='Content-Type: application/json'

# cek "Nama" "pola yang harus muncul di balasan" curl-argumen...
cek() {
  local nama="$1" pola="$2"; shift 2
  local out code body
  out=$(curl -s -m 40 -w $'\n%{http_code}' "$@" 2>&1)
  code="${out##*$'\n'}"; body="${out%$'\n'*}"
  if [ "$code" = "200" ] && printf '%s' "$body" | grep -q -E "$pola"; then
    printf '  [LULUS]  %s\n' "$nama"; PASS=$((PASS+1))
  else
    printf '  [GAGAL]  %s  (HTTP %s)\n' "$nama" "$code"; FAIL=$((FAIL+1))
    printf '           balasan: %s\n' "$(printf '%s' "$body" | head -c 220)"
    LAST_FAIL="$nama"
  fi
}

echo "Mengecek $BASE"
echo
cek "GET  /health            health check"            '"status":"ok"'                 "$BASE/health"
cek "GET  /metadata          cakupan model/item"      '"flavors_active"'              -H "X-API-Key: $KEY" "$BASE/metadata"
cek "POST /stock/forecast    prediksi stok H+1"       '"predicted_stock"'             -H "X-API-Key: $KEY" -H "$J" -d '{"flavor_id":3}' "$BASE/stock/forecast"
cek "POST /intent            klasifikasi intent"      '"intent":"recommend"'          -H "$J" -d '{"text":"roti cokelat di bawah 10 ribu"}' "$BASE/intent"
cek "POST /sentiment         demo sentimen"           '"label":"positif"'             -H "$J" -d '{"text":"rotinya enak banget"}' "$BASE/sentiment"
cek "POST /chat              dijawab oleh Gemini"     '"provider":"gemini"'           -H "$J" -d '{"message":"rekomendasi roti yang manis"}' "$BASE/chat"
echo
echo "Tambahan"
cek "GET  /menu              menu dari database"      '"data":\[\{'                   "$BASE/menu"
cek "POST index.php?r=chat   alamat yang dipakai gelembung chat" '"provider":"gemini"' -H "$J" -d '{"message":"halo"}' "$BASE/index.php?r=chat"
cek "GET  beranda website"   'Baker Old'              "$ROOT/index.php"

echo
echo "Hasil: $PASS lulus, $FAIL gagal"
if [ "$FAIL" -gt 0 ]; then
  echo
  echo "Petunjuk:"
  echo "  - HTTP 000 / 404 HTML : server belum jalan atau alamat salah (cek port php -S)."
  echo "  - metadata/forecast 401/503 : API_KEY di config.php kosong atau tidak cocok."
  echo '  - chat "provider":"unavailable" : Gemini gagal; lihat baris terakhir di bawah.'
  echo "  - menu/forecast 500 : database belum di-import atau MySQL XAMPP belum menyala."
  if [ -f logs/error.log ]; then echo; echo "Isi terakhir logs/error.log:"; tail -n 4 logs/error.log | cut -c1-220; fi
  exit 1
fi
echo "Semua endpoint terpasang dan berfungsi."
