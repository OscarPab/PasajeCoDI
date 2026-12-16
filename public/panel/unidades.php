<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/layout.php';

$u = require_user();
$err = '';
$edit = !empty($_GET['id']) ? (q('SELECT * FROM units WHERE id = ? AND user_id = ?', [(int)$_GET['id'], $u['id']])->fetch() ?: null) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['act'] ?? '') === 'toggle') {
        q('UPDATE units SET active = 1 - active WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $u['id']]);
        header('Location: unidades.php'); exit;
    }
    $d = ['name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80), 'route' => mb_substr(trim((string)($_POST['route'] ?? '')), 0, 120),
          'fare' => round((float)str_replace(',', '', (string)($_POST['fare'] ?? '0')), 2)];
    if (mb_strlen($d['name']) < 2) { $err = 'Escribe el nombre de la unidad (ej. Ruta 12 · Unidad 07).'; }
    elseif ($d['fare'] < 1 || $d['fare'] > 5000) { $err = 'Escribe una tarifa válida (de $1 a $5,000).'; }
    else {
        if (!empty($_POST['id'])) {
            $cur = q('SELECT * FROM units WHERE id = ? AND user_id = ?', [(int)$_POST['id'], $u['id']])->fetch();
            if ($cur) {
                q('UPDATE units SET name=?, route=?, fare=? WHERE id=?', [$d['name'], $d['route'], $d['fare'], $cur['id']]);
                if (abs((float)$cur['fare'] - $d['fare']) > 0.001) { $cur = array_merge($cur, $d); unit_make_qr($cur); }  // nueva tarifa = nuevo QR (hay que reimprimir la pegatina)
            }
        } else { unit_create((int)$u['id'], $d['name'], $d['route'], $d['fare']); }
        header('Location: unidades.php'); exit;
    }
    $edit = array_merge($edit ?: ['id' => (int)($_POST['id'] ?? 0)], $d);
}
$show = $edit !== null || isset($_GET['nuevo']) || $err !== '';
$units = units_with_today((int)$u['id']);
$v = $edit ?: ['id' => 0, 'name' => '', 'route' => '', 'fare' => ''];
page_head('Unidades', 'unidades', $u);
?>
<div class="toolbar"><h1 style="margin:0">Unidades</h1><?php if (!$show): ?><a class="btn" href="?nuevo=1">+ Agregar unidad</a><?php endif; ?></div>
<?php if ($show): ?>
<form class="card" method="post" style="margin-bottom:18px"><h2><?= !empty($v['id']) ? 'Editar unidad' : 'Nueva unidad' ?></h2>
  <?php if ($err): ?><p class="notice err"><?= e($err) ?></p><?php endif; ?>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
  <div class="two">
    <label class="f"><span>Nombre de la unidad</span><input class="in" name="name" required maxlength="80" value="<?= e($v['name']) ?>" placeholder="Ruta 12 · Unidad 07"></label>
    <label class="f"><span>Ruta</span><input class="in" name="route" maxlength="120" value="<?= e($v['route']) ?>" placeholder="Centro – Angelópolis"></label>
  </div>
  <label class="f"><span>Tarifa del pasaje (MXN)</span><input class="in" name="fare" required inputmode="decimal" value="<?= e($v['fare']) ?>" placeholder="12"></label>
  <?php if (!empty($v['id'])): ?><p class="tiny muted">Si cambias la tarifa se crea un QR nuevo: reimprime la pegatina. El QR anterior deja de ser el vigente.</p><?php endif; ?>
  <button class="btn">Guardar</button> <a class="btn ghost" href="unidades.php">Cancelar</a>
</form>
<?php endif; ?>
<div class="rows">
<?php foreach ($units as $x): ?>
  <article class="row reveal" style="<?= $x['active'] ? '' : 'opacity:.55' ?>">
    <div class="who"><b><?= e($x['name']) ?> <?= $x['active'] ? '' : '<span class="chip mute">Pausada</span>' ?></b><small><?= e($x['route']) ?> · <?= (int)$x['n_today'] ?> pasajes hoy</small></div>
    <div class="amt"><?= e(money($x['fare'])) ?></div>
    <div class="acts">
      <a class="btn sm" href="<?= e(base_url('pegatina.php?c=' . $x['code'])) ?>">🖨️ Pegatina</a>
      <a class="btn ghost sm" target="_blank" rel="noopener" href="<?= e(base_url('chofer.php?k=' . $x['driver_key'])) ?>">🚌 Chofer</a>
      <button class="btn ghost sm" data-act="copy" data-url="<?= e(base_url('chofer.php?k=' . $x['driver_key'])) ?>">🔗 Enlace del chofer</button>
      <a class="btn ghost sm" href="?id=<?= (int)$x['id'] ?>">✏️ Editar</a>
      <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn ghost sm"><?= $x['active'] ? '⏸ Pausar' : '▶ Reanudar' ?></button></form>
    </div>
  </article>
<?php endforeach; ?>
<?php if (!$units): ?><p class="muted">Aún no tienes unidades.</p><?php endif; ?>
</div>
<?php page_foot();
