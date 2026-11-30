<?php
/**
 * Work page (Nov 2026): Work becomes the home page and the first menu item,
 * Thoughts moves to /thoughts, Resume joins the menu.
 *
 * Menu, from what I do to who I am:
 *   Work · Talks · Publications · Thoughts · Resume · About
 *
 * Runs from deploy.sh (and after the nightly staging refresh) and can be
 * run by hand: php bin/apply_work_updates.php. Safe to run again: every
 * step checks first and does nothing once done.
 *
 * WORK_DATA_ON: 'staging' while being reviewed, 'all' once approved for live.
 * WORK_ON: the same for the Work page and the new menu, which stay on staging
 * while the Work content is refined; the resume data below already goes live.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

const WORK_DATA_ON = 'all';
const WORK_ON  = 'all';

$env = (config()['site']['env'] ?? 'live') === 'staging' ? 'staging' : 'live';
if (WORK_DATA_ON !== 'all' && WORK_DATA_ON !== $env) { echo "apply_work_updates: not on $env yet\n"; return; }

ensure_experiences_table();

// --- Shorter menu subtitles (option A, Nov 2026; live, also without Work) ----------
// Only replaces the previous wording, so a subtitle changed in the CMS stays.
$subtitles = [
    'talks'        => ['and other stages I was on', 'I gave'],
    'publications' => ['I created',                 'I wrote'],
    'thoughts'     => ['that came to mind',         'on my mind'],
    'about'        => ['me as a design strategist', 'who I am'],
];
foreach ($subtitles as $slug => [$from, $to]) {
    if (exec_sql('UPDATE pages SET subtitle = ? WHERE slug = ? AND subtitle = ?', [$to, $slug, $from])) {
        echo "$slug: subtitle now '$to'\n";
    }
}

if (WORK_ON === 'all' || WORK_ON === $env) {
// --- Pages for Work and Thoughts ----------------------------------------------------
$newPages = [
    'work' => [
        'title'    => 'Work',
        'subtitle' => "I'm proud of",
        'body'     => '<p data-experiences="work">The Work cards are managed under Experience in the CMS: tick "Show on the Work page".</p>',
    ],
    'thoughts' => [
        'title'    => 'Thoughts',
        'subtitle' => (config()['site']['tagline'] ?? '') ?: 'that came to mind',
        'body'     => '<p>This page shows the list of Thoughts (your posts). Only its title, subtitle and place in the menu are used.</p>',
    ],
];
foreach ($newPages as $slug => $p) {
    if (!q1('SELECT id FROM pages WHERE slug = ?', [$slug])) {
        exec_sql('INSERT INTO pages (title, slug, subtitle, body_html, nav_order, in_nav) VALUES (?,?,?,?,0,1)',
            [$p['title'], $slug, $p['subtitle'], $p['body']]);
        echo "$slug: page created\n";
    }
}

// --- Menu order ---------------------------------------------------------------------
$order = ['work' => 10, 'talks' => 20, 'publications' => 30, 'thoughts' => 40, 'resume' => 50, 'about' => 60];
foreach ($order as $slug => $n) {
    $pg = q1('SELECT id, nav_order, in_nav FROM pages WHERE slug = ?', [$slug]);
    if (!$pg) { echo "$slug: no such page, skipped\n"; continue; }
    if ((int) $pg['nav_order'] !== $n || (int) $pg['in_nav'] !== 1) {
        exec_sql('UPDATE pages SET nav_order = ?, in_nav = 1 WHERE id = ?', [$n, $pg['id']]);
        echo "$slug: menu position $n\n";
    }
}

// --- The projects on Work (chosen by Paul, Nov 2026) --------------------------------
// Hertek (recent), NOC*NSF at fresk.digital, Etihad (international) and China
// Southern (strategic). Put on Work while nothing was chosen yet, or while
// the selection is still the first automatic one (the Career highlights);
// once the choice is made in the CMS on live, that choice stays. The order
// is the Experience order, newest first.
// Since Nov 2026 also the five career highlights, whose full story now lives
// on their case page (see "Full stories on Work" below).
$workPicks = [
    ['Senses',           null],
    ['Hertek%',          null],
    ['D-Connect',        null],
    ['Rocsys',           null],
    ['Ravlling',         null],
    ['NOC*NSF%',         'fresk.digital'],
    ['Etihad%',          null],
    ['China Southern%',  null],
];
$firstPicks = ['Hertek%' => null, 'NOC*NSF%' => 'fresk.digital', 'Etihad%' => null, 'China Southern%' => null];
$pickIds = function (array $picks): array {
    $ids = [];
    foreach ($picks as [$like, $employer]) {
        $sql = 'SELECT id FROM experiences WHERE title LIKE ?' . ($employer !== null ? ' AND employer = ?' : '') . ' ORDER BY sort_order LIMIT 1';
        $row = q1($sql, $employer !== null ? [$like, $employer] : [$like]);
        if ($row) $ids[] = (int) $row['id'];
    }
    sort($ids);
    return $ids;
};
$onWork     = array_map('intval', array_column(q('SELECT id FROM experiences WHERE on_work = 1 ORDER BY id'), 'id'));
$highlights = array_map('intval', array_column(q('SELECT id FROM experiences WHERE is_highlight = 1 ORDER BY id'), 'id'));
$firstSet   = $pickIds(array_map(null, array_keys($firstPicks), array_values($firstPicks)));
if (!$onWork || $onWork == $highlights || $onWork == $firstSet) {
    $ids = [];
    foreach ($workPicks as [$like, $employer]) {
        $sql = 'SELECT id, title FROM experiences WHERE title LIKE ?' . ($employer !== null ? ' AND employer = ?' : '') . ' ORDER BY sort_order LIMIT 1';
        $row = q1($sql, $employer !== null ? [$like, $employer] : [$like]);
        if (!$row) { echo "work: no project like '$like', skipped\n"; continue; }
        $ids[] = (int) $row['id'];
        exec_sql('UPDATE experiences SET on_work = 1, slug = COALESCE(slug, ?) WHERE id = ?',
            [experience_unique_slug($row['title'], (int) $row['id']), $row['id']]);
    }
    if ($ids) {
        exec_sql('UPDATE experiences SET on_work = 0 WHERE on_work = 1 AND id NOT IN (' . implode(',', $ids) . ')');
        echo 'work: ' . count($ids) . " chosen projects on Work\n";
    }
}

// --- The question each project answered (Work page, Nov 2026) -----------------------
// A first wording, drawn from the project texts; only filled where it is
// still empty, so Paul's own wording in the CMS always stays.
$questions = [
    ['NOC*NSF%',          'fresk.digital', 'How does a sports field get from plan to approval in one flow?'],
    ['NOC*NSF%',          'INFO',          'How do sport unions and municipalities find out what good, sustainable sport facilities take?'],
    ['KPN',               null,            'How does KPN stand out without competing with Apple and Google?'],
    ['Bibliotheek.nl',    null,            'How do you organise a national library around people instead of its collection?'],
    ['Randstad',          null,            'How does the work go on when someone can\'t make it?'],
    ['Oogziekenhuis%',    null,            'How do departments share what they know instead of working in silos?'],
    ['Consumentenbond',   null,            'How do you give well-founded advice without writing off the rest?'],
    ['Etihad%',           null,            'How does one design language hold up across dozens of stakeholders, three studios and four time zones?'],
    ['China Southern%',   null,            'How do you design an airline app that passengers find clear, fast and pleasant to use?'],
];
foreach ($questions as [$like, $employer, $q]) {
    $sql = "UPDATE experiences SET work_question = ? WHERE (work_question IS NULL OR work_question = '') AND title LIKE ?";
    $args = [$q, $like];
    if ($employer !== null) { $sql .= ' AND employer = ?'; $args[] = $employer; }
    if (exec_sql($sql, $args)) echo "work question: $like" . ($employer ? " ($employer)" : '') . "\n";
}

// --- Full stories on Work, short highlights on Resume (Paul, Nov 2026) ---------------
// The five career highlights had grown into full case texts. The full story
// moves to the case page (work_body); the Resume keeps three sentences: what
// it is, my role, the strongest result. Runs only while the description still
// holds the long text (its marker), so a later edit in the CMS stays.
// The short texts avoid the anchors of apply_resume_updates.php, so its
// additions never land in them again.
$stories = [
    'Senses' => [
        'marker'   => 'Prijsvrij’s idea',
        'question' => 'Can tailor-made travel in the higher segment be built on a standard package?',
        'short'    => 'A B2C e-commerce platform for tailor-made travel in the higher segment, built on a standard package with modules and connected to Amadeus. I guided the overall style, coached the designers and safeguarded the concept and scope during implementation. Senses grew to over €5 million in revenue in its first year and won the travel industry’s Start-Up of the Year Award in 2026.',
        'body'     => "<p>A launched B2C e-commerce platform to configure and book tailor-made travel in the higher segment: premium hotels, flights and options beyond the standard package, connected to Amadeus.</p>\n<p>Prijsvrij’s idea was that the higher segment wants tailor-made travel that can still be built on a standard package, extended with modules. With them we explored where technology and the existing systems set the limits, and how to meet specific wishes within them.</p>\n<p>I guided the overall style and coached the designers strategically, realised part of the UI, and safeguarded the concept and scope during implementation, including some project management.</p>\n<p>In its first year, Senses grew to over €5 million in revenue and won the travel industry’s Start-Up of the Year Award in 2026.</p>",
    ],
    'Hertek Safety' => [
        'marker'   => 'Hertek’s tools had grown over the years',
        'question' => 'How do you take the administration off a technician’s hands?',
        'short'    => 'A portal for Hertek Safety, the Dutch fire-safety company, that brings a set of separate applications together in one. I laid the foundation of the concept and the product roadmap, and still guide its direction. Technicians now walk a building once instead of three or four times, without entering measurements twice.',
        'body'     => "<p>A working product for Hertek Safety, the Dutch fire-safety company. Hertek’s tools had grown over the years into a set of separate applications with overlapping functions: a maintenance technician worked across several of them, and the information never connected, which held back growth. Bundling them into one portal cut the cost of maintaining each application separately and became a springboard for combining data.</p>\n<p>I laid the foundation of the concept, took part in the research and the concept and design of the portal, and set up the product roadmap. Now the portal grows with new features made possible by its sharpened direction, which I partly design and strategically guide.</p>\n<p>Shadowing a single inspection round showed what the workaround cost: technicians walked the building three or four times instead of once, and wrote down every measurement by hand to enter it again later. The portal guides them through what to measure and records it as they go, so the administration is taken off their hands, a job takes fewer rounds and a technician can help more customers a day.</p>",
    ],
    'Ravlling' => [
        'marker'   => 'Each feature started from a hypothesis',
        'question' => 'How do you inspire people to travel responsibly, and see it in the numbers?',
        'short'    => 'A travel inspiration platform that encourages people to travel responsibly. I helped shape the concept and branding, designed the full design system and set up a feature roadmap built on hypotheses and a KPI model. Ravlling went live at the end of 2022, was featured on PhocusWire’s Startup Stage and was nominated for the Columbus Travel Awards 2024.',
        'body'     => "<p>A travel inspiration platform that encourages people to travel responsibly. I contributed to the concept and branding, set up and designed the full design system, and shaped the feature roadmap: which functionality comes at which point in the development path, why it matters and how it shows in the numbers. Each feature started from a hypothesis and an expected effect in a KPI model, so after release we could measure whether it delivered: some assumptions didn’t hold, and some of the ways people used it surprised us.</p>\n<p>Along the way I built hands-on knowledge of affiliate marketing and of setting up and using graph databases.</p>\n<p>Ravlling went live at the end of 2022, starting with the Nordic countries, was featured on PhocusWire’s Startup Stage and was nominated for the Columbus Travel Awards 2024 as sustainable start-up of the year.</p>",
    ],
    'D-Connect' => [
        'marker'   => 'The number of trips booked through D-Connect',
        'question' => 'Why were travel advisors bypassing their own tool?',
        'short'    => 'A platform for the travel advisors of D-reizen, built around their conversation with the traveller, after advisors had been bypassing the existing tool. I did the research with a colleague, made the service blueprints and designed the platform. It went live in all D-reizen stores, advisors stopped using other tools, and the filters they use most moved up in the interface.',
        'body'     => "<p>Travel advisors were bypassing the existing tool for alternative tools. The new platform offers layered information, using the conversation between advisor and traveller at the travel agency as its guiding principle.</p>\n<p>I did the research together with a colleague, created the service blueprints and designed the platform.</p>\n<p>The number of trips booked through D-Connect was the leading measure. We worked from hypotheses and tracked which functions advisors used most, so a popular filter moved higher up in the interface.</p>\n<p>D-Connect went live in all D-reizen stores, and advisors stopped falling back on other tools: it is faster and more intuitive, with search filters that follow their conversations with travellers and layers of information that match an advisor’s expertise.</p>",
    ],
    'Rocsys' => [
        'marker'   => 'make that reliability tangible',
        'question' => 'How do you make the reliability of a charging robot tangible?',
        'short'    => 'An interface system for the charging robots of Rocsys that makes their reliability tangible: how they meet the contract, and where deviations came from. I designed it and discussed the market launch and key choices at C-level. It replaced a spreadsheet-like first version and became part of the Rocsys Portal, launched in April 2025.',
        'body'     => "<p>An interface system that gives insight into the performance of a robotic arm that charges electric cars and trucks, and the bigger picture around it: how to bring it to market and which key choices to make, discussed at C-level.</p>\n<p>For customers only one thing counts: the robot does its job, reliably. The strategic question was how to make that reliability tangible: showing how Rocsys meets the contract, and tracing deviations it didn’t cause, for instance when an operator worked outside the terms of the contract.</p>\n<p>The fleet tool replaced a spreadsheet-like first version that didn’t present the information clearly, and became part of the Rocsys Portal, launched in April 2025 within the first integrated platform for hands-free charging of autonomous vehicles, with partners such as APM Terminals.</p>",
    ],
];
foreach ($stories as $title => $s) {
    $row = q1('SELECT id, description, work_body, work_question FROM experiences WHERE title = ? ORDER BY id LIMIT 1', [$title]);
    if (!$row) { echo "story: $title not found, skipped\n"; continue; }
    if (trim((string) $row['work_question']) === '') {
        exec_sql('UPDATE experiences SET work_question = ? WHERE id = ?', [$s['question'], $row['id']]);
        echo "work question: $title\n";
    }
    if (strpos(str_replace("\r\n", "\n", (string) $row['description']), $s['marker']) === false) continue;
    if (trim((string) $row['work_body']) === '') {
        exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [$s['body'], $row['id']]);
        echo "story: $title, full text on its case page\n";
    } else {
        echo "story: $title already has a case text, kept\n";
    }
    exec_sql('UPDATE experiences SET description = ? WHERE id = ?', [$s['short'], $row['id']]);
    echo "story: $title, short text on the Resume\n";
}
// A one-line opening looks bare beside the drop cap: join it with the next paragraph.
foreach ([
    ['Hertek Safety', "Dutch fire-safety company.</p>\n<p>Hertek’s tools", 'Dutch fire-safety company. Hertek’s tools'],
    ['Ravlling',      "travel responsibly.</p>\n<p>I contributed",          'travel responsibly. I contributed'],
] as [$title, $from, $to]) {
    if (exec_sql('UPDATE experiences SET work_body = REPLACE(work_body, ?, ?) WHERE title = ? AND work_body LIKE ?', [$from, $to, $title, '%' . $from . '%'])) {
        echo "story: $title, opening joined\n";
    }
}
// Hertek: how AI speeds up the portal's growth (as told by Paul, Nov 2026).
$hertekAi = '<p>AI now speeds up how the portal grows. A request for a new feature starts with an AI-assisted intake and comes back as a scenario. The design system is fully available to AI, so prototypes are made quickly, and it becomes clear much sooner which solutions work and which don&rsquo;t.</p>';
$row = q1("SELECT id, work_body FROM experiences WHERE title = 'Hertek Safety' ORDER BY id LIMIT 1");
if ($row && strpos((string) $row['work_body'], 'AI now speeds up how the portal grows') === false) {
    $b = preg_replace('/(which I partly design and strategically guide\.<\/p>)/', '$1' . "\n" . $hertekAi, (string) $row['work_body'], 1, $n);
    if ($n) {
        exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [$b, $row['id']]);
        echo "story: Hertek, AI in how the portal grows\n";
    }
}
// FASt: fresk's product and design system for frontline work (Paul's draft, Nov 2026).
// Added once, at the top of Work and of the projects; later edits in the CMS stay.
if (!q1("SELECT id FROM experiences WHERE title = 'FASt'")) {
    $top = (int) (q1('SELECT COALESCE(MIN(sort_order), 0) AS m FROM experiences')['m']) - 1;
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, slug, description, work_question, work_body, sort_order, is_highlight, on_work)
              VALUES (?,?,?,?,?,?,?,?,?,0,1)', [
        '2026 – present',
        'fresk.digital',
        'FASt',
        'Product and design system for frontline work',
        'fast',
        'A product and design system for frontline professionals, grown from what we kept designing for Hertek Safety, Rocsys and NOC*NSF: a technician at an installation who needs to know what to do, do it safely and record it. I shaped the concept, the module structure and the design system, where one Figma file serves every client through modes for brand, content, settings and size. Onboarding a new client means filling in modes rather than redesigning screens, and a prospect sees its own product in the first conversation.',
        'What does a frontline professional at an installation need?',
        "<p>In projects for Hertek Safety, Rocsys and NOC*NSF we kept designing for the same moment: a technician standing at an installation who needs to know what to do, do it safely and record it. FASt brings that moment together in one product for frontline professionals. It is not SaaS and not off-the-shelf: it is a semi-finished product, with a custom element for every client. The Cockpit is always the starting point. Clients add the modules they need: Guided Workflow, Knowledge Centre and Object Overview.</p>\n"
      . "<p>I shaped the concept, the module structure and the FASt design system. One Figma file drives every client through four sets of variables: brand, content, settings and size. A client’s colours, typeface and corner radius live in its brand mode, its terminology in content, and its modules in settings. The token system itself never changes per client, and every colour combination is checked against WCAG AA. With AI I turn the Figma tokens, text styles and components one to one into a clickable front-end prototype.</p>\n"
      . "<p>So onboarding a new client is a matter of filling in modes rather than redesigning screens, and we can show a prospect its own product, in its own brand and language, in the first conversation.</p>\n"
      . "<p>Design decisions start in the field: gloves, poor signal, a colleague taking over halfway through a job. That is why work is split into chapters with visible progress, steps you tick off, values that can come in through IoT, and team knowledge that shows up at the exact step where it is needed. Red is reserved for deviations, so no brand gets it as an action colour.</p>",
        $top,
    ]);
    echo "fast: added at the top of Work\n";
}
if (exec_sql("UPDATE experiences SET work_question = ? WHERE title = 'FASt' AND work_question = ?", ['What does a frontline professional at an installation need?', 'What does a technician at an installation need, whatever the client?'])) {
    echo "fast: question about the frontline professional\n";
}
// Rocsys without 'tangible' on Work and its case page (Nov 2026).
if (exec_sql("UPDATE experiences SET work_question = ? WHERE title = 'Rocsys' AND work_question = ?", ['How do you show that a charging robot can be relied on?', 'How do you make the reliability of a charging robot tangible?'])) {
    echo "rocsys: question without 'tangible'\n";
}
if (exec_sql("UPDATE experiences SET work_body = REPLACE(work_body, ?, ?) WHERE title = 'Rocsys' AND work_body LIKE ?", ['how to make that reliability tangible: showing how Rocsys meets the contract', 'how to show that reliability: how Rocsys meets the contract', '%make that reliability tangible%'])) {
    echo "rocsys: case text without 'tangible'\n";
}
// Subtitles say what was delivered (Paul, Nov 2026). On the Work page they stand
// beside the panel in place of the question. Only replaces the previous wording.
foreach ([
    ['Hertek%',          'Portal',                                          'One portal for fire-safety technicians and their customers'],
    ['Ravlling%',        'Responsible travel inspiration',                  'Travel inspiration platform and design system'],
    ['D-Connect%',       'Platform for travel advisors, D-reizen',          'Advice platform for D-reizen\'s travel advisors'],
    ['Rocsys%',          'Robotic EV charging',                             'Operations interface for robotic EV charging'],
    ['NOC*NSF%',         'Inspection portal and knowledge base',            'Inspection portal and knowledge base for sports fields'],
    ['Etihad%',          'Unified Design Language',                         'Unified design language for the digital experience'],
    ['China Southern%',  'App',                                             'Booking and travel app for the domestic Chinese market'],
    ['Senses%',          'Tailor-made travel e-commerce, Prijsvrij group',  'Booking platform for tailor-made trips, Prijsvrij group'],
] as [$t, $from, $to]) {
    if (exec_sql('UPDATE experiences SET subtitle = ? WHERE title LIKE ? AND subtitle = ?', [$to, $t, $from])) {
        echo "subtitle: $t now '$to'\n";
    }
}

// D-Connect: the full case from the Discover & Strategise documents (2023) (Paul, Nov 2026).
// Earlier called the winkelboekingtool; D-Connect is the name to keep. Replaces the earlier text or a draft of this one.
$dcOn = 'staging';
if ($dcOn === 'all' || $dcOn === $env) {
    $dcBody = "<p>Travel advisors were bypassing the existing booking tool for alternative tools. The new platform offers layered information, using the conversation between advisor and traveller at the travel agency as its guiding principle.</p>\n<p>In spring 2023 we ran a Discover &amp; Strategise phase, in sessions with D-reizen and its parent Prijsvrij. I did the research together with a colleague: interviews with travel advisors, coaches, customer care and IT. The advisors&rsquo; wishes were concrete. Fill in the whole selection at once, then search. See the total price, including luggage and transfer, before entering names. Show the price per room and the airline with each flight. Give the traveller a quote, and change or cancel a booking in the same tool.</p>\n<p>That became one product vision: a user-friendly platform the travel advisor uses during the sales conversation to search and book a D-holiday package, helping to raise D-holiday bookings in the stores to 25%. Two business goals carried it: an efficient system, in input, loading time and layout, and better travel advice, through clear prices, filters, room types, airline information and photos.</p>\n<p>The service blueprint followed the traveller from before to after the visit. The traveller books an appointment online and can share holiday wishes, so the advisor prepares a first selection. In the store, accommodations appear on a map with photos and reviews, the best flight options sit side by side, and a running receipt updates the price as transfer, car rental, luggage or airport parking are added. The traveller can follow along on their own device through a shared link. Afterwards, changes, favourites and travel documents come together in the same place.</p>\n<p>The number of trips booked through D-Connect was the leading measure. We worked from hypotheses and tracked which functions advisors used most, so a popular filter moved higher up in the interface.</p>\n<p>D-Connect went live in all D-reizen stores, and advisors stopped falling back on other tools: it is faster and more intuitive, with search filters that follow their conversations with travellers and layers of information that match an advisor&rsquo;s expertise.</p>";
    exec_sql("UPDATE experiences SET work_body = ? WHERE title LIKE 'D-Connect%' AND (work_body IS NULL OR work_body = '' OR (work_body LIKE '%Travel advisors were bypassing the existing tool%' AND work_body NOT LIKE '%Discover &amp; Strategise%') OR (work_body LIKE '%Discover &amp; Strategise phase, in sessions with D-reizen%' AND work_body <> ?))", [$dcBody, $dcBody]);
}

// Rocsys: the full case from the RFI (2023), portal roadmap (2024) and Understand phase (2025) (Paul, Nov 2026).
// Replaces the earlier text or an earlier draft of this one; later CMS edits stay.
$rocOn = 'all';
if ($rocOn === 'all' || $rocOn === $env) {
    $rocBody = "<p>Rocsys, founded in 2019, builds ROC: a robot that charges electric vehicles by itself, for fleets such as trucks at container terminals. In September 2023 they asked for help with the UX and UI of their performance monitoring platform for these robots, first for their own service team and then for customers. The front end was close to a first version for fault finding.</p>\n<p>For customers only one thing counts: the robot does its job, reliably. The strategic question was how to show that reliability: how Rocsys meets the contract, and tracing deviations it didn&rsquo;t cause, for instance when an operator worked outside the terms of the contract. I designed the interface system and discussed the market launch and key choices at C-level.</p>\n<p>In 2024 we helped shape the roadmap for the Rocsys Portal. Three user groups use it: Rocsys&rsquo; own people, customers and third-party service providers, each with their own roles, from head of service and operations engineer to field service engineer and manufacturing technician. Technically it is one portal; authorisation decides what each role sees. We mapped those views along the life of a robot, from preparing a customer and site, through installation, to daily operation.</p>\n<p>The fleet tool replaced a spreadsheet-like first version that didn&rsquo;t present the information clearly, and became part of the Rocsys Portal, launched in April 2025 within the first integrated platform for hands-free charging of autonomous vehicles, with partners such as APM Terminals.</p>\n<p>In 2025 Rocsys asked us to look further ahead: to make their vision for a hands-free, effortless charging experience for the next 12 to 24 months tangible. In the Understand phase we brought together the business, human, brand and technical context, and two maturity models. Maintenance grows from reactive to prescriptive: replace component X, the technician needs skill Y, and the part is at site Z. Information grows from knowledge that is merely available to intelligent guidance, tailored to the user&rsquo;s task. A storyboard brought it down to four personas, such as the on-site operator who needs guidance during maintenance and logs what he did, and to features like maintenance alerts with a structured plan, maintenance guides and suggested solutions. The interface recognises how much someone already knows and reveals detail step by step.</p>";
    exec_sql("UPDATE experiences SET work_body = ? WHERE title = 'Rocsys' AND (work_body IS NULL OR work_body = '' OR work_body LIKE '%An interface system that gives insight into the performance%' OR (work_body LIKE '<p>Rocsys, founded in 2019%' AND work_body <> ?))", [$rocBody, $rocBody]);
    exec_sql("UPDATE experiences SET subtitle = ? WHERE title = 'Rocsys' AND subtitle = ?", ['Portal and service vision for robotic EV charging', 'Operations interface for robotic EV charging']);
}

// NOC*NSF: the full case, from the 2020-2021 origin documents to now (Paul, Nov 2026).
// Replaces the earlier one-paragraph text or an earlier draft of this one; later CMS edits stay.
$nocOn = 'all';
if ($nocOn === 'all' || $nocOn === $env) {
    $nocBody = "<p>NOC*NSF&rsquo;s sport infrastructure team wanted one digital starting point for everyone who builds, renovates, manages or runs sports facilities in the Netherlands. It had to inform, raise awareness, activate and guide people towards sustainable choices, and support certification with the NOC*NSF quality mark: a sports field built to the standards gets its approval through the platform. We kicked off at INFO in February 2021.</p>\n<p>The vision became &ldquo;the land registry of sports infrastructure&rdquo;: one single source of truth for everyone involved. A strategy pyramid tied that vision to three themes, reliability, broader information and engagement, each with its own success factors, from the use of filters and the number of facility passports to the connection of the sports unions. A roadmap in four phases set the order: reliability first, with roles and rights and test scenarios, then richer content, themes and sports clubs as a new entity, and then personalisation.</p>\n<p>Personas and a stakeholder map showed who the platform had to serve, from the core to the edges. A municipality advisor who works from a printed manual every day and wants up-to-date information she can search and filter. A tester at an inspection body who reports results in his own system and could enter his test data straight into a certification portal. A contractor who needs to know which standards apply to get his work approved. And further out, the programme board that sets the norms and the sports unions that check their discipline is taken into account.</p>\n<p>Since 2023, at fresk.digital, I have kept shaping the platform. We started by validating the current implementation and what users wanted sharpened, then set up a roadmap to tackle it in the right order and priority. Together with Virginia Rispoli I created the concept for the inspection portal: one flow that follows a sports field from plan to approval. The municipality knows what is coming, inspection bodies create and inspect the field in the same system and check it against the right standards, and the result appears in the facility passport.</p>\n<p>Over the years the focus moved with the platform: from mapping the regulations and procedures, to a certification flow that is clear from start to finish, to the knowledge base and news that keep everyone up to date.</p>";
    exec_sql("UPDATE experiences SET work_body = ? WHERE title LIKE 'NOC*NSF%' AND (work_body IS NULL OR work_body = '' OR work_body LIKE '<p>We started by validating the current implementation%' OR (work_body LIKE '<p>NOC*NSF&rsquo;s sport infrastructure team%' AND work_body <> ?))", [$nocBody, $nocBody]);
    exec_sql("UPDATE experiences SET subtitle = ? WHERE title LIKE 'NOC*NSF%' AND subtitle = ?", ['Platform for sports facilities: standards, certification and knowledge', 'Inspection portal and knowledge base for sports fields']);
}

// Etihad: the full case from the project documents (Paul, Nov 2026).
// Written while the case has no body or holds an earlier draft of this text; later CMS edits stay.
$etOn = 'all';
if ($etOn === 'all' || $etOn === $env) {
    $etBody = "<p>Etihad asked for a visually striking design language that translates its &ldquo;Choose Well&rdquo; proposition into UX, and that holds up to interpretation both inside Etihad and by the agencies and vendors who build for it. The work involved dozens of internal stakeholders and vendors, three design studios in Amsterdam, Abu Dhabi and Kolkata, and four time zones.</p>\n<p>We started with principles. Etihad&rsquo;s brand documents described the brand for print and static media. In a brainstorm with Etihad we extended them into design principles for dynamic channels: three pillars, Be welcoming, Strive for excellence and Provide guidance, each carrying values such as warm, genuine, focused, pro-active and trustworthy. For every value we described how the system behaves, how it communicates, how it looks and how it&rsquo;s built. Never ask for the sake of asking. Present one task at a time. Most people only need a fraction of the content, so make it adaptive, but always offer a way out of the content bubble. And let geometric patterns and lively colours carry the Middle Eastern heritage.</p>\n<p>The principles became one system. The Etihad Style Alignment is an atomic design system: buttons, input fields and headings as atoms, combined into molecules such as an itinerary or a booking confirmation, and into the templates of a service. Every element is defined with why and how to apply it, so a vendor can reuse instead of reinvent. It started with the first increment of the Self Service Hub and was set up to carry the next channels on the same foundation: baggage drop, the Etihad Guest environment, the midfield kiosk, in-flight entertainment and the Etihad app.</p>\n<p>To keep the system tied to real travellers, we set up an end-to-end approach for etihad.com: a strategy pyramid from vision to KPIs, personas and an experience map from destination to evaluation. Think of a family of four from Sydney who fly to London twice a year and have never flown Etihad, travelling while pregnant and wanting to sit together, next to a frequent flyer in Abu Dhabi who expects to reuse his profile and sign in quickly.</p>\n<p>The result was one design language that held up across all those stakeholders, studios and time zones, and a foundation that can grow channel by channel. I later presented the approach at a pitch session of the Master Digital Design programme.</p>";
    exec_sql("UPDATE experiences SET work_body = ? WHERE title LIKE 'Etihad%' AND (work_body IS NULL OR work_body = '' OR (work_body LIKE '<p>Etihad asked for a visually striking%' AND work_body <> ?))", [$etBody, $etBody]);
    exec_sql("UPDATE experiences SET subtitle = ? WHERE title LIKE 'Etihad%' AND subtitle = ?", ['Unified design language and design system across channels', 'Unified design language for the digital experience']);
}

// China Southern: the full case from the project documents (Paul, Nov 2026).
// Written while the case has no body or still holds an earlier draft of this text;
// later edits in the CMS stay. The domestic app, not an international one.
$czOn = 'all';
if ($czOn === 'all' || $czOn === $env) {
    $czBody = "<p>China Southern Airlines wanted a new mobile app for the domestic Chinese market, on iOS and Android, for phone and tablet. They wanted a well-thought-out app that would improve sales and the overall experience for passengers. At Mirabeau I worked on the strategy, concept and design, and ran the workshops with China Southern&rsquo;s own teams.</p>\n<p>We started with a strategy pyramid. China Southern&rsquo;s ambition, to be the most favourite airline for both passengers and employees, was translated into three pillars: service excellence, revenue growth and engagement. Each became a tactical theme with its own KPIs: more self-service, such as mobile check-in and boarding passes; higher conversion and ancillary sales; and stronger loyalty through the frequent flyer programme.</p>\n<p>Then we decided where to focus. In China Southern&rsquo;s own workshop, cheap tickets sat in the focus area. Our advice was to focus on booking, check-in, managing bookings and additional services, and to leave social features, destination information and travel history for later. Choose your battles: it became part of the first design principle.</p>\n<p>To step into the shoes of passengers, we mapped the journey in nine stages, from choosing a destination to evaluating the trip, with user needs, business goals and channels side by side: the app, the mini app, the website and social media. Persona workshops gave those needs a face. A business traveller who cares about time and miles, not price. A student who compares every fare and wants to share her status with family. And a young traveller who would love to meet new people on board. Several needs were specific to the market, such as tickets booked by a secretary or seats chosen to meet fellow travellers.</p>\n<p>Three design principles held the design together. Focus is key. Makes me feel good. And multi-dimensional, so the brand shows in every dimension of the design, not just the logo. The start screen became a clear starting point with contextual information and a no-nonsense navigation. Booking got a step-by-step flow with reassurance and clear calls to action, and the seat map became easy to use, with room to offer extras.</p>\n<p>We also looked further ahead: don&rsquo;t design for mobile, design for mobility. Mobility is about the context, not the device. The further a traveller is in the journey, the more the app knows, and the more personal and timely it can be: from dreaming about a destination with friends to a gate-change notification while having tea before boarding.</p>\n<p>Two usability tests with participants from the app&rsquo;s target groups confirmed the direction. The app scored 80 on the System Usability Scale, and users described it as clean, clear and fast. That became the basis for a second phase, focused on personalisation, ancillary sales and the frequent flyer programme.</p>";
    if (exec_sql("UPDATE experiences SET work_body = ? WHERE title LIKE 'China Southern%' AND (work_body IS NULL OR work_body = '' OR (work_body LIKE '<p>China Southern Airlines wanted a new mobile app%' AND work_body <> ?))", [$czBody, $czBody])) {
        echo "china southern: case body written\n";
    }
    exec_sql("UPDATE experiences SET work_question = ? WHERE title LIKE 'China Southern%' AND work_question = ?", ['How do you design an airline app that passengers find clear, fast and pleasant to use?', 'Do European design methods work for an airline app in China?']);
    exec_sql("UPDATE experiences SET description = REPLACE(description, 'a new international mobile app for China Southern', 'a new mobile app for China Southern on the domestic Chinese market') WHERE title LIKE 'China Southern%'");
}

// Design practice: building and leading the fresk design team (Paul, Nov 2026).
// A case on Work, second after FASt, and a career highlight on the Resume.
// Added once; later edits in the CMS stay. $designPracticeOn: 'staging' while
// being reviewed, 'all' once approved for live.
$designPracticeOn = 'all';
if (($designPracticeOn === 'all' || $designPracticeOn === $env)
    && !q1("SELECT id FROM experiences WHERE slug = 'design-practice'")) {
    $fast = q1("SELECT sort_order FROM experiences WHERE title = 'FASt' ORDER BY id LIMIT 1");
    $base = $fast ? (int) $fast['sort_order'] : (int) (q1('SELECT COALESCE(MIN(sort_order), 0) AS m FROM experiences')['m']) - 1;
    exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order > ?', [$base]);
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, slug, description, work_question, work_body, sort_order, is_highlight, on_work)
              VALUES (?,?,?,?,?,?,?,?,?,1,1)', [
        '2022 – January 2026',
        'fresk.digital',
        'Design practice',
        'Building and leading the fresk design team',
        'design-practice',
        'Building the design team of fresk.digital and its practice from scratch. We defined the human-centred designer we needed, with its competencies, a growth matrix, a design vision, critique sessions and our own review system. I led the team with questions rather than instructions, until it ran the practice itself and a colleague took over the lead in January 2026.',
        'How do you build a design team that can lead itself?',
        "<p>fresk.digital started as entrepreneurship in its purest form: taking on everything and doing everything ourselves. Slowly a design team grew around it, first from our own network and later with people from outside it. Each of them had to be taken along in the way fresk looks at its work, and find their own place in it.</p>\n"
      . "<p>Building on what we learned at Mirabeau, we defined the designer we needed: the human-centred designer, a mix of service designer, creative consultant, interaction designer and visual designer. Around that role we set out competencies, a growth matrix and a design vision for the discipline, with regular critique sessions and our own review system.</p>\n"
      . "<p>The way I led changed with the team. At first I led mostly through inspiration: taking people along in how I saw things and what was possible, and giving them a stage and room to take initiative. With designers who could already do a lot themselves, that asked for a different style, and it differed per person. I learned to ask more questions. Up front we agree on the frame, or the team sets it. After that, my job is to hold them to it, and to ask how something was thought up and what the idea behind it is. It is not about what I think, but about whether the work fits the principles we agreed on.</p>\n"
      . "<p>Handing over the lead happened in small steps. A colleague first took over the organisation of our meetings and knowledge-transfer sessions, which I had always planned and filled myself. That gave her ownership and gave me more calm. The setup proved itself: since January 2026 she leads the team, and it runs the practice by itself.</p>",
        $base + 1,
    ]);
    echo "design practice: added second on Work and as a career highlight\n";
}
// Senses last on Work and among the Resume's career highlights (Paul, Nov 2026):
// a good case, but not the most important. Keeps it after every other case on
// Work; to put it elsewhere later, remove this block first.
$sen = q1("SELECT id, sort_order FROM experiences WHERE title = 'Senses' AND on_work = 1 ORDER BY id LIMIT 1");
$last = q1("SELECT MAX(sort_order) AS m FROM experiences WHERE (on_work = 1 OR is_highlight = 1) AND title <> 'Senses'");
if ($sen && $last && (int) $sen['sort_order'] <= (int) $last['m']) {
    exec_sql('UPDATE experiences SET sort_order = ? WHERE id = ?', [(int) $last['m'] + 1, $sen['id']]);
    echo "senses: moved to the end of Work and the career highlights\n";
}
} else {
    echo "work page and menu: not on $env yet\n";
}

// --- Employer in its own field --------------------------------------------------------
// "fresk.digital · 2022 – present" becomes period "2022 – present" with
// employer "fresk.digital", shown under the period on the Resume page.
foreach (q("SELECT id, period FROM experiences WHERE employer = '' AND period LIKE '% · %'") as $e) {
    [$employer, $period] = array_map('trim', explode(' · ', $e['period'], 2));
    exec_sql('UPDATE experiences SET employer = ?, period = ? WHERE id = ?', [$employer, $period, $e['id']]);
    echo "employer: '$employer' split from the period of record {$e['id']}\n";
}

// --- Employers for the projects before fresk.digital (as told by Paul, Nov 2026) ---
// Matched on the start of the project name and, where a name occurs twice, the period.
$employers = [
    ['NOC*NSF',                  'February 2021', 'INFO'],
    ['Sevvy',                    'August 2020',   'INFO'],
    ['OV-fiets',                 null,            'INFO'],
    ['Lloyds Bank',              null,            'INFO'],
    ['Lely',                     null,            'Mirabeau'],
    ['Etihad',                   null,            'Mirabeau'],
    ['Philips',                  null,            'Mirabeau'],
    ['China Southern',           null,            'Mirabeau'],
    ['FrieslandCampina',         null,            'Mirabeau'],
    ['PARKnSHOP',                null,            'Mirabeau'],
    ['Leaseplan',                null,            'Mirabeau'],
    ['Maxeda',                   null,            'Mirabeau'],
];
foreach ($employers as [$name, $periodStart, $employer]) {
    $sql = "UPDATE experiences SET employer = ? WHERE employer = '' AND title LIKE ?";
    $args = [$employer, $name . '%'];
    if ($periodStart !== null) { $sql .= ' AND period LIKE ?'; $args[] = $periodStart . '%'; }
    if (exec_sql($sql, $args)) echo "employer: $name -> $employer\n";
}

// --- NOC*NSF twice: concept and design system at INFO, inspection portal at fresk ---
$nocOld = 'Design of a platform that informs sport unions and municipalities about the possibilities to realise a high quality and sustainable sport infrastructure, including the product roadmap.';
$nocNew = 'Concept and design system for a platform that informs sport unions and municipalities about the possibilities to realise high-quality, sustainable sport infrastructure, including the product roadmap.';
if (exec_sql('UPDATE experiences SET description = ? WHERE title LIKE ? AND description = ?', [$nocNew, 'NOC*NSF%', $nocOld])) {
    echo "noc*nsf: INFO description now about concept and design system\n";
}
$nocInfo = q1("SELECT sort_order FROM experiences WHERE title LIKE 'NOC*NSF%' AND employer = 'INFO'");
if ($nocInfo && !q1("SELECT id FROM experiences WHERE title LIKE 'NOC*NSF%' AND employer = 'fresk.digital'")) {
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, description, sort_order, is_highlight, on_work)
              VALUES (?,?,?,?,?,?,0,0)', [
        'July 2023 – present',
        'fresk.digital',
        'NOC*NSF',
        'Inspection portal and knowledge base',
        'We started by validating the current implementation of the Sport Infrastructure Platform and what users wanted sharpened, then set up a roadmap to tackle it in the right order and priority. Together with Virginia Rispoli I created the concept for the inspection portal: one flow that follows a sports field from plan to approval. The municipality knows what is coming, inspection bodies create and inspect the field in the same system and check it against the right standards, and the result appears in the facility passport. I also shaped the concept for the knowledge base.',
        (int) $nocInfo['sort_order'] - 1,
    ]);
    echo "noc*nsf: fresk.digital entry for the inspection portal added\n";
}

// --- Earlier projects with a strategic side (as told by Paul, Nov 2026) -------------
// Added once, by name. 'after' places the entry directly after an existing one in
// the date order; without it the entry goes to the end of the list.
$earlier = [
    ['KPN', 'Online experience of the future', 'Mirabeau', 'September 2013 – March 2014', 'Leaseplan',
     'KPN wanted half of all sales and service online by 2016. We designed its online experience of the future: a prototype for every device, tested with consumers and small businesses. The big question: how does KPN stand out without competing with Apple and Google? As a device-independent hub, with one personal account to manage your packages and enjoy interactive TV your way, at home or on the go.'],
    ['Bibliotheek.nl', 'National library platform', 'Mirabeau', '2012 – 2016', null,
     'The website with the most registered members in the Netherlands. The new way of organising, searching and visiting the collection put people first: how someone experiences the collection and searches in it. That meant bringing stakeholders on several levels along in a different way of thinking. A more interactive, visually stronger library raised the value of the product. That in turn shaped the subscription structure: what each subscription offers, and how you sign up for it.'],
    ['Randstad', 'Recruitment platform', 'Connect Holland', '2010 – 2012', null,
     'An extensive recruitment website, built on a sharp understanding of who it was really for. Placing seasonal workers on critical work calls for flexibility and a buffer. When someone can\'t make it, the next person is asked quickly, so the work goes on and, for example, a harvest still gets in on the day it has to.'],
    ['Oogziekenhuis Rotterdam', 'Social intranet', 'Connect Holland', '2010 – 2012', null,
     'A completely new social intranet for the Rotterdam Eye Hospital: a professional Facebook of sorts, where groups post updates and departments easily share knowledge and organisational news with each other, instead of each working in its own silo.'],
    ['Consumentenbond', 'Product comparison tool', 'Puurpxl', '2007 – 2009', null,
     'Lead designer for the website of the Dutch consumer association, including a comparison tool for the products it tests. The key was understanding why members compare, what they want to see side by side and what they want to take away from it. At the same time, the quality of the comparison had to show the value of a paid membership. The interface had to balance independence with well-founded advice: the Best Buy and Best Tested labels stand out, without writing off the other products.'],
];
foreach ($earlier as [$title, $subtitle, $employer, $period, $after, $description]) {
    if (q1('SELECT id FROM experiences WHERE title = ?', [$title])) continue;
    $prev = $after !== null ? q1('SELECT sort_order FROM experiences WHERE title LIKE ? ORDER BY sort_order LIMIT 1', [$after . '%']) : null;
    if ($prev) {
        // Make room directly after the given entry.
        exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order > ?', [$prev['sort_order']]);
        $order = (int) $prev['sort_order'] + 1;
    } else {
        $order = (int) (q1('SELECT COALESCE(MAX(sort_order), 0) AS m FROM experiences')['m']) + 10;
    }
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, description, sort_order, is_highlight, on_work)
              VALUES (?,?,?,?,?,?,0,0)', [$period, $employer, $title, $subtitle, $description, $order]);
    echo "earlier: $title ($employer) added\n";
}

// KPN: shorter, lighter text (replaces the first version where it is still in place).
if (exec_sql("UPDATE experiences SET description = ? WHERE title = 'KPN' AND description LIKE 'KPN aimed to handle half%'", ['KPN wanted half of all sales and service online by 2016. We designed its online experience of the future: a prototype for every device, tested with consumers and small businesses. The big question: how does KPN stand out without competing with Apple and Google? As a device-independent hub, with one personal account to manage your packages and enjoy interactive TV your way, at home or on the go.'])) {
    echo "kpn: description shortened\n";
}

// --- Project periods (as told by Paul, Nov 2026) -------------------------------------
foreach ([['Senses', 'May 2023 – October 2025'], ['D-Connect', 'January 2023 – January 2025'], ['Ravlling', 'February 2022 – September 2023'], ['Rocsys', 'October 2023 – November 2025']] as [$title, $period]) {
    if (exec_sql("UPDATE experiences SET period = ? WHERE title = ? AND period <> ?", [$period, $title, $period])) {
        echo "period: $title now $period\n";
    }
}

echo "apply_work_updates: done on $env\n";
