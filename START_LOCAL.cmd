@echo off
REM Starts MySQL, Apache and the BrainLoop site (scripts\start-local.ps1); on an error the window stays open.
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-local.ps1"
if errorlevel 1 pause
