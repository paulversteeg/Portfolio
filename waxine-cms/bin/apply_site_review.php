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

// China Southern: started around December 2015 (first trip to Guangzhou in January 2016,
// the second in March), finished at the end of August 2016 (Paul, from his photos and mail).
if (exec_sql("UPDATE experiences SET period = 'December 2015 – August 2016' WHERE title LIKE 'China Southern%' AND parent_id IS NULL AND period = 'February 2015 – July 2015'")) {
    echo "site review: China Southern period December 2015 – August 2016\n";
}
// China Southern: the SUS score from the test on the prototype, as in the 2018 deck.
if (exec_sql("UPDATE experiences SET work_body = REPLACE(work_body, 'The app scored 80 on the System Usability Scale', 'The prototype scored 78 on the System Usability Scale') WHERE title LIKE 'China Southern%' AND work_body LIKE '%The app scored 80 on the System Usability Scale%'")) {
    echo "site review: China Southern SUS 78\n";
}
