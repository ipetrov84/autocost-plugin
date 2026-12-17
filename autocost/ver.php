<?php
// AutoCost Plugin 1.0.0 – version check: shows the installed version of the plug-in and of its database and the
// newest ones published on GitHub. Read-only: it changes nothing on the site. GitHub is asked at most once every
// 6 hours (the answer is kept in the server's temp folder); nothing is sent anywhere else.
declare(strict_types=1);
require_once __DIR__ . '/config.php';

const AUTOCOST_CODE_VERSION = '1.0.0';                 // version of the plug-in files in this folder
const AUTOCOST_GITHUB_REPO  = 'ipetrov84/autocost-plugin';                  // where new versions are published
const AUTOCOST_CACHE_SECONDS = 6 * 3600;

header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$bg = stripos((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 'bg') === 0;
if (isset($_GET['lang'])) $bg = $_GET['lang'] === 'bg';
$T = fn(string $b, string $e): string => $bg ? $b : $e;
$h = fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

// ---- installed versions
$dbVersion = null; $dbOk = is_file(AUTOCOST_DB);
if ($dbOk) {
    try {
        $d = new PDO('sqlite:' . AUTOCOST_DB, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $d->exec('PRAGMA query_only=ON');
        $dbVersion = $d->query("SELECT value FROM autocost_meta WHERE key = 'database_version'")->fetchColumn() ?: null;
    } catch (Throwable $e) { $dbVersion = null; }   // a database older than the version check has no autocost_meta
}

// ---- newest versions on GitHub (version.json in the repository)
function ac_fetch(string $url): ?string {
    $ua = 'AutoCost-Plugin/' . AUTOCOST_CODE_VERSION;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => $ua, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
        $body = curl_exec($c); $code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
        return ($body !== false && $code === 200) ? (string)$body : null;
    }
    if (!ini_get('allow_url_fopen')) return null;
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'user_agent' => $ua, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    $ok = isset($http_response_header[0]) && preg_match('~\s200\s~', $http_response_header[0]);
    return ($body !== false && $ok) ? $body : null;
}

$repo = AUTOCOST_GITHUB_REPO;
$repoOk = $repo !== 'OWNER/REPO' && (bool)preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repo);
$remote = null; $remoteErr = '';
if ($repoOk) {
    $cache = rtrim(sys_get_temp_dir(), '/\\') . '/autocost-ver-' . md5($repo) . '.json';
    $age = is_file($cache) ? time() - filemtime($cache) : PHP_INT_MAX;
    // "Check now" is honoured at most once a minute, so the page cannot be used to flood GitHub
    $want = $age > AUTOCOST_CACHE_SECONDS || (isset($_GET['refresh']) && $age > 60);
    $raw = $want ? ac_fetch('https://raw.githubusercontent.com/' . $repo . '/HEAD/version.json') : null;
    if ($raw !== null && is_array(json_decode($raw, true))) @file_put_contents($cache, $raw, LOCK_EX);
    elseif (is_file($cache)) $raw = (string)file_get_contents($cache);
    $remote = $raw !== null ? json_decode($raw, true) : null;
    if (!is_array($remote)) { $remote = null; $remoteErr = $T('Няма връзка с GitHub в момента. Опитайте по-късно.', 'GitHub cannot be reached right now. Please try later.'); }
    $checked = is_file($cache) ? filemtime($cache) : null;
}

$newCode = $remote && isset($remote['plugin']) && version_compare((string)$remote['plugin'], AUTOCOST_CODE_VERSION, '>');
$newDb   = $remote && isset($remote['database']) && ($dbVersion === null || strcmp((string)$remote['database'], (string)$dbVersion) > 0);
$page = 'https://github.com/' . $repo;
$dl = $remote && !empty($remote['download']) && preg_match('~^https://github\.com/~', (string)$remote['download']) ? (string)$remote['download'] : $page . '/releases/latest';
$notes = $remote ? (string)($remote['notes'][$bg ? 'bg' : 'en'] ?? $remote['notes']['en'] ?? '') : '';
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
</section><?php endif; ?>

<p><?php if ($repoOk): ?><a class="btn alt" href="?refresh=1<?= isset($_GET['lang']) ? '&amp;lang=' . ($bg ? 'bg' : 'en') : '' ?>"><?= $T('Провери отново', 'Check again') ?></a>
<a class="btn alt" href="<?= $h($page) ?>" target="_blank" rel="noopener">GitHub</a><?php endif; ?></p>
<p class="muted">AutoCost · <a href="https://ipetrov.eu/" target="_blank" rel="noopener">ipetrov.eu</a></p>
</main></body></html>
