<?php
/**
 * Home page: the front door (home.php). Work has its own page at /work.
 * Until the Work page exists, the home page keeps showing the Thoughts listing.
 */
require_once __DIR__ . '/inc/bootstrap.php';

if (!q1("SELECT id FROM pages WHERE slug = 'work'")) {
    require __DIR__ . '/thoughts.php';
    exit;
}
require __DIR__ . '/home.php';
