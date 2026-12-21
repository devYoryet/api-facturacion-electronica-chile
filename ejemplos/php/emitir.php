<?php
/**
 * Emite (o valida sin cuenta) un DTE chileno con la API de Facturador Pulsando.
 * PHP 7.4+ con la extensión curl.
 *
 *   php emitir.php ../json/33-factura-afecta.json                       # valida SIN cuenta
 *   PULSANDO_API_KEY=sk_test_... php emitir.php ../json/33-factura-afecta.json --emitir
 *
 * Sin --emitir nunca se crea un documento: el sandbox construye el XML con el
 * mismo código de la emisión real, lo valida contra el XSD del SII y no gasta folios.
 */

$base    = getenv('PULSANDO_BASE_URL') ?: 'https://api.facturador.pulsandotech.cl/api/public/v1';
$args    = array_slice($argv, 1);
$emitir  = in_array('--emitir', $args, true);
$sueltos = array_values(array_filter($args, function ($a) { return strpos($a, '--') !== 0; }));
$archivo = $sueltos[0] ?? __DIR__ . '/../json/33-factura-afecta.json';

$documento = json_decode(file_get_contents($archivo), true);
// Fecha de hoy en hora de Chile: el SII no acepta fechas futuras.
$documento['fecha_emision'] = (new DateTime('now', new DateTimeZone('America/Santiago')))->format('Y-m-d');

function llamar(string $url, array $cuerpo, ?string $llave = null): array
{
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($llave) {
        $headers[] = 'X-Api-Key: ' . $llave;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($cuerpo, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $respuesta = curl_exec($ch);
    $estado    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$estado, json_decode((string) $respuesta, true)];
}

if (!$emitir) {
    [$estado, $r] = llamar("$base/sandbox/dte", $documento);
    echo $estado, ' ', json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
    exit($estado === 200 ? 0 : 1);
}

$llave = getenv('PULSANDO_API_KEY');
if (!$llave) {
    fwrite(STDERR, "Define PULSANDO_API_KEY (https://www.facturador.pulsandotech.cl/registro)\n");
    exit(2);
}
if (strpos($llave, 'sk_live_') === 0) {
    echo 'Llave de PRODUCCIÓN: escribe SI para emitir un documento real: ';
    if (trim((string) fgets(STDIN)) !== 'SI') {
        exit(1);
    }
}

[$estado, $r] = llamar("$base/dte", $documento, $llave);
echo $estado, ' ', json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
if ($estado === 201) {
    // "ambiente" dice dónde quedó: mock (desarrollo), certificacion o produccion.
    echo PHP_EOL, "DTE {$r['tipo_dte']} folio {$r['folio']} · ambiente {$r['ambiente']} · estado {$r['estado_local']}", PHP_EOL;
    echo "Consulta su estado con GET $base/dte/{$r['id']}", PHP_EOL;
}
exit($estado === 201 ? 0 : 1);
