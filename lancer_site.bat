@echo off
echo ===========================================
echo Lancement du Systeme de Gestion de Parking
echo ===========================================
echo.
echo Le serveur developpement demarre...
start /b php -S localhost:8000
timeout /t 2 /nobreak > nul
echo Site pret ! Ouverture du navigateur...
start http://localhost:8000
echo.
echo [INFO] Garde cette fenetre ouverte pour que le site fonctionne.
echo [INFO] Pour arreter le serveur, ferme simplement cette fenetre.
echo.
pause
