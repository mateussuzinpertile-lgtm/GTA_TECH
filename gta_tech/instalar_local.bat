@echo off
setlocal
cd /d "%~dp0"

echo ============================================================
echo GTA TECH - Preparacao do ambiente local (Laragon)
echo ============================================================
echo.
echo 1. Inicie Apache e MySQL pelo Laragon.
echo 2. Confirme que a extensao pdo_mysql esta habilitada no PHP.
echo 3. Importe database\database.sql pelo phpMyAdmin.
echo 4. Confira as credenciais em config\local.php.
echo 5. Se o banco nao tiver administrador, execute no Terminal do Laragon:
echo    php scripts\criar_admin_local.php
echo.
start "" "http://localhost/phpmyadmin/"
timeout /t 2 /nobreak >nul
start "" "http://localhost/gta_tech/"
echo.
echo O navegador foi aberto. Se a pasta do projeto tiver outro nome,
echo ajuste o endereco para http://localhost/NOME_DA_PASTA/.
echo.
pause
endlocal
