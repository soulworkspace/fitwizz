@echo off
REM FITWIZZ setup (Windows). Requires PHP 8.2+ and Composer; Node.js is optional.
cd /d "%~dp0"

echo [1/6] Installing the PDF engine (spatie/browsershot + puppeteer) - needs internet once...
call composer install --no-interaction
set PUPPETEER_SKIP_DOWNLOAD=true
call npm install --no-audit --no-fund
if errorlevel 1 echo WARNING: PDF engine not installed. Everything works except PDF export.

if not exist .env copy .env.example .env >nul
if not exist database\database.sqlite type nul > database\database.sqlite

echo [2/6] Optional: remove legacy marketplace code
choice /C YN /M "Run fitwizz-cleanup-legacy.bat now"
if errorlevel 2 goto migrate
call fitwizz-cleanup-legacy.bat

:migrate
echo [3/6] Migrating + seeding (non-destructive, idempotent)...
php artisan migrate --seed --force
if errorlevel 1 goto error

echo [4/6] Linking storage and clearing caches...
php artisan storage:link --force >nul 2>nul
php artisan optimize:clear

echo [5/6] Front-end build (skipped without Node; Tailwind CDN fallback is used)...
where npm >nul 2>nul
if %errorlevel%==0 (
    call npm install
    call npm run build
)

echo [6/6] Starting http://localhost:8000
echo   Member : demo@fitwizz.test  / password123
echo   Coach  : coach@fitwizz.test / password123   (/coach/login)
echo   Admin  : SUPER_ADMIN_EMAIL from .env         (/admin)
php artisan serve
goto :eof

:error
echo Setup failed. See the messages above.
pause
