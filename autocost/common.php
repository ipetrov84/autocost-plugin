<?php
// AutoCost Plugin 1.0.0 – shared helpers (read-only database access).
require_once __DIR__ . '/config.php';
function db(): PDO {
    static $d = null;
    if ($d) return $d;
    if (!is_file(AUTOCOST_DB)) throw new RuntimeException('Database not found: check AUTOCOST_DB in config.php');
    $d = new PDO('sqlite:' . AUTOCOST_DB, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $d->exec('PRAGMA query_only=ON');
    return $d;
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// Catalogue version: changes whenever the database file is replaced, so lists cached by browsers from an older
// database (whose vehicle ids differ) are never mixed with the new one.
function db_version(): string { clearstatcache(); return is_file(AUTOCOST_DB) ? filemtime(AUTOCOST_DB) . '-' . filesize(AUTOCOST_DB) : '0'; }
// The petrol price is set only as petrol_price (config.php) / data-petrol-price; inside the calculator it is called fuel_price.
function plugin_settings(): array { $d = AUTOCOST_DEFAULTS; unset($d['fuel_price']); if (isset($d['petrol_price'])) $d['fuel_price'] = $d['petrol_price']; return $d; }
