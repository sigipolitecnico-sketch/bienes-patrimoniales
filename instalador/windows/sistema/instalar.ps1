# =============================================================================
#  Bienes Patrimoniales - Instalador para Windows (no necesita internet ni permisos de administrador)
#  Lo ejecuta "INSTALAR BIENES" (sin ventanas negras: muestra una ventanita con barra de avance).
#  Deja todo dentro de esta misma carpeta:
#    runtime\php      PHP portable          runtime\pgsql   PostgreSQL 16 portable
#    runtime\pgdata   datos del inventario  app             el sistema
#  Pruebas sin ventanas: $env:BIENES_DESATENDIDO = 1
# =============================================================================
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'comun.ps1')
$registro = Join-Path $rt 'instalacion.log'

# --- Ventana de avance --------------------------------------------------------
$form = New-Object System.Windows.Forms.Form
$form.Text = 'Instalando Bienes Patrimoniales'
$form.ClientSize = New-Object System.Drawing.Size(460, 150)
$form.StartPosition = 'CenterScreen'; $form.FormBorderStyle = 'FixedDialog'
$form.MaximizeBox = $false; $form.MinimizeBox = $true; $form.ControlBox = $false
if (Test-Path $icono) { $form.Icon = New-Object System.Drawing.Icon($icono) }
$titulo = New-Object System.Windows.Forms.Label
$titulo.Location = New-Object System.Drawing.Point(20, 18); $titulo.Size = New-Object System.Drawing.Size(420, 28)
$titulo.Font = New-Object System.Drawing.Font('Segoe UI', 11); $titulo.Text = 'Preparando...'
$barra = New-Object System.Windows.Forms.ProgressBar
$barra.Location = New-Object System.Drawing.Point(20, 56); $barra.Size = New-Object System.Drawing.Size(420, 24); $barra.Maximum = 5
$nota = New-Object System.Windows.Forms.Label
$nota.Location = New-Object System.Drawing.Point(20, 96); $nota.Size = New-Object System.Drawing.Size(420, 40)
$nota.ForeColor = [System.Drawing.Color]::DimGray
$nota.Text = 'Por favor espere, puede tardar unos minutos. No necesita hacer nada.'
$form.Controls.AddRange(@($titulo, $barra, $nota))
if (-not $desatendida) { $form.Show(); [System.Windows.Forms.Application]::DoEvents() }

function Paso([int]$n, [string]$texto) {
    $titulo.Text = $texto; $barra.Value = $n; [System.Windows.Forms.Application]::DoEvents(); Write-Host "==> $texto"
}
function Falla([string]$texto) {
    $form.Close(); Aviso "$texto`n`nDetalle tecnico en: $registro" 'Error'; exit 1
}
function PuertoLibre([int]$desde) {
    for ($p = $desde; $p -lt $desde + 100; $p++) {
        try { $l = [System.Net.Sockets.TcpListener]::new([System.Net.IPAddress]::Loopback, $p); $l.Start(); $l.Stop(); return $p } catch { }
    }
    Falla "No hay puertos libres desde el $desde."
}
# Ejecuta oculto guardando la salida en runtime\instalacion.log
function Correr([string]$exe, [string]$argumentos, [string]$dir = $Raiz) {
    return (EjecutarOculto $env:ComSpec "/c `"`"$exe`" $argumentos >> `"$registro`" 2>&1`"" $dir)
}
function Artisan([string]$argumentos) {
    if ((Correr $php "artisan $argumentos" $app) -ne 0) { Falla "Fallo un paso de la instalacion (php artisan $argumentos)." }
}
function ClaveAleatoria { -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 24 | ForEach-Object { [char]$_ }) }

if ($Raiz -match '[^\x20-\x7E]') {
    if (-not (Pregunta "La carpeta tiene tildes o letras especiales:`n$Raiz`n`nPuede fallar. Se recomienda moverla a C:\BienesPatrimoniales.`n`nContinuar de todos modos?")) { $form.Close(); exit 1 }
}
if ((Test-Path (Join-Path $app '.env')) -and (Test-Path $pgdata)) {
    $form.Close(); Aviso "Bienes Patrimoniales ya esta instalado en esta carpeta.`nUse el icono 'Bienes Patrimoniales' del escritorio."; exit 0
}
"=== Instalacion $(Get-Date) ===" | Set-Content -Encoding ASCII $registro

# --- 1. Componentes ----------------------------------------------------------
Paso 1 'Revisando componentes...'
& (Join-Path $PSScriptRoot 'ajustar-php.ps1')
if ((Correr $php "-r `"exit(extension_loaded('pdo_pgsql') && extension_loaded('intl') && extension_loaded('zip') ? 0 : 1);`"") -ne 0) {
    Falla "PHP no inicia en esta PC.`nInstale 'Microsoft Visual C++ Redistributable 2015-2022 (x64)' (gratis, de microsoft.com) y vuelva a instalar."
}
# Puertos distintos a los de SIGI (5433 / 8000) por si ambos estan en la misma PC
$PgPort  = PuertoLibre 5434
$WebPort = PuertoLibre 8100

# --- 2. Base de datos --------------------------------------------------------
Paso 2 'Creando la base de datos...'
$claveBd = ClaveAleatoria
$archivoClave = Join-Path $env:TEMP "bienes-pw-$([guid]::NewGuid()).txt"
[IO.File]::WriteAllText($archivoClave, $claveBd)
if (Test-Path $pgdata) { Remove-Item -Recurse -Force $pgdata }
$codigo = Correr (Join-Path $pgbin 'initdb.exe') "-D `"$pgdata`" -U bienes -E UTF8 --locale=C -A scram-sha-256 --pwfile=`"$archivoClave`""
Remove-Item $archivoClave -Force
if ($codigo -ne 0) { Falla 'No se pudo crear la base de datos.' }
if ((IniciarPostgres) -ne 0) { Falla 'La base de datos no inicio (ver runtime\pg.log).' }
$env:PGPASSWORD = $claveBd
if ((Correr (Join-Path $pgbin 'createdb.exe') "-h 127.0.0.1 -p $PgPort -U bienes bienes") -ne 0) { Falla "No se pudo crear la base 'bienes'." }

# --- 3. Configuracion --------------------------------------------------------
Paso 3 'Configurando el sistema...'
$env_ = Get-Content (Join-Path $app '.env.example') -Raw
$valores = @{
    'APP_ENV' = 'production'; 'APP_DEBUG' = 'false'; 'APP_URL' = "http://127.0.0.1:$WebPort"; 'LOG_LEVEL' = 'warning'
    'DB_HOST' = '127.0.0.1'; 'DB_PORT' = "$PgPort"; 'DB_DATABASE' = 'bienes'; 'DB_USERNAME' = 'bienes'; 'DB_PASSWORD' = $claveBd
}
foreach ($k in $valores.Keys) { $env_ = [regex]::Replace($env_, "(?m)^$k=.*$", "$k=$($valores[$k])") }
[IO.File]::WriteAllText((Join-Path $app '.env'), $env_)
"@echo off`r`nset `"PG_PORT=$PgPort`"`r`nset `"WEB_PORT=$WebPort`"`r`n" | Set-Content -Encoding ASCII $config
Artisan 'key:generate --force --no-interaction'

# --- 4. Tablas ---------------------------------------------------------------
Paso 4 'Creando las tablas...'
Artisan 'migrate --force --no-interaction'

# --- 5. Acabado --------------------------------------------------------------
Paso 5 'Creando los iconos del escritorio...'
Artisan 'route:cache --no-interaction'
Artisan 'view:cache --no-interaction'
[void](EjecutarOculto (Join-Path $pgbin 'pg_ctl.exe') "-D `"$pgdata`" stop -m fast")
CrearAccesos
$form.Close()

Write-Host "Instalado: http://127.0.0.1:$WebPort"
if (Pregunta ("Bienes Patrimoniales quedo instalado.`n`n" +
        "- En el escritorio: 'Bienes Patrimoniales' (abrir) y 'Bienes Patrimoniales - Apagar'.`n" +
        "- Se enciende solo al prender la PC; en el navegador tambien puede escribir:`n   http://127.0.0.1:$WebPort`n" +
        "- AVISO: el sistema no hace copias de seguridad.`n`nAbrir ahora?")) {
    if (-not $desatendida) { Start-Process (Join-Path $env:WINDIR 'System32\wscript.exe') "`"$(Join-Path $Raiz 'sistema\oculto.vbs')`" iniciar.ps1" }
}
