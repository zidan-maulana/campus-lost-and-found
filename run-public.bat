@echo off
title FindUMB Public Server (Laravel + Cloudflare Tunnel)
echo ========================================================
echo   FindUMB Mercu Buana - Server Publik Cloudflare (0 Cost)
echo ========================================================
echo.
echo [*] Memulai server Laravel di http://127.0.0.1:8000...
start /b php artisan serve --host=127.0.0.1 --port=8000 > nul 2>&1
timeout /t 2 /nobreak > nul

echo [*] Menghubungkan ke Cloudflare Tunnel...
echo [*] Salin URL HTTPS yang muncul di bawah ini untuk dibagikan:
echo --------------------------------------------------------
cloudflared tunnel --url http://127.0.0.1:8000
pause
