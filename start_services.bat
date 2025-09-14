@echo off
echo Starting XAMPP Services...
echo.

echo Starting MySQL...
start /B "C:\xampp\mysql\bin\mysqld.exe" --console

echo Starting Apache...
start /B "C:\xampp\apache\bin\httpd.exe"

echo.
echo Services are starting...
echo Please wait a few seconds for them to fully start.
echo.
echo You can also use XAMPP Control Panel:
echo 1. Open C:\xampp\xampp-control.exe
echo 2. Click "Start" next to MySQL
echo 3. Click "Start" next to Apache
echo.
echo Press any key to continue...
pause
