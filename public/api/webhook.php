<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Webhook de pey (codi.qr.payment_received). Nunca se confía en el cuerpo: se consulta el pago a la API de pey.
$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true) ?: [];
if (!pey_valid_signature($raw)) { app_log('Webhook pey sin firma válida (se verifica directo con la API de todos modos)'); }

if ((string)($body['type'] ?? '') === 'codi.qr.payment_received') {
    $qrId = (string)($body['codiQrId'] ?? '');
    $row = $qrId !== '' ? q('SELECT unit_id FROM unit_qrs WHERE qr_id = ?', [$qrId])->fetch() : false;
    if ($row) {
        $unit = q('SELECT * FROM units WHERE id = ?', [$row['unit_id']])->fetch();
        $n = $unit ? unit_sync($unit, true) : 0;   // idempotente: tx_id es único
        app_log("Webhook pey QR=$qrId unidad={$row['unit_id']} boletos nuevos=$n");
    }
    http_response_code(200);
    echo $row ? 'ok' : 'unknown qr';
    exit;
}
http_response_code(200);
echo 'ignored';
