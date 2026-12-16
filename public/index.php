<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
page_head('Paga tu pasaje con CoDi', '', null, false);
?>
<section class="hero3d">
  <div class="txt reveal-l">
    <span class="chip ok">🇲🇽 Hackatón México 2026 · pey + CoDi</span>
    <h1>Sube, escanea y listo: <span style="color:var(--g)">el pasaje con CoDi.</span></h1>
    <p>Una pegatina con QR en cada unidad. El pasajero paga desde su banco y <b>el chofer ve el pago al instante</b>. Sin cambio, sin terminales y sin comisión: el dinero llega directo a la cooperativa.</p>
    <div class="cta">
      <a class="btn" href="<?= e(base_url('registro.php')) ?>">Crear mi cuenta gratis</a>
      <a class="btn ghost" href="<?= e(base_url('login.php')) ?>">Ver demo con datos de ejemplo</a>
    </div>
    <p class="tiny muted">Para combis, camiones, mototaxis, taxis colectivos y transporte escolar.</p>
  </div>
  <div class="scene reveal-r" aria-hidden="true">
    <div class="phone"><div class="scr"><small>Ruta 12 · Unidad 07</small><div class="amt">$12.00</div><div class="qr" id="heroqr"></div><small>Escanea con tu app de banco · CoDi</small></div></div>
    <div class="float a">🚌 Pasaje $12.00</div>
    <div class="float b">✅ ¡Pago recibido!</div>
    <div class="float c">🔔 Chofer avisado</div>
  </div>
</section>
<div class="marquee" aria-hidden="true"><div>CoDi · Banxico · sin comisión · sin cambio · el chofer ve el pago al instante · un QR fijo por unidad · corte de caja automático · CoDi · Banxico · sin comisión · sin cambio · </div></div>

<h2 class="reveal">Cómo funciona</h2>
<section class="grid steps">
  <div class="card step tilt reveal"><div class="n">1</div><h3>Da de alta tu unidad</h3><p class="muted">Nombre, ruta y tarifa. Se crea su QR CoDi fijo.</p></div>
  <div class="card step tilt reveal"><div class="n">2</div><h3>Imprime la pegatina</h3><p class="muted">Un clic y la pegas en el parabrisas o el respaldo. Sirve todos los días.</p></div>
  <div class="card step tilt reveal"><div class="n">3</div><h3>El pasajero escanea</h3><p class="muted">Abre su banco, elige CoDi y confirma. No instala nada.</p></div>
  <div class="card step tilt reveal"><div class="n">4</div><h3>El chofer lo ve al instante</h3><p class="muted">Suena, vibra y suma el boleto. El dueño ve el corte del día.</p></div>
</section>

<h2 style="margin-top:30px" class="reveal">Una app para cada quien</h2>
<section class="grid cases">
  <div class="card tilt reveal"><h3>🚌 Chofer</h3><p class="muted">Pantalla grande con «¡PAGO RECIBIDO!», sonido, vibración y contador del día. Se abre con un enlace, sin contraseña.</p></div>
  <div class="card tilt reveal"><h3>🧾 Dueño o cooperativa</h3><p class="muted">Recaudo por unidad y por día, últimos 7 días, boletos con folio y corte en CSV para Excel.</p></div>
  <div class="card tilt reveal"><h3>📱 Pasajero</h3><p class="muted">Paga con su app bancaria como cualquier QR CoDi. Sin cuenta, sin registro, sin efectivo.</p></div>
</section>

<h2 style="margin-top:30px" class="reveal">Por qué es distinto al efectivo</h2>
<div class="card reveal"><table class="t">
  <tr><th></th><th>Pagar en efectivo</th><th><?= e(app_name()) ?></th></tr>
  <tr><td>Cambio</td><td>Monedas y billetes sueltos</td><td>Monto exacto, sin cambio</td></tr>
  <tr><td>Control del dueño</td><td>Confiar en el corte del chofer</td><td>Cada pasaje queda registrado</td></tr>
  <tr><td>Seguridad</td><td>El chofer carga dinero</td><td>El dinero cae directo a la cuenta</td></tr>
  <tr><td>Comisión</td><td>—</td><td>CoDi no cobra comisión</td></tr>
</table></div>

<div class="card glow reveal" style="margin-top:24px">
  <h2>Hecho en el Hackatón México 2026</h2>
  <p>Pasaje CoDi se construyó con la API de <a href="https://pey.mx" target="_blank" rel="noopener"><b>pey</b></a> para generar y confirmar pagos <b>CoDi</b>, que opera sobre la infraestructura de pagos de <b>Banco de México</b>. Cada unidad usa <b>un solo QR fijo sin vencimiento</b> que se puede pagar muchas veces; cada pago confirmado por pey se convierte en un boleto.</p>
  <p class="tiny">Equipo «5 chiles» · Con apoyo técnico de <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a> · <a href="https://github.com/OscarPab/PasajeCoDI" target="_blank" rel="noopener">Código en GitHub</a></p>
</div>
<?php if (cfg('codi_test_amount')): ?><p class="notice center" style="margin-top:14px">🧪 Demo del hackatón: cada pago CoDi se cobra por <?= e(money(cfg('codi_test_amount'))) ?> para pruebas.</p><?php endif; ?>
<script src="<?= e(base_url(asset('assets/js/qr.js'))) ?>"></script>
<script>window.makeQR(document.getElementById('heroqr'), 'https://pasajecodi.liminalcoded.com/');</script>
<?php page_foot();
