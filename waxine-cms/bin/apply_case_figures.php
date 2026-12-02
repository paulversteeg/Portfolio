<?php
/**
 * Adds figures (image + caption) to Work cases. Runs from deploy.sh and
 * can be run by hand: php bin/apply_case_figures.php.
 *
 * Insert-only: a figure is placed after the paragraph that contains its
 * marker text, and only when that image is not in the case yet. It never
 * rewrites existing text, so edits made in the admin stay. To move or
 * remove a figure later, do it in the admin; this script will not put it
 * back as long as the image name stays somewhere in the case.
 *
 * $on per case: 'staging' while in review, 'all' once approved for live.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$env = (config()['site']['env'] ?? 'live') === 'staging' ? 'staging' : 'live';

$cases = [
    [
        'title' => 'China Southern Airlines',
        'on'    => 'all',
        'captionFixes' => [['<b>Strategy pyramid</b> (redrawn),', '<b>Strategy pyramid</b>,'],
                           // New file name, so browsers fetch the Brando version instead of a cached copy.
                           ['/assets/work/china-southern-experience-map.svg"', '/assets/work/china-southern-experience-map-v2.svg"'],
                           ['/assets/work/china-southern-experience-map-brando.svg"', '/assets/work/china-southern-experience-map-v2.svg"'],
                           ['/assets/work/china-southern-strategy-pyramid.svg"', '/assets/work/china-southern-strategy-pyramid-v2.svg"'],
                           ['/assets/work/china-southern-booking-flow.jpg"', '/assets/work/china-southern-booking-flow-v2.jpg"']],
        'figures' => [
            ['after' => 'We started with a strategy pyramid', 'src' => '/assets/work/china-southern-strategy-pyramid-v2.svg',
             'alt' => 'Strategy pyramid: the vision on top, three strategic pillars, strategic themes and tactical themes below',
             'what' => 'Strategy pyramid', 'note' => '', 'year' => '2015'],
            ['after' => 'we mapped the journey in nine stages', 'src' => '/assets/work/china-southern-experience-map-v2.svg',
             'alt' => 'Experience map: user needs and business goals along nine stages of the journey',
             'what' => 'Experience map', 'note' => '', 'year' => '2015'],
            ['after' => 'Three design principles held the design together', 'src' => '/assets/work/china-southern-booking-flow-v2.jpg',
             'alt' => 'Four app screens of the booking flow: destination, dates, travellers and seat',
             'what' => 'Booking flow', 'note' => '', 'year' => '2015'],
        ],
    ],
    [
        'title' => 'D-Connect',
        'on'    => 'all',
        // Behind the access wall since Dec 2026 (protected/work, served by public/media.php).
        'captionFixes' => [['/assets/work/d-connect-goals.svg"', '/media.php?f=d-connect-goals.svg"'],
                           ['/assets/work/d-connect-service-blueprint.svg"', '/media.php?f=d-connect-service-blueprint.svg"'],
                           ['/assets/work/d-connect-advice-platform.jpg"', '/media.php?f=d-connect-advice-platform.jpg"']],
        'figures' => [
            ['after' => 'That became one product vision', 'src' => '/media.php?f=d-connect-goals.svg',
             'alt' => 'Three goals for the platform (efficient system, better travel advice, information) with their success factors',
             'what' => 'Goals and success factors', 'note' => '', 'year' => '2023'],
            ['after' => 'The service blueprint followed the traveller', 'src' => '/media.php?f=d-connect-service-blueprint.svg',
             'alt' => 'Service blueprint of the store visit: customer, travel advisor, platform, backstage processes, backend and data',
             'what' => 'Service blueprint', 'note' => ', during the store visit', 'year' => '2023'],
            ['after' => 'D-Connect went live in all D-reizen stores', 'src' => '/media.php?f=d-connect-advice-platform.jpg',
             'alt' => 'Two screens of the platform: accommodation details with photos and price, and the booking panel with traveller details',
             'what' => 'Advice platform', 'note' => '', 'year' => '2023'],
        ],
    ],
    [
        'title' => 'Rocsys',
        'on'    => 'all',
        // Behind the access wall since Dec 2026 (protected/work, served by public/media.php).
        'captionFixes' => [['/assets/work/rocsys-robot-detail.jpg"', '/media.php?f=rocsys-robot-detail.jpg"'],
                           ['/assets/work/rocsys-portal-users.svg"', '/media.php?f=rocsys-portal-users.svg"'],
                           ['/assets/work/rocsys-maintenance-maturity.svg"', '/media.php?f=rocsys-maintenance-maturity.svg"']],
        'figures' => [
            ['after' => 'For customers only one thing counts', 'src' => '/media.php?f=rocsys-robot-detail.jpg',
             'alt' => 'Portal screen for one charging robot: photo, operational and device status, and its charging cycles with results',
             'what' => 'Robot detail', 'note' => '', 'year' => '2024'],
            ['after' => 'we helped shape the roadmap for the Rocsys Portal', 'src' => '/media.php?f=rocsys-portal-users.svg',
             'alt' => 'What Rocsys, customers and service partners do in the portal when preparing a site, during installation and in daily operation',
             'what' => 'Portal users along the life of a robot', 'note' => '', 'year' => '2024'],
            ['after' => 'Later we also explored with Rocsys', 'src' => '/media.php?f=rocsys-maintenance-maturity.svg',
             'alt' => 'Five steps of maintenance maturity: reactive, preventive, condition-based, predictive and prescriptive',
             'what' => 'Maintenance maturity', 'note' => ' (after W. Ledet)', 'year' => '2025'],
        ],
    ],
    [
        'title' => 'NOC*NSF',
        'slug'  => 'noc-nsf',      // two NOC*NSF records (INFO and fresk.digital): pick the Work case by its slug
        'on'    => 'all',
        'label' => 'NOC*NSF at INFO',   // in captions: these images are from the INFO period
        'workMeta' => 'INFO and fresk.digital · February 2021 – present',   // set once, only when empty
        'captionFixes' => [['</b>, NOC*NSF, 2021</figcaption>', '</b>, NOC*NSF at INFO, 2021</figcaption>']],
        // Behind the access wall from the start: a current client.
        'figures' => [
            // Two figures after the same paragraph: listed in reverse, as each lands right after it.
            ['after' => 'The vision became', 'src' => '/media.php?f=noc-nsf-roadmap.svg',
             'alt' => 'Roadmap in four phases with the share of reliability, broader information and engagement in each phase',
             'what' => 'Roadmap in four phases', 'note' => '', 'year' => '2021'],
            ['after' => 'The vision became', 'src' => '/media.php?f=noc-nsf-strategy-pyramid.svg',
             'alt' => 'Strategy pyramid: the land registry of sports infrastructure, a user-friendly single source of truth, three themes and their success factors',
             'what' => 'Strategy pyramid', 'note' => '', 'year' => '2021'],
            ['after' => 'Personas and a stakeholder map showed', 'src' => '/media.php?f=noc-nsf-stakeholder-map.svg',
             'alt' => 'Stakeholder map with the core, direct and indirect users of the platform around sports infrastructure',
             'what' => 'Stakeholder map', 'note' => '', 'year' => '2021'],
        ],
    ],
    [
        'title' => 'Etihad Airways',
        'on'    => 'all',
        'figures' => [
            ['after' => 'Etihad asked for a visually striking design language', 'src' => '/assets/work/etihad-channel-audit.jpg',
             'alt' => 'Sixteen Etihad websites, portals and emails side by side, each in a different style',
             'what' => 'Channel audit', 'note' => ', before the alignment', 'year' => '2018'],
            ['after' => 'We started with principles', 'src' => '/assets/work/etihad-design-principles.svg',
             'alt' => 'Three pillars (be welcoming, strive for excellence, provide guidance), their values and an example of each in practice',
             'what' => 'Design principles', 'note' => '', 'year' => '2018'],
            ['after' => 'The principles became one system', 'src' => '/assets/work/etihad-style-alignment.svg',
             'alt' => 'The Etihad Style Alignment in the centre, with the Self Service Hub built first and five next channels on the same foundation',
             'what' => 'One system, channel by channel', 'note' => '', 'year' => '2019'],
        ],
    ],
    [
        'title' => 'Ravlling',
        'on'    => 'staging',
        'figures' => [
            ['after' => 'A travel inspiration platform that encourages', 'src' => '/assets/work/ravlling-serendipity-loop.svg',
             'alt' => 'A figure-eight loop through inspire, search, consider, decide, execute and evaluate, next to the straight line from search to book that booking sites assume',
             'what' => 'How people choose a destination', 'note' => '', 'year' => '2022'],
            ['after' => 'Along the way I built hands-on knowledge', 'src' => '/assets/work/ravlling-graph-to-interface.svg',
             'alt' => 'A travel graph of destinations, regions, activities, stays and transport, translated into three steps of the interface: broad suggestions, narrower ones with surprises, and recommendations',
             'what' => 'From travel graph to interface', 'note' => '', 'year' => '2023'],
            ['after' => 'Ravlling went live', 'src' => '/assets/work/ravlling-search-path.jpg',
             'alt' => 'Three Ravlling screens: choosing preferences, destinations to explore, and a region page with places to stay',
             'what' => 'Search path', 'note' => '', 'year' => '2023'],
        ],
    ],
];

function esc_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

foreach ($cases as $c) {
    if ($c['on'] !== 'all' && $c['on'] !== $env) { echo "figures for {$c['title']}: not on {$env} yet\n"; continue; }
    $row = isset($c['slug'])
        ? q1('SELECT id, work_body FROM experiences WHERE slug = ?', [$c['slug']])
        : q1('SELECT id, work_body FROM experiences WHERE title = ?', [$c['title']]);
    if (!$row) { echo "case not found, skipped: {$c['title']}\n"; continue; }
    $body = (string) $row['work_body'];
    $added = 0;
    // Fixes first (exact strings only, nothing else in the case is touched), so a renamed
    // image is recognised below and not added a second time.
    foreach ($c['captionFixes'] ?? [] as [$old, $new]) {
        if (strpos($body, $old) !== false) { $body = str_replace($old, $new, $body); $added++; }
    }
    foreach ($c['figures'] as $f) {
        if (strpos($body, basename($f['src'])) !== false) continue;          // already there (or moved in the admin)
        $at = strpos($body, $f['after']);
        if ($at === false) { echo "marker not found in {$c['title']}: {$f['after']}\n"; continue; }
        $end = strpos($body, '</p>', $at);
        if ($end === false) { echo "no paragraph end after marker in {$c['title']}\n"; continue; }
        $end += 4;
        $fig = "\n<figure class=\"case-figure\"><img src=\"" . esc_h($f['src']) . "\" alt=\"" . esc_h($f['alt']) . "\" loading=\"lazy\">"
             . "<figcaption><b>" . esc_h($f['what']) . "</b>" . esc_h($f['note']) . ", " . esc_h($c['label'] ?? $c['title']) . ", " . esc_h($f['year']) . "</figcaption></figure>\n";
        $body = substr($body, 0, $end) . $fig . substr($body, $end);
        $added++;
    }
    // Never the same image twice: keep the first figure, drop later copies.
    foreach ($c['figures'] as $f) {
        $name = preg_quote(basename($f['src']), '~');
        $seen = false;
        $body = preg_replace_callback('~\n?<figure class="case-figure"><img src="[^"]*' . $name . '".*?</figure>\n?~s',
            function ($m) use (&$seen, &$added) { if (!$seen) { $seen = true; return $m[0]; } $added++; return "\n"; }, $body);
    }
    if (!empty($c['workMeta'])) {
        ensure_experiences_table();
        exec_sql("UPDATE experiences SET work_meta = ? WHERE id = ? AND (work_meta IS NULL OR work_meta = '')", [$c['workMeta'], $row['id']]);
    }
    if ($added) {
        exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [$body, $row['id']]);
        echo "figures added or captions fixed in {$c['title']}: {$added}\n";
    }
}
