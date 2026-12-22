<?php
// AutoCost Plugin 1.0.1 – version check: shows the installed version of the plug-in and of its database and the
// newest ones published on GitHub. Read-only: it changes nothing on the site and installs nothing.
// GitHub is asked at most once every 6 hours by one request at a time (others use the saved answer); after a failed
// attempt it waits 5 minutes. The answer is kept in this installation's private folder (data/runtime/). Only the
// version file of the official repository is read, it is checked field by field, and links are built here, not taken from it.
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/version.php';

const AUTOCOST_GITHUB_REPO  = 'ipetrov84/autocost-plugin';      // where new versions are published
const AUTOCOST_CACHE_SECONDS = 6 * 3600;       // how long a successful answer is used
const AUTOCOST_RETRY_SECONDS = 300;            // pause after a failed attempt
const AUTOCOST_MANIFEST_MAX  = 65536;          // bytes

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$bg = stripos((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 'bg') === 0;
if (isset($_GET['lang']) && is_string($_GET['lang'])) $bg = $_GET['lang'] === 'bg';
$T = fn(string $b, string $e): string => $bg ? $b : $e;
$h = fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

// ---- installed versions
$dbVersion = null; $dbOk = is_file(AUTOCOST_DB);
if ($dbOk) {
    try {
        $d = new PDO('sqlite:' . AUTOCOST_DB, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION] + ac_sqlite_readonly());
        $d->exec('PRAGMA query_only=ON');
        $v = $d->query("SELECT value FROM autocost_meta WHERE key = 'database_version'")->fetchColumn();
        $dbVersion = is_string($v) && preg_match('~^\d{4}\.\d{2}\.\d{2}(\.\d+)?$~', $v) ? $v : null;
    } catch (Throwable $e) { $dbVersion = null; }   // a database older than the version check has no autocost_meta
}

// ---- newest versions on GitHub (version.json of the main branch)
function ac_fetch(string $url): ?string {
    $ua = 'AutoCost-Plugin/' . AUTOCOST_CODE_VERSION;
    if (function_exists('curl_init')) {
        $buf = '';
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => $ua,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$buf) {   // stop reading past the size limit
                $buf .= $chunk; return strlen($buf) > AUTOCOST_MANIFEST_MAX ? 0 : strlen($chunk); }]);
        $ok = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
        return ($ok !== false && $code === 200 && strlen($buf) <= AUTOCOST_MANIFEST_MAX) ? $buf : null;
    }
    if (!ini_get('allow_url_fopen')) return null;
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'user_agent' => $ua, 'ignore_errors' => true, 'follow_location' => 0],
                                  'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $body = @file_get_contents($url, false, $ctx, 0, AUTOCOST_MANIFEST_MAX + 1);
    $ok = isset($http_response_header[0]) && preg_match('~\s200\s~', $http_response_header[0]);
    return ($body !== false && $ok && strlen($body) <= AUTOCOST_MANIFEST_MAX) ? $body : null;
}

// Only the expected fields, each in its expected form; anything else makes the whole answer invalid.
function ac_manifest($raw): ?array {
    $j = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($j) || ($j !== [] && array_keys($j) === range(0, count($j) - 1))) return null;
    $p = $j['plugin'] ?? null; $db = $j['database'] ?? null; $rel = $j['released'] ?? null;
    if (!is_string($p) || !preg_match('~^\d{1,3}\.\d{1,3}\.\d{1,3}$~', $p)) return null;
    if (!is_string($db) || !preg_match('~^\d{4}\.\d{2}\.\d{2}(\.\d{1,3})?$~', $db)) return null;
    if (!is_string($rel) || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $rel)) return null;
    $notes = [];
    foreach (['bg', 'en'] as $l) {
        $n = $j['notes'][$l] ?? '';
        $notes[$l] = is_string($n) ? (function_exists('mb_substr') ? mb_substr($n, 0, 4000) : substr($n, 0, 4000)) : '';
    }
    $sha = [];
    foreach (['plugin', 'testsite', 'database'] as $k) {
        $x = $j['sha256'][$k] ?? null;
        if (is_string($x) && preg_match('~^[a-f0-9]{64}$~', $x)) $sha[$k] = $x;
    }
    return ['plugin' => $p, 'database' => $db, 'released' => $rel, 'notes' => $notes, 'sha256' => $sha];
}

$repo = AUTOCOST_GITHUB_REPO;
$repoOk = $repo !== 'OWNER/REPO' && (bool)preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repo);
$remote = null; $remoteErr = ''; $checked = null;
if ($repoOk) {
    $dir = ac_private_dir();
    $cacheFile = $dir ? $dir . '/version-check.json' : null;
    $read = function () use ($cacheFile): ?array {
        if (!$cacheFile || !is_file($cacheFile) || is_link($cacheFile)) return null;
        $c = json_decode((string)@file_get_contents($cacheFile, false, null, 0, AUTOCOST_MANIFEST_MAX * 2), true);
        return is_array($c) ? $c : null;
    };
    $cache = $read();
    $now = time();
    $okAt = (int)($cache['ok_at'] ?? 0); $tryAt = (int)($cache['try_at'] ?? 0);
    $due = $now - $okAt > AUTOCOST_CACHE_SECONDS || (isset($_GET['refresh']) && $now - $okAt > 60);
    if ($due && $now - $tryAt >= ($tryAt > $okAt ? AUTOCOST_RETRY_SECONDS : 60) && $cacheFile) {
        $lock = @fopen($dir . '/version-check.lock', 'c');
        $busy = true;
        if ($lock && flock($lock, LOCK_EX | LOCK_NB)) {
            $busy = false;          // only one request asks GitHub; the others use the saved answer
            $cache = $read() ?? [];                               // another request may have just finished
            $okAt = (int)($cache['ok_at'] ?? 0); $tryAt = (int)($cache['try_at'] ?? 0);
            if ($now - $okAt > 60 && $now - $tryAt >= 60) {
                $cache['try_at'] = $now;
                $m = ac_manifest(ac_fetch('https://raw.githubusercontent.com/' . $repo . '/main/version.json'));
                if ($m) { $cache['data'] = $m; $cache['ok_at'] = $now; }
                ac_write_atomic($cacheFile, json_encode($cache, JSON_UNESCAPED_UNICODE));
            }
            flock($lock, LOCK_UN);
        }
        if ($lock) fclose($lock);
    }
    // Without a writable private folder there is no saved answer and no lock, so GitHub is not asked at all
    // (otherwise every visit of this page would send a request).
    $noDir = $cacheFile === null;
    $remote = isset($cache['data']) ? ac_manifest(json_encode($cache['data'])) : null;
    $checked = isset($cache['ok_at']) ? (int)$cache['ok_at'] : null;
    if (!$remote && $noDir) $remoteErr = $T('Проверката не може да работи: PHP няма право да пише в autocost/data/ (нито във временната папка на сървъра).', 'The check cannot run: PHP may not write to autocost/data/ (nor to the server\'s temp folder).');
    elseif (!$remote) $remoteErr = !empty($busy) ? $T('Проверката тече – опреснете страницата след няколко секунди.', 'The check is running – reload the page in a few seconds.')
                                       : $T('Няма връзка с GitHub в момента. Опитайте по-късно.', 'GitHub cannot be reached right now. Please try later.');
}

$newCode = $remote && version_compare($remote['plugin'], AUTOCOST_CODE_VERSION, '>');
$newDb   = $remote && ($dbVersion === null || strcmp($remote['database'], (string)$dbVersion) > 0);
$page = 'https://github.com/' . $repo;
// the download link is built here from the repository and the checked version number – never taken from the file
$dl = $remote ? $page . '/releases/tag/v' . $remote['plugin'] : $page . '/releases';
$notes = $remote ? ($remote['notes'][$bg ? 'bg' : 'en'] ?: $remote['notes']['en']) : '';
?><!doctype html><html lang="<?= $bg ? 'bg' : 'en' ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>AutoCost Plugin – <?= $T('версия', 'version') ?></title>
<style>
:root{color-scheme:dark}body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;background:#10151e;color:#edf3fa}
main{max-width:720px;margin:32px auto;padding:0 16px}a{color:#3480ea}.top{display:flex;justify-content:space-between;align-items:center;gap:12px}
.top img{height:48px}.lang a{margin-left:8px;color:#aab8ca;text-decoration:none}.lang a.on{color:#edf3fa;font-weight:600}
.panel{background:#192230;border:1px solid #344153;border-radius:10px;padding:18px 20px;margin:18px 0}
table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #344153}th{color:#aab8ca;font-weight:500}
.ok{color:#42d6a4}.new{color:#f5ae62;font-weight:600}.muted{color:#aab8ca;font-size:14px}
.btn{display:inline-block;background:#3480ea;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:600;margin-right:8px}
.btn.alt{background:transparent;border:1px solid #344153;color:#edf3fa}pre{white-space:pre-wrap;font:inherit;margin:0}
</style></head><body><main>
<div class="top"><img src="autocost-logo-dark.svg" alt="AutoCost – powered by ipetrov.eu">
<div class="lang"><a href="?lang=bg"<?= $bg ? ' class="on"' : '' ?>>BG</a><a href="?lang=en"<?= $bg ? '' : ' class="on"' ?>>EN</a></div></div>

<section class="panel"><h1 style="margin:0 0 12px;font-size:22px"><?= $T('Версия на plug-in-а', 'Plug-in version') ?></h1>
<table>
<tr><th></th><th><?= $T('Инсталирана', 'Installed') ?></th><th><?= $T('Най-нова в GitHub', 'Newest on GitHub') ?></th><th></th></tr>
<tr><td><?= $T('Plug-in (файлове)', 'Plug-in (files)') ?></td><td><?= $h(AUTOCOST_CODE_VERSION) ?></td>
<td><?= $remote ? $h($remote['plugin'] ?? '—') : '—' ?></td>
<td><?= !$remote ? '' : ($newCode ? '<span class="new">' . $T('Има нова', 'Update available') . '</span>' : '<span class="ok">✓ ' . $T('Актуална', 'Up to date') . '</span>') ?></td></tr>
<tr><td><?= $T('База данни', 'Database') ?></td><td><?= !$dbOk ? '<span class="new">' . $T('не е намерена', 'not found') . '</span>' : ($dbVersion ? $h($dbVersion) : $T('неизвестна (стара)', 'unknown (old)')) ?></td>
<td><?= $remote ? $h($remote['database'] ?? '—') : '—' ?></td>
<td><?= !$remote ? '' : ($newDb ? '<span class="new">' . $T('Има нова', 'Update available') . '</span>' : '<span class="ok">✓ ' . $T('Актуална', 'Up to date') . '</span>') ?></td></tr>
</table>
<?php if (!$repoOk): ?><p class="new"><?= $T('Адресът на GitHub хранилището не е зададен в тази версия.', 'The GitHub repository is not set in this version.') ?></p><?php endif; ?>
<?php if ($remoteErr): ?><p class="new"><?= $h($remoteErr) ?></p><?php endif; ?>
<?php if ($remote && !empty($remote['released'])): ?><p class="muted"><?= $T('Последно издание', 'Latest release') ?>: <?= $h($remote['released']) ?><?= !empty($checked) ? ' · ' . $T('проверено', 'checked') . ' ' . $h(date('Y-m-d H:i', $checked)) : '' ?></p><?php endif; ?>
</section>

<?php if ($newCode || $newDb): ?><section class="panel">
<h2 style="margin:0 0 8px;font-size:18px"><?= $T('Как да обновите', 'How to update') ?></h2>
<?php if ($newDb && !$newCode): ?><p><?= $T('Нова е само базата: изтеглете изданието и сменете само файла <b>autocost/data/autocost_web.sqlite</b>. Настройките ви не се пипат.', 'Only the database is new: download the release and replace just <b>autocost/data/autocost_web.sqlite</b>. Your settings are kept.') ?></p>
<?php else: ?><p><?= $T('Изтеглете изданието и качете всички файлове от папката autocost <b>без config.php</b>, за да запазите настройките си.', 'Download the release and upload all files of the autocost folder <b>except config.php</b>, so your settings are kept.') ?></p><?php endif; ?>
<?php if ($notes !== ''): ?><p class="muted" style="margin-top:12px"><?= $T('Какво е ново', 'What is new') ?>:</p><pre><?= $h($notes) ?></pre><?php endif; ?>
<p style="margin-top:16px"><a class="btn" href="<?= $h($dl) ?>" target="_blank" rel="noopener"><?= $T('Изтегли от GitHub', 'Download from GitHub') ?></a></p>
<?php if (!empty($remote['sha256'])): ?><p class="muted" style="margin-top:12px"><?= $T('Контролни суми SHA-256 – сравнете ги с изтегления файл, преди да го качите:', 'SHA-256 checksums – compare them with the downloaded file before uploading it:') ?></p>
<pre style="font:12px ui-monospace,monospace;overflow-wrap:anywhere"><?php foreach ($remote['sha256'] as $k => $x): ?><?= $h(['plugin' => 'autocost-plugin-' . $remote['plugin'] . '.zip', 'testsite' => 'autocost-plugin-' . $remote['plugin'] . '-testsite.zip', 'database' => 'data/autocost_web.sqlite'][$k]) ?>  <?= $h($x) ?>
<?php endforeach; ?></pre><?php endif; ?>
</section><?php endif; ?>

<p><?php if ($repoOk): ?><a class="btn alt" href="?refresh=1<?= isset($_GET['lang']) ? '&amp;lang=' . ($bg ? 'bg' : 'en') : '' ?>"><?= $T('Провери отново', 'Check again') ?></a>
<a class="btn alt" href="<?= $h($page) ?>" target="_blank" rel="noopener">GitHub</a><?php endif; ?></p>
<p class="muted">AutoCost · <a href="https://ipetrov.eu/" target="_blank" rel="noopener">ipetrov.eu</a></p>
</main></body></html>
