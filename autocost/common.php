<?php
// AutoCost Plugin 1.0.1 – shared helpers (read-only database access).
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/version.php';   // AUTOCOST_CODE_VERSION – replaced with every update, unlike config.php
function db(): PDO {
    static $d = null;
    if ($d) return $d;
    if (!is_file(AUTOCOST_DB)) throw new RuntimeException('Database not found: check AUTOCOST_DB in config.php');
    $d = new PDO('sqlite:' . AUTOCOST_DB, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC] + ac_sqlite_readonly());
    $d->exec('PRAGMA query_only=ON');
    return $d;
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// Catalogue version: changes whenever the database file is replaced, so lists cached by browsers from an older
// database (whose vehicle ids differ) are never mixed with the new one.
function db_version(): string { clearstatcache(); return substr(hash('sha256', is_file(AUTOCOST_DB) ? filemtime(AUTOCOST_DB) . '-' . filesize(AUTOCOST_DB) : '0'), 0, 16); }
// The petrol price is set only as petrol_price (config.php) / data-petrol-price; inside the calculator it is called fuel_price.
// Only the known settings, as numbers within sensible limits, ever leave the server.
const AUTOCOST_SETTING_LIMITS = [
    'km' => [1000, 100000], 'years' => [1, 20], 'petrol_price' => [0, 10], 'diesel_price' => [0, 10], 'lpg_price' => [0, 10],
    'cng_price' => [0, 10], 'e85_price' => [0, 10], 'day_tariff' => [0, 5], 'night_tariff' => [0, 5], 'public_price' => [0, 5],
    'home_share' => [0, 100], 'night_share' => [0, 100], 'loss' => [0, 50], 'service_ice' => [0, 100000], 'service_ev' => [0, 100000],
    'phev_share' => [0, 100], 'city_share' => [0, 100], 'depreciation' => [0, 90],
];
function plugin_settings(): array {
    $out = [];
    foreach (AUTOCOST_SETTING_LIMITS as $k => [$lo, $hi]) {
        $v = AUTOCOST_DEFAULTS[$k] ?? null;
        if (is_int($v) || is_float($v) || (is_string($v) && is_numeric($v))) {
            $v = (float)$v;
            if (is_finite($v) && $v >= $lo && $v <= $hi) $out[$k] = $v == (int)$v ? (int)$v : $v;
        }
    }
    if (isset($out['petrol_price'])) $out['fuel_price'] = $out['petrol_price'];   // inside the calculator: fuel_price
    unset($out['petrol_price']);
    return $out;
}
