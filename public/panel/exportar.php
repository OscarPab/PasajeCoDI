<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$u = require_user();
$d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : date('Y-m-d');
$unit = (int)($_GET['u'] ?? 0);
$sql = 'SELECT t.*, un.name FROM tickets t JOIN units un ON un.id = t.unit_id WHERE t.user_id = ? AND t.paid_at >= ? AND t.paid_at < ?';
$args = [$u['id'], $d . ' 00:00:00', date('Y-m-d', strtotime($d . ' +1 day')) . ' 00:00:00'];
if ($unit) { $sql .= ' AND t.unit_id = ?'; $args[] = $unit; }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pasaje-codi-' . $d . '.csv"');
$o = fopen('php://output', 'w');
fwrite($o, "\xEF\xBB\xBF");
fputcsv($o, ['Boleto', 'Unidad', 'Fecha y hora', 'Pasaje', 'Referencia pey']);
foreach (q($sql . ' ORDER BY t.id', $args)->fetchAll() as $t) {
    $nm = preg_match('/^[=+\-@]/', $t['name']) ? "'" . $t['name'] : $t['name'];
    fputcsv($o, [ticket_folio((int)$t['id']), $nm, $t['paid_at'], number_format((float)$t['fare'], 2, '.', ''), $t['tx_id']]);
}
fclose($o);
