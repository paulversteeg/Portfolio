<?php
/**
 * Fixes from the site review with Paul (Dec 2026): dates, small typos and
 * consistency. Each step only changes text that still has the old value,
 * so edits made in the admin stay.
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_site_review.php.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ensure_experiences_table();

// Etihad: the work started on 13 November 2017 with the midfield self-service project
// and ran, through the unified design language, until about July 2019 (Paul, from his mail).
if (exec_sql("UPDATE experiences SET period = 'November 2017 – July 2019' WHERE title LIKE 'Etihad%' AND parent_id IS NULL AND period = 'November 2018 – July 2019'")) {
    echo "site review: Etihad period November 2017 – July 2019\n";
}
