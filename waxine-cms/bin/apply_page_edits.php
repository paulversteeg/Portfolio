<?php
/**
 * One-time text edits on CMS pages (resume, about), December 2026.
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_page_edits.php.
 * Each edit is skipped when its marker is already on the page, so it never
 * undoes later edits made in the CMS. Edits marked 'env' => 'staging' only
 * apply on staging; set them to 'all' once approved.
 */
require_once dirname(__DIR__) . '/lib/db.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$env = (config()['site']['env'] ?? 'live') === 'staging' ? 'staging' : 'live';
echo "Environment: $env\n";

$ENTERPRISE = 'A large part of my work is enterprise UX: applications that support people in their daily work, from technicians and travel advisors to service teams.';

$edits = [
    // 1. Enterprise UX as a term (Dec 2026)
    ['page' => 'resume', 'env' => 'all', 'what' => 'skills: Enterprise UX',
     'marker' => '<li class="highlight">Enterprise UX</li>',
     'pattern' => '#(<ul class="item">\s*<li class="highlight">Service design</li>)#',
     'new' => "<ul class=\"item\">\n<li class=\"highlight\">Enterprise UX</li>\n<li class=\"location\">Tools for professionals at work, from field technicians and travel advisors to service teams</li>\n</ul>\n\$1"],
    ['page' => 'resume', 'env' => 'all', 'what' => 'profile: enterprise UX sentence',
     'marker' => 'A large part of my work is enterprise UX',
     'pattern' => '#(from first concept to launch\.)#',
     'new' => '$1 ' . $ENTERPRISE],
    // First placement on staging broke the link with "That way of thinking": take it out there.
    ['page' => 'about', 'env' => 'staging', 'what' => 'about: move enterprise UX sentence (staging cleanup)',
     'marker' => '@@never@@',
     'pattern' => '#(and connect that to what the business needs\.) A large part of my work is enterprise UX:[^.]*\.#',
     'new' => '$1'],
    ['page' => 'about', 'env' => 'all', 'what' => 'about: enterprise UX sentence',
     'marker' => 'A large part of my work is enterprise UX',
     'pattern' => '#(and strategy stays connected to what can be built\.)#',
     'new' => '$1 ' . $ENTERPRISE],
    // 2. Mobile and desktop (Dec 2026)
    ['page' => 'resume', 'env' => 'all', 'what' => 'skills: UX design for mobile and desktop',
     'marker' => 'complex mobile and desktop applications',
     'pattern' => '#<li class="location">Concepts, interaction design and design systems</li>#',
     'new' => '<li class="location">Concepts, interaction design and design systems for complex mobile and desktop applications</li>'],
    // 3 and 4. Working with developers, ways of working (Dec 2026)
    ['page' => 'resume', 'env' => 'all', 'what' => 'skills: working with developers, ways of working',
     'marker' => '<li class="highlight">Working with developers</li>',
     'pattern' => '#(<ul class="item">\s*<li class="highlight">AI in the design process</li>)#',
     'new' => "<ul class=\"item\">\n<li class=\"highlight\">Working with developers</li>\n<li class=\"location\">What is feasible, where implementation gets hard and what developers need; the structure of HTML and the basics of CSS</li>\n</ul>\n<ul class=\"item\">\n<li class=\"highlight\">Ways of working</li>\n<li class=\"location\">Agile, Scrum and SAFe (Scaled Agile)</li>\n</ul>\n\$1"],
    // 5. Design systems that language models can work with (Dec 2026)
    ['page' => 'resume', 'env' => 'all', 'what' => 'skills: AI and design systems',
     'marker' => 'set up so language models can work with them',
     'pattern' => '#<li class="location">Concepts, synthesis and living service blueprints with Claude</li>#',
     'new' => '<li class="location">Concepts, synthesis and living service blueprints with Claude, and design systems set up so language models can work with them</li>'],
    // 6. Design thinking, subtly, after the line on getting real quickly (Paul, 22 Dec 2026)
    ['page' => 'about', 'env' => 'all', 'what' => 'about: design thinking and the IXDC wallet workshop',
     'marker' => 'design thinking in practice',
     'pattern' => '#(strategy stays connected to what can be built\.)#',
     'new' => '$1 It’s design thinking in practice; at IXDC in Beijing I taught it as a hands-on workshop, from interview and sketch to a real object, one round of feedback at a time.'],
];

$pages = [];
foreach ($edits as $e) {
    if (($e['env'] ?? 'all') !== 'all' && $e['env'] !== $env) continue;
    $slug = $e['page'];
    if (!isset($pages[$slug])) {
        $row = q1('SELECT id, body_html FROM pages WHERE slug = ?', [$slug]);
        if (!$row) { echo "page not found: $slug\n"; continue; }
        $pages[$slug] = ['id' => $row['id'], 'crlf' => strpos($row['body_html'], "\r\n") !== false,
                         'body' => str_replace("\r\n", "\n", $row['body_html']), 'changed' => 0];
    }
    $p =& $pages[$slug];
    if (strpos($p['body'], $e['marker']) !== false) { echo "already done: {$e['what']}\n"; continue; }
    if (!preg_match($e['pattern'], $p['body']))     { echo "old text not found, skipped: {$e['what']}\n"; continue; }
    $p['body'] = preg_replace($e['pattern'], $e['new'], $p['body'], 1);
    $p['changed']++;
    echo "updated: {$e['what']}\n";
    unset($p);
}
foreach ($pages as $slug => $p) {
    if (!$p['changed']) continue;
    exec_sql('UPDATE pages SET body_html = ? WHERE id = ?', [$p['crlf'] ? str_replace("\n", "\r\n", $p['body']) : $p['body'], $p['id']]);
    echo "saved: $slug ({$p['changed']} changes)\n";
}
