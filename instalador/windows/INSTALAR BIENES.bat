@echo off
rem Abre sin ventanas negras (lo hace sistema\oculto.vbs)
start "" wscript.exe "%~dp0sistema\oculto.vbs" instalar.ps1
