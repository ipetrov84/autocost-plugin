<?php
// AutoCost Plugin API – cascading catalogue: brand -> model -> year -> variant -> vehicle (read-only)
// A public, read-only catalogue: no secrets, no visitor data. Protection is by request checks and a rate limit (guard.php).
require __DIR__ . '/common.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
// The catalogue is for the pages of this website only. Browsers say where a request comes from (Sec-Fetch-Site) and
// whether it is a page being opened (Sec-Fetch-Mode: navigate): requests from other websites and api.php opened
// directly in the address bar are refused. Sites listed in AUTOCOST_ALLOW_ORIGINS (config.php) may use it too.
header('Vary: Origin, Sec-Fetch-Site, Sec-Fetch-Mode');
function deny(int $code, string $msg) { http_response_code($code); header('Cache-Control: no-store'); echo json_encode(['error' => $msg]); exit; }
$origin = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
$allowed = $origin !== '' && defined('AUTOCOST_ALLOW_ORIGINS') && is_array(AUTOCOST_ALLOW_ORIGINS) && in_array($origin, AUTOCOST_ALLOW_ORIGINS, true);
// An Origin that is neither this site nor an allowed one is refused, also when the browser sends no Sec-Fetch headers.
$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
// Same origin = same scheme, host and port. The scheme of this request is compared when the server tells it.
$scheme = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' ? 'https'
        : (in_array(strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? '')), ['http', 'https'], true) ? strtolower((string)$_SERVER['REQUEST_SCHEME']) : '');
$oScheme = strtolower((string)(parse_url($origin, PHP_URL_SCHEME) ?? ''));
$sameOrigin = $origin !== '' && ($scheme === '' || $oScheme === $scheme)
    && strtolower((string)(parse_url($origin, PHP_URL_HOST) ?? '') . (($pt = parse_url($origin, PHP_URL_PORT)) ? ':' . $pt : '')) === $host;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($allowed) {
    header('Access-Control-Allow-Origin: ' . $origin);
    if ($method === 'OPTIONS') { header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS'); header('Access-Control-Max-Age: 600'); http_response_code(204); exit; }
} elseif (($origin !== '' && !$sameOrigin)
       || in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '', ['cross-site', 'same-site'], true)
       || ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate') {
    deny(403, 'Forbidden');
}
if ($method !== 'GET' && $method !== 'HEAD') { header('Allow: GET, HEAD'); deny(405, 'Method not allowed'); }
ac_rate_limit();
function bad() { throw new InvalidArgumentException(); }
// Parameters are plain strings: anything else (arrays, very long values) is refused before the database is opened.
function strParam(string $k, ?string $def = null): ?string { $v = $_GET[$k] ?? $def; if ($v === null) return null; if (!is_string($v) || strlen($v) > 40) bad(); return $v; }
function intParam(string $k): ?int {
    $v = strParam($k);
    if ($v === null || $v === '') return null;
    if (strlen($v) > 9 || !ctype_digit($v) || (int)$v < 1) bad();
    return (int)$v;
}
try {
    $level = strParam('level', 'brand');
    if (!in_array($level, ['boot', 'sources', 'brand', 'model', 'year', 'variant', 'vehicle'], true)) bad();
    $ver = strParam('v');
    foreach (array_keys($_GET) as $k) if (!in_array($k, ['level', 'v', 'side', 'market', 'brand', 'model', 'year', 'id', '_'], true)) bad();
    // every parameter is checked before the database is opened
    $side = strParam('side', 'ice');
    if (!in_array($side, ['ice', 'ev'], true)) bad();
    $market = strParam('market', $side === 'ev' ? 'ALL' : 'EU');
    if (!in_array($market, ['EU', 'NA', 'ASIA', 'OTHER', 'MULTI', 'ALL'], true)) bad();
    $brand = intParam('brand'); $model = intParam('model'); $year = intParam('year'); $id = intParam('id');
    if ($year !== null && ($year < 1900 || $year > 2100)) bad();
    $d = db();
    if ($ver !== null && $ver !== db_version()) {
        // The page was loaded with an older catalogue: refuse, so ids from different databases are never mixed.
        http_response_code(409); header('Cache-Control: no-store'); echo '{"error":"Catalog updated","version":"' . db_version() . '"}'; exit;
    }
    if ($level === 'boot') {
        header('Cache-Control: no-cache');
        echo json_encode(['version' => db_version(), 'settings' => plugin_settings(), 'plugin' => AUTOCOST_CODE_VERSION], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($level === 'sources') {
        header('Cache-Control: public, max-age=86400');
        // Vehicles per source: newer databases carry vehicle_count (counted when the database is built); for older ones
        // the count is made once per catalogue version and kept in the private folder, never on every request.
        $hasCount = in_array('vehicle_count', array_column($d->query('PRAGMA table_info(sources)')->fetchAll(), 'name'), true);
        $src = $d->query('SELECT source_code, source_name, license, license_url, attribution_text, official_url' . ($hasCount ? ', vehicle_count vehicles' : '') . ' FROM sources ORDER BY source_id')->fetchAll();
        if (!$hasCount) {
            $dir = ac_private_dir(); $cf = $dir ? $dir . '/source-counts-' . db_version() . '.json' : null;
            $counts = $cf && is_file($cf) && !is_link($cf) ? json_decode((string)file_get_contents($cf), true) : null;
            $lk = $cf ? @fopen($dir . '/source-counts.lock', 'c') : false;
            if (!is_array($counts) && $lk) { flock($lk, LOCK_EX); $counts = is_file($cf) ? json_decode((string)file_get_contents($cf), true) : null; }   // another request may have just counted
            if (!is_array($counts)) {
                $counts = [];
                $cnt = $d->prepare("SELECT COUNT(*) FROM vehicles WHERE (',' || source_codes || ',') LIKE ?");
                foreach ($src as $r) { $cnt->execute(['%,' . $r['source_code'] . ',%']); $counts[$r['source_code']] = (int)$cnt->fetchColumn(); }
                if ($cf) { foreach (glob($dir . '/source-counts-*.json') ?: [] as $old) @unlink($old); ac_write_atomic($cf, json_encode($counts)); }
            }
            if ($lk) { flock($lk, LOCK_UN); fclose($lk); }
            foreach ($src as &$r) $r['vehicles'] = (int)($counts[$r['source_code']] ?? 0);
            unset($r);
        }
        foreach ($src as &$r) {
            $r['license_url'] = ac_safe_url($r['license_url']); $r['official_url'] = ac_safe_url($r['official_url']);
            $r['vehicles'] = (int)($r['vehicles'] ?? 0);
        }
        unset($r);
        echo json_encode($src, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $w = ['v.comparison_column = ?']; $a = [$side === 'ev' ? 'BEV' : 'ICE'];
    // A vehicle merged from several markets (market MULTI) is shown in every market whose official source contributed to it.
    $mkSrc = ['EU' => ['RDW', 'EEA_CO2', 'ADEME', 'VCA_UK'], 'NA' => ['EPA_FE', 'EPA_TCL', 'NRCAN']];
    if ($market !== 'ALL') {
        $cond = 'v.market = ?'; $a[] = $market;
        if (isset($mkSrc[$market])) {
            $like = [];
            foreach ($mkSrc[$market] as $sc) { $like[] = "(',' || v.source_codes || ',') LIKE ?"; $a[] = '%,' . $sc . ',%'; }
            $cond = '(' . $cond . " OR (v.market = 'MULTI' AND (" . implode(' OR ', $like) . ')))';
        }
        $w[] = $cond;
    }
    if ($brand !== null) { $w[] = 'v.brand_id = ?'; $a[] = $brand; }
    if ($model !== null) { $w[] = 'v.model_id = ?'; $a[] = $model; }
    if ($year !== null) { $w[] = 'EXISTS (SELECT 1 FROM vehicle_years vy WHERE vy.vehicle_id = v.vehicle_id AND vy.year = ?)'; $a[] = $year; }
    if (!empty($GLOBALS['AUTOCOST_ED'])) $w[] = "NOT EXISTS (SELECT 1 FROM ed.cur hx WHERE hx.vehicle_uid = v.vehicle_uid AND hx.field = '_hidden' AND hx.value = '1')";
    $where = ' WHERE ' . implode(' AND ', $w);
    $labelSql = !empty($GLOBALS['AUTOCOST_ED']) ? "COALESCE((SELECT lx.value FROM ed.cur lx WHERE lx.vehicle_uid = v.vehicle_uid AND lx.field = 'web_label'), v.web_label)" : 'v.web_label';
    switch ($level) {
        case 'brand':
            $sql = 'SELECT b.brand_id value, b.brand_name label FROM brands b WHERE b.brand_id IN (SELECT v.brand_id FROM vehicles v' . $where . ') ORDER BY label COLLATE NOCASE'; break;
        case 'model':
            if ($brand === null) bad();
            $sql = 'SELECT m.model_id value, m.model_name label FROM models m WHERE m.model_id IN (SELECT v.model_id FROM vehicles v' . $where . ') ORDER BY label COLLATE NOCASE'; break;
        case 'year':
            if ($model === null) bad();
            $sql = 'SELECT DISTINCT vy.year value, vy.year label FROM vehicle_years vy JOIN vehicles v ON v.vehicle_id = vy.vehicle_id' . $where . ' ORDER BY vy.year DESC'; break;
        case 'variant':
            if ($model === null || $year === null) bad();
            $sql = 'SELECT v.vehicle_id value, ' . $labelSql . ' label FROM vehicles v' . $where . ' ORDER BY v.power_kw, label COLLATE NOCASE'; break;
        case 'vehicle':
            if ($id === null) bad();
            $q = $d->prepare('SELECT v.vehicle_id, v.vehicle_uid, v.brand_id, v.model_id, v.generation_id, v.engine_id, v.transmission_id, v.drivetrain_id, v.battery_id, v.display_name, v.web_label, v.body_type, v.market, v.powertrain_type, v.powertrain_basis, v.comparison_column, v.fuel_primary, v.fuel_secondary, v.power_kw, v.power_ps, v.power_basis, v.power_orig_value, v.power_orig_unit, v.system_power_kw, v.emission_standard, v.year_from, v.year_to, v.year_basis, v.source_codes,
                    b.brand_name brand, m.model_name model, g.generation_code, e.engine_code, e.engine_commercial_name,
                    e.displacement_cc, e.cylinders, t.category gearbox, t.gears, t.trade_name gearbox_trade_name, t.category_basis gearbox_basis,
                    dr.drive, dr.awd_system_type, dr.trade_name drive_trade_name, bt.gross_kwh battery_gross_kwh, bt.net_kwh battery_net_kwh,
                    sp.ac_charge_max_kw, sp.dc_charge_max_kw, sp.mass_running_order_min_kg, sp.curb_weight_kg, sp.accel_0_100_s, sp.top_speed_kmh,
                    c.calc_mode, c.fuel_code calc_fuel_code, c.fuel_l100km calc_fuel_l100km, c.kwh100km calc_kwh100km,
                    c.fuel_standard calc_fuel_standard, c.elec_standard calc_elec_standard, c.losses_included calc_losses_included,
                    c.nedc_only calc_nedc_only, c.fuel_city_l100km calc_fuel_city_l100km, c.fuel_extra_l100km calc_fuel_extra_l100km, c.fuel_split_basis calc_fuel_split_basis, c.kwh_city calc_kwh_city, c.kwh_extra calc_kwh_extra, c.elec_split_basis calc_elec_split_basis, c.fuel_consumption_id calc_fuel_consumption_id, c.elec_consumption_id calc_elec_consumption_id
                FROM vehicles v JOIN brands b ON b.brand_id = v.brand_id JOIN models m ON m.model_id = v.model_id
                LEFT JOIN generations g ON g.generation_id = v.generation_id LEFT JOIN engines e ON e.engine_id = v.engine_id
                LEFT JOIN transmissions t ON t.transmission_id = v.transmission_id LEFT JOIN drivetrains dr ON dr.drivetrain_id = v.drivetrain_id
                LEFT JOIN batteries bt ON bt.battery_id = v.battery_id LEFT JOIN specifications sp ON sp.vehicle_id = v.vehicle_id
                JOIN calc_defaults c ON c.vehicle_id = v.vehicle_id' . $where . ' AND v.vehicle_id = ?');
            $q->execute(array_merge($a, [$id]));
            $row = $q->fetch();
            if (!$row) { http_response_code(404); echo '{"error":"Not found"}'; exit; }
            $m = $d->prepare("SELECT c.consumption_id, c.vehicle_id, c.source_id, c.standard, c.phev_mode, c.fuel_code, c.fuel_urban_l100km, c.fuel_extra_urban_l100km, c.fuel_combined_l100km, c.fuel_highway_l100km, c.wltp_low_l100km, c.wltp_medium_l100km, c.wltp_high_l100km, c.wltp_extra_high_l100km, c.fuel_combined_calc_from_co2_l100km, c.co2_g_km, c.elec_combined_kwh100km, c.elec_urban_kwh100km, c.elec_highway_kwh100km, c.includes_charging_losses, c.electric_range_km, c.reference_year, c.reliability,
                s.source_code, s.source_name, s.license FROM consumption c JOIN sources s ON s.source_id = c.source_id
                WHERE c.vehicle_id = ? ORDER BY CASE WHEN c.consumption_id IN (?, ?) THEN 0 ELSE 1 END,
                CASE c.standard WHEN 'WLTP' THEN 0 WHEN 'EPA' THEN 1 WHEN 'NRCAN_5CYCLE' THEN 2 WHEN 'NEDC' THEN 3 ELSE 4 END, c.consumption_id");
            $m->execute([$id, $row['calc_fuel_consumption_id'] ?? 0, $row['calc_elec_consumption_id'] ?? 0]);
            $row['measurements'] = $m->fetchAll();
            echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
            exit;
        default: bad();
    }
    $q = $d->prepare($sql); $q->execute($a);
    header('Cache-Control: public, max-age=3600');
    if ($method === 'HEAD') exit;
    echo json_encode($q->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $e) {
    http_response_code(400); echo '{"error":"Invalid request"}';
} catch (Throwable $e) {
    error_log('AutoCost API: ' . $e->getMessage()); http_response_code(500); echo '{"error":"Catalog unavailable"}';
}
