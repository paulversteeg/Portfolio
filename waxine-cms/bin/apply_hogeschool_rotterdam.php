<?php
/**
 * Hogeschool Rotterdam on Work (Dec 2026): MijnHR, a personal environment for
 * every student. Written from Paul's account and the project decks (Mirabeau, 2016).
 *
 * Runs from deploy.sh and can be run by hand: php bin/apply_hogeschool_rotterdam.php.
 * Safe to run again: the case is only added when missing, so edits made in the
 * admin stay.
 */
require_once dirname(__DIR__) . '/lib/db.php';
require_once dirname(__DIR__) . '/lib/helpers.php';   // also loads lib/experiences.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

ensure_experiences_table();

function hr_fig(string $file, string $alt, string $what): string
{
    $e = fn ($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    return "\n<figure class=\"case-figure\"><img src=\"/assets/work/{$e($file)}\" alt=\"{$e($alt)}\" loading=\"lazy\">"
         . "<figcaption><b>{$e($what)}</b>, Hogeschool Rotterdam, 2016</figcaption></figure>\n";
}

// Period from Paul (Dec 2026): February 2016 to November 2017.
exec_sql("UPDATE experiences SET period = 'February 2016 – November 2017' WHERE slug = 'hogeschool-rotterdam' AND period = '2016'");
// New collage with Paul's photo in front (Dec 2026).
exec_sql("UPDATE experiences SET work_body = REPLACE(REPLACE(work_body, 'hr-sessions.webp', 'hr-sessions-2.webp'), 'Three photos: Paul presenting My study career, Vera Rademaker presenting to students,', 'Three photos: Vera Rademaker presenting to students, Paul presenting My study career,') WHERE slug = 'hogeschool-rotterdam' AND work_body LIKE '%hr-sessions.webp%'");
// Name fix in a case that is already there (Dec 2026): Collenburg with a C.
if (exec_sql("UPDATE experiences SET work_body = REPLACE(work_body, 'Eelco van Kollenburg', 'Eelco van Collenburg') WHERE slug = 'hogeschool-rotterdam' AND work_body LIKE '%van Kollenburg%'")) {
    echo "hogeschool rotterdam: Collenburg spelled with a C\n";
}
if (q1("SELECT id FROM experiences WHERE slug = 'hogeschool-rotterdam'")) { echo "hogeschool rotterdam: already there\n"; return; }

$body =
    "<p>Students at Hogeschool Rotterdam were not happy with how their school informed them, and the National Student Survey showed it. Every teacher looked for a solution of their own, so information was spread over many tools and channels. For a student it was hard to see where you stood, what you still had to do and who to ask.</p>\n"
  . "<p>In February 2016 Mirabeau joined to give the answer a shape. I was the interaction designer, together with Eelco van Collenburg, who guided the visual concept, and my colleague Vera Rademaker, who did much of the detailed interaction work. The school had already explored the problem in workshops across the whole organisation. We added interviews with students and built from there, with students, teachers and study coaches at the table.</p>"
  . hr_fig('hr-route.svg', 'The route to MijnHR in eight steps: explore the problem, get the assignment, listen to students, shape the concept, build a prototype, test it together, win support and present and advise', 'The route to MijnHR')
  . "<p>The concept started from how a student moves through their studies. It is a bit like a board game: the finish is clear, but on the way there are a lot of rules. A student needs insight, like a navigation system that shows the shortest and best route for you. They need overview, with more detail when they zoom in. And it has to be personal. StudieNet split the school’s information into what is the same for everyone, on hr.nl, and what is about you, in MijnHR. Behind it sits a complex machine of rules and systems. Our job was to turn that into an interface that feels simple.</p>"
  . hr_fig('hr-study-career.jpg', 'Mijn studieloopbaan: the study career as a road, with the credits earned so far, the inbox and the agenda', 'My study career')
  . "<p>The heart of MijnHR is the study career as a road. You see where you are, what lies behind you and what lies ahead: the binding study advice, the first-year diploma, then the minor, graduation and the diploma. Each milestone links to what you can do now.</p>\n"
  . "<p>The same idea runs through the details. When you plan a retake, you drag the course to a period and see straight away how busy that period becomes. The study planning shows each teaching period at a glance, and you zoom in to a week or a day.</p>"
  . "\n<div class=\"case-figure-pair case-figure-pair--even\">"
  . hr_fig('hr-retake.jpg', 'Planning a retake: drag History of Design to a period and see the study load of both periods', 'Planning a retake')
  . hr_fig('hr-study-planning.jpg', 'Study planning for one teaching period, with courses, lectures and exams per week', 'Study planning')
  . "</div>\n"
  . "<p>Communication got one central place: the HR Feed. Questions and answers live in the context they belong to: your programme, your class, a course, a work group or one on one. In a sounding board session we went through each context with students. What would you want to know here? Would you answer others? How reliable would you find it, on a scale of 1 to 10? And what do you use for it now? Teachers and study coaches follow along and step in where needed, so they get fewer of the same questions.</p>"
  . hr_fig('hr-feed.jpg', 'The HR Feed: messages from students and a study coach, with an inbox per course and work group', 'HR Feed')
  . "<p>For the final presentation on 16 June 2016 we told the story through two students: Joeri, in his first year of Communication &amp; Multimedia Design, and Sanne, in her third year of Social Work. Short videos showed them walking into school, getting a notification on their phone and opening MijnHR in the canteen or the library. Animations showed how the key parts of the interface work. I gave that presentation to the stakeholders. Along the way Vera and I also presented the concept to students and teachers, to test it and to build support.</p>"
  . hr_fig('hr-sessions-2.webp', 'Three photos: Vera Rademaker presenting to students, Paul presenting My study career, and the final presentation in a lecture hall', 'Presentations and sessions')
  . "<p>After the advice to the steering group and the Executive Board, I stayed involved. I worked the concept out in more detail and finished it, and when parts of it were built, I set up criteria to validate them against.</p>";

// On Work right after FrieslandCampina: the Mirabeau cases in time order, newest first.
$after = q1("SELECT sort_order FROM experiences WHERE slug = 'frieslandcampina'");
$order = $after ? (int) $after['sort_order'] + 1 : 999;
exec_sql('UPDATE experiences SET sort_order = sort_order + 1 WHERE sort_order >= ? AND parent_id IS NULL', [$order]);
exec_sql('INSERT INTO experiences (period, employer, title, subtitle, slug, description, work_question, work_intro, work_body, sort_order, is_highlight, on_work)
          VALUES (?,?,?,?,?,?,?,?,?,?,0,1)', [
    'February 2016 – November 2017', 'Mirabeau', 'Hogeschool Rotterdam',
    'MijnHR: one personal place for every student',
    'hogeschool-rotterdam',
    'Interaction design for MijnHR, a personal environment where students of Hogeschool Rotterdam follow their classes, make choices and see their study progress.',
    'How do you give every student one clear, personal view of their studies?',
    'Hogeschool Rotterdam wanted its students to find their way through their studies more easily. At Mirabeau I was the interaction designer of MijnHR: one personal place where a student follows classes, makes choices and sees where they stand.',
    $body, $order,
]);
echo "hogeschool rotterdam: case added and on Work\n";
