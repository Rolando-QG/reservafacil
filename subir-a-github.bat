@echo off
chcp 65001 >nul
cd /d "c:\xampp\htdocs\reservafacil"

echo Agregando cambios...
git add .

set "mensaje=Actualizacion automatica %date% %time%"
echo Guardando commit: %mensaje%
git commit -m "%mensaje%"

echo Subiendo a GitHub...
git pull
git push origin main

echo.
echo Proceso terminado.
pause