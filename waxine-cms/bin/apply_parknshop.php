<?php
/**
 * PARKnSHOP on Work (Dec 2026): the new e-commerce platform for Hong Kong's
 * largest online grocery store. Written from Paul's account and the project
 * decks (Mirabeau, 2015).
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_parknshop.php.
 * Safe to run again: the case is only written while the record is not on Work yet,
 * so edits made in the admin stay.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ensure_experiences_table();

function pns_fig(string $file, string $alt, string $what, string $year = '2015', string $class = ''): string
{
    $e = fn ($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    return "\n<figure class=\"case-figure{$class}\"><img src=\"/assets/work/{$e($file)}\" alt=\"{$e($alt)}\" loading=\"lazy\">"
         . "<figcaption><b>{$e($what)}</b>, PARKnSHOP, {$year}</figcaption></figure>\n";
}

// The About page links PARKnSHOP to the case instead of to their own website.
$about = q1("SELECT id, body_html FROM pages WHERE slug = 'about'");
if ($about) {
    $new = preg_replace('~<(a|span) class="clientreference"(?![^>]*href="/work/)[^>]*>PARKnSHOP</\1>~', '<a class="clientreference" href="/work/parknshop">PARKnSHOP</a>', $about['body_html']);
    if ($new !== $about['body_html']) { exec_sql('UPDATE pages SET body_html = ? WHERE id = ?', [$new, $about['id']]); echo "parknshop: About links to the case\n"; }
}

$row = q1("SELECT * FROM experiences WHERE title LIKE 'PARKnSHOP%' AND parent_id IS NULL ORDER BY id LIMIT 1");
if (!$row) { echo "parknshop: record not found, skipped\n"; return; }
if ((int) $row['on_work'] === 1) {
    // Later fixes to a case that is already on Work.
    // Dec 2026: the strategy diagram became a real pyramid, in a new file.
    exec_sql("UPDATE experiences SET work_body = REPLACE(work_body, 'parknshop-strategy-pyramid.svg', 'parknshop-strategy-pyramid-v2.svg') WHERE id = ? AND work_body LIKE BINARY '%parknshop-strategy-pyramid.svg%'", [$row['id']]);
    echo "parknshop: already on Work\n";
    return;
}

$body =
    "<p>PARKnSHOP is the biggest supermarket chain in Hong Kong, and parknshop.com was the city’s largest online grocery store, with more than 100,000 members and over 6,000 orders a week. But the site no longer kept up. You had to choose a location and register before you could even start shopping, there were no brands or filters, the product photos were small and the promotions were hard to understand.</p>\n"
  . "<p>Behind the screen the logistics were under pressure too. Space in Hong Kong is scarce, and so is warehouse space: orders were picked in five stores, each with its own stock, and they were running out of capacity. The new platform was one part of a bigger plan, with a central warehouse, a much larger assortment, drop shipment and new delivery options, including the first steps towards home delivery.</p>\n"
  . "<p>I was the principal interaction designer at Mirabeau. In February 2015 we started with a discovery phase of two weeks: a kick-off, workshops on strategy, concept, Scrum and the high-level requirements, and interviews with the head of e-commerce. I led the workshops, with a small team from Mirabeau: a lead designer, an interaction designer, a lead front-end developer and a scrum master.</p>\n"
  . "<p>We started with who PARKnSHOP is. If the brand were a person, who would it be? The answer was a mix: the flexibility of Doraemon, with a hint of Bruce Lee’s leadership and Eric Tsang’s friendliness. Leader, friendly and flexible became the brand values, and the base of a strategy pyramid that ran from the mission down to what shoppers need and how we would answer it.</p>"
  . pns_fig('parknshop-strategy-pyramid-v2.svg', 'Strategy pyramid: mission, strategy, promise and brand values, and below them three shopper needs with the features that answer them', 'Strategy pyramid')
  . "<p>Promotions turned out to matter more than anything we were used to in Europe. In a PARKnSHOP store, promotions pile up on promotions: buy two and save, extra points, pack deals, free gifts. Online it was unclear what a promotion meant, and gifts were added by hand. We took the design of the online promotions from the store itself, in its yellow and red: one consistent style for regular promotions, room for the special ones such as Red Hot Deal, Price Watch and MoneyBack, tags that show a promotion at first glance, and a section that explains every promotion.</p>"
  . "\n<div class=\"case-figure-pair case-figure-pair--even\">"
  . pns_fig('parknshop-in-store.jpg', 'A shelf in a PARKnSHOP store with yellow and red promotion labels', 'In the store')
  . pns_fig('parknshop-product-promotions.jpg', 'Product page with promotion tags, a promotions section and pack deals in the same yellow and red', 'Online')
  . "</div>\n"
  . "<p>At the time a responsive grocery store was still new. We designed it mobile first, flexible between the breakpoints, and built it with progressive enhancement: every device gets the content, and each layer on top, from typography to added functionality, comes where the device can carry it.</p>"
  . pns_fig('parknshop-progressive-enhancement.svg', 'Progressive enhancement in five layers: content, typography, layout, specific design and added functionality', 'Progressive enhancement')
  . "\n<div class=\"case-figure-pair\">"
  . pns_fig('parknshop-product-mobile.jpg', 'Product page on a phone: product name, photo, price with the promotion price, and add to cart', 'Product page on a phone')
  . pns_fig('parknshop-product-desktop.jpg', 'Product page on a desktop: photo, price, delivery and add to cart, with the product information below', 'Product page on a desktop')
  . "</div>\n"
  . "<p>The icons mix function and brand. Their lines follow the skewed lines in the PARKnSHOP logo, the colours became a little warmer and friendlier, and every icon is a vector that gains detail as it gets bigger, like the flame of the Red Hot Deal.</p>"
  . "\n<div class=\"case-figure-pair case-figure-pair--even\">"
  . pns_fig('parknshop-icons.jpg', 'The icon set: products, promotions, shopping cart, delivery, payment and controls', 'Icons')
  . pns_fig('parknshop-icon-detail.jpg', 'The Red Hot Deal flame in three sizes, with more detail as it gets bigger', 'Red Hot Deal in three sizes')
  . "</div>\n"
  . "<p>The way of working was new for PARKnSHOP too. In a Scrum workshop we explained user stories, reference stories and epics, and how to split an epic: by workflow, business rules, happy and unhappy flows, and devices. Together we gave every epic a priority in stars and planned the most important first, so the scope stayed in hand and the platform could grow from there.</p>"
  . pns_fig('parknshop-epic-planning.svg', 'Epic planning over five sprints: product information and the shopping cart first, then checkout, search and my account, with three-star epics later', 'Epic planning')
  . "<p>The homepage follows the promotions: one hero banner, three smaller ones and the latest arrivals, so the team can change it with every campaign. The design was built in front-end over a number of sprints.</p>"
  . pns_fig('parknshop-homepage.jpg', 'Homepage with a large promotion banner, three smaller banners and the latest arrivals', 'Homepage', '2015', ' case-figure--narrow')
  . "<p>Then came the question whether PARKnSHOP also needed an app. We proposed a progressive web app, which is much simpler to build and to keep up. And we worked out a shop-in-shop idea: PARKnSHOP as the frame, with room for shops and clubs of their own, such as a wine club, a club for babies and mums, or a corner with British, French or Korean products. That last part was never built, but the concept was there.</p>";

// On Work right after China Southern Airlines: the Mirabeau cases, newest first.
$after = q1("SELECT sort_order FROM experiences WHERE slug = 'china-southern-airlines'");
$order = $after ? (int) $after['sort_order'] + 1 : (int) $row['sort_order'];
exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order >= ? AND parent_id IS NULL AND id <> ?', [$order, $row['id']]);
exec_sql('UPDATE experiences SET sort_order = ?, slug = ?, on_work = 1, period = ?, subtitle = ?, work_question = ?, work_intro = ?, work_body = ? WHERE id = ?', [
    $order, 'parknshop', 'February 2015 – September 2015',
    'E-commerce platform for Hong Kong’s largest online grocery store',
    'How do you rebuild Hong Kong’s largest online grocery store around the way people shop?',
    'PARKnSHOP, part of A.S. Watson, is the biggest supermarket chain in Hong Kong. At Mirabeau I led the discovery and the concept of its new e-commerce platform: from strategy and brand to promotions, a responsive design and a new way of working.',
    $body, $row['id'],
]);
echo "parknshop: case written and on Work\n";
