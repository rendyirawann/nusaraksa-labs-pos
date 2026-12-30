@echo off
setlocal EnableExtensions
title Nusaraksa Labs POS - Launcher

rem ── Nusaraksa Labs POS — semua service dalam SATU jendela Windows Terminal ──
rem   Tab Web    : http://127.0.0.1:8881         (situs, admin, API, Swagger)
rem   Tab Queue  : queue:work (email, job latar)
rem   Tab Log    : log Laravel harian secara real-time
rem   Tab Mobile : http://127.0.0.1:5174         (aplikasi Flutter versi web)
rem   Tab Shell  : cmd kosong di folder proyek
rem
rem Pemakaian:
rem   start-dev.bat            jalankan; migrate otomatis, seed hanya bila database kosong
rem   start-dev.bat --fresh    HAPUS semua tabel, migrate ulang + seed (data demo baru)
rem   start-dev.bat --no-mobile   tanpa tab Flutter

rem Folder proyek TANPA backslash di akhir (backslash di akhir meng-escape kutip penutup).
set "PROJ=%~dp0"
set "PROJ=%PROJ:~0,-1%"
set "MOBILE_DIR=%PROJ%\nusaraksa-labs-pos-flutter"

set "WEB_HOST=127.0.0.1"
set "WEB_PORT=8881"
set "MOBILE_PORT=5174"
set "DB_PORT=5432"

set "FRESH=0"
set "MOBILE=1"
for %%A in (%*) do (
    if /I "%%~A"=="--fresh" set "FRESH=1"
    if /I "%%~A"=="--no-mobile" set "MOBILE=0"
)

echo.
echo  ==========================================================
echo   Nusaraksa Labs POS - lingkungan pengembangan
echo  ==========================================================
echo.

rem ── Prasyarat ──
set "GAGAL=0"

where php >nul 2>nul
if errorlevel 1 (
    echo  [X] php tidak ada di PATH. Butuh PHP 8.2+.
    set "GAGAL=1"
) else (
    echo  [OK] PHP           : terpasang
)

where composer >nul 2>nul
if errorlevel 1 (
    echo  [X] composer tidak ada di PATH.
    set "GAGAL=1"
) else (
    echo  [OK] Composer      : terpasang
)

where npm >nul 2>nul
if errorlevel 1 (
    echo  [X] npm tidak ada di PATH. Butuh Node 20+.
    set "GAGAL=1"
) else (
    echo  [OK] Node/npm      : terpasang
)

rem .env belum ada: salin dari contoh dan buat APP_KEY.
if not exist "%PROJ%\.env" (
    echo  [*] .env belum ada, menyalin dari .env.example
    copy /Y "%PROJ%\.env.example" "%PROJ%\.env" >nul
    set "NEW_ENV=1"
)

rem Port database dibaca dari .env (DB_PORT=...).
for /f "tokens=2 delims==" %%P in ('findstr /B /C:"DB_PORT=" "%PROJ%\.env"') do set "DB_PORT=%%P"

netstat -ano | findstr /R /C:":%DB_PORT% .*LISTENING" >nul 2>nul
if errorlevel 1 (
    echo  [X] PostgreSQL TIDAK mendengarkan di port %DB_PORT%.
    echo      Nyalakan servicenya, lalu jalankan ulang berkas ini.
    set "GAGAL=1"
) else (
    echo  [OK] PostgreSQL    : aktif di port %DB_PORT%
)

set "FLUTTER="
if "%MOBILE%"=="1" (
    for /f "delims=" %%F in ('where flutter 2^>nul') do if not defined FLUTTER set "FLUTTER=%%~dpFflutter.bat"
)
if "%MOBILE%"=="1" if not defined FLUTTER (
    echo  [!] Flutter tidak ada di PATH - tab Mobile dilewati.
    set "MOBILE=0"
)
if "%MOBILE%"=="1" if not exist "%FLUTTER%" (
    echo  [!] SDK Flutter tidak terjangkau: %FLUTTER% - tab Mobile dilewati.
    set "MOBILE=0"
)
if "%MOBILE%"=="1" echo  [OK] Flutter       : %FLUTTER%

if "%GAGAL%"=="1" (
    echo.
    echo  Ada prasyarat yang belum terpenuhi. Perbaiki dulu yang bertanda [X].
    echo.
    pause
    exit /b 1
)

pushd "%PROJ%"

rem ── Dependensi ──
if not exist "vendor\autoload.php" (
    echo.
    echo  [*] composer install...
    call composer install --no-interaction
)

if defined NEW_ENV (
    call php artisan key:generate --force
    echo  [!] .env baru dibuat. Isi DB_PASSWORD di .env bila perlu, lalu jalankan ulang.
)

if not exist "public\build\manifest.json" (
    echo.
    echo  [*] Membangun aset situs publik: npm install lalu npm run build
    call npm install --no-audit --no-fund
    call npm run build
)

if not exist "public\storage" (
    echo  [*] Membuat tautan public\storage
    call php artisan storage:link >nul 2>nul
    if not exist "public\storage" mklink /J "public\storage" "storage\app\public" >nul
)

rem ── Database: migrate + seed ──
echo.
if "%FRESH%"=="1" (
    echo  [*] migrate:fresh --seed  ^(semua data lama DIHAPUS^)
    call php artisan migrate:fresh --seed --force
    if errorlevel 1 goto :dbgagal
) else (
    echo  [*] migrate
    call php artisan migrate --force
    if errorlevel 1 goto :dbgagal
    rem Seed (akun peran, paket, data demo) hanya bila tabel users masih kosong.
    call php artisan db:seed-if-empty
    if errorlevel 1 goto :dbgagal
)

call php artisan optimize:clear >nul

popd

rem Get-Content -Wait gagal bila berkasnya belum ada.
if not exist "%PROJ%\storage\logs" mkdir "%PROJ%\storage\logs" >nul 2>nul
set "LOG=%PROJ%\storage\logs\laravel.log"
if not exist "%LOG%" type nul > "%LOG%"

netstat -ano | findstr /R /C:":%WEB_PORT% .*LISTENING" >nul 2>nul
if not errorlevel 1 (
    echo.
    echo  [!] Port %WEB_PORT% sudah dipakai - tab Web mungkin gagal start.
)

echo.
echo   Situs    : http://%WEB_HOST%:%WEB_PORT%/
echo   Admin    : http://%WEB_HOST%:%WEB_PORT%/admin/login
echo   Swagger  : http://%WEB_HOST%:%WEB_PORT%/api/documentation
if "%MOBILE%"=="1" echo   Mobile   : http://127.0.0.1:%MOBILE_PORT%   (tunggu "is being served at")
echo.
echo   Akun (kata sandi semua: admin123)
echo     superadmin@gmail.com   owner@gmail.com   admin@gmail.com
echo     kasir@gmail.com        kitchen@gmail.com
echo.

rem Log harian: ambil berkas laravel-*.log terbaru. Tanpa ";" karena wt memakai ";" sebagai pemisah tab.
set "TAIL=Get-ChildItem -LiteralPath '%PROJ%\storage\logs' -Filter 'laravel*.log' | Sort-Object LastWriteTime | Select-Object -Last 1 | Get-Content -Wait -Tail 30"

where wt >nul 2>nul
if errorlevel 1 goto :fallback

if "%MOBILE%"=="1" (
    wt -w new new-tab --title Web -d "%PROJ%" cmd /k php artisan serve --host=%WEB_HOST% --port=%WEB_PORT% ; new-tab --title Queue -d "%PROJ%" cmd /k php artisan queue:work --tries=3 ; new-tab --title Log -d "%PROJ%" powershell -NoProfile -NoExit -Command "%TAIL%" ; new-tab --title Mobile -d "%MOBILE_DIR%" cmd /k "%FLUTTER%" run -d web-server --web-hostname 127.0.0.1 --web-port %MOBILE_PORT% --dart-define=API_BASE_URL=http://%WEB_HOST%:%WEB_PORT%/api/v1 ; new-tab --title Shell -d "%PROJ%" cmd
) else (
    wt -w new new-tab --title Web -d "%PROJ%" cmd /k php artisan serve --host=%WEB_HOST% --port=%WEB_PORT% ; new-tab --title Queue -d "%PROJ%" cmd /k php artisan queue:work --tries=3 ; new-tab --title Log -d "%PROJ%" powershell -NoProfile -NoExit -Command "%TAIL%" ; new-tab --title Shell -d "%PROJ%" cmd
)
goto :done

:fallback
rem Windows Terminal tidak ada: buka jendela terpisah.
start "POS - Web %WEB_PORT%" cmd /k "cd /d "%PROJ%" && php artisan serve --host=%WEB_HOST% --port=%WEB_PORT%"
start "POS - Queue" cmd /k "cd /d "%PROJ%" && php artisan queue:work --tries=3"
start "POS - Log" powershell -NoProfile -NoExit -Command "%TAIL%"
if "%MOBILE%"=="1" start "POS - Mobile %MOBILE_PORT%" cmd /k "cd /d "%MOBILE_DIR%" && "%FLUTTER%" run -d web-server --web-hostname 127.0.0.1 --web-port %MOBILE_PORT% --dart-define=API_BASE_URL=http://%WEB_HOST%:%WEB_PORT%/api/v1"
goto :done

:dbgagal
popd
echo.
echo  [X] Migrasi/seed gagal. Periksa koneksi DB di .env dan pastikan database
echo      sudah dibuat, misalnya:  createdb -U postgres -p %DB_PORT% nusaraksa_labs_pos
echo.
pause
exit /b 1

:done
echo  Selesai. Jendela ini boleh ditutup.
timeout /t 5 >nul
exit /b 0
