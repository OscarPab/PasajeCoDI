<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/layout.php';

if (current_user()) { header('Location: ' . base_url('panel/')); exit; }
page_head('Paga tu pasaje con CoDi', '', null, false);
?>
<section class="px-hero">
  <p class="px-tag">HACKATÓN MÉXICO 2026 · PEY + CODI</p>
  <h1 class="px-title">Sube, escanea<br>y <em>listo.</em></h1>
  <p class="px-lead">Una pegatina con QR en cada unidad. El pasajero paga con su banco y <b>el chofer ve el pago al instante</b>. Sin cambio, sin terminales y sin comisión: el dinero llega directo a la cooperativa.</p>
  <div class="cta" style="display:flex;gap:14px;flex-wrap:wrap;margin-top:18px">
    <a class="btn" href="<?= e(base_url('registro.php')) ?>">Crear mi cuenta</a>
    <a class="btn ghost" href="<?= e(base_url('login.php')) ?>">Ver demo</a>
  </div>
</section>
<canvas class="pixscene" data-mode="hero" aria-label="Metro, combis y taxis cruzando la ciudad" role="img"></canvas>
<p class="tiny muted center" style="margin-top:0">Combis, camiones, mototaxis, taxis colectivos y transporte escolar.</p>

<h2 style="margin-top:34px" class="px-h reveal">Cómo funciona</h2>
<div class="px-steps reveal">
  <div class="px-step"><div class="no">01</div><div><b>Da de alta tu unidad</b><span>Nombre, ruta y tarifa. Se crea su QR CoDi fijo, sin vencimiento.</span></div></div>
  <div class="px-step"><div class="no">02</div><div><b>Imprime la pegatina</b><span>Un clic y la pegas en el parabrisas. Sirve todos los días.</span></div></div>
  <div class="px-step"><div class="no">03</div><div><b>El pasajero escanea</b><span>Con la app de su banco (CoDi). No instala nada ni se registra.</span></div></div>
  <div class="px-step"><div class="no">04</div><div><b>El chofer lo ve al instante</b><span>Suena, vibra y suma el boleto. El dueño ve el corte del día.</span></div></div>
</div>

<h2 style="margin-top:34px" class="px-h reveal">Una app para cada quien</h2>
<div class="px-three">
  <div class="card reveal"><h3>Chofer</h3><p class="muted">Pantalla grande con «PAGO RECIBIDO», sonido, vibración y contador del día. Se abre con un enlace, sin contraseña.</p></div>
  <div class="card reveal"><h3>Dueño</h3><p class="muted">Recaudo por unidad, últimos 7 días, boletos con folio y corte en CSV para Excel.</p></div>
  <div class="card reveal"><h3>Pasajero</h3><p class="muted">Paga con su app bancaria como cualquier QR CoDi. Sin cuenta, sin registro, sin efectivo.</p></div>
</div>

<h2 style="margin-top:34px" class="px-h reveal">Contra el efectivo</h2>
<div class="reveal"><table class="t">
  <tr><th></th><th>Efectivo</th><th><?= e(app_name()) ?></th></tr>
  <tr><td>Cambio</td><td>Monedas y billetes sueltos</td><td>Monto exacto</td></tr>
  <tr><td>Control del dueño</td><td>Confiar en el corte</td><td>Cada pasaje queda registrado</td></tr>
  <tr><td>Seguridad</td><td>El chofer carga dinero</td><td>Cae directo a la cuenta</td></tr>
  <tr><td>Comisión</td><td>—</td><td>CoDi no cobra comisión</td></tr>
</table></div>

<div class="card reveal" style="margin-top:26px;border-color:var(--ac)">
  <h3>Hecho en el Hackatón México 2026</h3>
  <p>Usa la API de <a href="https://pey.mx" target="_blank" rel="noopener"><b>pey</b></a> para generar y confirmar pagos <b>CoDi</b>, que opera sobre la infraestructura de pagos de <b>Banco de México</b>. Cada unidad usa <b>un solo QR fijo sin vencimiento</b>; cada pago confirmado se convierte en un boleto.</p>
  <p class="tiny muted">Hecho por Oscar Pablo Morales Zuñiga · Alojado en <a href="https://liminalcoded.com" target="_blank" rel="noopener">liminalcoded.com</a>, mi host de código · <a href="https://github.com/OscarPab/PasajeCoDI" target="_blank" rel="noopener">Código en GitHub</a></p>
</div>
<?php if (cfg('codi_test_amount')): ?><p class="notice center" style="margin-top:14px">Demo del hackatón: cada pago CoDi se cobra por <?= e(money(cfg('codi_test_amount'))) ?> para pruebas.</p><?php endif; ?>
<?php page_foot();
