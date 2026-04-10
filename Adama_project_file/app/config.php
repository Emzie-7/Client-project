<?php
function app_root_path_from_config() {
    return dirname(__DIR__);
}

function load_env_file($path) {
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim((string) $line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim((string) $parts[0]);
        $value = trim((string) $parts[1]);
        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function bootstrap_app_config() {
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }

    $root = app_root_path_from_config();
    load_env_file($root . '/.env');
    load_env_file($root . '/.env.local');
    $bootstrapped = true;
}

bootstrap_app_config();
