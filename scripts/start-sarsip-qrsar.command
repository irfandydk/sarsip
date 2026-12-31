#!/usr/bin/env bash
set -euo pipefail

export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:/usr/local/bin:/usr/bin:/bin:/usr/sbin:/sbin:${PATH}"

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SARSIP_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
QRSAR_DIR="${QRSAR_DIR:-$(cd "${SARSIP_DIR}/.." && pwd)/QR-SAR}"
SARSIP_PORT="${SARSIP_PORT:-8081}"
QRSAR_PORT="${QRSAR_PORT:-8000}"

RUN_DIR="${SARSIP_DIR}/tmp"
SARSIP_PID_FILE="${RUN_DIR}/sarsip-server.pid"
SARSIP_LOG_FILE="${RUN_DIR}/sarsip-server.log"
QRSAR_PID_FILE="${RUN_DIR}/qrsar-server.pid"
QRSAR_LOG_FILE="${RUN_DIR}/qrsar-server.log"

OPEN_BROWSER=1
for arg in "$@"; do
    case "${arg}" in
        --no-open) OPEN_BROWSER=0 ;;
        -h|--help)
            echo "Penggunaan: $(basename "$0") [--no-open]"
            echo "Menjalankan MySQL, E-SAR (SARSIP), dan QR-SAR secara lokal."
            exit 0
            ;;
        *)
            echo "Opsi tidak dikenal: ${arg}" >&2
            exit 1
            ;;
    esac
done

mkdir -p "${RUN_DIR}"

echo "=================================================="
echo "  Launcher Lokal E-SAR (SARSIP) & QR-SAR"
echo "=================================================="

# 1. Validasi binary dan file router
if ! command -v php >/dev/null 2>&1; then
    echo "[GAGAL] PHP tidak ditemukan di PATH. Pastikan Homebrew PHP terpasang." >&2
    exit 1
fi
if [ ! -f "${SARSIP_DIR}/router.php" ]; then
    echo "[GAGAL] Router SARSIP tidak ditemukan: ${SARSIP_DIR}/router.php" >&2
    exit 1
fi
if [ ! -f "${QRSAR_DIR}/public/router.php" ]; then
    echo "[GAGAL] Router QR-SAR tidak ditemukan: ${QRSAR_DIR}/public/router.php" >&2
    exit 1
fi

is_port_listening() {
    local port="$1"
    lsof -nP -iTCP:"${port}" -sTCP:LISTEN >/dev/null 2>&1
}

probe_http_url() {
    local port="$1"
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://127.0.0.1:${port}/" 2>/dev/null || true)"
    if [ -n "${code}" ] && [ "${code}" != "000" ]; then
        echo "http://127.0.0.1:${port}"
        return 0
    fi
    code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 2 "http://localhost:${port}/" 2>/dev/null || true)"
    if [ -n "${code}" ] && [ "${code}" != "000" ]; then
        echo "http://localhost:${port}"
        return 0
    fi
    return 1
}

wait_for_http() {
    local label="$1"
    local port="$2"
    local log_file="$3"
    local url=""
    local i
    for i in $(seq 1 20); do
        if url="$(probe_http_url "${port}")"; then
            echo "${url}"
            return 0
        fi
        sleep 0.5
    done
    echo "[GAGAL] ${label} tidak merespons di port ${port}." >&2
    if [ -f "${log_file}" ]; then
        echo "--- Log terakhir ${label} (${log_file}) ---" >&2
        tail -n 20 "${log_file}" >&2 || true
    fi
    return 1
}

# 2. Pastikan MySQL aktif di port 3306
if is_port_listening 3306 || (command -v mysqladmin >/dev/null 2>&1 && mysqladmin ping --silent >/dev/null 2>&1); then
    MYSQL_STATUS="Aktif (sudah berjalan)"
else
    if ! command -v brew >/dev/null 2>&1; then
        echo "[GAGAL] MySQL belum berjalan dan Homebrew (brew) tidak ditemukan." >&2
        exit 1
    fi
    echo "[INFO] Menyalakan MySQL via Homebrew..."
    brew services start mysql >/dev/null
    MYSQL_READY=0
    for _ in $(seq 1 30); do
        if is_port_listening 3306 || (command -v mysqladmin >/dev/null 2>&1 && mysqladmin ping --silent >/dev/null 2>&1); then
            MYSQL_READY=1
            break
        fi
        sleep 0.5
    done
    if [ "${MYSQL_READY}" -ne 1 ]; then
        echo "[GAGAL] MySQL gagal aktif di port 3306 dalam 15 detik." >&2
        exit 1
    fi
    MYSQL_STATUS="Aktif (baru dijalankan)"
fi

# 3. Jalankan E-SAR (SARSIP)
if is_port_listening "${SARSIP_PORT}"; then
    SARSIP_STATUS="Sudah berjalan di port ${SARSIP_PORT} (digunakan ulang)"
else
    echo "[INFO] Menjalankan E-SAR (SARSIP) di http://127.0.0.1:${SARSIP_PORT}..."
    nohup php \
        -d date.timezone=Asia/Makassar \
        -d upload_max_filesize=100M \
        -d post_max_size=120M \
        -d memory_limit=512M \
        -d max_execution_time=300 \
        -d max_input_time=300 \
        -S "127.0.0.1:${SARSIP_PORT}" -t "${SARSIP_DIR}" "${SARSIP_DIR}/router.php" \
        >"${SARSIP_LOG_FILE}" 2>&1 </dev/null &
    echo "$!" >"${SARSIP_PID_FILE}"
    SARSIP_STATUS="Baru dijalankan (PID $(cat "${SARSIP_PID_FILE}"))"
fi

# 4. Jalankan QR-SAR
if is_port_listening "${QRSAR_PORT}"; then
    QRSAR_STATUS="Sudah berjalan di port ${QRSAR_PORT} (digunakan ulang)"
else
    echo "[INFO] Menjalankan QR-SAR di http://127.0.0.1:${QRSAR_PORT}..."
    nohup php -S "127.0.0.1:${QRSAR_PORT}" -t "${QRSAR_DIR}/public" "${QRSAR_DIR}/public/router.php" \
        >"${QRSAR_LOG_FILE}" 2>&1 </dev/null &
    echo "$!" >"${QRSAR_PID_FILE}"
    QRSAR_STATUS="Baru dijalankan (PID $(cat "${QRSAR_PID_FILE}"))"
fi

# 5. Tunggu hingga kedua server merespons HTTP
SARSIP_URL="$(wait_for_http "E-SAR (SARSIP)" "${SARSIP_PORT}" "${SARSIP_LOG_FILE}")"
QRSAR_URL="$(wait_for_http "QR-SAR" "${QRSAR_PORT}" "${QRSAR_LOG_FILE}")"

# 6. Tampilkan status
echo ""
echo "  MySQL          : ${MYSQL_STATUS}"
echo "  E-SAR (SARSIP) : ${SARSIP_URL}  [${SARSIP_STATUS}]"
echo "  QR-SAR         : ${QRSAR_URL}  [${QRSAR_STATUS}]"
echo ""
echo "  Log SARSIP     : ${SARSIP_LOG_FILE}"
echo "  Log QR-SAR     : ${QRSAR_LOG_FILE}"
echo "  Hentikan       : ${SCRIPT_DIR}/stop-sarsip-qrsar.command"
echo "=================================================="

# 7. Buka kedua aplikasi di browser default (jika tidak memakai --no-open)
if [ "${OPEN_BROWSER}" -eq 1 ]; then
    echo "[INFO] Membuka kedua aplikasi di browser..."
    open "${SARSIP_URL}"
    open "${QRSAR_URL}"
    echo ""
    echo "Kedua server tetap berjalan di latar belakang meski jendela ini ditutup."
    if [ -t 0 ]; then
        read -r -p "Tekan Enter untuk menutup jendela ini..." _ || true
    fi
fi
