@echo off
echo === Checking Import Logs ===
echo.
powershell -Command "Get-Content storage/logs/laravel.log | Select-String -Pattern 'import|Processing|Creating|validation' -Context 1,1"
echo.
echo === Product Count ===
php artisan tinker --execute="echo 'Total Products: ' . App\Models\Product::count();"
pause
