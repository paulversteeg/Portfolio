<?php
/**
 * One case on the Work page: /work/<slug> (via .htaccess).
 * The content is an Experience record that has "Show on Work" ticked.
 * Same cover header and title colour as a Thought, so the site reads as one.
 */
require_once __DIR__ . '/inc/bootstrap.php';

$item = experience_by_slug($_GET['slug'] ?? '');

if (!$item) {
    http_response_code(404);
    $pageTitle = 'Not found';
    include __DIR__ . '/inc/head.php';
    echo '<div class="header"><h1>Not found</h1></div>';
    echo '<div class="content"><p>That project isn\'t on the Work page. <a href="/work">See all work</a>.</p></div>';
    include __DIR__ . '/inc/foot.php';
    exit;
}

// A sub-case belongs to a main case: it links back to it and steps through its siblings.
$parent   = !empty($item['parent_id']) ? experience_by_id((int) $item['parent_id']) : null;
$children = $parent ? [] : experience_children((int) $item['id']);

// Previous / next case in the Work order (or among the sub-cases of one main case).
$all = $parent ? experience_children((int) $parent['id']) : experiences_on_work();
$ids = array_column($all, 'id');
$at  = array_search($item['id'], $ids);
$next = $at !== false && isset($all[$at + 1]) ? $all[$at + 1] : null;
$prev = $at !== false && $at > 0 ? $all[$at - 1] : null;

$raw     = trim((string) ($item['work_body'] ?? ''));
$walled  = strpos($raw, '/media.php?f=') !== false;
$locked  = $walled && !access_current();
if ($locked) {
    // Only the public intro reaches a locked reader; the case text stays on the server.
    $intro = trim((string) ($item['work_intro'] ?? ''));
    $introHtml = $intro !== ''
        ? implode('', array_map(fn ($p) => '<p>' . nl2br(esc(trim($p)), false) . '</p>', preg_split('/\n\s*\n/', $intro)))
        : (preg_match('~<p>.*?</p>~s', $raw, $fp) ? $fp[0] : '');
    $body = $introHtml . access_locked_case($raw);
} else {
    $body = access_filter_html($raw);
}
if ($walled) {
    header('Cache-Control: private, no-cache');   // the page differs for locked and unlocked readers
    access_log_view(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
}
$summary = experience_summary($item);

$pageTitle = $item['title'];
$navColour = title_start_colour($item['title']);   // the menu's line takes the title's colour
include __DIR__ . '/inc/head.php';
?>
<div class="header cover angle" style="background-image:<?= esc(title_gradient($item['title'])) ?>">
  <?php if ($parent): ?>
  <div class="up-one-level"><a href="<?= esc(experience_url($parent)) ?>" class="first" title="Back to <?= esc($parent['title']) ?>"><?= esc($parent['title']) ?></a></div>
  <?php else: ?>
  <div class="up-one-level"><a href="/work" class="first" title="All work">Other work</a></div>
  <?php endif; ?>
  <h1 class="article-detail-title"><?= esc($item['title']) ?></h1>
  <span class="article-detail-date"><?= esc(implode(' · ', array_filter([$item['subtitle'], experience_work_meta($item)], fn ($x) => trim((string) $x) !== ''))) ?></span>
</div>

<div class="story-colour" style="--title-colour:#<?= esc(title_start_colour($item['title'])) ?>">
<div class="content page-work-case">
  <?php if ($body !== ''): ?>
    <?php if (!$locked && trim((string) ($item['work_summary'] ?? '')) !== ''): ?><p class="case-summary"><?= nl2br(esc($item['work_summary']), false) ?></p><?php endif; ?>
    <?= live_years(auto_dropcap($body)) // trusted: authored HTML from the CMS ?>
  <?php else: ?>
    <?= auto_dropcap('<p>' . nl2br(esc($summary), false) . '</p>') ?>
  <?php endif; ?>
  <?php if ($children): ?>
    <h2 class="case-children-title">The projects</h2>
    <?= render_work($children) ?>
  <?php endif; ?>
</div>

<div class="article-nav">
  <?php if ($next): ?>
    <div class="next-article">
      <span class="next-article-label"><?= $parent ? 'Next part' : 'Next project' ?></span>
      <a rel="next" class="next-article-link" href="<?= esc(experience_url($next)) ?>"><?= esc($next['title']) ?></a>
    </div>
  <?php endif; ?>
  <?php if ($prev): ?>
    <div class="previous-article">
      <span class="previous-article-label"><?= $parent ? 'Previous part' : 'Previous project' ?></span>
      <a rel="prev" class="previous-article-link" href="<?= esc(experience_url($prev)) ?>"><?= esc($prev['title']) ?></a>
    </div>
  <?php endif; ?>
</div>
</div><!-- /.story-colour -->
<script src="/assets/keyboard.js?v=<?= @filemtime(__DIR__ . '/assets/keyboard.js') ?>"></script>
<?php include __DIR__ . '/inc/foot.php'; ?>
