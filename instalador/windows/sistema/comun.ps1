# Funciones compartidas por iniciar / detener / instalar / actualizar (se carga con ". comun.ps1").
# Si quien lo carga define $Raiz, se usa esa instalacion; si no, la carpeta padre de "sistema".
if (-not $Raiz) { $Raiz = Split-Path -Parent $PSScriptRoot }
$app    = Join-Path $Raiz 'app'
$rt     = Join-Path $Raiz 'runtime'
$php    = Join-Path $rt 'php\php.exe'
$pgbin  = Join-Path $rt 'pgsql\bin'
$pgdata = Join-Path $rt 'pgdata'
$config = Join-Path $Raiz 'sistema\config.cmd'
$icono  = Join-Path $Raiz 'sistema\bienes.ico'
$desatendida = [bool]$env:BIENES_DESATENDIDO

$PgPort = 5434; $WebPort = 8100
if (Test-Path $config) {
    $c = Get-Content $config -Raw
    if ($c -match 'PG_PORT=(\d+)')  { $PgPort  = [int]$Matches[1] }
    if ($c -match 'WEB_PORT=(\d+)') { $WebPort = [int]$Matches[1] }
}

Add-Type -AssemblyName System.Windows.Forms, System.Drawing

function Aviso([string]$texto, [string]$tipo = 'Information') {
    if ($desatendida) { Write-Host "[$tipo] $texto"; return }
    [void][System.Windows.Forms.MessageBox]::Show($texto, 'Bienes Patrimoniales', 'OK', $tipo)
}
function Pregunta([string]$texto) {
    if ($desatendida) { return $true }
    return ([System.Windows.Forms.MessageBox]::Show($texto, 'Bienes Patrimoniales', 'YesNo', 'Question') -eq 'Yes')
}
function PuertoAbierto([int]$p) {
    $c = New-Object System.Net.Sockets.TcpClient
    try { $r = $c.BeginConnect('127.0.0.1', $p, $null, $null); return ($r.AsyncWaitHandle.WaitOne(300) -and $c.Connected) }
    catch { return $false } finally { $c.Close() }
}
# Ejecuta un programa oculto y espera SOLO a ese proceso (no a los hijos, p. ej. postgres).
function EjecutarOculto([string]$exe, [string]$argumentos, [string]$dir = $Raiz) {
    $psi = New-Object System.Diagnostics.ProcessStartInfo
    $psi.FileName = $exe; $psi.Arguments = $argumentos; $psi.WorkingDirectory = $dir
    $psi.UseShellExecute = $true; $psi.WindowStyle = 'Hidden'
    $p = [System.Diagnostics.Process]::Start($psi)
    while (-not $p.HasExited) { [System.Windows.Forms.Application]::DoEvents(); Start-Sleep -Milliseconds 100 }
    return $p.ExitCode
}
function IniciarPostgres {
    return (EjecutarOculto (Join-Path $pgbin 'pg_ctl.exe') "-D `"$pgdata`" -l `"$(Join-Path $rt 'pg.log')`" -o `"-p $PgPort`" -w -t 60 start")
}
# Accesos directos: escritorio (abrir / apagar) e inicio de Windows (encendido automatico, sin navegador).
function CrearAccesos {
    $shell = New-Object -ComObject WScript.Shell
    $wscript = Join-Path $env:WINDIR 'System32\wscript.exe'
    $vbs = Join-Path $Raiz 'sistema\oculto.vbs'
    $escritorio = [Environment]::GetFolderPath('Desktop')
    $inicio = [Environment]::GetFolderPath('Startup')
    # accesos de versiones anteriores
    foreach ($viejo in 'Bienes Patrimoniales - Iniciar', 'Bienes Patrimoniales - Detener') {
        $p = Join-Path $escritorio "$viejo.lnk"; if (Test-Path $p) { Remove-Item $p -Force }
    }
    $accesos = @(
        @((Join-Path $escritorio 'Bienes Patrimoniales.lnk'), "`"$vbs`" iniciar.ps1", 'Abrir Bienes Patrimoniales'),
        @((Join-Path $escritorio 'Bienes Patrimoniales - Apagar.lnk'), "`"$vbs`" detener.ps1", 'Apagar Bienes Patrimoniales'),
        @((Join-Path $inicio 'Bienes Patrimoniales (encendido automatico).lnk'), "`"$vbs`" iniciar.ps1 -SinNavegador", 'Enciende Bienes Patrimoniales al prender la PC')
    )
    foreach ($a in $accesos) {
        $lnk = $shell.CreateShortcut($a[0])
        $lnk.TargetPath = $wscript; $lnk.Arguments = $a[1]; $lnk.WorkingDirectory = $Raiz
        $lnk.IconLocation = "$icono,0"; $lnk.Description = $a[2]
        $lnk.Save()
    }
}
