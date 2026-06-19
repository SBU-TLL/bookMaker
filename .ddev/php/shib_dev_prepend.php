<?php
/**
 * Hardened local-dev Shibboleth / LTI authentication simulation for bookMaker.
 *
 * WHY THIS EXISTS
 *   Production runs Apache + mod_shib (Shibboleth SSO), which populates
 *   $_SERVER['mail'|'cn'|'sn'|'nickname'|'givenName'|'eppn'].  DDEV has no
 *   mod_shib, so those attributes are absent and the app's auth checks (and the
 *   /shib/ redirect in sourceFiles/index.php) break.  This script seeds the same
 *   attributes with dummy data so the app behaves as if a user is authenticated.
 *
 * SECURITY MODEL (see memory: shibboleth-dev-bypass-hardened-pattern)
 *   1. FENCED OFF: this file lives under .ddev/ and is wired in via
 *      .ddev/php/dev.ini's auto_prepend_file. Neither path is part of the
 *      deployable application tree, so it cannot run on the Azure servers even
 *      if the repo is deployed verbatim.
 *   2. FAIL CLOSED: it is additionally gated on an explicit, server-set APP_ENV
 *      flag that defaults to "production". Unless APP_ENV is exactly
 *      local/development this script is an immediate no-op.
 *   3. NON-DESTRUCTIVE: it only fills attributes that are ABSENT, so a real
 *      Shibboleth/LTI session (or an already-populated $_SERVER) is never
 *      overwritten.
 *   4. NO REAL CREDENTIALS: dummy values only; overridable via env / .env, both
 *      of which are gitignored.
 */

// --- Gate #1: explicit environment flag, default to production -------------
$appEnv = getenv('APP_ENV');
if ($appEnv === false || $appEnv === '') {
    $appEnv = $_SERVER['APP_ENV'] ?? 'production';
}
if (!in_array(strtolower($appEnv), ['local', 'development', 'dev'], true)) {
    return; // production / unknown -> do nothing, real SSO is in charge
}

// --- Resolve mock identity --------------------------------------------------
// Safe defaults -> overridden by a gitignored project-root .env -> overridden
// by MOCK_* env vars (DDEV web_environment wins, easiest to switch users).
$mock = [
    'mail'      => 'test.student@stonybrook.edu',
    'eppn'      => 'test.student@stonybrook.edu',
    'cn'        => 'test.student',
    'sn'        => 'Student',
    'givenName' => 'Test',
    'nickname'  => 'Test',
];

// Optional override file (honors the established .env workaround convention).
$envFile = '/var/www/html/.env';
if (is_readable($envFile)) {
    $keyMap = [
        'mail' => 'mail', 'email' => 'mail', 'eppn' => 'eppn', 'cn' => 'cn',
        'sn' => 'sn', 'givenname' => 'givenName', 'nickname' => 'nickname',
    ];
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $lk = strtolower(trim($k));
        if (isset($keyMap[$lk])) {
            $mock[$keyMap[$lk]] = trim($v);
        }
    }
}

// Env vars take precedence (MOCK_MAIL, MOCK_CN, ...).
foreach (array_keys($mock) as $attr) {
    $ev = getenv('MOCK_' . strtoupper($attr));
    if ($ev !== false && $ev !== '') {
        $mock[$attr] = $ev;
    }
}

// --- Seed attributes, but never clobber a real session ----------------------
foreach ($mock as $key => $value) {
    if (empty($_SERVER[$key])) {
        $_SERVER[$key] = $value;
    }
}
