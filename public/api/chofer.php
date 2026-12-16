<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

// Pantalla del chofer: devuelve los boletos nuevos desde el último que vio.
$u = unit_by_key((string)($_GET['k'] ?? ''));
if (!$u) { json_out(['error' => 'Unidad no encontrada.'], 404); }
unit_sync($u);
$since = max(0, (int)($_GET['since'] ?? 0));
$from = date('Y-m-d') . ' 00:00:00';
$today = q('SELECT COUNT(*) n, COALESCE(SUM(fare),0) s FROM tickets WHERE unit_id = ? AND paid_at >= ?', [$u['id'], $from])->fetch();
$new = q('SELECT id, fare, paid_at FROM tickets WHERE unit_id = ? AND id > ? ORDER BY id DESC LIMIT 20', [$u['id'], $since])->fetchAll();
$max = (int)q('SELECT COALESCE(MAX(id),0) FROM tickets WHERE unit_id = ?', [$u['id']])->fetchColumn();
json_out(['n' => (int)$today['n'], 'sum' => (float)$today['s'], 'max' => $max,
    'new' => array_map(fn($t) => ['id' => (int)$t['id'], 'fare' => (float)$t['fare'], 'time' => date('H:i:s', strtotime($t['paid_at'])), 'folio' => ticket_folio((int)$t['id'])], $new)]);
