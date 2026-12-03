@echo off
rem Linus Pizza - stop the local shop on port 9400 (only that server, nothing else).
title Linus Pizza - stop
set found=0
for /f "tokens=5" %%p in ('netstat -ano ^| findstr /R /C:":9400 .*LISTENING"') do (
  set found=1
  echo Stopping server process %%p ...
  taskkill /PID %%p /T /F >nul 2>nul
)
taskkill /FI "WINDOWTITLE eq Linus Pizza Server*" /T /F >nul 2>nul
if %found%==0 (
  echo Linus Pizza was not running.
) else (
  echo Linus Pizza stopped.
)
timeout /t 3 >nul
