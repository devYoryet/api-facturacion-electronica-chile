# API de facturación electrónica para Chile (SII)

Emite **facturas, boletas, notas de crédito y débito, guías de despacho** y los demás
documentos tributarios electrónicos (DTE) del SII de Chile **desde tu software, con una
API REST**, o desde un asistente de IA con **MCP**.

Tú mandas un JSON; [Facturador Pulsando](https://www.facturador.pulsandotech.cl) se
encarga de los folios (CAF), la firma electrónica, el timbre, el envío al SII, el
seguimiento del estado y el PDF.

> Este repositorio es de **Facturador Pulsando**, un proveedor de facturación
> electrónica. **No es del Servicio de Impuestos Internos (SII).**
> Aquí están los ejemplos y la guía para empezar; la referencia completa está en la
> [documentación de la API](https://www.facturador.pulsandotech.cl/api-docs.html).

## Pruébalo en 30 segundos, sin cuenta

El endpoint `/sandbox/dte` **no pide llave**. Construye el XML con el mismo código de
la emisión real, le corre las mismas validaciones y lo valida contra el **esquema XSD
oficial del SII**. No crea nada, no gasta folios y no le habla al SII.

```bash
curl -X POST https://api.facturador.pulsandotech.cl/api/public/v1/sandbox/dte \
  -H 'Content-Type: application/json' \
  -d '{
    "tipo_dte": 33,
    "fecha_emision": "'"$(TZ=America/Santiago date +%F)"'",
    "receptor": { "rut": "76354771", "dv": "K", "razon_social": "Cliente SpA",
                  "giro": "Comercio", "direccion": "Av. Uno 123", "comuna": "Santiago" },
    "items": [ { "nombre": "Servicio de consultoría", "cantidad": 1,
                 "precio_unitario": 100000, "monto_item": 100000 } ],
    "totales": { "monto_neto": 100000, "monto_iva": 19000, "monto_total": 119000 }
  }'
```

Respuesta (resumida):

```json
{
  "sandbox": true,
  "message": "Validación OK. En producción este DTE se habría emitido. Nada real fue creado ni enviado al SII.",
  "simulacion": {
    "tipo_dte": 33,
    "folio": 1,
    "estado_local": "pendiente",
    "estado_sii_simulado": "aceptado",
    "monto_total": 119000
  }
}
```

Si algo no cuadra (un RUT con dígito verificador malo, totales que no suman, un campo
que el SII exige) responde `422` con el motivo **en español**, igual que la emisión real.
Lo que **no** puede comprobar es lo que depende de tu cuenta: folios disponibles,
certificado digital vigente y la autorización del SII para ese tipo de documento.
Límite: 30 peticiones por minuto por IP.

## Los 12 tipos de documento, con un ejemplo que funciona

Cada JSON de [`ejemplos/json`](ejemplos/json) pasa el sandbox tal cual (sólo hay que
poner la fecha de hoy; los scripts lo hacen solos). Los de exportación (110, 111 y 112)
se habilitan a pedido.

| Código | Documento | Ejemplo |
|---|---|---|
| 33 | Factura electrónica (afecta) | [factura afecta](ejemplos/json/33-factura-afecta.json) · [con ILA](ejemplos/json/33-factura-con-ila.json) |
| 34 | Factura no afecta o exenta | [factura exenta](ejemplos/json/34-factura-exenta.json) |
| 39 | Boleta electrónica (afecta) | [boleta](ejemplos/json/39-boleta-afecta.json) |
| 41 | Boleta exenta | [boleta exenta](ejemplos/json/41-boleta-exenta.json) |
| 43 | Liquidación-factura | [liquidación-factura](ejemplos/json/43-liquidacion-factura.json) |
| 46 | Factura de compra | [factura de compra](ejemplos/json/46-factura-de-compra.json) |
| 52 | Guía de despacho | [guía con transporte](ejemplos/json/52-guia-de-despacho.json) |
| 56 | Nota de débito | [nota de débito](ejemplos/json/56-nota-de-debito.json) |
| 61 | Nota de crédito | [nota de crédito](ejemplos/json/61-nota-de-credito.json) |
| 110 | Factura de exportación | [exportación en dólares](ejemplos/json/110-factura-de-exportacion.json) |
| 111 | Nota de débito de exportación | [ND de exportación](ejemplos/json/111-nota-de-debito-exportacion.json) |
| 112 | Nota de crédito de exportación | [NC de exportación](ejemplos/json/112-nota-de-credito-exportacion.json) |

Más detalle de cada tipo: [tipos de DTE en Chile](https://www.facturador.pulsandotech.cl/tipos-dte-chile).

## Ejemplos por lenguaje

Todos validan **sin cuenta** por defecto. Con `--emitir` y una API Key, emiten de verdad.

| Lenguaje | Archivo | Requisitos |
|---|---|---|
| curl | [`probar-sin-cuenta.sh`](ejemplos/curl/probar-sin-cuenta.sh) · [`emitir.sh`](ejemplos/curl/emitir.sh) | bash, curl |
| Python | [`emitir.py`](ejemplos/python/emitir.py) | Python 3.9+, sin dependencias |
| Node.js | [`emitir.mjs`](ejemplos/node/emitir.mjs) | Node 18+, sin dependencias |
| PHP | [`emitir.php`](ejemplos/php/emitir.php) | PHP 7.4+ con curl |

```bash
git clone https://github.com/devYoryet/api-facturacion-electronica-chile
cd api-facturacion-electronica-chile/ejemplos

python3 python/emitir.py json/39-boleta-afecta.json          # valida una boleta, sin cuenta
node node/emitir.mjs json/61-nota-de-credito.json            # valida una nota de crédito
php php/emitir.php json/46-factura-de-compra.json            # valida una factura de compra

export PULSANDO_API_KEY=sk_test_...                          # tu llave de pruebas
python3 python/emitir.py json/33-factura-afecta.json --emitir
```

## Emitir de verdad

1. **Crea tu cuenta** en [facturador.pulsandotech.cl/registro](https://www.facturador.pulsandotech.cl/registro)
   y tu API Key en el portal (**Configuración → API Keys**). Para probar el flujo
   completo —firma, timbre y PDF— sin tocar el SII ni gastar folios, pide una
   **empresa de pruebas** a contacto@pulsandotech.cl.
2. **Manda el mismo JSON a `POST /dte`** con tu llave en el header `X-Api-Key`:

   ```bash
   curl -X POST https://api.facturador.pulsandotech.cl/api/public/v1/dte \
     -H "X-Api-Key: $PULSANDO_API_KEY" \
     -H 'Content-Type: application/json' \
     --data-binary @ejemplos/json/33-factura-afecta.json
   ```

   La respuesta `201` trae `id`, `folio`, `estado_local` y **`ambiente`**, que dice
   dónde quedó el documento. No lo deduzcas del prefijo de la llave:

   | `ambiente` | Qué es | Validez tributaria |
   |---|---|---|
   | `mock` | Tu empresa de desarrollo. No le habla al SII | No |
   | `certificacion` | Maullín, el ambiente de pruebas del SII | No |
   | `produccion` | Palena. El documento es real y gastó un folio | **Sí** |

3. **Sigue el documento**: `GET /dte/{id}` (estado ante el SII), `GET /dte/{id}/pdf`
   (representación impresa) y `GET /dte/{id}/xml`. O suscríbete a **webhooks**
   (`POST /webhooks`) para enterarte cuando el SII lo acepte o lo rechace.

Para emitir con valor tributario la empresa necesita su certificado digital y estar
autorizada por el SII; la plataforma guía la certificación. Precios en
[facturador.pulsandotech.cl/precios](https://www.facturador.pulsandotech.cl/precios).

## Desde un asistente de IA (MCP)

El servidor MCP expone la misma API a Claude, Cursor u otro cliente MCP:
«emite una boleta de $5.000 por consultoría», «¿qué facturas me rechazó el SII este
mes?». Ver [`mcp/README.md`](mcp/README.md).

## Como skill para tu agente (Claude Code, Codex, Cursor)

[`skills/facturacion-electronica-sii/SKILL.md`](skills/facturacion-electronica-sii/SKILL.md) le
enseña a un agente de programación a emitir y consultar DTE con esta API: validar primero en el
sandbox, emitir con `Idempotency-Key`, seguir el estado y bajar el PDF. Lee la llave de
`PULSANDO_API_KEY` y, con una llave `sk_live_`, pide confirmación antes de emitir.

Para instalarla en Claude Code, copia la carpeta a tus skills:

```bash
git clone https://github.com/devYoryet/api-facturacion-electronica-chile.git
cp -r api-facturacion-electronica-chile/skills/facturacion-electronica-sii ~/.claude/skills/
```

En otros agentes, copia la misma carpeta a su directorio de skills.

## ¿El SII tiene API?

Sí, pero no una sola API REST como la de un SaaS. El SII ofrece **servicios web** de estilo
SOAP para autenticarse con certificado digital, subir sobres de DTE y consultar su estado,
una API REST aparte para la boleta electrónica y, desde 2026, una API para consultar el
Registro de Cesiones. Usarlos directo exige firmar XML, administrar folios (CAF), certificar
la empresa y mantener todo eso cuando el SII cambia una regla. Una API como esta lo hace por ti.
La guía [¿El SII tiene API?](https://www.facturador.pulsandotech.cl/guias/el-sii-tiene-api)
explica cada servicio y el flujo de semilla, token y trackid, y
[cómo integrar tu sistema con el SII](https://www.facturador.pulsandotech.cl/integracion-api-sii)
compara las dos opciones.

## Enlaces

- [Documentación completa de la API](https://www.facturador.pulsandotech.cl/api-docs.html) ·
  [especificación OpenAPI](https://www.facturador.pulsandotech.cl/openapi.yaml)
- [Integración con el SII](https://www.facturador.pulsandotech.cl/integracion-api-sii) ·
  [Guía: emitir DTE por API](https://www.facturador.pulsandotech.cl/guias/emitir-dte-por-api)
- [Manual del MCP](https://www.facturador.pulsandotech.cl/manual-mcp) ·
  [paquete en npm](https://www.npmjs.com/package/@facturador-mcp-sii.cl/mcp)
- Contacto: contacto@pulsandotech.cl

## Licencia

Los ejemplos de este repositorio son [MIT](LICENSE): cópialos en tu proyecto.
El servicio Facturador Pulsando tiene sus propios [términos](https://www.facturador.pulsandotech.cl/legal/terminos).
