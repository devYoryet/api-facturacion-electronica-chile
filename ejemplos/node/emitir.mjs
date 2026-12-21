// Emite (o valida sin cuenta) un DTE chileno con la API de Facturador Pulsando.
// Node 18+ (usa fetch nativo, sin dependencias).
//
//   node emitir.mjs ../json/33-factura-afecta.json                       # valida SIN cuenta
//   PULSANDO_API_KEY=sk_test_... node emitir.mjs ../json/33-factura-afecta.json --emitir
//
// Sin --emitir nunca se crea un documento: el sandbox construye el XML con el
// mismo código de la emisión real, lo valida contra el XSD del SII y no gasta folios.
import { readFile } from 'node:fs/promises';
import { createInterface } from 'node:readline/promises';

const BASE = process.env.PULSANDO_BASE_URL ?? 'https://api.facturador.pulsandotech.cl/api/public/v1';
const args = process.argv.slice(2);
const emitir = args.includes('--emitir');
const archivo = args.find((a) => !a.startsWith('--')) ?? new URL('../json/33-factura-afecta.json', import.meta.url);

const documento = JSON.parse(await readFile(archivo, 'utf8'));
// Fecha de hoy en hora de Chile (formato AAAA-MM-DD).
documento.fecha_emision = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Santiago' }).format(new Date());

async function llamar(ruta, cuerpo, llave) {
  const res = await fetch(BASE + ruta, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(llave ? { 'X-Api-Key': llave } : {}),
    },
    body: JSON.stringify(cuerpo),
  });
  return [res.status, await res.json()];
}

if (!emitir) {
  const [estado, r] = await llamar('/sandbox/dte', documento);
  console.log(estado, JSON.stringify(r, null, 2));
  process.exit(estado === 200 ? 0 : 1);
}

const llave = process.env.PULSANDO_API_KEY;
if (!llave) {
  console.error('Define PULSANDO_API_KEY (https://www.facturador.pulsandotech.cl/registro)');
  process.exit(2);
}
if (llave.startsWith('sk_live_')) {
  const rl = createInterface({ input: process.stdin, output: process.stdout });
  const r = await rl.question('Llave de PRODUCCIÓN: escribe SI para emitir un documento real: ');
  rl.close();
  if (r !== 'SI') process.exit(1);
}

const [estado, r] = await llamar('/dte', documento, llave);
console.log(estado, JSON.stringify(r, null, 2));
if (estado === 201) {
  // "ambiente" dice dónde quedó: mock (desarrollo), certificacion o produccion.
  console.log(`\nDTE ${r.tipo_dte} folio ${r.folio} · ambiente ${r.ambiente} · estado ${r.estado_local}`);
  console.log(`Consulta su estado con GET ${BASE}/dte/${r.id}`);
}
process.exit(estado === 201 ? 0 : 1);
