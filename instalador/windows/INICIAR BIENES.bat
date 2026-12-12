@echo off
setlocal
title Bienes Patrimoniales - iniciando
set "RAIZ=%~dp0"
if not exist "%RAIZ%app\.env" (
    echo Bienes Patrimoniales aun no esta instalado. Ejecute primero "INSTALAR BIENES.bat".
    pause & exit /b 1
)
call "%RAIZ%sistema\config.cmd"
set "PHPDIR=%RAIZ%runtime\php"
set "PGBIN=%RAIZ%runtime\pgsql\bin"
set "PGDATA=%RAIZ%runtime\pgdata"
set "PATH=%PHPDIR%;%PGBIN%;%PATH%"

powershell -NoProfile -ExecutionPolicy Bypass -File "%RAIZ%sistema\ajustar-php.ps1"

echo [1/3] Base de datos...
"%PGBIN%\pg_ctl.exe" -D "%PGDATA%" status >nul 2>&1
if errorlevel 1 (
    "%PGBIN%\pg_ctl.exe" -D "%PGDATA%" -l "%RAIZ%runtime\pg.log" -o "-p %PG_PORT%" -w start >nul
    if errorlevel 1 ( echo [X] La base de datos no inicio. Revise runtime\pg.log & pause & exit /b 1 )
)

cd /d "%RAIZ%app"
"%PHPDIR%\php.exe" artisan migrate --force --no-interaction >nul
if errorlevel 1 ( echo [X] Fallo la actualizacion de tablas. & pause & exit /b 1 )

echo [2/3] Servidor web...
start "BIENES-%WEB_PORT%-servidor" /min "%PHPDIR%\php.exe" artisan serve --host=127.0.0.1 --port=%WEB_PORT%

echo [3/3] Abriendo el navegador...
timeout /t 3 /nobreak >nul
start "" http://127.0.0.1:%WEB_PORT%

echo.
echo  Bienes Patrimoniales esta funcionando en http://127.0.0.1:%WEB_PORT%
echo  Para apagarlo use "DETENER BIENES".
timeout /t 6 >nul
