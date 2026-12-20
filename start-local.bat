@echo off
rem Local preview with PHP (contact form works). Open http://localhost:8080/  - Ctrl+C to stop.
cd /d "%~dp0"
php -S localhost:8080 -t nexavue-website-seo-updated router.php
