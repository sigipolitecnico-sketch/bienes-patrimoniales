@echo off
setlocal
title Bienes Patrimoniales (desarrollo) - iniciando
rem ==========================================================================
rem  Entorno de DESARROLLO de Bienes: PostgreSQL portable (..\sigi-runtime) y servidor web.
rem  Uso: doble clic. Para la PC del colegio se usa el instalador (instalador\windows).
rem  Si PHP/PostgreSQL estan en otra carpeta, defina la variable SIGI_RUNTIME.
rem ==========================================================================
set "PROYECTO=%~dp0..\.."
for %%I in ("%PROYECTO%") do set "PROYECTO=%%~fI"
if not defined SIGI_RUNTIME set "SIGI_RUNTIME=%PROYECTO%\..\sigi-runtime"
for %%I in ("%SIGI_RUNTIME%") do set "SIGI_RUNTIME=%%~fI"
set "PHP=%SIGI_RUNTIME%\php\php.exe"
set "PGBIN=%SIGI_RUNTIME%\pgsql\bin"
set "PGDATA=%SIGI_RUNTIME%\pgdata"
set "PATH=%SIGI_RUNTIME%\php;%PGBIN%;%PATH%"

if not exist "%PHP%" (
    echo [X] No se encontro PHP en "%SIGI_RUNTIME%\php".
    echo     Ejecute primero scripts\windows\instalar-entorno.ps1
    pause & exit /b 1
)

echo [1/4] Base de datos PostgreSQL (puerto 5433)...
"%PGBIN%\pg_ctl.exe" -D "%PGDATA%" status >nul 2>&1
if errorlevel 1 (
    "%PGBIN%\pg_ctl.exe" -D "%PGDATA%" -l "%SIGI_RUNTIME%\pg.log" -o "-p 5433" -w start >nul
    if errorlevel 1 ( echo [X] PostgreSQL no inicio. Revise "%SIGI_RUNTIME%\pg.log" & pause & exit /b 1 )
)

cd /d "%PROYECTO%"
echo [2/4] Aplicando migraciones pendientes...
"%PHP%" artisan migrate --force --no-interaction
if errorlevel 1 ( echo [X] Fallo la migracion. & pause & exit /b 1 )

if not exist "public\build\manifest.json" (
    echo     Compilando la interfaz por primera vez...
    call npm run build
)

echo [3/4] Servidor web...
start "BIENES-desarrollo" /min "%PHP%" artisan serve --host=127.0.0.1 --port=8000

echo [4/4] Abriendo el navegador...
timeout /t 3 /nobreak >nul
start "" http://127.0.0.1:8000

echo.
echo  Bienes (desarrollo) esta funcionando en http://127.0.0.1:8000 (sin login)
echo  Para detenerlo cierre la ventana minimizada "BIENES-desarrollo".
echo.
timeout /t 8 >nul
