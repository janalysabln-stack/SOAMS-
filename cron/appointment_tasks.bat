@echo off
REM ====================================================================
REM SOAMS Windows Task Scheduler Runner
REM Executes the PHP cron job for appointment reminders and daily backup
REM ====================================================================

SET PHP_PATH=C:\xampp\php\php.exe
SET SCRIPT_PATH=C:\xampp\htdocs\SOAMS_XAMPP_NEW\cron\appointment_tasks.php

IF EXIST "%PHP_PATH%" (
    "%PHP_PATH%" -f "%SCRIPT_PATH%"
) ELSE (
    echo PHP not found at %PHP_PATH%. Trying system path php...
    php -f "%SCRIPT_PATH%"
)
