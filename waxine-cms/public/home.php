<?php
/**
 * Home page: the front door. A statement of what Paul does, then three
 * highlighted cases, then a way on to all the work at /work.
 *
 * The copy lives here for now (Dec 2026, staging). Once it settles it can
 * move to a CMS page, like the rest of the content.
 */
require_once __DIR__ . '/inc/bootstrap.php';

// The highlighted cases, in this order; any that are not on Work are skipped
// and the list is filled up from the Work order, so there are always three.
$homeCases = ['fast', 'hertek-safety', 'ravlling'];

$onWork = experiences_on_work();
$bySlug = [];
foreach ($onWork as $e) $bySlug[$e['slug']] = $e;
$picked = [];
foreach ($homeCases as $s) if (isset($bySlug[$s])) $picked[$s] = $bySlug[$s];
foreach ($onWork as $e) {
    if (count($picked) >= 3) break;
    if (!isset($picked[$e['slug']])) $picked[$e['slug']] = $e;
}

$pageTitle = 'Paul Versteeg · design strategy and research';
include __DIR__ . '/inc/head.php';
?>
<div class="home-hero">
  <p class="home-eyebrow">Paul Versteeg · design strategy and research</p>
  <h1 class="home-title">You can’t design what you’ve never seen up close.</h1>
  <p class="home-lead">I design tools for people who work with their hands: technicians, care workers, operators. It starts on the floor, next to them.</p>
</div>
<div class="content page-home">
  <h2 class="home-section">Highlighted <span class="header_subtitle">three cases, up close</span></h2>
  <?= render_work(array_values($picked)) ?>
  <p class="home-all"><a href="/work">All work</a></p>
</div>
<?php include __DIR__ . '/inc/foot.php'; ?>
