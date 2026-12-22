---
name: facturacion-electronica-sii
description: Emite y consulta documentos tributarios electrónicos (DTE) del SII de Chile —facturas, boletas, notas de crédito y débito, guías de despacho, factura de compra y exportación— con la API REST de Facturador Pulsando. Úsala cuando la persona quiera facturar, emitir una boleta, anular o corregir con una nota de crédito, validar un JSON de DTE, consultar el estado de un documento ante el SII o bajar su PDF o XML. Chilean electronic invoicing (SII, DTE, factura electrónica, boleta electrónica).
---

# Facturación electrónica SII con Facturador Pulsando

Esta skill le enseña a un agente a emitir y consultar DTE del Servicio de Impuestos Internos
(SII) de Chile por medio de la API de Facturador Pulsando. La API genera el XML, lo firma con
el certificado de la empresa, lo timbra con sus folios y lo envía al SII.

> Facturador Pulsando no es el SII. Es un proveedor de facturación electrónica.

**Única conexión de red:** `https://api.facturador.pulsandotech.cl/api/public/v1`. Esta skill
no llama a ningún otro servidor.

## Reglas que no se rompen

1. **Valida siempre primero en el sandbox** (paso 2). No necesita llave, no gasta folio y no
   le habla al SII.
2. **La llave se lee de la variable de entorno `PULSANDO_API_KEY`.** Nunca la escribas en un
   archivo, en un commit ni en la respuesta. Si no existe, pídele a la persona que la defina;
   no le pidas que la pegue en el chat.
3. **Con una llave `sk_live_`, confirma con la persona antes de emitir**: muestra tipo de
   documento, receptor y total, y espera un «sí». Un documento emitido en producción tiene
   valor tributario, gasta un folio y **no se borra**: se corrige con una nota de crédito (61).
4. **No inventes datos del receptor** (RUT, razón social, dirección). Si faltan, pregúntalos.
5. **No mandes un bloque `emisor`**: la API lo ignora. El emisor sale siempre de la empresa
   dueña de la llave.

## 1. Armar el JSON

Hay un ejemplo validado por tipo en
[`ejemplos/json/`](https://github.com/devYoryet/api-facturacion-electronica-chile/tree/main/ejemplos/json)
(33, 34, 39, 41, 43, 46, 52, 56, 61, 110, 111 y 112). Parte del más parecido.

- `fecha_emision`: la fecha de **hoy en Chile** (`TZ=America/Santiago date +%F`). Nunca futura.
- Montos en **pesos enteros**. Los totales tienen que cuadrar: neto + IVA (19 %) + exento
  (+ impuestos adicionales, si hay) = total.
- Los de exportación (110, 111 y 112) la empresa los tiene que tener habilitados; se piden
  aparte.

## 2. Validar en el sandbox (sin llave)

```bash
curl -s https://api.facturador.pulsandotech.cl/api/public/v1/sandbox/dte \
  -H "Content-Type: application/json" \
  -d @documento.json
```

- `200` con «Validación OK»: el contenido está bien. Lee también las advertencias, si vienen.
- `422`: corrige lo que dice `message` / `errors` y vuelve a validar.

El sandbox valida con las mismas reglas que la emisión real y contra el esquema del SII. Lo que
**no** puede comprobar depende de la cuenta: folios, certificado, autorización del SII y
referencias a documentos propios. Eso aparece recién al emitir.

## 3. Emitir

```bash
curl -s https://api.facturador.pulsandotech.cl/api/public/v1/dte \
  -H "X-Api-Key: $PULSANDO_API_KEY" \
  -H "Idempotency-Key: <tu-referencia-única, p. ej. F-1001>" \
  -H "Content-Type: application/json" \
  -d @documento.json
```

- Usa siempre `Idempotency-Key` con la referencia propia del documento. Si la llamada se corta,
  reintenta con **la misma** clave: no se emite dos veces.
- Si la llave es de una **organización** (un estudio contable con varias empresas), agrega
  `X-Empresa-RUT: <rut-con-dv>` para elegir la empresa.
- Respuesta `201`: guarda `id` y `folio`, y dile a la persona **dónde quedó** según
  `ambiente` y `livemode`: `produccion` / `true` tiene valor tributario; `certificacion` o
  `mock` / `false` no lo tiene. **No lo deduzcas del prefijo de la llave**: lo dice la respuesta.

## 4. Seguir el estado

La emisión es **asíncrona**: el `201` significa «encolado», no «aceptado por el SII».

```bash
curl -s https://api.facturador.pulsandotech.cl/api/public/v1/dte/<id> \
  -H "X-Api-Key: $PULSANDO_API_KEY"
```

Decide con `estado_local`:

| `estado_local` | Qué significa | Qué hacer |
|---|---|---|
| `pendiente`, `enviando`, `enviado` | En curso | Esperar y volver a consultar |
| `aceptado`, `aceptado_con_reparos` | **Documento válido** (los reparos no son rechazo) | Nada |
| `rechazado`, `rechazado_sobre` | El SII lo rechazó | Corregir y emitir uno nuevo |
| `error_envio` | No llegó al SII; la plataforma reintenta sola unos días | **No reemitas** (el folio ya está tomado). Si sigue así, `POST /dte/<id>/reintentar` |
| `anulado` | Anulado por una nota de crédito | Nada |

`estado_sii` trae el código crudo del SII (`EPR`, `DOK`, `RPR`, `RCT`…), sólo para
trazabilidad. Para no consultar en bucle, la cuenta puede configurar webhooks
(`dte.aceptado` y otros).

## 5. Bajar el PDF o el XML

```bash
curl -s -o dte-<id>.pdf https://api.facturador.pulsandotech.cl/api/public/v1/dte/<id>/pdf \
  -H "X-Api-Key: $PULSANDO_API_KEY"
curl -s -o dte-<id>.xml https://api.facturador.pulsandotech.cl/api/public/v1/dte/<id>/xml \
  -H "X-Api-Key: $PULSANDO_API_KEY"
```

El PDF llega en binario (`application/pdf`), no en JSON.

## Errores de emisión

| HTTP | Cuándo | Qué hacer |
|---|---|---|
| `422` | Datos inválidos | Corregir el documento (no gasta folio) |
| `422` con `codigo` | La empresa no está lista (certificado, resolución, tipo no autorizado…) | Avisar a la persona: se arregla en el portal, no reintentando |
| `402` | Suscripción impaga o prueba vencida | Avisar; no reintentar |
| `409` | `Idempotency-Key` en curso | Esperar `Retry-After` y reintentar con la **misma** clave |
| `429` | Demasiadas peticiones, o cupo del mes agotado | Si trae `Retry-After`, esperar; si es el cupo del mes, detenerse y avisar |
| `503` con `codigo: "folios_agotados"` | Sin folios de ese tipo | Reintentar pasado `Retry-After` con la misma clave |

## Para empezar

- Probar sin cuenta: el paso 2 basta.
- Emitir de verdad: crear la cuenta en https://www.facturador.pulsandotech.cl/registro y sacar
  la llave en el portal (Configuración → API Keys). La empresa tiene que estar certificada ante
  el SII y tener folios; la certificación la hace Facturador Pulsando en los planes pagados.
- Referencia completa: https://www.facturador.pulsandotech.cl/api-docs.html
- Guía de los servicios del SII: https://www.facturador.pulsandotech.cl/guias/el-sii-tiene-api
