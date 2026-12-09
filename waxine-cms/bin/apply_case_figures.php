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
ensure_experiences_table();   // new columns (work_intro) exist before the field fixes run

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
        'fields' => [['work_intro', '', 'D-Connect is the platform travel advisors in D-reizen\'s stores use to search and book a holiday together with a traveller, during the conversation at the counter. At fresk.digital I did the research with a colleague, shaped the product vision and guided the design, from the first sessions to the launch in the stores.']],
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
        'fields' => [['work_intro', '', 'Rocsys builds robots that charge electric vehicles by themselves, for fleets such as trucks at container terminals. From 2023 to 2025 I designed the interface system of the Rocsys Portal, where service teams and customers follow how their robots perform, and helped shape its roadmap.']],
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
        'fields' => [['work_intro', '', 'NOC*NSF wanted one digital starting point for everyone who builds, renovates, manages or runs sports facilities in the Netherlands, with standards, certification and knowledge in one place. I have worked on it since 2021, first at INFO on the vision, concept and design system, and since 2023 at fresk.digital on the roadmap and the inspection portal.']],
        'label' => 'NOC*NSF at INFO',   // in captions: these images are from the INFO period
        'workMeta' => 'INFO and fresk.digital · February 2021 – present',   // set once, only when empty
        'captionFixes' => [['</b>, NOC*NSF, 2021</figcaption>', '</b>, NOC*NSF at INFO, 2021</figcaption>']],
        // Behind the access wall from the start: a current client.
        'captionFixes' => [['/assets/work/design-practice-meaningful-model.svg"', '/assets/work/design-practice-meaningful-model-v2.svg"']],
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
        'on'    => 'all',
        // Expanded case text (Dec 2026), from the Ravlling decks, the DIA 2023 talk and the Emerce eGuide.
        // Written once: only while the case still starts with the old first paragraph, so admin edits stay.
        'rewrite' => ['ifStartsWith' => '<p>A travel inspiration platform that encourages',
                      'body' => '<p>Ravlling started from what its founders, with roots at KLM and Transavia, called the travel search paradox. There has never been more choice, yet finding a holiday destination has become complex, demotivating and time-consuming: too many options, booking sites that push with scarcity, and recommendations that keep pointing to the same popular places. The funnels of the travel industry are linear and go straight to a booking. People don&rsquo;t search that way.</p>
<p>How people really choose is a loop. They get inspired, search, consider, decide and evaluate, and go round again before they book. Ravlling set out to support that loop and to encourage wandering: guiding travellers beyond the obvious, towards less touristy places in Europe, and showing that a meaningful holiday doesn&rsquo;t have to be far away.</p>
<p>I contributed to the concept and branding, set up and designed the full design system, and shaped the feature roadmap: which functionality comes at which point in the development path, why it matters and how it shows in the numbers. Each feature started from a hypothesis and an expected effect in a KPI model, so after release we could measure whether it delivered: some assumptions didn&rsquo;t hold, and some of the ways people used it surprised us.</p>
<p>We designed for Nick &amp; Noah: a European couple without a fixed destination, budget or way of travelling, who want an experience that is worthwhile, with some surprises along the way. We started small and validated with real people: concept interviews, market research and usability tests on the prototype.</p>
<p>Underneath is a knowledge graph: destinations, regions, attractions, viewpoints, places to stay, airports and languages, all linked to each other, with an ontology for leisure travel that builds on schema.org. The interface translates that graph into the way people think: broad suggestions first, then narrower alternatives with surprises in between, and finally recommendations with places to stay. Along the way I built hands-on knowledge of affiliate marketing and of setting up and using graph databases.</p>
<p>Ravlling went live at the end of 2022, starting with the Nordic countries. Organic search became the main source of visitors, with pages generated from the graph for the long tail of searches by people who don&rsquo;t yet know where they want to go. Ravlling was featured on PhocusWire&rsquo;s Startup Stage and was nominated for the Columbus Travel Awards 2024 as sustainable start-up of the year.</p>'],
        'figures' => [
            ['after' => 'How people really choose is a loop', 'src' => '/assets/work/ravlling-serendipity-loop.svg',
             'alt' => 'A figure-eight loop through inspire, search, consider, decide, execute and evaluate, next to the straight line from search to book that booking sites assume',
             'what' => 'How people choose a destination', 'note' => '', 'year' => '2022'],
            ['after' => 'Underneath is a knowledge graph', 'src' => '/assets/work/ravlling-graph-to-interface.svg',
             'alt' => 'A travel graph of destinations, regions, activities, stays and transport, translated into three steps of the interface: broad suggestions, narrower ones with surprises, and recommendations',
             'what' => 'From travel graph to interface', 'note' => '', 'year' => '2023'],
            ['after' => 'Ravlling went live', 'src' => '/assets/work/ravlling-search-path.jpg',
             'alt' => 'Three Ravlling screens: choosing preferences, destinations to explore, and a region page with places to stay',
             'what' => 'Search path', 'note' => '', 'year' => '2023'],
        ],
    ],
    [
        'title' => 'Senses',
        'on'    => 'all',
        'fields' => [['work_intro', '', 'Senses is an online platform to put together and book tailor-made travel in the higher segment, with a personal advisor alongside. At fresk.digital I guided the concept, the brand and the overall style, coached the designers and designed part of the interface. Senses won the travel industry\'s Start-Up of the Year Award in 2026.']],
        // Behind the access wall since Dec 2026 (protected/work, served by public/media.php).
        'captionFixes' => [['/assets/work/senses-home.jpg"', '/media.php?f=senses-home.jpg"'],
                           ['/assets/work/senses-positioning.svg"', '/media.php?f=senses-positioning.svg"'],
                           ['/assets/work/senses-configure.jpg"', '/media.php?f=senses-configure.jpg"']],
        // Expanded case text (Dec 2026), from the brand sensing deck, the CMS handover and press (TravMagazine, Quote).
        // Written once: only while the case still starts with the old first paragraph, so admin edits stay.
        'rewrite' => ['ifStartsWith' => '<p>A launched B2C e-commerce platform',
                      'body' => '<p>Senses is a B2C e-commerce platform to configure and book tailor-made travel in the higher segment: premium hotels, flights and options beyond the standard package, connected to Amadeus. It started in 2023 within the Prijsvrij group, the company behind Prijsvrij and D-reizen, from a simple observation: more people have more to spend, and their free time is scarce. They want to be inspired and taken care of, and the group had no platform for them.</p>
<p>In this segment you usually call or email a travel agent and wait for a quote. Senses lets people put together a luxury trip themselves, online, with a personal advisor available around the clock: the flights and times they want, extra baggage, an upgrade, a private transfer, an airport lounge, the room they pick and a concierge on site. All based on live prices and availability instead of static contracts.</p>
<p>We started with brand sensing: what the market misses, what Senses is and what it promises. Functionally, Senses takes care of booking a luxury trip and is there from start to finish. Emotionally, it creates unique memories and lets you enjoy the trip before it starts. Together that became the brand promise: a personal assistant who takes care of everything while you create unique memories. In the market it meant a clear position: as exclusive as a luxury tour operator, but bookable by yourself.</p>
<p>Prijsvrij&rsquo;s idea was that the higher segment wants tailor-made travel that can still be built on a standard package, extended with modules. With them we explored where technology and the existing systems set the limits, and how to meet specific wishes within them.</p>
<p>I guided the overall style and coached the designers strategically, realised part of the UI, and safeguarded the concept and scope during implementation, including some project management. The brand book, the design system and a CMS in Storyblok let the Senses team manage destinations, accommodations and themes themselves.</p>
<p>Senses won the travel industry&rsquo;s Start-Up of the Year Award in 2026.</p>'],
        'figures' => [
            ['after' => 'Senses is a B2C e-commerce platform', 'src' => '/media.php?f=senses-home.jpg',
             'alt' => 'The Senses home page on desktop and mobile: a beach photo with Welcome to Senses and a search for destination, period and travellers',
             'what' => 'Home, desktop and mobile', 'note' => '', 'year' => '2024'],
            ['after' => 'We started with brand sensing', 'src' => '/media.php?f=senses-positioning.svg',
             'alt' => 'A two-by-two from accessible to exclusive and from self-service to taken care of, with Senses in the exclusive, taken-care-of corner',
             'what' => 'Where Senses stands', 'note' => '', 'year' => '2023'],
            ['after' => 'wants tailor-made travel that can still be built on a standard package', 'src' => '/media.php?f=senses-configure.jpg',
             'alt' => 'Configuring a trip: step one of four, with the hotel, period, board, rooms and travellers, and the outbound and return flights',
             'what' => 'Configure your trip', 'note' => '', 'year' => '2024'],
        ],
    ],
    [
        'title' => 'Hertek Safety',
        'slug'  => 'hertek-safety',
        'on'    => 'all',
        'fields' => [['work_intro', '', 'Hertek Safety is a Dutch fire-safety company. Since 2022 I have worked with them on one portal for their technicians and customers: I laid the foundation of the concept, took part in the research and the design, and set up the product roadmap that the portal still grows along.']],
        // A current client: behind the access wall from the start.
        // Expanded case text (Dec 2026), from the research, product vision and design decks.
        // Written once: only while the case still starts with the old first paragraph and has not been expanded.
        'rewrite' => ['ifStartsWith' => '<p>A working product for Hertek Safety', 'unlessContains' => 'Research came first',
                      'body' => '<p>A working product for Hertek Safety, the Dutch fire-safety company. Hertek’s tools had grown over the years into a set of separate applications with overlapping functions: a maintenance technician worked across several of them, and the information never connected, which held back growth. Bundling them into one portal cut the cost of maintaining each application separately and became a springboard for combining data.</p>
<p>Research came first: interviews, field visits and shadow sessions with installers, service and maintenance engineers, coordinators and building managers, mapped into journeys and an opportunity matrix. Every role turned out to need the same thing from a different angle: the status of a safety device in its context, and what to do to keep it working.</p>
<p>That became the product vision: a portal that makes their work easier and more productive through smart, efficient interaction. Three principles kept the design on track: adaptive to each role and its needs, responsive across the devices people use in the field and at the office, and scalable as a foundation for what comes next.</p>
<p>I laid the foundation of the concept, took part in the research and the concept and design of the portal, and set up the product roadmap. Now the portal grows with new features made possible by its sharpened direction, which I partly design and strategically guide.</p>
<p>Shadowing a single inspection round showed what the workaround cost: technicians walked the building three or four times instead of once, and wrote down every measurement by hand to enter it again later. The portal guides them through what to measure and records it as they go, so the administration is taken off their hands, a job takes fewer rounds and a technician can help more customers a day.</p>
<p>AI now helps the portal grow faster: new ideas turn into scenarios and prototypes sooner, so it becomes clear much earlier which solutions work and which don’t.</p>'],
        'figures' => [
            ['after' => 'A working product for Hertek Safety', 'src' => '/media.php?f=hertek-one-portal.svg',
             'alt' => 'Before: six roles connected to eight separate applications. After: the same roles connected to one portal',
             'what' => 'From eight applications to one portal', 'note' => '', 'year' => '2024'],
            ['after' => 'That became the product vision', 'src' => '/media.php?f=hertek-principles.svg',
             'alt' => 'Three design principles (adaptive, responsive, scalable) and the design briefing',
             'what' => 'Design principles', 'note' => '', 'year' => '2025'],
            ['after' => 'Shadowing a single inspection round', 'src' => '/media.php?f=hertek-inspection-round.svg',
             'alt' => 'Before: three to four rounds through a building, measurements written by hand. With the portal: one guided round, recorded as you go',
             'what' => 'One inspection round instead of four', 'note' => '', 'year' => '2024'],
        ],
    ],
    [
        'title' => 'Design practice',
        'slug'  => 'design-practice',
        'on'    => 'all',
        // Expanded case text (Dec 2026), from the fresk Human Centred Design deck. Written once.
        'rewrite' => ['ifStartsWith' => '<p>fresk.digital started as entrepreneurship', 'unlessContains' => 'meaningful model',
                      'body' => '<p>fresk.digital started as entrepreneurship in its purest form: taking on everything and doing everything ourselves. Slowly a design team grew around it, first from our own network and later with people from outside it. Each of them had to be taken along in the way fresk looks at its work, and find their own place in it.</p>
<p>Building on what we learned at Mirabeau, we defined the designer we needed: the human-centred designer, a mix of service designer, creative consultant, interaction designer and visual designer. Around that role we set out competencies, a growth matrix and a design vision for the discipline, with regular critique sessions and our own review system.</p>
<p>The vision rests on a meaningful model: a product first has to work, be reliable and be usable, and only then can it become convenient, enjoyable and significant. Every piece of work also had to meet a shared baseline: value driven, contextual, accessible, measurable, security aware, shared with peers and celebrated.</p>
<p>The way I led changed with the team. At first I led mostly through inspiration: taking people along in how I saw things and what was possible, and giving them a stage and room to take initiative. With designers who could already do a lot themselves, that asked for a different style, and it differed per person. I learned to ask more questions. Up front we agree on the frame, or the team sets it. After that, my job is to hold them to it, and to ask how something was thought up and what the idea behind it is. It is not about what I think, but about whether the work fits the principles we agreed on.</p>
<p>Growth became something the team owned. The role has five levels, from Create 1 to Lead, each with its own responsibilities and competences. Once a year each designer presented a reflection on four lenses: their competences, the design vision, fresk&rsquo;s strategy and values, and their client work. Their peers evaluated it, and we agreed on the outcome together. In between, intervision groups turned it into learning goals and regular feedback.</p>
<p>Handing over the lead happened in small steps. A colleague first took over the organisation of our meetings and knowledge-transfer sessions, which I had always planned and filled myself. That gave her ownership and gave me more calm. The setup proved itself: since January 2026 she leads the team, and it runs the practice by itself.</p>'],
        'captionFixes' => [['/assets/work/design-practice-meaningful-model.svg"', '/assets/work/design-practice-meaningful-model-v2.svg"']],
        'figures' => [
            // Two figures after the same paragraph: listed in reverse, as each lands right after it.
            ['after' => 'The vision rests on a meaningful model', 'src' => '/assets/work/design-practice-baseline.svg',
             'alt' => 'Eight cards: value driven, contextual, accessible, measurable, security aware, shared, AI powered and celebrated',
             'what' => 'The baseline for our work', 'note' => '', 'year' => '2025'],
            ['after' => 'The vision rests on a meaningful model', 'src' => '/assets/work/design-practice-meaningful-model-v2.svg',
             'alt' => 'A pyramid from functional, reliable and usable at the base to convenient, enjoyable and significant at the top',
             'what' => 'Meaningful model', 'note' => '', 'year' => '2024'],
            ['after' => 'Growth became something the team owned', 'src' => '/assets/work/design-practice-growth-path.svg',
             'alt' => 'Five levels of the human-centred designer role: Create 1, 2 and 3, then Guide and Lead as strategic designer',
             'what' => 'Growth path', 'note' => '', 'year' => '2024'],
        ],
    ],
    [
        'title' => 'FASt',
        'slug'  => 'fast',
        'on'    => 'all',
        // Case v3 (Dec 2026), from the D&S material: position, jobs and modules, the two routes, the design system. Written once.
        'rewrite' => ['ifStartsWith' => '<p>The Netherlands is short of almost 30,000', 'unlessContains' => 'Frontline Accelerator System',
                      'body' => '<p>The Netherlands is around 30,000 technicians short, while the work keeps getting more complex and the paperwork keeps growing. Much of the knowledge lives in the heads of experienced engineers, who take it with them when they leave. Large field service platforms connect well to ERP and CRM, but their generic workflows lose the technician on the last mile. FASt, the Frontline Accelerator System, is a proven core that sits on top of those systems, so every new client starts from the same foundation instead of from scratch.</p>
<p>As design lead I worked with the team from research to concept. Interviews and personas led to four jobs for the technician: find the fault, do the hands-on work, verify the standards and keep the installation running. The Cockpit is always the starting point, and clients add Guided Workflow, Knowledge Centre or Object Overview, starting small with one work process.</p>
<p>The hardest design question sat in the workflow itself. Ask a senior inspector with twenty years of experience to confirm fifty routine checks and he clicks through blind, deviations included. So Guided Workflow adapts to the person: a junior gets step-by-step guidance, an experienced technician confirms what is standard and only reports what deviates. Either way the report builds itself during the job, and everything captured becomes the collective memory the Knowledge Centre answers from.</p>
<p>Sunlight, noise and gloves act as temporary impairments, so the foundation uses functional colour, larger text than consumer apps, borders instead of shadows alone, and a job that keeps working offline. On that foundation I designed the FASt design system. One Figma file drives every client through brand, content, settings and size, so each client brand is translated within those limits and a new organisation means filling in modes rather than redesigning screens.</p>'],
        // Field fixes, each applied only while the field still has the old value (or is empty).
        'fields' => [
            ['work_intro', '', 'FASt is a platform for technicians in technical services: the people at an installation who need to know what to do, do it safely and record it. As design lead at fresk.digital I worked on it from research to concept, and designed the design system that carries it.'],
            ['period', 'December 2025 – present', 'September 2025 – present'],
            ['subtitle', 'Product and design system for frontline work', 'Platform for frontline technicians'],
            ['work_question', '', 'How do you keep knowledge in the field when experienced technicians leave?'],
        ],
        'captionFixes' => [
            ['/assets/work/fast-01-position.svg"', '/media.php?f=fast-01-position.svg"'],
            ['/assets/work/fast-02-modules.svg"', '/media.php?f=fast-02-modules.svg"'],
            ['/assets/work/fast-03-guided-workflow.svg"', '/media.php?f=fast-03-guided-workflow.svg"'],
            ['/assets/work/fast-04-design-system.svg"', '/media.php?f=fast-04-design-system.svg"'],
        ],
        'figures' => [
            ['after' => 'The Netherlands is around 30,000', 'src' => '/media.php?f=fast-01-position.svg',
             'alt' => 'A generic field service platform where the last mile breaks, next to FASt as a layer between the technician and ERP, CRM, DMS and IoT',
             'what' => 'Where FASt sits', 'note' => '', 'year' => '2025'],
            ['after' => 'As design lead I worked with the team', 'src' => '/media.php?f=fast-02-modules.svg',
             'alt' => 'Four jobs of the technician mapped to Knowledge Centre, Guided Workflow and Object Overview, on top of the Cockpit',
             'what' => 'Four jobs, three modules, one Cockpit', 'note' => '', 'year' => '2025'],
            ['after' => 'The hardest design question sat in the workflow', 'src' => '/media.php?f=fast-03-guided-workflow.svg',
             'alt' => 'A junior route and an experienced route through one workflow, both building the report and the collective memory',
             'what' => 'One workflow, two routes', 'note' => '', 'year' => '2026'],
            ['after' => 'Sunlight, noise and gloves act as temporary impairments', 'src' => '/media.php?f=fast-04-design-system.svg',
             'alt' => 'Five token layers on a fixed foundation, and the same task screen in three anonymised client brands',
             'what' => 'Design system', 'note' => '', 'year' => '2026'],
        ],
    ],
    [
        'title' => 'Hertek Safety',
        'slug'  => 'hertek-safety',
        'on'    => 'all',
        // Dec 2026: mobile and desktop in the public intro; SAFe light in the case text.
        // The AI-intake paragraph was taken off the site on 30 Nov 2026 but came back: remove it again.
        'captionFixes' => [
            ['which I partly design and strategically guide.</p>', 'which I partly design and strategically guide. The teams behind it work in a light form of SAFe, the Scaled Agile Framework.</p>'],
            ['<p>AI now speeds up how the portal grows. A request for a new feature starts with an AI-assisted intake and comes back as a scenario. The design system is fully available to AI, so prototypes are made quickly, and it becomes clear much sooner which solutions work and which don&rsquo;t.</p>', ''],
            ['<p>AI now speeds up how the portal grows. A request for a new feature starts with an AI-assisted intake and comes back as a scenario. The design system is fully available to AI, so prototypes are made quickly, and it becomes clear much sooner which solutions work and which don’t.</p>', ''],
        ],
        'fields' => [
            ['work_intro', 'Hertek Safety is a Dutch fire-safety company. Since 2022 I have worked with them on one portal for their technicians and customers: I laid the foundation of the concept, took part in the research and the design, and set up the product roadmap that the portal still grows along.',
             'Hertek Safety is a Dutch fire-safety company. Since 2022 I have worked with them on one portal for their technicians and customers, on mobile in the field and on desktop at the office: I laid the foundation of the concept, took part in the research and the design, and set up the product roadmap that the portal still grows along.'],
        ],
        'figures' => [],
    ],
    [
        'title' => 'Etihad Airways',
        'on'    => 'all',
        // Dec 2026: SAFe at scale.
        'captionFixes' => [['in-flight entertainment and the Etihad app.</p>', 'in-flight entertainment and the Etihad app. All of this ran within SAFe, the Scaled Agile Framework, across Etihad\'s digital teams.</p>']],
        'figures' => [],
    ],
];

function esc_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

foreach ($cases as $c) {
    if ($c['on'] !== 'all' && $c['on'] !== $env) { echo "figures for {$c['title']}: not on {$env} yet\n"; continue; }
    $row = isset($c['slug'])
        ? q1('SELECT * FROM experiences WHERE slug = ?', [$c['slug']])
        : q1('SELECT * FROM experiences WHERE title = ?', [$c['title']]);
    if (!$row) { echo "case not found, skipped: {$c['title']}\n"; continue; }
    $body = (string) $row['work_body'];
    $added = 0;
    if (!empty($c['rewrite']) && strncmp($body, $c['rewrite']['ifStartsWith'], strlen($c['rewrite']['ifStartsWith'])) === 0
        && (empty($c['rewrite']['unlessContains']) || strpos($body, $c['rewrite']['unlessContains']) === false)) {
        $body = $c['rewrite']['body'];
        $added++;
    }
    // Fixes first (exact strings only, nothing else in the case is touched), so a renamed
    // image is recognised below and not added a second time.
    foreach ($c['captionFixes'] ?? [] as [$old, $new]) {
        if (strpos($body, $old) !== false) { $body = str_replace($old, $new, $body); $added++; }
    }
    foreach ($c['figures'] ?? [] as $f) {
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
    foreach ($c['figures'] ?? [] as $f) {
        $name = preg_quote(basename($f['src']), '~');
        $seen = false;
        $body = preg_replace_callback('~\n?<figure class="case-figure"><img src="[^"]*' . $name . '".*?</figure>\n?~s',
            function ($m) use (&$seen, &$added) { if (!$seen) { $seen = true; return $m[0]; } $added++; return "\n"; }, $body);
    }
    foreach ($c['fields'] ?? [] as [$col, $from, $to]) {
        if (!in_array($col, ['period', 'work_question', 'subtitle', 'work_intro'], true)) continue;
        if (trim((string) ($row[$col] ?? '')) === $from) {
            exec_sql("UPDATE experiences SET {$col} = ? WHERE id = ?", [$to, $row['id']]);
            echo "{$c['title']}: {$col} updated\n";
        }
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

// --- Resume project names and periods (Paul, 9 Dec 2026) ---------------------------
// NOC*NSF: the project is the Sport Infrastructure Platform, at both employers.
foreach ([
    ['INFO',          'Sport Infrastructure Platform'],
    ['fresk.digital', 'Sport Infrastructure Platform: certification and knowledge base'],
] as [$emp, $sub]) {
    if (exec_sql("UPDATE experiences SET subtitle = ? WHERE title LIKE 'NOC*NSF%' AND employer = ? AND subtitle <> ?", [$sub, $emp, $sub])) {
        echo "noc*nsf ($emp): subtitle now '$sub'\n";
    }
}
// Sevvy at fresk.digital ended in February 2023.
foreach (q("SELECT id, period FROM experiences WHERE title LIKE 'Sevvy%' AND employer = 'fresk.digital'") as $e) {
    $p = trim($e['period']);
    if (stripos($p, 'February 2023') !== false) continue;
    $new = preg_match('/\s[–-]\s/u', $p)
        ? preg_replace('/\s[–-]\s.*$/u', ' – February 2023', $p)
        : ($p === '' ? 'February 2023' : $p . ' – February 2023');
    exec_sql('UPDATE experiences SET period = ? WHERE id = ?', [$new, $e['id']]);
    echo "sevvy (fresk.digital): period '$p' -> '$new'\n";
}
