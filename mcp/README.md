# Facturación electrónica del SII desde un asistente de IA (MCP)

El servidor [MCP](https://modelcontextprotocol.io) de Facturador Pulsando conecta
Claude, Cursor u otro cliente MCP con tu facturación electrónica: emitir y consultar
DTE, revisar qué rechazó el SII, ver folios, validar un RUT, en lenguaje natural.

> «Emite una boleta de $5.000 por consultoría» · «¿Cuántas facturas rechazadas tengo
> este mes y por qué?» · «Valida el RUT 76.354.771-K y crea una factura».

Necesitas una API Key: créala en [facturador.pulsandotech.cl/registro](https://www.facturador.pulsandotech.cl/registro)
(la llave `sk_test_` es para pruebas y no emite documentos con validez tributaria).

## Instalación (local, con npx)

Paquete en npm: [`@facturador-mcp-sii.cl/mcp`](https://www.npmjs.com/package/@facturador-mcp-sii.cl/mcp).
En `claude_desktop_config.json` (Claude Desktop) o en la configuración MCP de tu cliente:

```json
{
  "mcpServers": {
    "facturador-pulsando": {
      "command": "npx",
      "args": ["-y", "@facturador-mcp-sii.cl/mcp@latest"],
      "env": { "PULSANDO_API_KEY": "sk_test_..." }
    }
  }
}
```

| Variable | Obligatoria | Qué es |
|---|---|---|
| `PULSANDO_API_KEY` | Sí | Tu API Key (`sk_test_…` pruebas · `sk_live_…` producción) |
| `PULSANDO_BASE_URL` | No | Por defecto `https://api.facturador.pulsandotech.cl/api/public/v1` |
| `PULSANDO_NO_UPDATE_CHECK` | No | Con `1`, no consulta en npm si hay una versión más nueva |

También hay un servidor remoto, sin instalar nada: los pasos están en el
[manual del MCP](https://www.facturador.pulsandotech.cl/manual-mcp).

## Seguridad

- El asistente actúa **con tu llave**: sólo puede lo que la llave permite (scopes) y en
  el ambiente de la llave. Para probar, usa `sk_test_`.
- Las herramientas que emiten documentos o le escriben a un cliente están marcadas
  como acciones sensibles: le indican al asistente que confirme contigo antes de
  ejecutarlas. Un documento emitido no se deshace (se corrige con una nota de crédito).

Manual completo, con las herramientas disponibles y qué hacer si algo falla:
[facturador.pulsandotech.cl/manual-mcp](https://www.facturador.pulsandotech.cl/manual-mcp).
