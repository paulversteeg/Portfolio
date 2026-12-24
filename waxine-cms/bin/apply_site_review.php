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
    // Consistency and small fixes (review, Dec 2026).
    ['competences', 'competencies'],
    ['apps that work like a sharp kitchen knife', 'apps that work like a filleting knife'],
    ['In 2016 most of what they heard from FrieslandCampina still came on paper', 'When we started, at the end of 2015, most of what they heard from FrieslandCampina still came on paper'],
    ["D-reizen's", 'D-reizen’s'], ["Etihad's", 'Etihad’s'], ["industry's", 'industry’s'], ["can't", 'can’t'],
    ['the most favourite airline', 'the favourite airline'],
    // Links from cases to Thoughts and Talks taken out again (Paul, 24 Dec 2026): only the About page links to the cases.
    ['We started with a <a href="/thoughts/a_strategic_approach_to_framing_digital_opportunities">strategy pyramid</a>.', 'We started with a strategy pyramid.'],
    ['We set it out as a <a href="/thoughts/a_strategic_approach_to_framing_digital_opportunities">pyramid</a>, from the vision', 'We set it out as a pyramid, from the vision'],
    ['a <a href="/thoughts/a_strategic_approach_to_framing_digital_opportunities">strategy pyramid</a> from vision to KPIs', 'a strategy pyramid from vision to KPIs'],
    ['I later presented the approach in a <a href="/talks">masterclass</a> for business students', 'I later presented the approach in a masterclass for business students'],
    ['I set up criteria to validate them against. Later I came back to the school to give <a href="/talks">masterclasses</a> to business students.</p>', 'I set up criteria to validate them against.</p>'],
    ['<a href="/thoughts/involve_and_succeed">User involvement</a> is part of every sprint', 'User involvement is part of every sprint'],
    ['Most of the work was <a href="/thoughts/no_real_trouble">understanding</a>.', 'Most of the work was understanding.'],
];
foreach ($fixes as [$from, $to]) {
    // Where the new text contains the old one, skip records that already have it.
    $guard = strpos($to, $from) !== false;
    foreach (['subtitle', 'description', 'work_summary', 'work_intro', 'work_body'] as $col) {
        $sql = "UPDATE experiences SET $col = REPLACE($col, ?, ?) WHERE $col LIKE BINARY ?" . ($guard ? " AND $col NOT LIKE BINARY ?" : '');
        $args = $guard ? [$from, $to, '%' . $from . '%', '%' . $to . '%'] : [$from, $to, '%' . $from . '%'];
        if (exec_sql($sql, $args)) {
            echo "site review: fixed in $col: " . mb_substr($from, 0, 50) . "…\n";
        }
    }
}

// Older Resume descriptions in the same voice as the rest: what the question was, what I did, what came out.
// Only replaced while they still start with the old text.
$rewrites = [
    ['Etihad%', 'Create a visually striking design language%',
     'One design language for Etihad that translates its “Choose Well” proposition into UX, and holds up inside Etihad and with the agencies and vendors who build for it. It started with the midfield self-service hub and grew into an atomic design system, with dozens of stakeholders, three studios in Amsterdam, Abu Dhabi and Kolkata, and four time zones.'],
    ['FrieslandCampina', 'Creation of an omni-channel strategy%',
     'For FrieslandCampina I worked on “Digitaal Dichtbij”, the digital strategy for its member dairy farmers, and the projects that came out of it: a new Melkweb, the Melk app, digital grazing registration and connecting farmers with each other. Together we decided which channel to use for which message, and we built a KPI model to measure whether it worked for the farmers and for the cooperative.'],
    ['Philips%', 'The Philips Visual Factory proof of concept%',
     'A proof of concept for the Philips factory in Drachten that shows the chain of an order at a glance: whether it will be ready in time for assembly, and where a shortage will hit. It started with shadowing team leads, planners and production managers on the shop floor.'],
    ['OV-fiets%', 'The success of Mobility as a Service%',
     'Mobility as a Service only works when the next step is there, and OV-fiets bikes often ran out. This project used machine learning to predict their availability, so the fleet could be managed better.'],
    ['Lloyds%', 'Because of a growing product portfolio%',
     'A visual upgrade of the Lloyds Bank website in the Netherlands, for a growing product portfolio. The new design kept the existing structure, made it stronger and gave it a more contemporary look.'],
    ['Lely%', 'The Trader platform connects%',
     'A platform where dairy farmers and Lely centres trade pre-owned Lely equipment, starting with reconditioned Astronaut milking robots in Europe, Canada and the US. Ads are shared on other platforms, the platform supports the whole sales journey, and it builds trust in pre-owned equipment, with room to grow to other products and a wider audience.'],
    ['Leaseplan%', 'Redesign of the Leaseplan.com website%',
     'A redesign of Leaseplan.com, which presents the global company and leads to more than 30 country websites. The design built on the new Leaseplan SME style, with components for corporate needs.'],
    ['Maxeda%', 'A fully responsive e-commerce website for the DIY market%',
     'A fully responsive e-commerce website for the DIY market, on a white-label concept for several formulas in different European countries, each with its own design for its local market. We added two delivery methods, drop shipment and home delivery, with a checkout that lets people get through quickly.'],
    ['PARKnSHOP%', 'E-commerce project for one of the biggest grocery stores%',
     'An online store for one of the biggest grocery chains in Hong Kong: responsive, with a checkout that is as quick and easy as possible and a simple language selection, designed for the local audience and built in front-end over a number of scrum sprints.'],
];
foreach ($rewrites as [$title, $old, $new]) {
    if (exec_sql('UPDATE experiences SET description = ? WHERE title LIKE ? AND parent_id IS NULL AND description LIKE ?', [$new, $title, $old])) {
        echo "site review: Resume text rewritten for " . rtrim($title, '%') . "\n";
    }
}

// Talks: the names of the schools written in full.
foreach ([['Masterclass University of applied sciences Rotterdam', 'Masterclass, Rotterdam University of Applied Sciences'],
          ['Fontys, University of applied sciences Tilburg', 'Fontys University of Applied Sciences']] as [$from, $to]) {
    foreach (['event', 'venue'] as $col) {
        if (exec_sql("UPDATE talks SET $col = REPLACE($col, ?, ?) WHERE $col LIKE BINARY ?", [$from, $to, '%' . $from . '%'])) echo "site review: talks $col: $to\n";
    }
    if (exec_sql('UPDATE pages SET body_html = REPLACE(body_html, ?, ?) WHERE body_html LIKE BINARY ?', [$from, $to, '%' . $from . '%'])) echo "site review: pages: $to\n";
}

// About and Resume pages: phone number, and links from the client list and the text to the cases.
$pageEdits = [
    ['resume', '+31 6 5052 5000', '~\+316 5052 5000~', '+31 6 5052 5000'],
    // The link from dynamic design to "Go Slow!" taken out again (24 Dec 2026).
    ['about', '', '~my early work on <a href="/thoughts/go_slow%21">dynamic design</a>~', 'my early work on dynamic design'],
    // IXDC links straight to the talk on the Talks page.
    ['about', '', '~at IXDC in Beijing I taught it~', 'at <a href="/talks#design-thinking-by-doing-2017">IXDC in Beijing</a> I taught it'],
    ['about', '', '~<a href="/talks">IXDC in Beijing</a>~', '<a href="/talks#design-thinking-by-doing-2017">IXDC in Beijing</a>'],
];
foreach (['Etihad Airways' => 'etihad-airways', 'Etihad' => 'etihad-airways', 'China Southern Airlines' => 'china-southern-airlines',
          'FrieslandCampina' => 'frieslandcampina', 'Philips' => 'philips-visual-factory', 'Hertek Safety' => 'hertek-safety',
          'Rocsys' => 'rocsys', 'NOC\*NSF' => 'noc-nsf', 'Hogeschool Rotterdam' => 'hogeschool-rotterdam',
          'D-reizen' => 'd-connect', 'Prijsvrij' => 'senses'] as $name => $slug) {
    $plain = str_replace('\*', '*', $name);
    $pageEdits[] = ['about', '>' . $plain . '</a>@' . $slug,
        '~<(a|span) class="clientreference"(?![^>]*href="/work/)[^>]*>' . $name . '</\1>~',
        '<a class="clientreference" href="/work/' . $slug . '">' . $plain . '</a>'];
}
$pages = [];
foreach ($pageEdits as [$slug, $marker, $pattern, $new]) {
    if (!isset($pages[$slug])) {
        $row = q1('SELECT id, body_html FROM pages WHERE slug = ?', [$slug]);
        if (!$row) { echo "site review: page not found: $slug\n"; continue; }
        $pages[$slug] = ['id' => $row['id'], 'body' => $row['body_html'], 'old' => $row['body_html']];
    }
    $pages[$slug]['body'] = preg_replace($pattern, $new, $pages[$slug]['body']);
}
foreach ($pages as $slug => $p) {
    if ($p['body'] !== $p['old']) {
        exec_sql('UPDATE pages SET body_html = ? WHERE id = ?', [$p['body'], $p['id']]);
        echo "site review: page $slug updated\n";
    }
}

