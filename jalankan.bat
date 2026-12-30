@echo off
setlocal
cd /d "%~dp0"
title HOHO Coffee
set "PHP="

call :cari
if defined PHP goto mulai

echo.
echo PHP 8.3 atau yang lebih baru belum ada di komputer ini.
echo PHP adalah program gratis yang menjalankan website ini.
echo.
where winget >nul 2>nul
if errorlevel 1 goto manual
choice /c YT /m "Pasang PHP 8.4 lewat winget bawaan Windows sekarang"
if errorlevel 2 goto manual
winget install --id PHP.PHP.8.4 --exact
call :cari
if defined PHP goto mulai

:manual
echo.
echo Pasang Laravel Herd dari https://herd.laravel.com, lalu klik dua kali jalankan.bat lagi.
echo Kalau sudah punya Laragon atau XAMPP dengan PHP 8.3, file ini juga mengenalinya.
echo.
pause
exit /b 1

:mulai
"%PHP%" jalankan.php %*
if errorlevel 1 pause
exit /b

rem Mencari PHP di folder yang umum: Laragon, Herd, winget, XAMPP, lalu PATH.
:cari
call :folder "%~dp0..\..\bin\php" "php-8*"
call :folder "C:\laragon\bin\php" "php-8*"
call :folder "D:\laragon\bin\php" "php-8*"
call :folder "%USERPROFILE%\.config\herd\bin" "php8*"
call :folder "%LOCALAPPDATA%\Microsoft\WinGet\Packages" "PHP.PHP*"
for %%p in ("C:\xampp\php\php.exe" "D:\xampp\php\php.exe" "C:\php\php.exe") do call :periksa "%%~p"
for /f "delims=" %%p in ('where php.exe 2^>nul') do call :periksa "%%~p"
exit /b

rem Versi terbaru dicoba lebih dulu.
:folder
for /f "delims=" %%d in ('dir /b /ad /o-n "%~1\%~2" 2^>nul') do call :periksa "%~1\%%d\php.exe"
exit /b

:periksa
if defined PHP exit /b
if not exist "%~1" exit /b
"%~1" -r "exit(PHP_VERSION_ID >= 80300 ? 0 : 1);" >nul 2>nul
if "%errorlevel%"=="0" set "PHP=%~1"
exit /b
