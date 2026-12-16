<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
user_sync_all((int)$u['id']);
$s = day_summary((int)$u['id']);
$ayer = day_summary((int)$u['id'], date('Y-m-d', strtotime('-1 day')));
$units = units_with_today((int)$u['id']);
$last = q('SELECT t.*, un.name FROM tickets t JOIN units un ON un.id = t.unit_id WHERE t.user_id = ? ORDER BY t.id DESC LIMIT 12', [$u['id']])->fetchAll();
// últimos 7 días
$days = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[$d] = day_summary((int)$u['id'], $d); }
$maxn = max(1, ...array_column($days, 'n'));
page_head('Resumen', 'panel', $u);
?>
<div id="live" data-sig="<?= e(state_sig((int)$u['id'])) ?>"></div>
<div class="toolbar">
  <div><h1 style="margin:0">Hola, <?= e(explode(' ', $u['name'])[0]) ?> 👋</h1><span class="muted"><?= e($u['business_name']) ?></span></div>
  <a class="btn" href="unidades.php?nuevo=1">+ Agregar unidad</a>
</div>
<?php if (!$units): ?>
  <div class="card center reveal"><h2>Empieza dando de alta tu primera unidad</h2><p class="muted">Pon el nombre, la ruta y la tarifa. Te damos su pegatina con QR para imprimir.</p><a class="btn" href="unidades.php?nuevo=1">Agregar mi primera unidad</a></div>
<?php else: ?>
<?php if (($u['pey_bank_status'] ?? '') !== 'ACTIVE' && !cfg('codi_test_amount')): ?><p class="notice">Aún no registras tu CLABE. <a href="cuenta.php">Registrar mi CLABE</a></p><?php endif; ?>
<?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 Modo de pruebas del hackatón: no necesitas registrar tu CLABE; los pagos CoDi llegan a la cuenta de pruebas y cada uno se cobra por <?= e(money(cfg('codi_test_amount'))) ?>. El pasaje real se registra en cada boleto.</p><?php endif; ?>
<section class="grid kpis">
  <div class="card kpi tilt reveal"><small>Pasajes hoy</small><b><?= (int)$s['n'] ?></b><span class="tiny muted">ayer: <?= (int)$ayer['n'] ?></span></div>
  <div class="card kpi ok tilt reveal"><small>Recaudo de hoy</small><b><?= e(money($s['total'])) ?></b><span class="tiny muted">ayer: <?= e(money($ayer['total'])) ?></span></div>
  <div class="card kpi tilt reveal"><small>Unidades activas</small><b><?= count(array_filter($units, fn($x) => $x['active'])) ?></b><span class="tiny muted"><?= count($units) ?> en total</span></div>
  <div class="card kpi tilt reveal"><small>Promedio por unidad</small><b><?= e(money($units ? $s['total'] / max(1, count(array_filter($units, fn($x) => $x['active']))) : 0)) ?></b><span class="tiny muted">hoy</span></div>
</section>

<div class="card reveal" style="margin-top:14px"><b>Últimos 7 días</b>
  <div class="spark"><?php foreach ($days as $d => $v): ?><div title="<?= e(fecha_corta($d)) ?>: <?= (int)$v['n'] ?> pasajes"><i style="height:<?= max(4, (int)round($v['n'] / $maxn * 100)) ?>%"></i><small><?= e(substr(['', 'L', 'M', 'M', 'J', 'V', 'S', 'D'][(int)date('N', strtotime($d))], 0, 1)) ?></small><span><?= (int)$v['n'] ?></span></div><?php endforeach; ?></div></div>

<h2 style="margin-top:22px">Mis unidades</h2>
<div class="grid cases">
<?php foreach ($units as $x): ?>
  <div class="card unit tilt reveal" style="<?= $x['active'] ? '' : 'opacity:.6' ?>">
    <div><b><?= e($x['name']) ?></b><br><span class="muted tiny"><?= e($x['route']) ?> · <?= e(money($x['fare'])) ?></span></div>
    <div class="big"><?= (int)$x['n_today'] ?> <small class="muted" style="font-size:.9rem;font-weight:600">pasajes hoy</small></div>
    <div class="muted tiny"><?= e(money($x['sum_today'])) ?> recaudados</div>
    <div class="acts"><a class="btn sm" href="<?= e(base_url('pegatina.php?c=' . $x['code'])) ?>">🖨️ Pegatina QR</a>
      <a class="btn ghost sm" target="_blank" rel="noopener" href="<?= e(base_url('chofer.php?k=' . $x['driver_key'])) ?>">🚌 Pantalla del chofer</a></div>
  </div>
<?php endforeach; ?>
</div>

<h2 style="margin-top:22px">Últimos boletos</h2>
<div class="rows">
<?php foreach ($last as $t): ?>
  <article class="row reveal"><div class="who"><b><?= e($t['name']) ?></b><small><?= e(ticket_folio((int)$t['id'])) ?> · <?= e(fecha_corta(substr($t['paid_at'], 0, 10))) ?> <?= e(substr($t['paid_at'], 11, 5)) ?></small></div><div class="amt"><?= e(money($t['fare'])) ?><br><span class="chip ok">Pagado</span></div></article>
<?php endforeach; ?>
<?php if (!$last): ?><p class="muted">Aún no hay pagos. Imprime una pegatina y paga el primer pasaje.</p><?php endif; ?>
</div>
<?php endif; ?>
<?php page_foot();
