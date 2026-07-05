@echo off
setlocal
cd /d "%~dp0"

set "PHP_EXE=A:\Apps\xampp\php\php.exe"
if not exist "%PHP_EXE%" set "PHP_EXE=php"

echo Starting AstitvaHub from:
echo %CD%
echo.
echo Open this URL in your browser:
echo http://127.0.0.1:8070/
echo.
"%PHP_EXE%" -S 127.0.0.1:8070 -t public public/index.php
