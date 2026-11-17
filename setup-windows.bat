@echo off
REM Setup lingkungan Campus Lost & Found (FindUMB) - Windows

echo [*] Setup Lingkungan FindUMB (Windows)
echo.

REM Cek hak administrator
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo [!] Meminta hak Administrator...
    powershell -NoProfile -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-windows.ps1"

echo.
echo [OK] Setup selesai - tekan tombol apa saja untuk keluar.
pause >nul
