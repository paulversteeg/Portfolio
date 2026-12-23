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

// Monsanto (Mirabeau, 2017): kept in the CMS as a hidden record, not shown on the site (Paul, Dec 2026).
if (!q1("SELECT id FROM experiences WHERE title = 'Monsanto'")) {
    $at = q1("SELECT sort_order FROM experiences WHERE slug = 'hogeschool-rotterdam'");
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, description, sort_order, is_highlight, on_work, is_hidden) VALUES (?,?,?,?,?,?,0,0,1)', [
        '2017', 'Mirabeau', 'Monsanto', 'Business-to-business opportunities',
        'On the side, as a lead: helped identify new business-to-business opportunities in Monsanto’s portfolio, around irrigation checked with drones, and guided the design process and its quality.',
        $at ? (int) $at['sort_order'] : 999,
    ]);
    echo "site review: Monsanto kept as a hidden record\n";
}

// Text corrections from Paul (Dec 2026), replaced wherever they occur in an experience.
$fixes = [
    // Etihad: he presented it to business students at Rotterdam University of Applied Sciences.
    ['I later presented the approach at a pitch session of the Master Digital Design programme.',
     'I later presented the approach in a masterclass for business students at Rotterdam University of Applied Sciences.'],
    // D-Connect: research with a colleague, design and stakeholder management.
    ['I did the research with a colleague, made the service blueprints and designed the platform.',
     'I did the research with a colleague, made the service blueprints, designed the platform and managed the stakeholders.'],
    ['At fresk.digital I did the research with a colleague, shaped the product vision and guided the design, from the first sessions to the launch in the stores.',
     'At fresk.digital I did the research with a colleague, designed the platform and managed the stakeholders, from the first sessions to the launch in the stores.'],
    // Senses: took over from the colleagues who set the concept and brand; booking flow, CMS and alignment with Amadeus.
    ['I guided the overall style, coached the designers and safeguarded the concept and scope during implementation.',
     'I took over from the colleagues who had set the concept and the brand, designed the booking flow through the application, set up the CMS with the developer, and kept scope and implementation on track between the client and Amadeus.'],
    ['At fresk.digital I guided the concept, the brand and the overall style, coached the designers and designed part of the interface.',
     'At fresk.digital I took over the design from the colleagues who had set the concept and the brand, and focused on the booking flow, the set-up of the CMS and a lot of alignment on scope and on what Amadeus could and couldn’t do.'],
    // In the full cases behind the wall.
    ['I did the research together with a colleague: interviews with travel advisors, coaches, customer care and IT.',
     'I did the research together with a colleague: interviews with travel advisors, coaches, customer care and IT. I designed the platform and managed the stakeholders, working closely with our developer.'],
    ['I guided the overall style and coached the designers strategically, realised part of the UI, and safeguarded the concept and scope during implementation, including some project management.',
     'I took over from the colleagues who had set the concept and the brand, and focused on the booking flow through the application. With the developer I set up the CMS, and I did a lot of alignment on scope and on how things had to be built, because what Amadeus said it could and couldn’t do kept shifting. It took a lot of work, but we got there.'],
    // Names of the colleagues, with Paul's permission (Dec 2026).
    ['I did the research together with a colleague: interviews', 'I did the research together with my colleague Joy Jansen: interviews'],
    ['working closely with our developer.', 'working closely with our developer Sanjay Twisk.'],
    ['I did the research with a colleague, made the service blueprints', 'I did the research with Joy Jansen, made the service blueprints'],
    ['At fresk.digital I did the research with a colleague, designed the platform', 'At fresk.digital I did the research with Joy Jansen, designed the platform'],
    ['I took over from the colleagues who had set the concept and the brand, and focused', 'I took over from Vera Rademaker and John Somers, who had set the concept and the brand, and focused'],
    ['With the developer I set up the CMS,', 'With developer Péter Pallagi I set up the CMS,'],
    ['I took over from the colleagues who had set the concept and the brand, designed the booking flow through the application, set up the CMS with the developer,', 'I took over from Vera Rademaker and John Somers, who had set the concept and the brand, designed the booking flow through the application, set up the CMS with developer Péter Pallagi,'],
    ['At fresk.digital I took over the design from the colleagues who had set the concept and the brand,', 'At fresk.digital I took over the design from Vera Rademaker and John Somers, who had set the concept and the brand,'],
];
foreach ($fixes as [$from, $to]) {
    foreach (['description', 'work_summary', 'work_intro', 'work_body'] as $col) {
        if (exec_sql("UPDATE experiences SET $col = REPLACE($col, ?, ?) WHERE $col LIKE ? AND $col NOT LIKE ?", [$from, $to, '%' . $from . '%', '%' . $to . '%'])) {
            echo "site review: fixed in $col: " . mb_substr($from, 0, 50) . "…\n";
        }
    }
}
