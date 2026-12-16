<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

// Pantalla del chofer: sin contraseña, se abre con el enlace secreto de la unidad. Avisa cada pago al instante.
$u = unit_by_key((string)($_GET['k'] ?? ''));
if (!$u) { http_response_code(404); }
$sin = $u ? (int)q('SELECT COALESCE(MAX(id),0) FROM tickets WHERE unit_id = ?', [$u['id']])->fetchColumn() : 0;
$last = $u ? q('SELECT id, fare, paid_at FROM tickets WHERE unit_id = ? ORDER BY id DESC LIMIT 8', [$u['id']])->fetchAll() : [];
$from = date('Y-m-d') . ' 00:00:00';
$today = $u ? q('SELECT COUNT(*) n, COALESCE(SUM(fare),0) s FROM tickets WHERE unit_id = ? AND paid_at >= ?', [$u['id'], $from])->fetch() : ['n' => 0, 's' => 0];
page_head($u ? 'Chofer · ' . $u['name'] : 'Unidad no encontrada');
?>
<script>document.body.classList.add('driver')</script>
<?php if (!$u): ?>
  <div class="card center"><h1>Enlace no válido</h1><p class="muted">Pide a tu cooperativa el enlace de la unidad.</p></div>
<?php else: ?>
<div class="drv-top"><div><b><?= e($u['name']) ?></b><br><span class="tiny" style="color:#9fb0cf"><?= e($u['route']) ?> · pasaje <?= e(money($u['fare'])) ?></span></div>
  <button class="btn sm" id="snd" type="button">🔔 Sonido: activar</button></div>
<div class="drv-flash" id="flash">
  <div class="t">Pasajes cobrados hoy</div>
  <div class="n" id="n"><?= (int)$today['n'] ?></div>
  <div class="t" id="sum"><?= e(money($today['s'])) ?></div>
  <div class="ok" id="ok"></div>
</div>
<h3 style="color:#9fb0cf">Últimos pagos</h3>
<ul class="drv-list" id="list">
<?php foreach ($last as $t): ?><li data-id="<?= (int)$t['id'] ?>"><span>✅ <?= e(money($t['fare'])) ?></span><small><?= e(date('H:i:s', strtotime($t['paid_at']))) ?> · <?= e(ticket_folio((int)$t['id'])) ?></small></li><?php endforeach; ?>
</ul>
<p class="tiny center" style="color:#9fb0cf;margin-top:18px">Cuando un pasajero paga con CoDi, aquí aparece al instante. Deja esta pantalla abierta.</p>
<script>
(function () {
  var K = <?= json_encode($u['driver_key']) ?>, since = <?= (int)$sin ?>, snd = false, ctx = null;
  var $ = function (i) { return document.getElementById(i); };
  var money = function (v) { return '$' + Number(v).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  $('snd').addEventListener('click', function () {
    snd = !snd; this.textContent = snd ? '🔔 Sonido: activado' : '🔔 Sonido: activar';
    if (snd) { ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); beep(); }
  });
  function beep() {
    if (!snd || !ctx) return;
    var o = ctx.createOscillator(), g = ctx.createGain(); o.connect(g); g.connect(ctx.destination);
    o.frequency.value = 880; g.gain.setValueAtTime(.25, ctx.currentTime); g.gain.exponentialRampToValueAtTime(.001, ctx.currentTime + .5);
    o.start(); o.stop(ctx.currentTime + .5);
  }
  async function tick() {
    try {
      var d = await (await fetch('api/chofer.php?k=' + K + '&since=' + since, { cache: 'no-store' })).json();
      if (d.error) return;
      $('n').textContent = d.n; $('sum').textContent = money(d.sum);
      if (d.new && d.new.length) {
        since = Math.max(since, d.max);
        var list = $('list');
        d.new.slice().reverse().forEach(function (t) {
          var li = document.createElement('li'); li.className = 'new'; li.dataset.id = t.id;
          li.innerHTML = '<span>✅ ' + money(t.fare) + '</span><small>' + t.time + ' · ' + t.folio + '</small>';
          list.insertBefore(li, list.firstChild); setTimeout(function () { li.classList.remove('new'); }, 4000);
        });
        while (list.children.length > 8) list.lastChild.remove();
        var f = $('flash'); f.classList.add('hit'); $('ok').textContent = '¡PAGO RECIBIDO! ' + money(d.new[0].fare);
        if (navigator.vibrate) navigator.vibrate([200, 80, 200]); beep();
        setTimeout(function () { f.classList.remove('hit'); $('ok').textContent = ''; }, 3500);
      }
    } catch (e) {}
  }
  setInterval(tick, 3000);
})();
</script>
<?php endif; ?>
<?php page_foot();
