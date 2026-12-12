# =============================================================================
#  Bienes Patrimoniales - Instalador para Windows (no necesita internet ni permisos de administrador)
#  Lo ejecuta "INSTALAR BIENES.bat". Deja todo dentro de esta misma carpeta:
#    runtime\php      PHP portable          runtime\pgsql   PostgreSQL 16 portable
#    runtime\pgdata   datos del inventario  app             el sistema
# =============================================================================
$ErrorActionPreference = 'Stop'
$raiz   = Split-Path -Parent $PSScriptRoot
$app    = Join-Path $raiz 'app'
$rt     = Join-Path $raiz 'runtime'
$php    = Join-Path $rt 'php\php.exe'
$pgbin  = Join-Path $rt 'pgsql\bin'
$pgdata = Join-Path $rt 'pgdata'
$config = Join-Path $PSScriptRoot 'config.cmd'

function Paso($texto) { Write-Host ""; Write-Host "==> $texto" -ForegroundColor Cyan }
function Ok($texto)   { Write-Host "    $texto" -ForegroundColor Green }
function Falla($texto) {
    Write-Host ""; Write-Host "[X] $texto" -ForegroundColor Red
    Read-Host "Presione Enter para cerrar"; exit 1
}
function PuertoLibre([int]$desde) {
    for ($p = $desde; $p -lt $desde + 100; $p++) {
        try { $l = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $p); $l.Start(); $l.Stop(); return $p } catch { }
    }
    Falla "No hay puertos libres desde el $desde."
}
function Artisan { & $php artisan @args; if ($LASTEXITCODE -ne 0) { Falla "Fallo: php artisan $($args -join ' ')" } }
# pg_ctl deja a PostgreSQL heredando la salida de la consola: si se usa "| Out-Null" PowerShell
# se queda esperando para siempre. Se lanza aparte (sin heredar nada) y solo se espera a pg_ctl.
function IniciarPostgres([int]$puerto) {
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = Join-Path $pgbin 'pg_ctl.exe'
    $psi.Arguments = "-D `"$pgdata`" -l `"$(Join-Path $rt 'pg.log')`" -o `"-p $puerto`" -w -t 60 start"
    $psi.UseShellExecute = $true
    $psi.WindowStyle = 'Hidden'
    $proc = [System.Diagnostics.Process]::Start($psi)
    $proc.WaitForExit()
    return $proc.ExitCode
}
function ClaveAleatoria { -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 24 | ForEach-Object { [char]$_ }) }

Clear-Host
Write-Host "=============================================================" -ForegroundColor Yellow
Write-Host "  Bienes Patrimoniales - I.E. Politecnico R.S. Loayza Guevara" -ForegroundColor Yellow
Write-Host "  Instalacion en esta computadora"                            -ForegroundColor Yellow
Write-Host "=============================================================" -ForegroundColor Yellow
$desatendida = [bool]$env:BIENES_DESATENDIDO

if ($raiz -match '[^\x20-\x7E]') {
    Write-Host ""
    Write-Host "[!] La carpeta tiene tildes o letras especiales: $raiz" -ForegroundColor Yellow
    Write-Host "    PostgreSQL puede fallar. Se recomienda moverla a C:\BienesPatrimoniales y volver a ejecutar." -ForegroundColor Yellow
    if (-not $desatendida -and (Read-Host "    Continuar de todos modos? (S/N)") -notmatch '^[sS]') { exit 1 }
}

if ((Test-Path (Join-Path $app '.env')) -and (Test-Path $pgdata)) {
    Write-Host ""
    Write-Host "Bienes Patrimoniales ya esta instalado en esta carpeta. Use 'INICIAR BIENES' para abrirlo." -ForegroundColor Green
    if (-not $desatendida) { Read-Host "Presione Enter para cerrar" }; exit 0
}

# --- 1. Componentes ----------------------------------------------------------
Paso "1/5 Revisando componentes"
& (Join-Path $PSScriptRoot 'ajustar-php.ps1')
& $php -r "exit(extension_loaded('pdo_pgsql') && extension_loaded('intl') && extension_loaded('zip') ? 0 : 1);"
if ($LASTEXITCODE -ne 0) { Falla "PHP no inicia correctamente. Instale 'Microsoft Visual C++ Redistributable 2015-2022 (x64)' y vuelva a intentar." }
Ok "PHP $(& $php -r 'echo PHP_VERSION;') listo"

# Puertos distintos a los de SIGI (5433 / 8000) por si ambos estan en la misma PC
$puertoBd  = PuertoLibre 5434
$puertoWeb = PuertoLibre 8100
Ok "Puertos: base de datos $puertoBd, web $puertoWeb"

# --- 2. Base de datos --------------------------------------------------------
Paso "2/5 Creando la base de datos (PostgreSQL 16)"
$claveBd = ClaveAleatoria
$archivoClave = Join-Path $env:TEMP "bienes-pw-$([guid]::NewGuid()).txt"
[IO.File]::WriteAllText($archivoClave, $claveBd)
if (Test-Path $pgdata) { Remove-Item -Recurse -Force $pgdata }
& (Join-Path $pgbin 'initdb.exe') -D $pgdata -U bienes -E UTF8 --locale=C -A scram-sha-256 --pwfile=$archivoClave | Out-Null
$codigo = $LASTEXITCODE
Remove-Item $archivoClave -Force
if ($codigo -ne 0) { Falla "No se pudo crear la base de datos (initdb)." }

if ((IniciarPostgres $puertoBd) -ne 0) { Falla "PostgreSQL no inicio. Revise runtime\pg.log" }
$env:PGPASSWORD = $claveBd
& (Join-Path $pgbin 'createdb.exe') -h 127.0.0.1 -p $puertoBd -U bienes bienes
if ($LASTEXITCODE -ne 0) { Falla "No se pudo crear la base 'bienes'." }
Ok "Base de datos creada"

# --- 3. Configuracion --------------------------------------------------------
Paso "3/5 Configurando el sistema"
$env_ = Get-Content (Join-Path $app '.env.example') -Raw
$valores = @{
    'APP_ENV' = 'production'; 'APP_DEBUG' = 'false'; 'APP_URL' = "http://127.0.0.1:$puertoWeb"; 'LOG_LEVEL' = 'warning'
    'DB_HOST' = '127.0.0.1'; 'DB_PORT' = "$puertoBd"; 'DB_DATABASE' = 'bienes'; 'DB_USERNAME' = 'bienes'; 'DB_PASSWORD' = $claveBd
}
foreach ($k in $valores.Keys) { $env_ = [regex]::Replace($env_, "(?m)^$k=.*$", "$k=$($valores[$k])") }
[IO.File]::WriteAllText((Join-Path $app '.env'), $env_)
"@echo off`r`nset `"PG_PORT=$puertoBd`"`r`nset `"WEB_PORT=$puertoWeb`"`r`n" | Set-Content -Encoding ASCII $config

Push-Location $app
Artisan key:generate --force --no-interaction
Ok "Configuracion lista"

# --- 4. Tablas ---------------------------------------------------------------
Paso "4/5 Creando las tablas"
Artisan migrate --force --no-interaction

# --- 5. Acabado --------------------------------------------------------------
Paso "5/5 Optimizando y creando accesos directos"
Artisan route:cache --no-interaction
Artisan view:cache --no-interaction
Pop-Location
& (Join-Path $pgbin 'pg_ctl.exe') -D $pgdata stop -m fast | Out-Null

$escritorio = [Environment]::GetFolderPath('Desktop')
$shell = New-Object -ComObject WScript.Shell
foreach ($a in @(@('Bienes Patrimoniales - Iniciar', 'INICIAR BIENES.bat'), @('Bienes Patrimoniales - Detener', 'DETENER BIENES.bat'))) {
    $lnk = $shell.CreateShortcut((Join-Path $escritorio "$($a[0]).lnk"))
    $lnk.TargetPath = Join-Path $raiz $a[1]
    $lnk.WorkingDirectory = $raiz
    $lnk.IconLocation = (Join-Path $app 'public\favicon.ico')
    $lnk.Save()
}

Write-Host ""
Write-Host "=============================================================" -ForegroundColor Green
Write-Host "  Bienes Patrimoniales quedo instalado." -ForegroundColor Green
Write-Host "  En el escritorio tiene 'Bienes Patrimoniales - Iniciar' y '- Detener'." -ForegroundColor Green
Write-Host "  Direccion: http://127.0.0.1:$puertoWeb   (entra directo, sin usuario)" -ForegroundColor Green
Write-Host "  AVISO: el sistema no hace copias de seguridad." -ForegroundColor Yellow
Write-Host "=============================================================" -ForegroundColor Green
if (-not $desatendida -and (Read-Host "Abrir ahora? (S/N)") -match '^[sS]') { Start-Process (Join-Path $raiz 'INICIAR BIENES.bat') -WorkingDirectory $raiz }
