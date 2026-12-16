# Pasaje CoDi · paga el pasaje con CoDi y que el chofer lo vea al instante

> Una pegatina con QR en cada combi, camión o mototaxi. El pasajero paga desde la app de su banco y **el chofer ve el pago al instante**; el dueño ve el corte del día. Construido con la API de **[pey](https://pey.mx)** para el Hackatón México 2026.

**Demo:** <https://pasajecodi.liminalcoded.com> · usuarios de prueba abajo (contraseña `Demo2026!`)

---

## ¿Qué problema resuelve?

En el transporte público de México casi todo se paga en **efectivo**: hay que traer cambio, el chofer carga dinero (riesgo de asalto), el dueño no sabe cuántos pasajes se cobraron y los cortes de caja dependen de la confianza.

**Pasaje CoDi** lo reemplaza con un **QR CoDi fijo por unidad**:

1. La cooperativa da de alta la unidad (nombre, ruta y tarifa). Se crea su QR CoDi **sin vencimiento**.
2. Imprime la **pegatina** (un clic) y la pega en el camión.
3. El pasajero abre su banco → CoDi → escanea y confirma. No instala nada ni se registra.
4. El chofer ve **«¡PAGO RECIBIDO!»** con sonido y vibración, y el contador del día sube. El dueño ve recaudo por unidad, boletos con folio y corte en CSV.

El dinero llega **directo a la cuenta de la cooperativa** (cada QR se crea con el `bankAccountId` de quien cobra); nosotros nunca lo tocamos.

## Cómo usa pey y CoDi

| Pieza de pey | Para qué se usa | Dónde |
|---|---|---|
| `POST /codi/qr` con `expiration: 0` | **QR fijo reutilizable** por unidad (un QR de pey se puede pagar muchas veces) | `unit_make_qr()` en `public/app/pasaje.php` |
| `GET /transaction/codi/qr/{id}` (paginado) | Leer cada pago confirmado; cada uno es un **boleto** (`tx_id` único = idempotente) | `pey_codi_qr_payments()` en `public/app/pey.php` |
| Webhook `codi.qr.payment_received` | Registrar el boleto al instante (el cuerpo nunca se toma como verdad; se consulta a pey) | `public/api/webhook.php` |
| `POST /bank-account`, `GET /bank-account/{id}` | Registrar la CLABE de la cooperativa y ver si está activa para CoDi | `public/panel/cuenta.php` |

Si el webhook no llega, la pantalla del chofer consulta cada 3 s, así que el aviso funciona igual.

**Modo de pruebas del hackatón** (`codi_test_amount`): cada pago CoDi es de **$0.01** y cada boleto conserva la tarifa real.

## Pantallas

- **Pasajero** (`/u.php?c=…`): tarifa + QR CoDi, sin cuenta.
- **Chofer** (`/chofer.php?k=…`): pantalla grande, sin contraseña (enlace secreto), sonido y vibración, últimos pagos.
- **Pegatina** (`/pegatina.php?c=…`): hoja imprimible con QR, ruta y tarifa.
- **Panel del dueño**: resumen del día y de los últimos 7 días, unidades, boletos por día y unidad, corte CSV, registro de CLABE.
- **Acceso**: correo y contraseña o **Continuar con Google**.
- **App instalable (PWA)** en teléfono y tableta: ícono, pantalla completa, barra inferior, animaciones y pantalla sin conexión.

## Cómo la usa la gente

**Cooperativa o dueño:** crea su cuenta (o entra con Google) → (en producción) registra su CLABE en *Mi cuenta* → agrega sus unidades → imprime y pega la pegatina → manda a cada chofer el enlace de su unidad.

**Chofer:** abre su enlace una vez, activa el sonido y deja la pantalla abierta.

**Pasajero:** abre la app de su banco, elige CoDi y escanea la pegatina.

## Usuarios de prueba

Todos con la contraseña **`Demo2026!`** (datos ficticios; se crean con `php app/migrate.php` si `demo_accounts` es `true`).

| Correo | Qué trae |
|---|---|
| `demo@pasajecodi.test` | 4 unidades con boletos de ejemplo (hoy y últimos 7 días) |
| `cooperativa@pasajecodi.test` | Cuenta vacía: da de alta tu unidad y graba el pago en vivo |
| `prueba2@pasajecodi.test`, `prueba3@pasajecodi.test` | Cuentas vacías extra (para probar que cada cuenta ve solo lo suyo) |

**No hace falta registrar CLABE en el hackatón.** El alta de una CLABE en pey tarda en activarse, así que con `codi_test_amount` activo los pagos llegan a la cuenta de pruebas de la llave y cada uno se cobra por $0.01. En producción, cada cooperativa registra su CLABE en *Mi cuenta* y el dinero le llega directo.

## Instalación local (Docker)

```powershell
copy config.example.php config.php   # db.host = "db", name/user = "pasajecodi", pass = "pasajecodi_local", y tu llave de pey
docker compose -f docker/docker-compose.yml up -d --build
docker compose -f docker/docker-compose.yml exec web php app/migrate.php
# abre http://localhost:8082
```

Hosting compartido: PHP 8.1+ con `pdo_mysql` y `curl`, MySQL 8 / MariaDB 10.4+. La configuración (contraseñas, llave de pey) vive **fuera de `public_html`**, en `~/pasajecodi-private/config.php`.

| Clave de `config.php` | Para qué sirve |
|---|---|
| `base_url` | Dirección pública sin diagonal final |
| `db` | Datos de MySQL |
| `pey.api_key` | Llave de pey (solo servidor) |
| `pey.webhook_secret` | Secreto `whsec_` del webhook |
| `google_client_id` | ID de cliente OAuth de Google para «Continuar con Google» (en la consola de Google agrega tu dominio https como *origen de JavaScript autorizado*) |
| `codi_test_amount` | Hackatón: monto real por CoDi (`0.01`). Quítalo en producción |
| `demo_accounts` | `true` crea la cuenta demo |

**Webhook en pey:** `https://TU-DOMINIO/api/webhook.php` → evento `codi.qr.payment_received`.

## Pruebas

```powershell
powershell -ExecutionPolicy Bypass -File tools/test.ps1 -Base https://pasajecodi.liminalcoded.com
```

Cubre: registro, alta de unidad, QR CoDi real y fijo, pegatina, pantalla y API del chofer, permisos entre cuentas, corte CSV y archivos PWA.

## Seguridad

Contraseñas con `password_hash`, sesiones `HttpOnly`/`SameSite`, CSRF, consultas preparadas, aislamiento por cuenta, límite de intentos, el ID token de Google se verifica contra Google (audiencia y correo verificado), pegatinas solo para su dueño, enlace de chofer de 96 bits sin datos personales, CSV que neutraliza fórmulas de Excel y `app/` no se sirve por web.

## Créditos

- Hackatón México 2026 · autor: Oscar Pablo Morales Zuñiga · API de pagos: [pey](https://pey.mx) · CoDi (Banxico).
- **Autor:** Oscar Pablo Morales Zuñiga. [liminalcoded.com](https://liminalcoded.com) es mi host de código, donde está alojado este proyecto.
- QR en el navegador: [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) (MIT).

Licencia MIT.
