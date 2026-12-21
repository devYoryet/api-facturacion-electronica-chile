#!/usr/bin/env bash
# Emite un documento DE VERDAD con tu API Key.
#
#   export PULSANDO_API_KEY=sk_test_...   # sk_test_ = pruebas (desarrollo o certificación)
#   ./emitir.sh ../json/33-factura-afecta.json
#
# ⚠️ Con una llave sk_live_ el documento es REAL: gasta un folio y tiene validez
# tributaria. Revisa el campo "ambiente" de la respuesta: "mock" (desarrollo),
# "certificacion" (maullín) o "produccion" (palena).
set -euo pipefail
cd "$(dirname "$0")"
: "${PULSANDO_API_KEY:?Define PULSANDO_API_KEY (crea tu cuenta en https://www.facturador.pulsandotech.cl/registro)}"
ARCHIVO="${1:?Indica el JSON del documento, por ejemplo ../json/33-factura-afecta.json}"
BASE="${PULSANDO_BASE_URL:-https://api.facturador.pulsandotech.cl/api/public/v1}"
HOY="$(TZ=America/Santiago date +%F)"

case "$PULSANDO_API_KEY" in
  sk_live_*) read -r -p "Llave de PRODUCCIÓN: el documento será real. Escribe SI para seguir: " r
             [ "$r" = "SI" ] || { echo "Cancelado."; exit 1; } ;;
esac

sed -E "s/\"fecha_emision\": \"[0-9-]+\"/\"fecha_emision\": \"$HOY\"/" "$ARCHIVO" |
  curl -sS -X POST "$BASE/dte" \
    -H "X-Api-Key: $PULSANDO_API_KEY" \
    -H 'Content-Type: application/json' \
    -H 'Accept: application/json' \
    --data-binary @-
echo
# La respuesta trae "id". Con él:
#   curl -sS "$BASE/dte/<id>" -H "X-Api-Key: $PULSANDO_API_KEY"                 # estado
#   curl -sS "$BASE/dte/<id>/pdf" -H "X-Api-Key: $PULSANDO_API_KEY" -o dte.pdf  # PDF
