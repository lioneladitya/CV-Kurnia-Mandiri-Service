@echo off
powershell.exe -NoLogo -ExecutionPolicy Bypass -File "%~dp0start-online-demo.ps1" %*
if errorlevel 1 (
    echo.
    echo Demo online berhenti dengan error. Periksa pesan di atas.
    pause
)
