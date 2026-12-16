param([string]$Base = "http://localhost:8082")
# Prueba de humo de Pasaje CoDi:  powershell -ExecutionPolicy Bypass -File tools/test.ps1 -Base https://pasajecodi.liminalcoded.com
$tmp = Join-Path $env:TEMP "pasaje_test"; New-Item -ItemType Directory -Force $tmp | Out-Null
$ok = 0; $bad = 0
function Check($name, $cond) { if ($cond) { $script:ok++; "  OK    $name" } else { $script:bad++; "  FALLA $name" } }
function Csrf($h) { [regex]::Match($h, 'name="csrf" value="([a-f0-9]+)"').Groups[1].Value }
function Code($u) { curl.exe -s -o NUL -w "%{http_code}" $u }
"== Pasaje CoDi · prueba contra $Base"
Check "la portada abre" ((Code "$Base/") -eq "200")
Check "el panel pide sesión (redirige)" ((Code "$Base/panel/") -eq "302")
Check "la API sin sesión responde 401" ((Code "$Base/panel/api.php?a=state") -eq "401")
Check "la lógica interna no se sirve (app/)" ((Code "$Base/app/helpers.php") -in @("403", "404"))
Check "una unidad inexistente da 404" ((Code "$Base/u.php?c=000000000000") -eq "404")
Check "una pantalla de chofer inválida da 404" ((Code "$Base/chofer.php?k=000000000000000000000000") -eq "404")
Check "PWA: manifest e íconos" ((Code "$Base/manifest.webmanifest") -eq "200" -and (Code "$Base/assets/img/icon-512.png") -eq "200")
Check "PWA: service worker y pantalla sin conexión" ((Code "$Base/sw.js") -eq "200" -and (Code "$Base/offline.html") -eq "200")

# cuenta nueva
$mail = "prueba" + (Get-Random) + "@example.com"
$jar = Join-Path $tmp "j.txt"; Remove-Item $jar -ErrorAction SilentlyContinue
$p = curl.exe -s -c $jar "$Base/registro.php" | Out-String
$r = curl.exe -s -o NUL -w "%{http_code}" -b $jar -c $jar -d "csrf=$(Csrf $p)&name=Prueba Uno&business=Cooperativa Prueba&email=$mail&password=ClaveSegura1&phone=" "$Base/registro.php"
Check "el registro crea la cuenta y redirige" ($r -eq "302")
$pg = curl.exe -s -b $jar "$Base/panel/unidades.php?nuevo=1" | Out-String
$r = curl.exe -s -o NUL -w "%{http_code}" -b $jar -d "csrf=$(Csrf $pg)&id=0&name=Ruta 99 Unidad 01&route=Centro - Norte&fare=12" "$Base/panel/unidades.php"
Check "se da de alta una unidad" ($r -eq "302")
$list = curl.exe -s -b $jar "$Base/panel/unidades.php" | Out-String
$code = [regex]::Match($list, 'pegatina\.php\?c=([a-f0-9]{12})').Groups[1].Value
$key = [regex]::Match($list, 'chofer\.php\?k=([a-f0-9]{24})').Groups[1].Value
Check "la unidad tiene pegatina y enlace de chofer" ($code.Length -eq 12 -and $key.Length -eq 24)

# QR fijo de pey
$u = curl.exe -s "$Base/u.php?c=$code" | Out-String
Check "la página del pasajero muestra tarifa y QR CoDi real" ($u -match '\$12\.00' -and $u -match '\{\\"TYP\\":20')
$sticker = curl.exe -s -b $jar "$Base/pegatina.php?c=$code" | Out-String
Check "la pegatina imprimible trae el QR" ($sticker -match 'Paga tu pasaje con CoDi' -and $sticker -match '\{\\"TYP\\":20')
Check "la pegatina NO la ve otra persona sin sesión" ((Code "$Base/pegatina.php?c=$code") -eq "404")
$q1 = [regex]::Match($u, '\{\\"TYP\\":20[^"]*"').Value
$u2 = curl.exe -s "$Base/u.php?c=$code" | Out-String
Check "el QR es fijo (mismo código en cada visita)" ($q1 -ne "" -and $u2.Contains($q1))

# chofer
$ch = curl.exe -s "$Base/chofer.php?k=$key" | Out-String
Check "la pantalla del chofer abre" ($ch -match "Pasajes cobrados hoy")
$api = curl.exe -s "$Base/api/chofer.php?k=$key&since=0" | ConvertFrom-Json
Check "la API del chofer consulta a pey y responde" ($api.n -eq 0 -and $api.max -eq 0)

# panel, permisos, CSV
$panel = curl.exe -s -b $jar "$Base/panel/" | Out-String
Check "el panel muestra la unidad" ($panel -match "Ruta 99 Unidad 01")
$demo = Join-Path $tmp "d.txt"; Remove-Item $demo -ErrorAction SilentlyContinue
$p = curl.exe -s -c $demo "$Base/login.php" | Out-String
curl.exe -s -o NUL -b $demo -c $demo -d "csrf=$(Csrf $p)&email=demo@pasajecodi.test&password=Demo2026!" "$Base/login.php"
$dp = curl.exe -s -b $demo "$Base/panel/" | Out-String
Check "la cuenta demo ve boletos de ejemplo" ($dp -match "Pasajes hoy" -and $dp -match "PC-0")
Check "la demo NO ve la unidad de otra cuenta" (-not ($dp -match "Ruta 99 Unidad 01"))
Check "la demo no puede imprimir la pegatina ajena" ((curl.exe -s -o NUL -w "%{http_code}" -b $demo "$Base/pegatina.php?c=$code") -eq "404")
$csv = curl.exe -s -b $demo "$Base/panel/exportar.php" | Out-String
Check "el corte en CSV trae boletos" ($csv -match "Boleto" -and $csv -match "PC-0")
Check "los boletos se consultan por día" ((curl.exe -s -b $demo "$Base/panel/boletos.php") -match "Boletos")
$g = curl.exe -s -X POST -H "Content-Type: application/json" -d '{"credential":"x"}' -w "%{http_code}" "$Base/api/google.php"
Check "Google rechaza credenciales falsas (sin sesión CSRF)" ($g -match "400|503|401")

"`nResultado: $ok correctas, $bad con falla"
if ($bad -gt 0) { exit 1 }
