<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

// Página pública de la unidad (la ve el pasajero al abrir el enlace): tarifa y QR CoDi para escanear.
$u = unit_by_code((string)($_GET['c'] ?? ''));
if (!$u) { http_response_code(404); }
$qr = ($u && $u['active']) ? (unit_qr($u) ?: unit_make_qr($u)) : null;
page_head($u ? $u['name'] : 'Unidad no encontrada');
?>
<?php if (!$u): ?>
  <div class="card pay center"><h1>No encontramos esta unidad</h1><p class="muted">Escanea de nuevo el código de la pegatina.</p></div>
<?php else: ?>
<div class="card pay center">
  <p class="muted" style="margin:0"><?= e($u['business_name']) ?></p>
  <h1 style="margin-top:4px"><?= e($u['name']) ?></h1>
  <p class="muted" style="margin:0"><?= e($u['route']) ?></p>
  <p class="amount"><?= e(money($u['fare'])) ?></p>
  <?php if (!$u['active']): ?><p class="notice">Esta unidad está fuera de servicio.</p>
  <?php elseif ($qr): ?>
    <?php if (cfg('codi_test_amount')): ?><p class="notice">🧪 Modo de pruebas del hackatón: el pago CoDi se cobra por <?= e(money($qr['charged'])) ?>.</p><?php endif; ?>
    <div class="qrbox" id="qr"></div>
    <ol class="tiny" style="text-align:left;max-width:340px;margin:12px auto">
      <li>Abre la app de tu banco y elige pagar con <b>CoDi</b> (escanear QR).</li>
      <li>Escanea este código y confirma el pasaje.</li>
      <li>El chofer ve tu pago al instante. ¡Buen viaje!</li>
    </ol>
    <p class="tiny muted">Si escaneaste la pegatina con la cámara y estás en el mismo teléfono, usa mejor la app de tu banco sobre la pegatina del camión.</p>
  <?php else: ?><p class="notice err">No se pudo mostrar el QR. Recarga la página.</p><?php endif; ?>
</div>
<?php if ($qr): ?>
<script src="<?= e(base_url(asset('assets/js/qr.js'))) ?>"></script>
<script>window.makeQR(document.getElementById('qr'), <?= json_encode($qr['qr_string']) ?>);</script>
<?php endif; endif; ?>
<?php page_foot();
