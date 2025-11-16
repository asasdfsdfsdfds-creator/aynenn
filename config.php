<?php
/**
 * Central config — reads .env if present and defines DB_* constants.
 * Use `.env` for secrets; do NOT commit real secrets.
 * This version strips inline comments after values (e.g. "DB_HOST=localhost # note").
 */

// Load .env from ./41 or project root
(function () {
    $candidates = [
        __DIR__ . '/.env',          // 41/.env
        dirname(__DIR__) . '/.env', // project_root/.env
    ];

    $stripInlineComments = function (string $val): string {
        $len = strlen($val);
        $inSingle = false; $inDouble = false;
        for ($i = 0; $i < $len; $i++) {
            $ch = $val[$i];
            if ($ch === "'" && !$inDouble) { $inSingle = !$inSingle; continue; }
            if ($ch === '"' && !$inSingle) { $inDouble = !$inDouble; continue; }
            if (!$inSingle && !$inDouble && ($ch === '#' || $ch === ';')) {
                // treat the rest as comment
                return rtrim(substr($val, 0, $i));
            }
        }
        return rtrim($val);
    };

    foreach ($candidates as $envPath) {
        if (@is_readable($envPath)) {
            $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || $line[0] === ';') { continue; }
                    $pos = strpos($line, '=');
                    if ($pos === false) { continue; }
                    $key = trim(substr($line, 0, $pos));
                    $val = ltrim(substr($line, $pos + 1));
                    $val = $stripInlineComments($val);
                    // Strip wrapping quotes
                    if ($val !== '' && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                        $val = substr($val, 1, -1);
                    }
                    if ($key !== '') {
                        if (getenv($key) === false) {
                            @putenv($key . '=' . $val);
                            $_ENV[$key]    = $val;
                            $_SERVER[$key] = $val;
                        }
                    }
                }
            }
            break;
        }
    }
})();

$__env = function (string $k, $default = null) {
    $v = getenv($k);
    return ($v !== false) ? $v : $default;
};

// Core DB constants
if (!defined('DB_HOST'))    define('DB_HOST', $__env('DB_HOST', 'localhost'));
if (!defined('DB_NAME'))    define('DB_NAME', $__env('DB_NAME', ''));
if (!defined('DB_USER'))    define('DB_USER', $__env('DB_USER', ''));
if (!defined('DB_PASS'))    define('DB_PASS', $__env('DB_PASS', 'CHANGEME'));
if (!defined('DB_CHARSET')) define('DB_CHARSET', $__env('DB_CHARSET', 'utf8mb4'));

// Optional
$__port = $__env('DB_PORT', null);
if (!defined('DB_PORT'))   define('DB_PORT', ($__port !== null && ctype_digit((string)$__port)) ? (int)$__port : 3306);
if (!defined('DB_SOCKET')) define('DB_SOCKET', $__env('DB_SOCKET', '')); // leave empty unless you really use a socket

// Site base URL (optional)
$__base = $__env('BASE_URL', null);
if ($__base && !defined('BASE_URL')) {
    define('BASE_URL', rtrim($__base, '/'));
}
