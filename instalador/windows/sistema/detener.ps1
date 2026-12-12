# Apaga Bienes Patrimoniales (servidor web y base de datos) sin mostrar ventanas.
param([string]$Raiz, [switch]$Silencioso)
. (Join-Path $PSScriptRoot 'comun.ps1')
if (Test-Path $php) {
    $phpExe = (Resolve-Path $php).Path
    Get-CimInstance Win32_Process -Filter "Name='php.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.ExecutablePath -eq $phpExe } |
        ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
}
if (Test-Path $pgdata) { [void](EjecutarOculto (Join-Path $pgbin 'pg_ctl.exe') "-D `"$pgdata`" stop -m fast") }
if (-not $Silencioso) { Aviso 'Bienes Patrimoniales se apago.' }
