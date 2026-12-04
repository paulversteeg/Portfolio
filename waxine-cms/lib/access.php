<?php
/**
 * Access keys: a soft wall for case details that are not for everyone.
 *
 * A reader unlocks the protected parts of the Work cases with a key:
 *   - a personal link:        https://waxine.nl/?key=<code>   (no typing)
 *   - or the company name:    typed into the form on a locked figure
 * The key is remembered in a signed cookie for ACCESS_DAYS days.
 *
 * Protected images live outside the public folder (protected/work/) and
 * are only served by public/media.php to an unlocked reader. A locked
 * reader gets a blurred preview from public/assets/work/locked/ instead,
 * so the real file never reaches the browser.
 *
 * Keys are managed in the admin (/admin/access.php); every unlock and
 * every case viewed with a key is logged, so you can see who looked.
 *
 * This is a wall against casual viewing, not a vault: a company name can
 * be guessed, and anyone inside can take a screenshot. Truly confidential
 * material does not belong on the site at all.
 */

require_once __DIR__ . '/db.php';

const ACCESS_DAYS   = 30;
const ACCESS_COOKIE = 'waxine_access';

function ensure_access_tables(): void
{
    static $done = false;
    if ($done) return;
    db()->exec(
        'CREATE TABLE IF NOT EXISTS access_keys (
           id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
           company     VARCHAR(190) NOT NULL,
           aliases     VARCHAR(255) NOT NULL DEFAULT \'\',
           code        VARCHAR(64)  NOT NULL,
           active      TINYINT(1)   NOT NULL DEFAULT 1,
           note        VARCHAR(255) NOT NULL DEFAULT \'\',
           created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
           PRIMARY KEY (id),
           UNIQUE KEY uq_access_code (code)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    db()->exec(
        'CREATE TABLE IF NOT EXISTS access_log (
           id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
           key_id     INT UNSIGNED NOT NULL,
           event      VARCHAR(20)  NOT NULL,
           path       VARCHAR(255) NOT NULL DEFAULT \'\',
           at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
           PRIMARY KEY (id),
           KEY idx_access_log_key (key_id, at)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    // First run: the applications that were already out when the wall was built (Dec 2026).
    if ((int) (q1('SELECT COUNT(*) AS n FROM access_keys')['n'] ?? 0) === 0) {
        foreach ([['Rabobank', ''], ['RoboHouse', ''], ['adidas', ''], ['Erasmus MC', 'Digizorg'], ['n8n', '']] as [$c, $a]) {
            exec_sql('INSERT INTO access_keys (company, aliases, code, note) VALUES (?, ?, ?, ?)',
                [$c, $a, access_new_code($c), 'Application sent before the wall existed']);
        }
    }
    $done = true;
}

/** A personal code: the company in lowercase letters plus four random characters, e.g. adidas-7k2q. */
function access_new_code(string $company): string
{
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($company)), '-') ?: 'key';
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $tail = '';
    for ($i = 0; $i < 4; $i++) $tail .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    return substr($base, 0, 40) . '-' . $tail;
}

/** Comparable form of a name: lowercase letters and digits only ("Erasmus MC" = "erasmusmc"). */
function access_norm(string $s): string
{
    return preg_replace('/[^a-z0-9]+/', '', strtolower(trim($s)));
}

function access_secret(): string
{
    $s = (string) (config()['app_secret'] ?? '');
    if ($s === '' || strncmp($s, 'replace-with', 12) === 0) {
        // No secret configured: derive one from the database credentials, which never leave the server.
        $db = config()['db'] ?? [];
        $s = hash('sha256', 'waxine-access|' . ($db['pass'] ?? $db['password'] ?? '') . '|' . ($db['user'] ?? ''));
    }
    return $s;
}

/** The key that matches what a reader typed or clicked, or null. */
function access_find(string $input): ?array
{
    ensure_access_tables();
    $n = access_norm($input);
    if ($n === '') return null;
    foreach (q('SELECT * FROM access_keys WHERE active = 1') as $k) {
        if (strcasecmp(trim($input), $k['code']) === 0) return $k;
        $names = array_merge([$k['company']], array_filter(array_map('trim', explode(',', $k['aliases']))));
        foreach ($names as $name) if (access_norm($name) === $n) return $k;
    }
    return null;
}

function access_log(int $keyId, string $event, string $path = ''): void
{
    try {
        exec_sql('INSERT INTO access_log (key_id, event, path) VALUES (?, ?, ?)', [$keyId, $event, substr($path, 0, 255)]);
    } catch (Throwable $t) { /* logging never blocks reading */ }
}

function access_set_cookie(int $keyId): void
{
    $exp = time() + ACCESS_DAYS * 86400;
    $val = $keyId . '.' . $exp . '.' . hash_hmac('sha256', $keyId . '.' . $exp, access_secret());
    setcookie(ACCESS_COOKIE, $val, [
        'expires'  => $exp,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[ACCESS_COOKIE] = $val;
}

/**
 * The key this reader is unlocked with, or null. A logged-in CMS user is
 * always unlocked (key id 0), unless they add ?locked=1 to see the wall.
 */
function access_current(): ?array
{
    static $memo = false;
    if ($memo !== false) return $memo;
    $memo = null;
    // ?locked=1 previews the page as a reader without access, whatever cookie or login this browser has.
    if (!empty($_GET['locked'])) return null;
    // Only look for a CMS login when a session cookie exists, so ordinary visitors get no session cookie.
    if (isset($_COOKIE[session_name()]) && function_exists('current_user') && current_user()) {
        return $memo = ['id' => 0, 'company' => 'CMS user'];
    }
    $c = (string) ($_COOKIE[ACCESS_COOKIE] ?? '');
    if (!preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $c, $m)) return null;
    if ((int) $m[2] < time()) return null;
    if (!hash_equals(hash_hmac('sha256', $m[1] . '.' . $m[2], access_secret()), $m[3])) return null;
    ensure_access_tables();
    $k = q1('SELECT * FROM access_keys WHERE id = ? AND active = 1', [(int) $m[1]]);
    return $memo = ($k ?: null);
}

/**
 * Handles an unlock attempt (?key=… link or the form on a locked figure)
 * and redirects to the clean URL, so the code does not stay in the address
 * bar or end up in a shared link. Call before any output.
 */
function access_handle_request(): void
{
    $input = null;
    if (isset($_GET['key'])) $input = (string) $_GET['key'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['access_name'])) $input = (string) $_POST['access_name'];
    if ($input === null) return;

    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $k = access_find($input);
    if ($k) {
        access_set_cookie((int) $k['id']);
        access_log((int) $k['id'], 'unlock', $path);
        header('Location: ' . $path . (isset($_POST['access_anchor']) ? '#' . preg_replace('/[^a-z0-9_-]/i', '', $_POST['access_anchor']) : ''), true, 303);
    } else {
        header('Location: ' . $path . '?access=wrong#locked', true, 303);
    }
    exit;
}

/** Name of a protected file from a figure's src, or null for a public image. */
function access_protected_name(string $src): ?string
{
    return preg_match('~^/media\.php\?f=([a-z0-9._-]+)$~i', html_entity_decode($src), $m) ? $m[1] : null;
}

/**
 * For a locked reader: each protected figure gets its blurred preview and
 * a small unlock form; the real image path is left out of the page.
 */
function access_filter_html(string $html): string
{
    if (access_current()) return $html;
    $n = 0;
    $wrong = isset($_GET['access']) && $_GET['access'] === 'wrong';
    return preg_replace_callback('~<figure class="case-figure">(.*?)</figure>~s', function ($m) use (&$n, $wrong) {
        if (!preg_match('~<img src="([^"]+)"~', $m[1], $im)) return $m[0];
        $name = access_protected_name($im[1]);
        if ($name === null) return $m[0];
        $n++;
        $preview = '/assets/work/locked/' . preg_replace('/\.[a-z0-9]+$/i', '', $name) . '.jpg';
        $caption = preg_match('~<figcaption>.*?</figcaption>~s', $m[1], $fc) ? $fc[0] : '';
        $id = 'locked' . ($n > 1 ? '-' . $n : '');
        $err = ($wrong && $n === 1) ? '<p class="locked-error" role="alert">That name doesn’t open this. Check the spelling, or use the link from my email.</p>' : '';
        return '<figure class="case-figure locked" id="' . $id . '">'
             . '<div class="locked-frame"><img src="' . $preview . '" alt="" aria-hidden="true">'
             . '<form method="post" class="locked-form">'
             . '<p class="locked-title">Detailed work for hiring teams</p>'
             . '<label for="access-' . $n . '">Your company name</label>'
             . '<span class="locked-row"><input id="access-' . $n . '" name="access_name" type="text" autocomplete="organization" required>'
             . '<input type="hidden" name="access_anchor" value="' . $id . '">'
             . '<button type="submit">Show</button></span>' . $err
             . '</form></div>' . $caption . '</figure>';
    }, $html);
}

/**
 * For a locked reader on a case with protected figures: the whole case text
 * stays out of the page. One panel with the first figure's blurred preview
 * and the unlock form takes its place, under the public intro.
 */
function access_locked_case(string $html): string
{
    $preview = '';
    if (preg_match('~<img src="([^"]+)"~', $html, $im) && ($name = access_protected_name($im[1])) !== null) {
        $preview = '<img src="/assets/work/locked/' . preg_replace('/\.[a-z0-9]+$/i', '', $name) . '.jpg" alt="" aria-hidden="true">';
    }
    $wrong = isset($_GET['access']) && $_GET['access'] === 'wrong';
    $err = $wrong ? '<p class="locked-error" role="alert">That name doesn’t open this. Check the spelling, or use the link from my email.</p>' : '';
    return '<figure class="case-figure locked case-locked" id="locked">'
         . '<div class="locked-frame">' . $preview
         . '<form method="post" class="locked-form">'
         . '<p class="locked-title">The full case is shared with hiring teams</p>'
         . '<p class="locked-note">The approach, the decisions and the work itself.</p>'
         . '<label for="access-1">Your company name</label>'
         . '<span class="locked-row"><input id="access-1" name="access_name" type="text" autocomplete="organization" required>'
         . '<input type="hidden" name="access_anchor" value="locked">'
         . '<button type="submit">Show</button></span>' . $err
         . '</form></div></figure>';
}

/** Log that an unlocked reader viewed a page (once per page per hour). */
function access_log_view(string $path): void
{
    $k = access_current();
    if (!$k || (int) $k['id'] === 0) return;
    $recent = q1('SELECT id FROM access_log WHERE key_id = ? AND path = ? AND event = ? AND at > (NOW() - INTERVAL 1 HOUR)', [(int) $k['id'], $path, 'view']);
    if (!$recent) access_log((int) $k['id'], 'view', $path);
}
