<?php

if (!function_exists('app_log')) {
    function app_log(string $level, string $message, string $context = ''): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $level = strtoupper($level);
        $label = $context !== '' ? " [$context]" : '';
        $line = "[$timestamp] [$level]$label $message" . PHP_EOL;

        $log_file = __DIR__ . '/../logs/app.log';
        $log_dir = dirname($log_file);
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0755, true);
        }

        error_log($line, 3, $log_file);
    }
}

if (!function_exists('log_error')) {
    function log_error(string $message, string $context = ''): void
    {
        app_log('error', $message, $context);
    }
}

if (!function_exists('log_warning')) {
    function log_warning(string $message, string $context = ''): void
    {
        app_log('warning', $message, $context);
    }
}

if (!function_exists('log_info')) {
    function log_info(string $message, string $context = ''): void
    {
        app_log('info', $message, $context);
    }
}
?>