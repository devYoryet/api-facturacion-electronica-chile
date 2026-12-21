"""Emite (o valida sin cuenta) un DTE chileno con la API de Facturador Pulsando.

Sólo usa la biblioteca estándar de Python 3.9+.

    python emitir.py ../json/33-factura-afecta.json            # valida SIN cuenta (sandbox)
    PULSANDO_API_KEY=sk_test_... python emitir.py ../json/33-factura-afecta.json --emitir

Sin --emitir nunca se crea un documento: el sandbox construye el XML con el mismo
código de la emisión real, lo valida contra el XSD del SII y no gasta folios.
"""
import datetime
import json
import os
import sys
import urllib.error
import urllib.request
from zoneinfo import ZoneInfo

BASE = os.environ.get("PULSANDO_BASE_URL", "https://api.facturador.pulsandotech.cl/api/public/v1")


def llamar(metodo: str, ruta: str, cuerpo=None, llave=None):
    datos = json.dumps(cuerpo).encode() if cuerpo is not None else None
    req = urllib.request.Request(BASE + ruta, data=datos, method=metodo)
    req.add_header("Accept", "application/json")
    if datos is not None:
        req.add_header("Content-Type", "application/json")
    if llave:
        req.add_header("X-Api-Key", llave)
    try:
        with urllib.request.urlopen(req, timeout=60) as r:
            return r.status, json.load(r)
    except urllib.error.HTTPError as e:  # 4xx/5xx también traen JSON con el motivo
        return e.code, json.load(e)


def main() -> int:
    args = [a for a in sys.argv[1:] if not a.startswith("--")]
    emitir = "--emitir" in sys.argv
    archivo = args[0] if args else os.path.join(os.path.dirname(__file__), "..", "json", "33-factura-afecta.json")

    with open(archivo, encoding="utf-8") as f:
        documento = json.load(f)
    # El SII no acepta fechas futuras y observa las de hace más de unos días.
    documento["fecha_emision"] = datetime.datetime.now(ZoneInfo("America/Santiago")).date().isoformat()

    if not emitir:
        estado, r = llamar("POST", "/sandbox/dte", documento)
        print(estado, json.dumps(r, ensure_ascii=False, indent=2))
        return 0 if estado == 200 else 1

    llave = os.environ.get("PULSANDO_API_KEY")
    if not llave:
        print("Define PULSANDO_API_KEY (https://www.facturador.pulsandotech.cl/registro)")
        return 2
    if llave.startswith("sk_live_") and input("Llave de PRODUCCIÓN: escribe SI para emitir un documento real: ") != "SI":
        print("Cancelado.")
        return 1

    estado, r = llamar("POST", "/dte", documento, llave)
    print(estado, json.dumps(r, ensure_ascii=False, indent=2))
    if estado == 201:
        # "ambiente" dice dónde quedó: mock (desarrollo), certificacion o produccion.
        print(f"\nDTE {r['tipo_dte']} folio {r['folio']} · ambiente {r['ambiente']} · estado {r['estado_local']}")
        print(f"Consulta su estado con GET {BASE}/dte/{r['id']}")
    return 0 if estado == 201 else 1


if __name__ == "__main__":
    sys.exit(main())
