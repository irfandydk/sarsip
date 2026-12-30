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
QRSAR_PID_FILE="${RUN_DIR}/qrsar-server.pid"

stop_pid_if_php_server() {
    local label="$1"
    local pid="$2"
    local match="$3"
    local cmd=""

    if ! [[ "${pid}" =~ ^[0-9]+$ ]]; then
        return 1
    fi
    if ! kill -0 "${pid}" >/dev/null 2>&1; then
        return 1
    fi
    cmd="$(ps -p "${pid}" -o command= 2>/dev/null || true)"
    if [[ "${cmd}" == *"php"* && "${cmd}" == *"-S"* && "${cmd}" == *"${match}"* ]]; then
        kill "${pid}" >/dev/null 2>&1 || true
        sleep 0.2
        if kill -0 "${pid}" >/dev/null 2>&1; then
            kill -9 "${pid}" >/dev/null 2>&1 || true
        fi
        echo "[OK] ${label} dihentikan (PID ${pid})."
        return 0
    fi
    return 1
}

stop_service() {
    local label="$1"
    local port="$2"
    local pid_file="$3"
    local match="$4"
    local stopped=0
    local pid=""
    local pids=""

    if [ -f "${pid_file}" ]; then
        pid="$(tr -d '[:space:]' <"${pid_file}" || true)"
        if [ -n "${pid}" ] && stop_pid_if_php_server "${label}" "${pid}" "${match}"; then
            stopped=1
        fi
        rm -f "${pid_file}"
    fi

    pids="$(lsof -nP -t -iTCP:"${port}" -sTCP:LISTEN 2>/dev/null || true)"
    if [ -n "${pids}" ]; then
        while IFS= read -r pid; do
            [ -z "${pid}" ] && continue
            if stop_pid_if_php_server "${label}" "${pid}" "${match}"; then
                stopped=1
            else
                echo "[LEWATI] Port ${port} digunakan proses lain (PID ${pid}), tidak dihentikan."
            fi
        done <<< "${pids}"
    fi

    if [ "${stopped}" -eq 0 ]; then
        echo "[INFO] ${label} tidak sedang berjalan di port ${port}."
    fi
}

echo "=================================================="
echo "  Menghentikan Server Lokal E-SAR & QR-SAR"
echo "=================================================="
stop_service "E-SAR (SARSIP)" "${SARSIP_PORT}" "${SARSIP_PID_FILE}" "${SARSIP_DIR}"
stop_service "QR-SAR" "${QRSAR_PORT}" "${QRSAR_PID_FILE}" "${QRSAR_DIR}"
echo "[INFO] MySQL Homebrew dibiarkan tetap berjalan."
echo "=================================================="

if [ -t 0 ] && [ "${1:-}" != "--no-pause" ]; then
    read -r -p "Tekan Enter untuk menutup jendela ini..." _ || true
fi
