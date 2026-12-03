@echo off
echo Copie des fichiers vers C:\xampp\htdocs\9rib - Lik ...
xcopy "%~dp0*" "C:\xampp\htdocs\9rib - Lik\" /E /Y /H
echo.
echo Copie terminee.
echo Ouvre maintenant : http://localhost/9rib%%20-%%20Lik/index.php
pause
