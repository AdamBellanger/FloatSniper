@echo off
schtasks /delete /tn "FloatSniper AutoScan" /f >nul 2>&1
schtasks /create /tn "FloatSniper AutoScan" /tr "wscript.exe //nologo C:\xampp\htdocs\FloatSniper\scripts\auto_scan_silent.vbs" /sc minute /mo 2 /f
echo.
if %errorlevel%==0 (
    echo OK - Tache creee en mode silencieux.
) else (
    echo ERREUR - Verifier les droits admin.
)
pause
