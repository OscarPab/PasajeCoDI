<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

// Pegatina imprimible con el QR fijo de la unidad (la imprime quien administra la unidad; requiere sesión de su dueño o el enlace de chofer).
$u = unit_by_code((string)($_GET['c'] ?? ''));
$me = current_user();
if (!$u || !$me || (int)$me['id'] !== (int)$u['user_id']) { http_response_code(404); page_head('No encontrada'); echo '<div class="card center"><h1>No encontrada</h1></div>'; page_foot(); exit; }
$qr = unit_qr($u) ?: unit_make_qr($u);
page_head('Pegatina · ' . $u['name'], 'unidades', $me);
?>
<p class="noprint"><button class="btn" onclick="window.print()">🖨️ Imprimir pegatina</button> <a class="btn ghost" href="<?= e(base_url('panel/unidades.php')) ?>">Volver</a></p>
<div class="sticker">
  <h1>Paga tu pasaje con CoDi</h1>
  <p style="margin:4px 0"><b><?= e($u['name']) ?></b><br><span class="muted"><?= e($u['route']) ?></span></p>
  <div class="fare"><?= e(money($u['fare'])) ?></div>
  <?php if ($qr): ?><div class="qrbox" id="qr"></div><?php else: ?><p class="notice err">No se pudo crear el QR. Recarga.</p><?php endif; ?>
  <p style="margin:10px 0 0"><b>1.</b> Abre tu app del banco → <b>CoDi</b> · <b>2.</b> Escanea · <b>3.</b> Confirma</p>
  <p class="tiny muted" style="margin:6px 0 0"><?= e($u['business_name']) ?> · <?= e(base_url('u.php?c=' . $u['code'])) ?></p>
</div>
<?php if ($qr): ?><script src="<?= e(base_url(asset('assets/js/qr.js'))) ?>"></script><script>window.makeQR(document.getElementById('qr'), <?= json_encode($qr['qr_string']) ?>);</script><?php endif; ?>
<?php page_foot();
