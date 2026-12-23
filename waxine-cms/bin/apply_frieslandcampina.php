<?php
/**
 * FrieslandCampina on Work (Dec 2026): one main case for the digital strategy
 * "Digitaal Dichtbij", with five sub-cases for the projects that came out of it.
 * Written from Paul's account and the project decks (Mirabeau, 2016 – 2018).
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_frieslandcampina.php.
 * Safe to run again: the main case is only rewritten while it still has the
 * old short text, and sub-cases are only added when missing, so edits made
 * in the admin stay.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ensure_experiences_table();

function fc_fig(string $file, string $alt, string $what, string $year, bool $narrow = false): string
{
    $e = fn ($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    return "\n<figure class=\"case-figure" . ($narrow ? ' case-figure--narrow' : '') . "\"><img src=\"/assets/work/{$e($file)}\" alt=\"{$e($alt)}\" loading=\"lazy\">"
         . "<figcaption><b>{$e($what)}</b>, FrieslandCampina, {$e($year)}</figcaption></figure>\n";
}

// --- The main case ------------------------------------------------------------------
$main = q1("SELECT * FROM experiences WHERE title = 'FrieslandCampina' AND parent_id IS NULL ORDER BY id LIMIT 1");
if (!$main) { echo "frieslandcampina: main record not found, skipped\n"; return; }

$mainBody =
    "<p>FrieslandCampina is owned by its dairy farmers: the farmers who deliver the milk are also its members. In 2016 most of what they heard from FrieslandCampina still came on paper: the “Melkbrief”, a magazine and a letter for every meeting. Farmers valued that. But the rules around milk quality, sustainability and grazing kept growing and getting more complex, and at some point paper could no longer keep up. It couldn’t show the content well enough, and above all it couldn’t show it per farmer. A farmer without grazing doesn’t need to read about grazing, but doing that on paper would take far too many versions. Digital was what made that possible. There were digital newsletters, but hardly anyone read them, and Melkweb, the members’ website, was an outdated intranet with a marketplace on the side.</p>\n"
  . "<p>Together with my colleague Thomas Hamer at Mirabeau I was asked to find out what digital should mean for these farmers in the years ahead. We started by listening. We interviewed people across the cooperative’s office and four dairy farmers, from a young successor building a bigger barn to a couple running a data-driven farm with a milking robot. In workshops we mapped six customer journeys, each a typical need on its own timescale: checking the latest milk deliveries every few days, applying the phosphate rules, improving milk quality, working with the sustainability programme Foqus planet, expanding the farm and, in the end, handing it over. Then we put every channel side by side: paper, the phone, the field adviser at the kitchen table and the website. For each we looked at how much farmers valued it and how often they used it. Paper scored high on appreciation and low on frequency; the website the other way round. Two things farmers told us stuck: most of what FrieslandCampina sent felt nice to have rather than need to have, and a farmer listens to other farmers more than to the cooperative. The question became where “click” should sit in that mix, and which conversations could move online without losing the personal touch.</p>"
  . fc_fig('fc-channel-mix.svg', 'Channel mix: paper, face to face, phone, click and external sources plotted on appreciation against frequency of use', 'Channel mix', '2016')
  . "<p>That became the strategy “Digitaal Dichtbij”, digitally close: reduce the distance, increase the frequency and speed up online for the front runners among the dairy farmers. Melkweb had to change from a static, sender-driven site for tasks into a personal, contextual landscape across channels. We set it out as a pyramid, from the vision down to pillars, functional requirements, domains and projects, and tied it to four goals: easy to use, relevant, connecting and service-oriented. The roadmap ran in four steps: first optimise Melkweb, then personalise with an app, then differentiate by farm profile and context, and finally connect farmers, advisers, FrieslandCampina and outside sources.</p>"
  . fc_fig('fc-strategy-pyramid.svg', 'Strategy pyramid: vision Digitaal Dichtbij, pillars, functional requirements, domains such as Melkweb and apps, and projects', 'Strategy pyramid', '2016')
  . "<p>One image helped everyone understand the landscape. Melkweb became the Swiss army knife, where a farmer finds everything in one place. Next to it came apps that work like a sharp kitchen knife: one tool for one job, such as checking the quality of the milk that was just collected.</p>"
  . fc_fig('fc-digital-landscape.svg', 'Sketch of the digital landscape: Melkweb in the centre with apps such as the Melk app orbiting around it', 'Digital landscape', '2016')
  . "<p>What held it all together was being close to the farmers ourselves. In every project we visited farms, walked along with farmers, put sketches in front of them and tested concepts before they were built. Inside FrieslandCampina we worked bottom-up, with people from the front office, back office, field service, ICT, quality, finance and communication. That way the strategy was not a document on a shelf, but a roadmap of projects that people recognised.</p>"
  . fc_fig('fc-sessions-collage.webp', 'Seven photos of working sessions with FrieslandCampina teams, a farm visit in a cow barn and a members’ meeting', 'Sessions and farm visits', '2016 – 2017')
  . "<p>The strategy turned into five projects, each with its own page below: the new Melkweb, the Melk app, digital grazing registration, connecting farmers with each other, and measuring whether it all worked.</p>";

if (strpos((string) $main['work_body'], 'digitally close') === false) {
    $top = q1("SELECT sort_order FROM experiences WHERE title = 'Etihad Airways' AND on_work = 1 ORDER BY id LIMIT 1");
    if (!$main['on_work'] && $top) {
        // On Work just before Etihad: the Mirabeau cases in time order, newest first.
        exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order >= ?', [(int) $top['sort_order']]);
        exec_sql('UPDATE experiences SET sort_order = ? WHERE id = ?', [(int) $top['sort_order'], $main['id']]);
    }
    exec_sql('UPDATE experiences SET period = ?, subtitle = ?, slug = ?, on_work = 1, work_question = ?, work_intro = ?, work_body = ? WHERE id = ?', [
        'December 2015 – March 2019',
        '“Digitaal Dichtbij”: digital strategy for a dairy cooperative',
        'frieslandcampina',
        'What should digital mean for the dairy farmers of a cooperative?',
        'FrieslandCampina wanted to inform and serve its member dairy farmers digitally instead of on paper. At Mirabeau I developed the digital strategy Digitaal Dichtbij with a colleague, and guided the projects that came out of it: a new members’ portal, apps and a way to measure success.',
        $mainBody,
        $main['id'],
    ]);
    echo "frieslandcampina: main case written and on Work\n";
}

// Weidegang: what we found first (the paper card and the 2016 browser application side by side),
// then the approach, the app itself, and a closing line (Paul, Dec 2026).
define('FC_WEIDEGANG_BODY',
    "<p>Farmers who promise grazing, weidegang, let their cows into the meadow for at least 120 days and 720 hours a year, and they have to record it. When we started in 2017, 95% of them still did that by putting crosses on a paper farm card. A browser application had existed since 2016, but only 5% of the grazing farms used it: a long table of days with no planning in it, separate from everything else a farmer did online.</p>\n"
  . "<div class=\"case-figure-pair\">"
  . fc_fig('fc-weidegang-card-2015.jpg', 'A worn paper farm card with a cross for every day of grazing', 'The paper farm card', '2015', true)
  . fc_fig('fc-weidegang-web-2016c.jpg', 'The 2016 browser application: a table of every day of the year, with the totals of days and hours at the top', 'The browser application', '2016', true)
  . "</div>\n"
  . "<p>We started from four principles. Grazing should be presented as something positive, not as one more obligation. Planning it should be simple and lower the paperwork. It should live where farmers already are, in Melkweb. And an app is a tool for on the go, mainly for the digital front runners.</p>\n"
  . "<p>That gave two steps. First, grazing moved into the new Melkweb, with a calendar to plan ahead, a week overview to adjust, the progress against the contract, and room for full and partial grazing. Then came the Weidegang app. Where Melkweb is the Swiss army knife, the app is the filleting knife: one task, done well. A farmer updates the planning he already made, sees today&rsquo;s grazing times and his progress in days and hours, gets a notification based on the weather and his farm, and can use it offline in the field.</p>"
  . fc_fig('fc-weidegang-app-phone.png', 'The Weidegang app: today’s grazing times and the progress in days and hours against the contract', 'Weidegang app', '2017', true)
  . "<p>The farm card did one thing: keep count. The app keeps count as well, but it also helps a farmer plan and shows him where he stands, in the same place as the rest of his work with the cooperative. It was also the first app we measured with the KPI model, see <a href=\"/work/frieslandcampina-kpi\">Measuring success</a>.</p>");

// --- The sub-cases --------------------------------------------------------------------
$subs = [
    [
        'slug' => 'frieslandcampina-melkweb',
        'title' => 'Melkweb',
        'subtitle' => 'The members’ portal as a Swiss army knife',
        'period' => '2016 – 2017',
        'body' =>
            "<p>Melkweb was already the place where farmers checked their milk deliveries and the requirements of Foqus planet, the cooperative’s quality and sustainability programme. So instead of starting something new, we rebuilt Melkweb as the centre of the digital landscape: deliveries, messages, meetings, news, knowledge and, later, grazing, all in one place.</p>"
          . fc_fig('fc-melkweb-tablet.png', 'Melkweb login screen on a tablet, with cows in a meadow in the background', 'Melkweb on a tablet', '2017')
          . "<p>We defined the first lovable version in short steps: desk research, a team brainstorm, input and feedback from farmers on sketches, a creative brief and a set of design principles. The farmer’s world had to set the tone, and function came before form: Melkweb is a no-nonsense tool and a communication channel at the same time.</p>\n"
          . fc_fig('fc-melkweb-news-knowledge.svg', 'Wireframes of news, knowledge base and farmers’ opinion pages, linked to each other', 'News, knowledge and opinion', '2016')
          . "<p>The core of the new Melkweb was the link between news, knowledge and opinion. News is current: farmers can like it, react and react to each other. The knowledge base holds facts, so there are no likes there; popularity does not make a fact more true. And with “farmers speak” a dairy farmer can write a piece or ask colleagues a question himself, by farmers for farmers, moderated where needed. Each type links to the others, so a news item leads to the background knowledge and to what colleagues think of it.</p>",
    ],
    [
        'slug' => 'frieslandcampina-melk-app',
        'title' => 'Melk app',
        'subtitle' => 'The quality of every milk delivery, in your pocket',
        'period' => '2016 – 2017',
        'body' =>
            "<p>Quality is what sets FrieslandCampina apart in the market, and the farmer is the one who can steer it. Yet the results of his milk deliveries reached him late and in pieces. The brief for the Melk app was simple: tell the digital front runner among dairy farmers about his latest deliveries and their quality, so he can adjust his business in time.</p>\n"
          . "<p>The app does one thing well. It shows the values of the last deliveries, such as protein, fat, lactose, urea and cell count, with trends over time. It sends a notification when new results are in, or when something is off, and it works offline in the barn. From there a farmer can contact the right person directly or ask for an extra sample.</p>"
          . fc_fig('fc-melkapp-sketch.png', 'Hand-drawn sketch of the app showing the values of a milk delivery, used in conversations with farmers', 'Sketches with farmers', '2016', true)
          . "<p>We put sketches in front of farmers early, to learn how they read the values and what they needed at which moment. Design principles kept the design honest: data-driven and functional, but also clean and rich in detail.</p>\n<p>At FrieslandCampina everyone knew the phrase “van gras tot glas”: from the grass to the glass of milk. For this app we said it was really “van gras tot tank”, from the grass to the milk tank on the farm. That is the part the farmer takes care of himself; from the tank onwards, FrieslandCampina takes over. So the images show the farmer’s own world, from grass to tank.</p>"
          . "\n<figure class=\"case-figure case-figure--row\"><div class=\"case-figure-row\"><img src=\"/assets/work/fc-melkapp-screen-1.jpg\" alt=\"App screen: a notification that the new milk deliveries are in and the protein content is off\" loading=\"lazy\"><img src=\"/assets/work/fc-melkapp-screen-2.jpg\" alt=\"App screen: the overview of the latest delivery, with quantity, protein, fat, lactose, urea and cell count\" loading=\"lazy\"><img src=\"/assets/work/fc-melkapp-screen-3.jpg\" alt=\"App screen: a trend chart of urea compared with protein\" loading=\"lazy\"></div><figcaption><b>Melk app</b>, FrieslandCampina, 2017</figcaption></figure>\n"
          . "<p>The Melk app went live for member dairy farmers in the Netherlands, Germany and Belgium. It was one of the first projects of the strategy to launch, and it gave the rest of the roadmap a running start.</p>",
    ],
    [
        'slug' => 'frieslandcampina-weidegang',
        'title' => 'Weidegang',
        'subtitle' => 'Recording grazing without the paper farm card',
        'period' => '2017',
        'body' => FC_WEIDEGANG_BODY,
    ],
    [
        'slug' => 'frieslandcampina-verbinden',
        'title' => 'Verbinden',
        'subtitle' => 'Connecting farmers with the cooperative and each other',
        'period' => '2016 – 2017',
        'body' =>
            "<p>A cooperative runs on its members feeling part of it. That is why connecting was one of the four goals of the strategy. We described it in four layers: I work with FrieslandCampina; I work with other dairy farmers; together we take the cooperative further; and we feel like a community that shares core values.</p>\n"
          . "<p>For each layer we worked out features, from reading and liking news to comparing yourself with your region, voting online and signing up for a members’ meeting in someone’s living room. Together with FrieslandCampina we chose which of them would come first in the new Melkweb.</p>"
          . fc_fig('fc-connect-layers.svg', 'Overview of features across the four layers of connecting, marked as in scope for the new Melkweb or for later', 'Four layers of connecting', '2016')
          . "<p>In 2017 we built the next roadmap bottom-up. We spoke one on one with a representative of every team, held a brainstorm on trends and one on priorities, and scored every idea on business value, frequency, appreciation, urgency, measurability and organisational impact.</p>"
          . fc_fig('fc-priority-wall-photo.jpg', 'A wall with sticky notes and coloured dots from the prioritisation session', 'Prioritisation session', '2017')
          . "<p>Our advice to the management team was six themes: chat with FrieslandCampina, uploading documents for registration, livestreams of meetings, an online community, a feedback tool, and “from grass to glass”, which shows a farmer where the milk of each delivery goes and which product it becomes.</p>"
          . fc_fig('fc-grass-to-glass-sketch.png', 'Sketch of From grass to glass: a delivery followed from collection to factory and the products it was made into', 'From grass to glass', '2017'),
    ],
    [
        'slug' => 'frieslandcampina-kpi',
        'title' => 'Measuring success',
        'subtitle' => 'A KPI model and user involvement for the whole landscape',
        'period' => '2018',
        'body' =>
            "<p>By 2018 the landscape had grown: Melkweb, the Melk app and the Weidegang app. The question became whether it actually worked for the farmers and for the cooperative. In a session with FrieslandCampina we worked on two things: involving users in every step, and measuring success.</p>\n"
          . "<p>We work in a growth loop: define the goal, understand, concept, production and measure, and then round again. User involvement is part of every sprint, through usability tests and a panel of farmers, including young farmers and members of the district councils.</p>\n"
          . "<p>For measuring we built a KPI model on the four goals of the strategy. Each goal has success factors, each success factor strategic KPIs that say whether you succeed, tactical KPIs that show where to improve, and other metrics that help explain. A good KPI is relevant, simple enough to explain in two minutes, available in time and immediately useful. After a baseline measurement you set targets; only then do you know whether you are doing well.</p>"
          . fc_fig('fc-kpi-model.svg', 'KPI model: the four goals easy to use, relevant, connecting and service-oriented, each with success factors and KPIs', 'KPI model', '2018')
          . fc_fig('fc-impact-matrix.svg', 'Impact matrix: goals, strategies, strategic and tactical KPIs with targets, and segments', 'Impact matrix', '2018')
          . "<p>We made it concrete for the Weidegang app, in five steps: write a measurement plan, make the data measurable, make it visible in a dashboard, set the norm, and make the data part of daily work. And a few rules for the team: every increment has a definition of success, measuring is part of refinement, and analytics is a task in every story rather than a separate story that sinks to the bottom of the backlog.</p>",
    ],
];

// Weidegang rewritten once with the new layout; later edits in the admin stay.
exec_sql("UPDATE experiences SET work_body = ? WHERE slug = 'frieslandcampina-weidegang' AND work_body NOT LIKE '%fc-weidegang-app-phone.png%' AND work_body NOT LIKE '%fc-weidegang-card-2015.jpg%'", [FC_WEIDEGANG_BODY]);

$order = 0;
foreach ($subs as $sub) {
    $order++;
    if (q1('SELECT id FROM experiences WHERE slug = ?', [$sub['slug']])) continue;
    exec_sql('INSERT INTO experiences (period, employer, title, subtitle, slug, description, work_body, sort_order, is_highlight, on_work, parent_id)
              VALUES (?,?,?,?,?,?,?,?,0,0,?)', [
        $sub['period'], 'Mirabeau', $sub['title'], $sub['subtitle'], $sub['slug'],
        $sub['subtitle'] . '.', $sub['body'], $order, $main['id'],
    ]);
    echo "frieslandcampina: sub-case {$sub['title']} added\n";
}

// Dec 2026: drawn diagrams instead of deck slides, tighter crops; only the file names
// and one sentence change, so edits in the admin stay.
$fcSwap = [
    ['fc-channel-mix.jpg', 'fc-channel-mix.svg'],
    ['fc-strategy-pyramid.jpg', 'fc-strategy-pyramid.svg'],
    ['fc-digital-landscape.jpg', 'fc-digital-landscape.svg'],
    ['fc-sessions.jpg', 'fc-sessions-photos.png'],
    ['fc-melkweb-login.jpg', 'fc-melkweb-tablet.png'],
    ['fc-melkweb-news-knowledge.jpg', 'fc-melkweb-news-knowledge.svg'],
    ['fc-melkapp-sketches.jpg', 'fc-melkapp-sketch.png'],
    ['fc-melkapp-design.jpg', 'fc-melkapp-screens.png'],
    ['fc-connect-scope.jpg', 'fc-connect-layers.svg'],
    ['fc-priority-wall.jpg', 'fc-priority-wall-photo.jpg'],
    ['fc-grass-to-glass.jpg', 'fc-grass-to-glass-sketch.png'],
    ['fc-kpi-model.jpg', 'fc-kpi-model.svg'],
    ['fc-impact-matrix.jpg', 'fc-impact-matrix.svg'],
    ['fc-weidegang-card.png', 'fc-weidegang-card-2015.jpg'],
    ['fc-weidegang-card-framed.jpg', 'fc-weidegang-card-2015.jpg'],
    ['fc-weidegang-web-2016b.jpg', 'fc-weidegang-web-2016c.jpg'],
    ['fc-weidegang-web-2016.jpg', 'fc-weidegang-web-2016c.jpg'],
    ['fc-sessions-photos.png', 'fc-sessions-collage.webp'],
    ['We started by putting every channel side by side: paper,', 'We started by listening. We interviewed people across the cooperative’s office and four dairy farmers, from a young successor building a bigger barn to a couple running a data-driven farm with a milking robot. In workshops we mapped six customer journeys, each a typical need on its own timescale: checking the latest milk deliveries every few days, applying the phosphate rules, improving milk quality, working with the sustainability programme Foqus planet, expanding the farm and, in the end, handing it over. Then we put every channel side by side: paper,'],
    ['Paper scored high on appreciation and low on frequency; the website the other way round. The question became', 'Paper scored high on appreciation and low on frequency; the website the other way round. Two things farmers told us stuck: most of what FrieslandCampina sent felt nice to have rather than need to have, and a farmer listens to other farmers more than to the cooperative. The question became'],
    ['and tied it to four goals: easy to use, relevant, connecting and service-oriented.</p>', 'and tied it to four goals: easy to use, relevant, connecting and service-oriented. The roadmap ran in four steps: first optimise Melkweb, then personalise with an app, then differentiate by farm profile and context, and finally connect farmers, advisers, FrieslandCampina and outside sources.</p>'],
    ['Design principles kept the design honest: data-driven and functional, but also clean and rich in detail, with the farmer’s own surroundings, from grass to tank, in the images.</p>', 'Design principles kept the design honest: data-driven and functional, but also clean and rich in detail.</p><p>At FrieslandCampina everyone knew the phrase “van gras tot glas”: from the grass to the glass of milk. For this app we said it was really “van gras tot tank”, from the grass to the milk tank on the farm. That is the part the farmer takes care of himself; from the tank onwards, FrieslandCampina takes over. So the images show the farmer’s own world, from grass to tank.</p>'],
    ['Photos of working sessions with FrieslandCampina teams', 'Seven photos of working sessions with FrieslandCampina teams'],
    ['FrieslandCampina is a cooperative: the dairy farmers who deliver the milk are also its members. In 2016 the cooperative still informed them mostly on paper, with a printed milk letter, a magazine and letters for every meeting. The farmers valued that, but printing kept getting more expensive and the rules around milk, sustainability and grazing kept getting more complex. There were digital newsletters too, but hardly anyone read them, and Melkweb, the members’ website, was an outdated intranet with a marketplace on the side.', 'FrieslandCampina is owned by its dairy farmers: the farmers who deliver the milk are also its members. In 2016 most of what they heard from FrieslandCampina still came on paper: the “Melkbrief”, a magazine and a letter for every meeting. Farmers valued that. But the rules around milk quality, sustainability and grazing kept growing and getting more complex, and at some point paper could no longer keep up. It couldn’t show the content well enough, and above all it couldn’t show it per farmer. A farmer without grazing doesn’t need to read about grazing, but doing that on paper would take far too many versions. Digital was what made that possible. There were digital newsletters, but hardly anyone read them, and Melkweb, the members’ website, was an outdated intranet with a marketplace on the side.'],
    ['That became the strategy Digitaal Dichtbij, digitally close:', 'That became the strategy “Digitaal Dichtbij”, digitally close:'],
    ['One overview showed which of them were part of the new Melkweb and which were for later.', 'Together with FrieslandCampina we chose which of them would come first in the new Melkweb.'],
    ['<figure class="case-figure"><img src="/assets/work/fc-melkapp-sketch.png', '<figure class="case-figure case-figure--narrow"><img src="/assets/work/fc-melkapp-sketch.png'],
];
foreach (q("SELECT id, work_body FROM experiences WHERE slug LIKE 'frieslandcampina%'") as $r) {
    $b = (string) $r['work_body'];
    foreach ($fcSwap as [$from, $to]) $b = str_replace($from, $to, $b);
    if ($b !== (string) $r['work_body']) { exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [$b, $r['id']]); echo "frieslandcampina: images updated in #{$r['id']}\n"; }
}
exec_sql("UPDATE experiences SET subtitle = ? WHERE slug = 'frieslandcampina' AND subtitle NOT LIKE '%“Digitaal Dichtbij”%'", ['“Digitaal Dichtbij”: digital strategy for a dairy cooperative']);

// Melkweb: the news/knowledge/opinion diagram sits before the paragraph about it, so the page ends with text.
$mw = q1("SELECT id, work_body FROM experiences WHERE slug = 'frieslandcampina-melkweb'");
if ($mw && preg_match('~(<p>The core of the new Melkweb.*?</p>)\s*(<figure class="case-figure"><img src="/assets/work/fc-melkweb-news-knowledge\.svg".*?</figure>)~s', $mw['work_body'], $m)) {
    exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [str_replace($m[0], $m[2] . "\n" . $m[1], $mw['work_body']), $mw['id']]);
    echo "frieslandcampina: Melkweb diagram moved up\n";
}

// Melk app: the three screens as one row on the grid, each its own image.
$ma = q1("SELECT id, work_body FROM experiences WHERE slug = 'frieslandcampina-melk-app'");
if ($ma && preg_match('~<figure class="case-figure[^"]*"><img src="/assets/work/fc-melkapp-(?:screens\.png|three-screens\.webp)".*?</figure>~s', $ma['work_body'], $m)) {
    exec_sql('UPDATE experiences SET work_body = ? WHERE id = ?', [str_replace($m[0], '<figure class="case-figure case-figure--row"><div class="case-figure-row"><img src="/assets/work/fc-melkapp-screen-1.jpg" alt="App screen: a notification that the new milk deliveries are in and the protein content is off" loading="lazy"><img src="/assets/work/fc-melkapp-screen-2.jpg" alt="App screen: the overview of the latest delivery, with quantity, protein, fat, lactose, urea and cell count" loading="lazy"><img src="/assets/work/fc-melkapp-screen-3.jpg" alt="App screen: a trend chart of urea compared with protein" loading="lazy"></div><figcaption><b>Melk app</b>, FrieslandCampina, 2017</figcaption></figure>', $ma['work_body']), $ma['id']]);
    echo "frieslandcampina: Melk app screens as a row\n";
}

// Period from Paul (Dec 2026): first correspondence December 2015, work ran until March 2019.
exec_sql("UPDATE experiences SET period = 'December 2015 – March 2019' WHERE slug = 'frieslandcampina' AND period = '2016 – 2018'");

