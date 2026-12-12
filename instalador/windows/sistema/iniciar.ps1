# Enciende Bienes Patrimoniales en segundo plano (sin ventanas) y abre el navegador.
# -SinNavegador: solo enciende (lo usa el encendido automatico al prender la PC).
param([switch]$SinNavegador)
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'comun.ps1')

if (-not (Test-Path (Join-Path $app '.env'))) {
    Aviso "Bienes Patrimoniales aun no esta instalado. Ejecute primero 'INSTALAR BIENES'." 'Error'; exit 1
}
$url = "http://127.0.0.1:$WebPort"

if (-not (PuertoAbierto $WebPort)) {
    & (Join-Path $PSScriptRoot 'ajustar-php.ps1')
    if (-not (PuertoAbierto $PgPort)) {
        if ((IniciarPostgres) -ne 0) { Aviso "La base de datos no pudo encender. Detalle en runtime\pg.log" 'Error'; exit 1 }
    }
    if ((EjecutarOculto $php 'artisan migrate --force --no-interaction' $app) -ne 0) {
        Aviso "No se pudieron aplicar los cambios de la base de datos. Detalle en app\storage\logs." 'Error'; exit 1
    }
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = $php; $psi.Arguments = "artisan serve --host=127.0.0.1 --port=$WebPort"
    $psi.WorkingDirectory = $app; $psi.UseShellExecute = $true; $psi.WindowStyle = 'Hidden'
    [void][System.Diagnostics.Process]::Start($psi)
    $listo = $false
    for ($i = 0; $i -lt 60 -and -not $listo; $i++) { Start-Sleep -Milliseconds 250; $listo = PuertoAbierto $WebPort }
    if (-not $listo) { Aviso "El sistema no pudo encender (puerto $WebPort)." 'Error'; exit 1 }
}
if (-not $SinNavegador) { Start-Process $url }
