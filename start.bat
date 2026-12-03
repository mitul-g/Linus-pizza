@echo off
rem Linus Pizza - start the local shop (WordPress Playground, needs Node.js).
rem Opens http://127.0.0.1:9400 in your browser once it is ready.
rem The server keeps running in its own window "Linus Pizza Server". Use stop.bat to stop it.
cd /d "%~dp0"
title Linus Pizza - start

netstat -ano | findstr /R /C:":9400 .*LISTENING" >nul
if %errorlevel%==0 (
  echo Linus Pizza is already running on port 9400.
  start "" http://127.0.0.1:9400
  timeout /t 3 >nul
  exit /b 0
)

where npx >nul 2>nul
if not %errorlevel%==0 (
  echo Node.js is not installed. Please install it from https://nodejs.org and run start.bat again.
  pause
  exit /b 1
)

echo Starting Linus Pizza on http://127.0.0.1:9400 ...
start "Linus Pizza Server" /min cmd /k "npx -y @wp-playground/cli@latest server --blueprint=playground/blueprint.json --mount=wp-content/themes/linus:/wordpress/wp-content/themes/linus --mount=playground/mu-plugins:/wordpress/wp-content/mu-plugins --port=9400"

echo Waiting for the shop to be ready (first start can take a few minutes) ...
set /a tries=0
:wait
timeout /t 5 >nul
set /a tries+=1
curl -s -o nul -m 5 http://127.0.0.1:9400/ && goto ready
if %tries% geq 120 goto slow
goto wait

:ready
echo Ready! Opening http://127.0.0.1:9400
start "" http://127.0.0.1:9400
timeout /t 3 >nul
exit /b 0

:slow
echo The server is still starting. Check the "Linus Pizza Server" window for errors,
echo then open http://127.0.0.1:9400 yourself.
pause
