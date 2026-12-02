<?php
/**
 * Access keys for the wall in front of protected case details (lib/access.php).
 * One key per company you apply to: share its personal link, or let them type
 * the company name. Below: who unlocked and which cases they viewed.
 */
require __DIR__ . '/_boot.php';
require_once $APP . '/lib/access.php';
$me = require_login();
ensure_access_tables();

$flash = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $company = trim((string) ($_POST['company'] ?? ''));
        $aliases = trim((string) ($_POST['aliases'] ?? ''));
        $note    = trim((string) ($_POST['note'] ?? ''));
        if ($company === '') {
            $error = 'Fill in a company name.';
        } elseif (access_find($company)) {
            $error = 'There is already an active key for “' . $company . '”.';
        } else {
            exec_sql('INSERT INTO access_keys (company, aliases, code, note) VALUES (?, ?, ?, ?)',
                [$company, $aliases, access_new_code($company), $note]);
            header('Location: /admin/access.php?added=1');
            exit;
        }
    } elseif ($action === 'toggle') {
        exec_sql('UPDATE access_keys SET active = 1 - active WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
        header('Location: /admin/access.php?saved=1');
        exit;
    } elseif ($action === 'aliases') {
        exec_sql('UPDATE access_keys SET aliases = ? WHERE id = ?', [trim((string) ($_POST['aliases'] ?? '')), (int) ($_POST['id'] ?? 0)]);
        header('Location: /admin/access.php?saved=1');
        exit;
    }
}
if (isset($_GET['added'])) $flash = 'Key added. Copy its link below.';
if (isset($_GET['saved'])) $flash = 'Saved.';

$keys = q('SELECT k.*,
             (SELECT MAX(at) FROM access_log l WHERE l.key_id = k.id) AS last_used,
             (SELECT COUNT(*) FROM access_log l WHERE l.key_id = k.id AND l.event = \'view\') AS views
           FROM access_keys k ORDER BY k.active DESC, k.created_at DESC, k.company');
$log  = q('SELECT l.*, k.company FROM access_log l JOIN access_keys k ON k.id = l.key_id ORDER BY l.at DESC LIMIT 40');
$base = rtrim((string) (config()['site']['base_url'] ?? 'https://waxine.nl'), '/');

$adminTitle = 'Access';
include __DIR__ . '/inc/admin_head.php';
?>
<?php if ($flash): ?><p class="flash"><?= esc($flash) ?></p><?php endif; ?>
<?php if ($error): ?><p class="flash error"><?= esc($error) ?></p><?php endif; ?>

<div class="card">
  <h2 style="margin-top:0">Access to protected case details</h2>
  <p class="muted" style="margin:0">One key per company. They get in with the personal link (put it in your email or CV), or by typing the company name or an alias on a locked image. A key stays valid in their browser for <?= ACCESS_DAYS ?> days. Turn a key off to close it again.</p>
</div>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <h3 style="margin-top:0">New key</h3>
  <p><label>Company<br><input name="company" required placeholder="e.g. Booking.com"></label></p>
  <p><label>Other names that also work <span class="muted">(comma-separated, optional)</span><br><input name="aliases" placeholder="e.g. Booking, Booking Holdings"></label></p>
  <p><label>Note <span class="muted">(optional, only for you)</span><br><input name="note" placeholder="e.g. Head of Design, applied 3 Dec"></label></p>
  <button class="btn" type="submit">Add key</button>
</form>

<?php if ($keys): ?>
<div class="card">
  <table>
    <thead><tr><th>Company</th><th>Personal link</th><th>Also works</th><th>Last used</th><th>Case views</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($keys as $k): $link = $base . '/?key=' . rawurlencode($k['code']); ?>
      <tr<?= $k['active'] ? '' : ' class="muted"' ?>>
        <td><?= esc($k['company']) ?><?php if ($k['note'] !== ''): ?><br><span class="muted"><?= esc($k['note']) ?></span><?php endif; ?></td>
        <td><input readonly value="<?= esc($link) ?>" onclick="this.select()" style="min-width:18em"></td>
        <td>
          <form method="post" style="display:flex;gap:.4rem">
            <?= csrf_field() ?><input type="hidden" name="action" value="aliases"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
            <input name="aliases" value="<?= esc($k['aliases']) ?>" placeholder="—"><button class="btn secondary" type="submit">Save</button>
          </form>
        </td>
        <td class="muted" style="white-space:nowrap"><?= $k['last_used'] ? esc(substr($k['last_used'], 0, 16)) : '—' ?></td>
        <td class="muted"><?= (int) $k['views'] ?></td>
        <td>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
            <button class="btn secondary" type="submit"><?= $k['active'] ? 'Turn off' : 'Turn on' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="card">
  <h3 style="margin-top:0">Recent activity</h3>
  <?php if (!$log): ?>
    <p class="muted" style="margin:0">Nobody has used a key yet.</p>
  <?php else: ?>
  <table>
    <thead><tr><th>When</th><th>Company</th><th>What</th><th>Page</th></tr></thead>
    <tbody>
    <?php foreach ($log as $l): ?>
      <tr>
        <td class="muted" style="white-space:nowrap"><?= esc(substr($l['at'], 0, 16)) ?></td>
        <td><?= esc($l['company']) ?></td>
        <td class="muted"><?= $l['event'] === 'unlock' ? 'Unlocked' : 'Viewed' ?></td>
        <td><a href="<?= esc($l['path']) ?>" target="_blank"><?= esc($l['path']) ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <p class="muted" style="margin:.8rem 0 0">Preview the wall as a visitor: add <code>?locked=1</code> to a case URL while you are logged in.</p>
</div>
<?php include __DIR__ . '/inc/admin_foot.php'; ?>
