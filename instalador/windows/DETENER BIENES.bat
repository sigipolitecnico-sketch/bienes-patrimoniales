@echo off
setlocal
set "RAIZ=%~dp0"
if exist "%RAIZ%sistema\config.cmd" call "%RAIZ%sistema\config.cmd"
rem Solo cierra la ventana de ESTA instalacion (el puerto va en el titulo)
taskkill /FI "WINDOWTITLE eq BIENES-%WEB_PORT%-servidor*" /T /F >nul 2>&1
"%RAIZ%runtime\pgsql\bin\pg_ctl.exe" -D "%RAIZ%runtime\pgdata" stop -m fast >nul 2>&1
echo Bienes Patrimoniales detenido.
timeout /t 3 >nul
