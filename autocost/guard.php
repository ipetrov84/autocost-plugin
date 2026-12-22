<?php
// AutoCost – protections shared by the site and the plug-in: read-only database options, a private folder for small
// runtime files, a request rate limit and safe external links.

// SQLite options that open the catalogue read-only (in addition to PRAGMA query_only).
function ac_sqlite_readonly(): array {
    if (defined('Pdo\Sqlite::ATTR_OPEN_FLAGS')) return [constant('Pdo\Sqlite::ATTR_OPEN_FLAGS') => constant('Pdo\Sqlite::OPEN_READONLY')]; // PHP 8.4+
    if (defined('PDO::SQLITE_ATTR_OPEN_FLAGS')) return [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY];
    return [];
}

// Folder for small runtime files (rate limit, version-check cache): data/runtime/ when PHP may write there (protected
// from the web together with data/), otherwise a folder of this installation in the system temp folder. Symbolic links
// and folders of another owner are never used.
function ac_private_dir(): ?string {
    static $dir = false;
    if ($dir !== false) return $dir;
    $tries = [__DIR__ . '/data/runtime',
              rtrim(sys_get_temp_dir(), '/\\') . '/autocost-' . substr(hash('sha256', __DIR__ . '|' . (string)@fileinode(__FILE__)), 0, 20)];
    foreach ($tries as $d) {
        if (is_link($d)) continue;
        if (!is_dir($d)) @mkdir($d, 0700, true);
        if (!is_dir($d) || is_link($d) || !is_writable($d)) continue;
        if (function_exists('posix_geteuid') && @fileowner($d) !== posix_geteuid()) continue;
        return $dir = $d;
    }
    return $dir = null;
}

// Writes a file atomically (temporary file in the same folder + rename), never through a symbolic link.
function ac_write_atomic(string $file, string $data): bool {
    if (is_link($file)) return false;
    $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
    if (@file_put_contents($tmp, $data, LOCK_EX) !== strlen($data)) { @unlink($tmp); return false; }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $file)) { @unlink($tmp); return false; }
    return true;
}

// Rate limit: AUTOCOST_RATE_LIMIT = [per visitor per minute, per visitor per 5 seconds, all visitors together per minute]
// (config.php; 0 = no limit for that part). Visitors are counted by a hash of their address, kept for a few minutes only.
// Answers 429 with Retry-After.
// When the counter is busy (many requests at the same moment – exactly when the limit matters) the request is refused
// with 429 for a few seconds. Only when the limit cannot work at all (no writable folder, damaged counter file) the request
// is served and the problem is written to the error log, so a broken counter never takes the calculator down.
function ac_rate_limit(): void {
    $lim = defined('AUTOCOST_RATE_LIMIT') && is_array(AUTOCOST_RATE_LIMIT) ? AUTOCOST_RATE_LIMIT : [120, 25, 3000];
    $perMin = max(0, (int)($lim[0] ?? 0)); $per5 = max(0, (int)($lim[1] ?? 0)); $all = max(0, (int)($lim[2] ?? ($perMin || $per5 ? 3000 : 0)));   // [0, 0] = off, as before
    if (!$perMin && !$per5 && !$all) return;
    $dir = ac_private_dir();
    if ($dir === null) return;
    $now = time(); $wm = intdiv($now, 60); $w5 = intdiv($now, 5);
    $who = substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '') . '|' . __DIR__), 0, 16);
    try {
        $db = new PDO('sqlite:' . $dir . '/ratelimit.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 1]);
        $db->exec('PRAGMA journal_mode=WAL'); $db->exec('PRAGMA synchronous=OFF');
        $db->exec('CREATE TABLE IF NOT EXISTS hits (k TEXT NOT NULL, w INTEGER NOT NULL, n INTEGER NOT NULL, PRIMARY KEY (k, w)) WITHOUT ROWID');
        $db->beginTransaction();
        $up = $db->prepare('INSERT INTO hits (k, w, n) VALUES (?, ?, 1) ON CONFLICT (k, w) DO UPDATE SET n = n + 1');
        $get = $db->prepare('SELECT n FROM hits WHERE k = ? AND w = ?');
        $up->execute(['m' . $who, $wm]); $get->execute(['m' . $who, $wm]); $nm = (int)$get->fetchColumn(); $get->closeCursor();
        $up->execute(['s' . $who, $w5]); $get->execute(['s' . $who, $w5]); $n5 = (int)$get->fetchColumn(); $get->closeCursor();
        $up->execute(['g', $wm]); $get->execute(['g', $wm]); $ng = (int)$get->fetchColumn(); $get->closeCursor();
        if (random_int(1, 100) === 1) $db->prepare("DELETE FROM hits WHERE (k LIKE 's%' AND w < ?) OR (k NOT LIKE 's%' AND w < ?)")->execute([$w5 - 2, $wm - 1]);
        $db->commit();
    } catch (Throwable $e) {
        error_log('AutoCost rate limit: ' . $e->getMessage());
        $busy = $e instanceof PDOException && (in_array((int)($e->errorInfo[1] ?? 0), [5, 6], true) || stripos($e->getMessage(), 'locked') !== false || stripos($e->getMessage(), 'busy') !== false);
        if (!$busy) return;                                   // counter unusable: serve, but it is in the error log
        $nm = $ng = 0; $n5 = PHP_INT_MAX; $per5 = max($per5, 1); // counter overloaded: refuse for a few seconds
    }
    if (($perMin && $nm > $perMin) || ($per5 && $n5 > $per5) || ($all && $ng > $all)) {
        $retry = (($perMin && $nm > $perMin) || ($all && $ng > $all)) ? 60 - $now % 60 : 5 - $now % 5;
        http_response_code(429);
        header('Retry-After: ' . max(1, $retry)); header('Cache-Control: no-store'); header('Content-Type: application/json; charset=utf-8');
        echo '{"error":"Too many requests"}';
        exit;
    }
}

// An external link from the database is used only when it is a plain https:// address (no other schemes, no user:password@).
function ac_safe_url($u): ?string {
    if (!is_string($u) || $u === '' || strlen($u) > 2048 || preg_match('/[\x00-\x20\x7f]/', $u)) return null;
    $p = parse_url($u);
    if (!is_array($p) || strtolower($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['pass'])) return null;
    return filter_var($u, FILTER_VALIDATE_URL) !== false ? $u : null;
}
