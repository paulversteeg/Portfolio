<?php
/**
 * Philips Visual Factory on Work (Dec 2026): from shadowing the shop floor in
 * Drachten to a proof of concept that shows one shared truth about the chain.
 * Written from Paul's account and the project decks (Mirabeau, 2018).
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_philips.php.
 * Safe to run again: the case is only written while the record is not on Work yet,
 * so edits made in the admin stay.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ensure_experiences_table();

function ph_fig(string $file, string $alt, string $what): string
{
    $e = fn ($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    return "\n<figure class=\"case-figure\"><img src=\"/assets/work/{$e($file)}\" alt=\"{$e($alt)}\" loading=\"lazy\">"
         . "<figcaption><b>{$e($what)}</b>, Philips, 2018</figcaption></figure>\n";
}

$row = q1("SELECT * FROM experiences WHERE title LIKE 'Philips%' AND parent_id IS NULL ORDER BY id LIMIT 1");
if (!$row) { echo "philips: record not found, skipped\n"; return; }
// Keep "Visual Factory" in the subtitle, as on the Resume (Dec 2026).
exec_sql("UPDATE experiences SET subtitle = 'Visual Factory: one shared truth about the chain on the factory floor' WHERE id = ? AND subtitle = 'One shared truth about the chain on the factory floor'", [$row['id']]);
if ((int) $row['on_work'] === 1) { echo "philips: already on Work\n"; return; }

$body =
    "<p>Philips makes its shavers in Drachten. On the factory floor an order moves through a chain of departments, from moulding and deco to power supply and finally assembly. At every shift change that chain is handed over to the next team: which orders are ready, what is missing, where something is stuck. Philips already tracked batches with RFID in a first proof of concept. The question for Mirabeau was to turn that data into something people on the floor could really work with: one up-to-date, shared truth about the whole chain.</p>\n"
  . "<p>I led the project as UX director, with Lennart Overkamp as interaction designer and Ianthe Bato as art director. Lennart got to the bottom of the processes, and Ianthe gave the visual design its form. I steered and reviewed the work, presented it, joined the shadow sessions on the floor myself and helped hand it over to implementation.</p>\n"
  . "<p>Most of the work was understanding. We went to Drachten several times and followed people at three levels: team leads on the line, the planners who manage the flow between departments, and production managers. We watched how a shift handover goes, sat in on the daily chain meeting and saw how much still ran on paper: planning cards, order documents and a whiteboard.</p>"
  . ph_fig('philips-shop-floor.webp', 'Five photos from the shop floor: carts with parts, the whiteboard of the chain meeting, a paper planning board, the shaver assembly line and a kanban board', 'On the shop floor')
  . "<p>Four things stood out. The stock in the systems was often not what was on the shelf, so people no longer trusted it and checked everything by hand. Problems arose at the handovers between departments, which each planned in their own way. Internal suppliers working with kanban felt disconnected from the rest. And because the data couldn’t be trusted, people counted. A lot.</p>\n"
  . "<p>We mapped it all in an experience map, step by step from planning to assembly, with what each level needed to know. That gave five opportunities, such as showing eight hours ahead whether an order will be ready in time for assembly.</p>"
  . ph_fig('philips-tiers.svg', 'Three tiers, one chain: the team lead, the planner and the production manager, each with their question and the opportunities found for them', 'Three tiers, one chain')
  . "<p>From the interviews came three design principles, each grounded in what people on the floor told us. They kept the design honest: the screen should support the work on the floor, not become a reason to stare at a screen.</p>"
  . ph_fig('philips-principles.svg', 'Three design principles: simply supportive, forward-thinking and connecting the dots, each with a quote from the shop floor', 'Design principles')
  . "<p>The proof of concept turned that into screens for the team iPad and the screens on the floor. The order timeline shows for each order whether it is ready for assembly, with a status for every part: available, on its way, to request or a problem. The chain view shows where in the factory a problem sits and which orders it will hit. A trends view helps production managers find the causes behind recurring shortages.</p>"
  . "\n<div class=\"case-figure-pair case-figure-pair--even\">"
  . ph_fig('philips-order-timeline.jpg', 'Order timeline on an iPad: orders per shift, with the status of every part and whether the order is on schedule', 'Order timeline')
  . ph_fig('philips-chain.jpg', 'Chain overview on an iPad: the route of an order from moulding via deco and power supply to assembly, with the problem marked', 'Chain overview')
  . "</div>\n"
  . "<p>It had to fit within the Philips brand family, but as a tool of its own. Ianthe stripped the brand back to its essentials and built a library of modular components, so the chain map can be put together again for other lines and other factories.</p>"
  . "\n<div class=\"case-figure-pair case-figure-pair--even\">"
  . ph_fig('philips-components-1.jpg', 'Chain components: curved line pieces in four levels, for problem, risk and neutral lines', 'Chain components')
  . ph_fig('philips-components-2.jpg', 'Combining the modular components into a chain map, with stations with and without problems', 'Building the chain map')
  . "</div>\n"
  . "<p>When we showed it on the floor, a team lead asked straight away when it would be implemented, because it would surely help him. We delivered the concept, the data model and a plan to scale it to other parts of the factory, and I helped hand it over to implementation.</p>";

// On Work before FrieslandCampina: the Mirabeau cases, newest first.
$before = q1("SELECT sort_order FROM experiences WHERE slug = 'frieslandcampina'");
$order = $before ? (int) $before['sort_order'] : (int) $row['sort_order'];
exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order >= ? AND parent_id IS NULL AND id <> ?', [$order, $row['id']]);
exec_sql('UPDATE experiences SET sort_order = ?, slug = ?, on_work = 1, subtitle = ?, work_question = ?, work_intro = ?, work_body = ? WHERE id = ?', [
    $order, 'philips-visual-factory',
    'Visual Factory: one shared truth about the chain on the factory floor',
    'How do you give everyone on a factory floor the same, up-to-date picture of the chain?',
    'Philips wanted the people in its Drachten factory to see at a glance where their orders and materials are. At Mirabeau I led the project: from shadowing the shop floor to a proof of concept that shows the whole chain.',
    $body, $row['id'],
]);
echo "philips: case written and on Work\n";
