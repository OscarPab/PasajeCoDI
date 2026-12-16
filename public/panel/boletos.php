<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
user_sync_all((int)$u['id']);
$d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['d'] ?? '')) ? (string)$_GET['d'] : date('Y-m-d');
$unit = (int)($_GET['u'] ?? 0);
$sql = 'SELECT t.*, un.name FROM tickets t JOIN units un ON un.id = t.unit_id WHERE t.user_id = ? AND t.paid_at >= ? AND t.paid_at < ?';
$args = [$u['id'], $d . ' 00:00:00', date('Y-m-d', strtotime($d . ' +1 day')) . ' 00:00:00'];
if ($unit) { $sql .= ' AND t.unit_id = ?'; $args[] = $unit; }
$rows = q($sql . ' ORDER BY t.id DESC LIMIT 500', $args)->fetchAll();
$tot = array_sum(array_column($rows, 'fare'));
$units = q('SELECT id, name FROM units WHERE user_id = ? ORDER BY name', [$u['id']])->fetchAll();
page_head('Boletos', 'boletos', $u);
?>
<div class="toolbar"><div><h1 style="margin:0">Boletos</h1><span class="muted"><?= e(fecha_larga($d)) ?> · <?= count($rows) ?> pasajes · <?= e(money($tot)) ?></span></div>
  <a class="btn ghost sm" href="exportar.php?d=<?= e($d) ?>&u=<?= $unit ?>">⬇ Corte en CSV</a></div>
<form class="card two" method="get" style="margin-bottom:14px">
  <label class="f"><span>Día</span><input class="in" type="date" name="d" value="<?= e($d) ?>" max="<?= e(date('Y-m-d')) ?>"></label>
  <label class="f"><span>Unidad</span><select class="in" name="u"><option value="0">Todas</option><?php foreach ($units as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $unit === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></label>
  <button class="btn">Ver</button>
</form>
<div class="rows">
<?php foreach ($rows as $t): ?>
  <article class="row"><div class="who"><b><?= e($t['name']) ?></b><small><?= e(ticket_folio((int)$t['id'])) ?> · <?= e(substr($t['paid_at'], 11, 8)) ?></small></div><div class="amt"><?= e(money($t['fare'])) ?></div></article>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted">No hay boletos ese día.</p><?php endif; ?>
</div>
<?php page_foot();
