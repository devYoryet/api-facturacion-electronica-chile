#!/usr/bin/env bash
# Valida un documento contra la API SIN cuenta y SIN llave.
# No crea nada, no gasta folios y no habla con el SII: construye el XML con el
# mismo código de la emisión real y lo valida, incluido el esquema XSD del SII.
#
#   ./probar-sin-cuenta.sh                         # factura afecta (33)
#   ./probar-sin-cuenta.sh ../json/39-boleta-afecta.json
#
# Límite: 30 peticiones por minuto por IP.
set -euo pipefail
cd "$(dirname "$0")"
ARCHIVO="${1:-../json/33-factura-afecta.json}"
BASE="${PULSANDO_BASE_URL:-https://api.facturador.pulsandotech.cl/api/public/v1}"
HOY="$(TZ=America/Santiago date +%F)"   # el SII no acepta fechas futuras ni muy antiguas

# Se pone la fecha de hoy (hora de Chile) en el documento de ejemplo.
sed -E "s/\"fecha_emision\": \"[0-9-]+\"/\"fecha_emision\": \"$HOY\"/" "$ARCHIVO" |
  curl -sS -X POST "$BASE/sandbox/dte" \
    -H 'Content-Type: application/json' \
    -H 'Accept: application/json' \
    --data-binary @-
echo
