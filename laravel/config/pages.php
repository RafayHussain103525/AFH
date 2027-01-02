<?php

/*
 * Page definitions for the admin "Website pages" editor.
 *
 * Every text block and every list on the public pages comes from here or from
 * the page_items table. Admin labels and defaults live in this file; values
 * saved in the database override the defaults.
 *
 * Text entry: key => [label, default, type?]   type: text | html | media
 * Collection: ['label' => ..., 'media' => bool, 'fields' => [[name, label, type?]]]
 *   name: title | subtitle | body | meta.<key>
 *   type: text | textarea | icon | select:opt1|opt2
 */

$icons = [
    'i-pulse', 'i-stethoscope', 'i-lab', 'i-drop', 'i-lungs', 'i-baby', 'i-brain', 'i-skin',
    'i-cross', 'i-bone', 'i-uterus', 'i-eye', 'i-ear', 'i-alert', 'i-heart', 'i-scan',
    'i-plus', 'i-user', 'i-star', 'i-doc', 'i-file', 'i-bed', 'i-phone', 'i-pin',
    'i-clock', 'i-calendar', 'i-chat', 'i-search',
];

return [
    'icons' => $icons,

    'pages' => [

        /* ------------------------------------------------------------ HOME */
        'home' => [
            'label' => 'Home',
            'texts' => [
                'home.meta.title' => ['Page title (browser tab)', 'Ali Fatima Hospital Lahore — 650-Bed Tertiary Care & Teaching Hospital'],
                'home.meta.description' => ['Search engine description', 'Ali Fatima Hospital (AFH) is a 650-bed tertiary-care teaching hospital on Raiwind Road, Lahore. 24/7 emergency, 13 modular theatres, 1.5T MRI, 128-slice CT, dialysis and free care for the underprivileged.'],
                'home.hero.eyebrow' => ['Hero — eyebrow', 'Madinah Foundation · Teaching hospital of AUMDC'],
                'home.hero.title' => ['Hero — headline (HTML allowed: <span class="accent">…</span>)', 'World-class care, <span class="accent">without the bill.</span>', 'html'],
                'home.hero.lede' => ['Hero — paragraph', 'A 650-bed tertiary-care hospital on Raiwind Road, Lahore — 13 modular theatres, a 1.5T MRI, 128-slice CT and a promise that no patient is turned away for what they can afford.', 'html'],
                'home.emergency.title' => ['Emergency card — title', 'Emergency open now — 24 hours, every day'],
                'home.emergency.note' => ['Emergency card — note', 'Neonatal, surgical & medical intensive care on site'],
                'home.spec.eyebrow' => ['Specialities — eyebrow', 'Specialities'],
                'home.spec.title' => ['Specialities — heading', 'Fifteen disciplines, one roof.'],
                'home.spec.text' => ['Specialities — paragraph', 'From a first consultation in general medicine to neurosurgery and transplant-capable urology — the hospital is built so a family does not have to travel across the city for a second opinion.'],
                'home.spec.foot' => ['Specialities — note under the cards', 'Not sure which department you need? Call 042-35459806 — our team will point you to the right OPD.'],
                'home.triage.eyebrow' => ['Start here — eyebrow', 'Start here'],
                'home.triage.title' => ['Start here — heading', 'Not sure where to go for care?'],
                'home.triage.text' => ['Start here — paragraph', 'Three doors, three different journeys. Choose the one that matches how urgent your need is.'],
                'home.facilities.eyebrow' => ['Capacity — eyebrow', 'Capacity'],
                'home.facilities.title' => ['Capacity — heading', 'Built for the cases other hospitals send away.'],
                'home.facilities.lede' => ['Capacity — paragraph', 'AFH is described by its Medical Superintendent as a referral centre for complex cases — serving not only the immediate community but patients from across the region.'],
                'home.stats.eyebrow' => ['Statistics — eyebrow', 'One year at AFH'],
                'home.stats.title' => ['Statistics — heading', 'What a year of service looks like.'],
                'home.stats.text' => ['Statistics — paragraph', 'Figures as published by the Madinah Foundation for 2021 — the most recent patient-volume statistics in the public record.'],
                'home.doctors.eyebrow' => ['Doctors section — eyebrow', 'Our people'],
                'home.doctors.title' => ['Doctors section — heading', 'A teaching hospital is only as good as its teachers.'],
                'home.doctors.text' => ['Doctors section — paragraph', 'AFH is the attached teaching hospital of Abu Umara Medical & Dental College, a constituent college of Green International University — so the consultants who treat you also train the next generation.'],
                'home.doctors.note' => ['Doctors section — note beside the button', 'CPSP-recognised for FCPS and MCPS training.'],
                'home.leadership.eyebrow' => ['Leadership — eyebrow', 'Leadership'],
                'home.leadership.title' => ['Leadership — heading', 'In their own words.'],
                'home.leadership.text' => ['Leadership — paragraph', "Messages published by the hospital's Patron in Chief, Chairman and Medical Superintendent."],
                'home.charity.eyebrow' => ['Charity — eyebrow', 'Our promise'],
                'home.charity.title' => ['Charity — heading', 'Care without discrimination is not a slogan here.'],
                'home.charity.text' => ['Charity — paragraph', 'Ali Fatima Hospital operates under the Madinah Foundation, a non-profit approved under Section 47(1)(d) of the Income Tax Ordinance 1979. Its stated commitment is free medical and health services for the underprivileged — consultation, investigations, diagnosis, treatment, medicines, surgery and hospitalisation.'],
                'home.charity.caption' => ['Charity — picture caption', 'Community camps and free clinics run alongside inpatient care throughout the year.'],
                'home.milestones.eyebrow' => ['Milestones — eyebrow', 'Milestones'],
                'home.milestones.title' => ['Milestones — heading', 'Moments that shaped AFH.'],
                'home.milestones.text' => ['Milestones — paragraph', "Documented on the hospital's own channels and in the public record."],
                'home.news.eyebrow' => ['News section — eyebrow', 'News & awareness'],
                'home.news.title' => ['News section — heading', 'What the hospital is talking about.'],
                'home.visit.eyebrow' => ['Visit section — eyebrow', 'Visit us'],
                'home.visit.title' => ['Visit section — heading', '9 km down Raiwind Road, open every hour of the year.'],
                'home.visit.map_title' => ['Visit section — map overlay title', 'Bhobtian Chowk'],
                'home.visit.map_text' => ['Visit section — map overlay text', 'Raiwind Road, Lahore — 9 km from the city end of the corridor, on the same avenue as Green International University.'],
                'home.cta.title' => ['Bottom banner — heading', 'Your health cannot wait for a callback queue.'],
                'home.cta.text' => ['Bottom banner — paragraph', 'Request an appointment online, or call and speak to a person — day or night.'],
                'home.cta.primary' => ['Bottom banner — appointment button label', 'Book an appointment'],
            ],
            'collections' => [
                'hero_slides' => [
                    'label' => 'Hero slideshow pictures',
                    'media' => true,
                    'fields' => [
                        ['title', 'Alt text'],
                        ['subtitle', 'Slide dot label'],
                    ],
                ],
                'hero_stats' => [
                    'label' => 'Hero statistics',
                    'fields' => [
                        ['meta.value', 'Number / value'],
                        ['title', 'Label'],
                    ],
                ],
                'quick_actions' => [
                    'label' => 'Quick action cards',
                    'fields' => [
                        ['title', 'Title'],
                        ['subtitle', 'Small text'],
                        ['meta.icon', 'Icon', 'icon'],
                        ['meta.href', 'Link (e.g. appointments.html)'],
                    ],
                ],
                'triage_cards' => [
                    'label' => 'Start here cards',
                    'fields' => [
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                        ['meta.action', 'Link label'],
                        ['meta.href', 'Link (use # to open the chat assistant)'],
                    ],
                ],
                'facility_points' => [
                    'label' => 'Capacity list',
                    'fields' => [
                        ['title', 'Point title'],
                        ['body', 'Point text', 'textarea'],
                    ],
                ],
                'stats' => [
                    'label' => 'Statistics band (one year)',
                    'fields' => [
                        ['meta.value', 'Number (digits only, for the count-up)'],
                        ['meta.suffix', 'Suffix (e.g. +)'],
                        ['meta.icon', 'Icon', 'icon'],
                        ['title', 'Label'],
                        ['body', 'Note', 'textarea'],
                    ],
                ],
                'leaders' => [
                    'label' => 'Leadership messages',
                    'media' => true,
                    'fields' => [
                        ['title', 'Name'],
                        ['subtitle', 'Role'],
                        ['body', 'Message', 'textarea'],
                    ],
                ],
                'charity_stats' => [
                    'label' => 'Charity numbers',
                    'fields' => [
                        ['meta.value', 'Number / value'],
                        ['title', 'Label'],
                    ],
                ],
                'milestones' => [
                    'label' => 'Milestone cards (carousel)',
                    'fields' => [
                        ['meta.date', 'Date / chip'],
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* ----------------------------------------------------------- ABOUT */
        'about' => [
            'label' => 'About Us',
            'texts' => [
                'about.meta.title' => ['Page title (browser tab)', 'About Ali Fatima Hospital — Mission, Leadership & Teaching'],
                'about.meta.description' => ['Search engine description', 'Ali Fatima Hospital is a 650-bed tertiary-care teaching hospital under the Madinah Foundation, attached to Abu Umara Medical & Dental College. Read our mission, leadership messages and academic partnerships.'],
                'about.hero.eyebrow' => ['Hero — eyebrow', 'Who we are'],
                'about.hero.title' => ['Hero — heading', 'More than a hospital. A community of care.'],
                'about.hero.text' => ['Hero — paragraph', 'Ali Fatima Hospital is a 650-bed tertiary-care teaching hospital on Raiwind Road, Lahore, functioning under the auspices of the Madinah Foundation — a charitable institution built to serve the underprivileged cross-section of society.'],
                'about.hero.media' => ['Hero picture', 'consult', 'media'],
                'about.mission.eyebrow' => ['Vision & mission — eyebrow', 'Vision & mission'],
                'about.mission.title' => ['Vision & mission — heading', 'Healing, education and advanced practice — together.'],
                'about.mission.quote' => ['Vision & mission — quote', '“Creating a healthier and happier community, we believe in the power of healing, education, and advanced medical practices. As a teaching hospital, we actively contribute to the training and development of the next generation of healthcare professionals.”'],
                'about.mission.lede' => ['Vision & mission — paragraph', "The hospital's stated mission is to provide comprehensive, patient-centred care that exceeds expectations — while keeping care reachable for families who could not otherwise afford a tertiary hospital."],
                'about.stat1.value' => ['Mission picture — badge number', '650'],
                'about.stat1.label' => ['Mission picture — badge label', 'beds'],
                'about.stat2.value' => ['Charity picture — badge number', '8'],
                'about.stat2.label' => ['Charity picture — badge label', 'licences & certifications'],
                'about.picture' => ['Mission picture', 'hospital', 'media'],
                'about.charity.eyebrow' => ['Charitable mandate — eyebrow', 'Charitable mandate'],
                'about.charity.title' => ['Charitable mandate — heading', 'Free care is written into the founding document.'],
                'about.charity.body1' => ['Charitable mandate — paragraph 1', 'The hospital states plainly that it is committed to providing free medical and health services to the underprivileged — consultancy, investigations, diagnoses, treatment, medicines, surgery (major and minor) and hospitalisation.'],
                'about.charity.body2' => ['Charitable mandate — paragraph 2', "The Madinah Foundation, which owns and runs AFH, is a non-profit approved under Section 47(1)(d) of the Income Tax Ordinance 1979. Its wider mission is poverty alleviation and community uplift, and its projects include The University of Faisalabad, Green International University, Madinah Teaching Hospital, and nationwide eye camps and disaster relief."],
                'about.charity.media' => ['Charity picture', 'charity-faces', 'media'],
                'about.charity.button' => ['Charity button label', 'Talk to our team'],
                'about.academics.eyebrow' => ['Academics — eyebrow', 'Academics'],
                'about.academics.title' => ['Academics — heading', 'A hospital that teaches while it treats.'],
                'about.academics.text' => ['Academics — paragraph', 'AFH is the attached teaching hospital of Abu Umara Medical & Dental College — a constituent college of Green International University, placed in A+ category by the Pakistan Medical Commission at the time of its recognition.'],
                'about.academics.notice_title' => ['Academics notice — bold start', 'Recognised by'],
                'about.academics.notice' => ['Academics notice — text', 'the College of Physicians and Surgeons Pakistan (CPSP) for postgraduate training, and registered with PMDC and the Pakistan Nursing Council.'],
                'about.milestones.eyebrow' => ['Milestones — eyebrow', 'Milestones'],
                'about.milestones.title' => ['Milestones — heading', 'Growth, on the record.'],
                'about.milestones.text' => ['Milestones — paragraph', "Every date below comes from the hospital's own announcements, its governing bodies or the public record — nothing here is reconstructed."],
                'about.cta.title' => ['Bottom banner — heading', 'Come and see the hospital for yourself.'],
                'about.cta.text' => ['Bottom banner — paragraph', 'Book a consultation, or visit us on Raiwind Road any hour of any day.'],
            ],
            'collections' => [
                'mission_points' => [
                    'label' => 'Vision & mission points',
                    'fields' => [
                        ['title', 'Point title'],
                        ['body', 'Point text', 'textarea'],
                    ],
                ],
                'charity_tiles' => [
                    'label' => 'Charity numbers',
                    'fields' => [
                        ['meta.value', 'Number / value'],
                        ['title', 'Label'],
                    ],
                ],
                'academic_tiles' => [
                    'label' => 'Academics cards',
                    'fields' => [
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                    ],
                ],
                'timeline' => [
                    'label' => 'History timeline',
                    'fields' => [
                        ['meta.date', 'Date'],
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* ----------------------------------------------------- DEPARTMENTS */
        'departments' => [
            'label' => 'Departments',
            'texts' => [
                'departments.meta.title' => ['Page title (browser tab)', 'Departments & Specialities — Ali Fatima Hospital Lahore'],
                'departments.meta.description' => ['Search engine description', 'Fifteen clinical disciplines and units at Ali Fatima Hospital Lahore: cardiology, gastroenterology, nephrology and dialysis, pulmonology, paediatrics, psychiatry, dermatology, surgery, orthopaedics, neurosurgery, urology, gynae, ophthalmology, ENT and maxillofacial surgery.'],
                'departments.hero.eyebrow' => ['Hero — eyebrow', 'Clinical services'],
                'departments.hero.title' => ['Hero — heading', 'All the treatment your family needs, under one roof.'],
                'departments.hero.text' => ['Hero — paragraph', 'Fifteen disciplines across medicine and surgery, plus the diagnostic and critical-care units that support them. If you are unsure which department fits your concern, call 042-35459806 and our team will guide you.'],
                'departments.hero.media' => ['Hero picture', 'ot', 'media'],
                'departments.units.eyebrow' => ['Supporting units — eyebrow', 'Supporting units'],
                'departments.units.title' => ['Supporting units — heading', 'The units that make surgery and critical care possible.'],
                'departments.units.text' => ['Supporting units — paragraph', 'Diagnostics, intensive care and the operating theatres are staffed and equipped on site, so treatment does not pause for a referral elsewhere.'],
                'departments.diag.eyebrow' => ['Diagnostics — eyebrow', 'Diagnostics'],
                'departments.diag.title' => ['Diagnostics — heading', 'Imaging that answers the question the first time.'],
                'departments.diag.text' => ['Diagnostics — paragraph', 'Radiology at AFH covers ultrasound and Doppler, a 128-slice CT scanner, a 1.5-tesla MRI and an angiography suite, supported by an on-site medical laboratory.'],
                'departments.diag.media' => ['Diagnostics picture', 'ct', 'media'],
                'departments.diag.pill.value' => ['Diagnostics picture — badge number', '128'],
                'departments.diag.pill.label' => ['Diagnostics picture — badge label', 'CT slices'],
                'departments.diag.button' => ['Diagnostics button label', 'How to collect a report'],
                'departments.cta.title' => ['Bottom banner — heading', 'Ready to see a specialist?'],
                'departments.cta.text' => ['Bottom banner — paragraph', 'Request an OPD appointment and we will confirm the day and time with you.'],
            ],
            'collections' => [
                'specialties' => [
                    'label' => 'Specialities',
                    'fields' => [
                        ['title', 'Name'],
                        ['body', 'Short description', 'textarea'],
                        ['meta.icon', 'Icon', 'icon'],
                        ['meta.group', 'Group', 'select:medicine|surgery'],
                        ['meta.tag', 'Small tag (optional)'],
                    ],
                ],
                'units' => [
                    'label' => 'Supporting units',
                    'fields' => [
                        ['title', 'Name'],
                        ['body', 'Description', 'textarea'],
                        ['meta.icon', 'Icon', 'icon'],
                    ],
                ],
                'diag_points' => [
                    'label' => 'Diagnostics list',
                    'fields' => [
                        ['title', 'Point title'],
                        ['body', 'Point text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------- OUR TEAM */
        'doctors' => [
            'label' => 'Our Team',
            'texts' => [
                'doctors.meta.title' => ['Page title (browser tab)', 'Find a Doctor — Ali Fatima Hospital Lahore'],
                'doctors.meta.description' => ['Search engine description', "Search consultants at Ali Fatima Hospital Lahore by name or speciality. Meet the leadership, heads of department and consultants named in the hospital's public record."],
                'doctors.hero.eyebrow' => ['Hero — eyebrow', 'Our consultants'],
                'doctors.hero.title' => ['Hero — heading', 'Find the person who will look after you.'],
                'doctors.hero.text' => ['Hero — paragraph', "Search by name, speciality or department. Every profile below is drawn from Ali Fatima Hospital's own published record — the full consultant panel, including visiting faculty, is confirmed with you when you book."],
                'doctors.hero.media' => ['Hero picture', 'ward-rounds', 'media'],
                'doctors.search_placeholder' => ['Search box placeholder', 'Search by name, department or role…'],
                'doctors.note' => ['Note under the directory', 'AFH\'s own website lists the "Find a Doctor" section without populated profiles. This page therefore includes only the consultants, leaders and nursing staff named in the hospital\'s public record, with their published roles — no qualifications or credentials have been invented. For an appointment with any other consultant, call 042-35459806.'],
                'doctors.team.eyebrow' => ['Team section — eyebrow', 'The team behind the consultant'],
                'doctors.team.title' => ['Team section — heading', 'Nurses, paramedics and residents — trained here, on shift now.'],
                'doctors.team.text' => ['Team section — paragraph', 'The hospital describes a highly skilled team of doctors, nurses, paramedics and support staff providing advanced diagnostic, therapeutic and surgical services across all major specialities.'],
                'doctors.team.media' => ['Team picture', 'peds', 'media'],
                'doctors.team.pill.value' => ['Team picture — badge number', '1K+'],
                'doctors.team.pill.label' => ['Team picture — badge label', 'healing hands'],
                'doctors.team.button' => ['Team button label', 'Request a consultation'],
            ],
            'collections' => [
                'doctors' => [
                    'label' => 'Doctors & team directory',
                    'fields' => [
                        ['title', 'Name'],
                        ['subtitle', 'Role'],
                        ['body', 'Note', 'textarea'],
                        ['meta.dept', 'Department'],
                        ['meta.tags', 'Filter groups (comma separated: medicine, surgery, leadership)'],
                    ],
                ],
                'team_points' => [
                    'label' => 'Team list',
                    'fields' => [
                        ['title', 'Point title'],
                        ['body', 'Point text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* -------------------------------------------------------- RESEARCH */
        'research' => [
            'label' => 'Research',
            'texts' => [
                'research.meta.title' => ['Page title (browser tab)', 'Research & Innovation — Ali Fatima Hospital Lahore'],
                'research.meta.description' => ['Search engine description', 'Research at Ali Fatima Hospital Lahore: the monthly clinicopathological conference, nursing research with Green International University, CPSP training and how to propose a study.'],
                'research.hero.eyebrow' => ['Hero — eyebrow', 'Research & innovation'],
                'research.hero.title' => ['Hero — heading', 'Research that starts at the bedside.'],
                'research.hero.text' => ['Hero — paragraph', "A teaching hospital generates questions every day. AFH's academic partnership with Abu Umara Medical & Dental College and Green International University exists so those questions become studies, and studies become better care."],
                'research.hero.media' => ['Hero picture', 'mri', 'media'],
                'research.baseline.eyebrow' => ['Baseline — eyebrow', 'Where we are'],
                'research.baseline.title' => ['Baseline — heading', 'An honest baseline.'],
                'research.baseline.text' => ['Baseline — paragraph', "The hospital's own research page has, until now, published a table structure without entries. Rather than invent a publication list, this page records what is verifiable today — and what the hospital is building next."],
                'research.baseline.office_title' => ['Research office notice — bold start', 'Research office.'],
                'research.baseline.office_text' => ['Research office notice — text', "Proposals, data requests and collaboration enquiries go to the Medical Superintendent's office — info@afh.org.pk · 042-35459806."],
                'research.published.eyebrow' => ['Published work — eyebrow', 'Published work'],
                'research.published.title' => ['Published work — heading', 'Recorded in the literature.'],
                'research.published.note' => ['Published work — note under the table', 'Departments can submit publications for listing through the research office. Entries are added only after the citation is verified.'],
                'research.cpc.eyebrow' => ['Conference — eyebrow', 'Clinical governance'],
                'research.cpc.title' => ['Conference — heading', 'The monthly clinicopathological conference.'],
                'research.cpc.text' => ['Conference — paragraph', "Cases are presented, imaging and histopathology are reviewed together, and outcomes are discussed with the consultants who made the decisions. The series is published on the hospital's own channel — a public record of clinical self-review."],
                'research.cpc.media' => ['Conference picture', 'consult', 'media'],
                'research.cpc.pill.value' => ['Conference picture — badge number', 'FCPS'],
                'research.cpc.pill.label' => ['Conference picture — badge label', 'CPSP-recognised training'],
                'research.cpc.button' => ['Conference button label', 'Watch on the hospital channel'],
                'research.partners.eyebrow' => ['Partnerships — eyebrow', 'Partnerships'],
                'research.partners.title' => ['Partnerships — heading', 'Who we research with.'],
                'research.partners.text' => ['Partnerships — paragraph', "Academic supervision, ethics review and data access run through the hospital's teaching affiliations."],
                'research.cta.title' => ['Bottom banner — heading', 'Have a study in mind?'],
                'research.cta.text' => ['Bottom banner — paragraph', 'Talk to the research office before you collect data — we will connect you with the right department and supervisor.'],
            ],
            'collections' => [
                'research_facts' => [
                    'label' => 'Baseline numbers',
                    'fields' => [
                        ['meta.value', 'Number / value'],
                        ['title', 'Label'],
                    ],
                ],
                'publications' => [
                    'label' => 'Published work table',
                    'fields' => [
                        ['title', 'Title'],
                        ['body', 'Note under the title', 'textarea'],
                        ['subtitle', 'Department'],
                        ['meta.author', 'Author'],
                        ['meta.year', 'Year'],
                    ],
                ],
                'cpc_points' => [
                    'label' => 'Conference list',
                    'fields' => [
                        ['title', 'Point title'],
                        ['body', 'Point text', 'textarea'],
                    ],
                ],
                'partners' => [
                    'label' => 'Partnership cards',
                    'fields' => [
                        ['title', 'Name'],
                        ['body', 'Text', 'textarea'],
                        ['meta.icon', 'Icon', 'icon'],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------- ACHIEVEMENTS & AWARDS */
        'achievements' => [
            'label' => 'Achievements & Awards',
            'texts' => [
                'achievements.meta.title' => ['Page title (browser tab)', 'Achievements & Awards — Ali Fatima Hospital Lahore'],
                'achievements.meta.description' => ['Search engine description', 'The recognition record of Ali Fatima Hospital: ISO 9001:2015, PHC, PMDC, CPSP, PNRA, PNC, PHOTA and PBTA licences, clinical milestones and the Lifetime Achievement Award of its Patron in Chief.'],
                'achievements.hero.eyebrow' => ['Hero — eyebrow', 'Recognition'],
                'achievements.hero.title' => ['Hero — heading', 'What the record actually says.'],
                'achievements.hero.text' => ['Hero — paragraph', "Licences, certifications, clinical firsts and honours — each one traceable to the hospital's own publications or an official record, with no embellishment."],
                'achievements.hero.media' => ['Hero picture', 'recognition', 'media'],
                'achievements.certs.eyebrow' => ['Certifications — eyebrow', 'Certifications'],
                'achievements.certs.title' => ['Certifications — heading', 'Eight regulatory bodies.'],
                'achievements.certs.text' => ['Certifications — paragraph', "Published on the hospital homepage and repeated in the Medical Superintendent's message. Licence numbers and validity dates are available from the administration office on request."],
                'achievements.scale.eyebrow' => ['Scale — eyebrow', 'Scale of service'],
                'achievements.scale.title' => ['Scale — heading', 'A year in numbers.'],
                'achievements.scale.text' => ['Scale — paragraph', '2021, as published by the Madinah Foundation — the most recent patient-volume figures in the public record.'],
                'achievements.award.eyebrow' => ['Award — eyebrow', 'Award'],
                'achievements.award.title' => ['Award — heading', 'Lifetime Achievement Award, 2025.'],
                'achievements.award.lede' => ['Award — paragraph 1', 'Mian Muhammad Hanif (SI), Patron in Chief of Ali Fatima Hospital and Patron-in-Chief of the Madinah Foundation, was honoured with a Lifetime Achievement Award by The University of Faisalabad on 8 August 2025.'],
                'achievements.award.text' => ['Award — paragraph 2', "The same philanthropic record runs through the foundation's projects: The University of Faisalabad, Green International University, Madinah Teaching Hospital, nationwide eye camps, scholarships, disaster relief and clean-water programmes."],
                'achievements.award.button' => ['Award button label', 'Read the leadership messages'],
                'achievements.award.chip' => ['Award card — chip', 'The University of Faisalabad · 08 Aug 2025'],
                'achievements.award.quote' => ['Award card — heading', '“Honoured with Lifetime Achievement Award”'],
                'achievements.award.note' => ['Award card — text', 'Awarded to Mian Muhammad Hanif (SI), Patron-in-Chief, Madinah Foundation — the parent organisation of Ali Fatima Hospital.'],
                'achievements.firsts.eyebrow' => ['Clinical firsts — eyebrow', 'Clinical firsts'],
                'achievements.firsts.title' => ['Clinical firsts — heading', 'Milestones, in order.'],
                'achievements.firsts.media' => ['Clinical firsts picture', 'ot', 'media'],
                'achievements.firsts.pill.value' => ['Clinical firsts picture — badge number', '13'],
                'achievements.firsts.pill.label' => ['Clinical firsts picture — badge label', 'modular theatres'],
                'achievements.cta.title' => ['Bottom banner — heading', 'See the care behind the record.'],
                'achievements.cta.text' => ['Bottom banner — paragraph', 'Book a consultation, or visit the hospital any hour of any day.'],
            ],
            'collections' => [
                'certifications' => [
                    'label' => 'Certifications & licences',
                    'media' => true,
                    'fields' => [
                        ['title', 'Name'],
                    ],
                ],
                'scale_stats' => [
                    'label' => 'Scale of service numbers',
                    'fields' => [
                        ['meta.value', 'Number (digits only, for the count-up)'],
                        ['meta.suffix', 'Suffix (e.g. +)'],
                        ['title', 'Label'],
                    ],
                ],
                'firsts' => [
                    'label' => 'Clinical firsts timeline',
                    'fields' => [
                        ['meta.date', 'Date'],
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* --------------------------------------------------- NEWS & EVENTS */
        'news' => [
            'label' => 'News & Events',
            'texts' => [
                'news.meta.title' => ['Page title (browser tab)', 'News & Events — Ali Fatima Hospital Lahore'],
                'news.meta.description' => ['Search engine description', 'News, awareness campaigns and events at Ali Fatima Hospital Lahore: dialysis day, breast cancer awareness, dengue drive, neurosurgery launch and academic workshops.'],
                'news.hero.eyebrow' => ['Hero — eyebrow', 'News & events'],
                'news.hero.title' => ['Hero — heading', 'What the hospital is doing, and where.'],
                'news.hero.text' => ['Hero — paragraph', 'Clinics, camps, seminars and media coverage — the public record of a hospital that spends as much time in the community as it does in theatre.'],
                'news.hero.media' => ['Hero picture', 'charity-faces', 'media'],
                'news.programmes.eyebrow' => ['Programmes — eyebrow', 'Recurring programmes'],
                'news.programmes.title' => ['Programmes — heading', 'Not one-off events.'],
                'news.notice.title' => ['Coverage notice — bold start', 'Watch the coverage.'],
                'news.notice.text' => ['Coverage notice — text', 'The hospital publishes department films, awareness packages and the Medical Superintendent\'s briefings on YouTube (@afhpkofficial).'],
                'news.cta.title' => ['Bottom banner — heading', 'Come to the next one.'],
                'news.cta.text' => ['Bottom banner — paragraph', 'Ask the front desk about upcoming camps and awareness sessions, or book an appointment today.'],
            ],
            'collections' => [
                'programmes' => [
                    'label' => 'Recurring programmes',
                    'fields' => [
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------ BLOG */
        'blog' => [
            'label' => 'Blog',
            'texts' => [
                'blog.meta.title' => ['Page title (browser tab)', 'Blog & Health Library — Ali Fatima Hospital Lahore'],
                'blog.meta.description' => ['Search engine description', 'Plain-language health awareness from the team at Ali Fatima Hospital Lahore: kidney health, breast awareness, dengue, chest pain, preparing for surgery and visiting a patient.'],
                'blog.hero.eyebrow' => ['Hero — eyebrow', 'Health library'],
                'blog.hero.title' => ['Hero — heading', 'Plain language, from people who see it daily.'],
                'blog.hero.text' => ['Hero — paragraph', 'Short, honest awareness pieces written for patients and families — not a substitute for a consultation, but a better starting point for one.'],
                'blog.hero.media' => ['Hero picture', 'peds', 'media'],
                'blog.note' => ['Note under the article cards', 'General awareness only. For advice about your own health, book an appointment or call 042-35459806.'],
                'blog.all.eyebrow' => ['All articles — eyebrow', 'Read'],
                'blog.all.title' => ['All articles — heading', 'All articles.'],
                'blog.disclaimer.title' => ['Disclaimer — bold start', 'This is not medical advice.'],
                'blog.disclaimer.text' => ['Disclaimer — text', 'It is general awareness written to help you ask better questions. If a symptom is severe or sudden, come to the Emergency Department — open 24 hours — or call 1122.'],
                'blog.cta.title' => ['Bottom banner — heading', 'Have a question the article did not answer?'],
                'blog.cta.text' => ['Bottom banner — paragraph', 'Ask Fatima Care AI, or speak to our team directly.'],
            ],
            'collections' => [
                'posts' => [
                    'label' => 'Blog articles',
                    'fields' => [
                        ['title', 'Title'],
                        ['subtitle', 'Tag'],
                        ['body', 'Article text', 'textarea'],
                        ['meta.slug', 'Anchor link (e.g. kidney-health)'],
                    ],
                ],
            ],
        ],

        /* --------------------------------------------------------- CONTACT */
        'contact' => [
            'label' => 'Contact',
            'texts' => [
                'contact.meta.title' => ['Page title (browser tab)', 'Patient Care, Visiting & Contact — Ali Fatima Hospital Lahore'],
                'contact.meta.description' => ['Search engine description', 'Contact Ali Fatima Hospital Lahore: 042-35459806, Bhobtian Avenue, 9 km Raiwind Road. Opening hours, visiting, lab reports, feedback and directions.'],
                'contact.hero.eyebrow' => ['Hero — eyebrow', 'Contact & visiting'],
                'contact.hero.title' => ['Hero — heading', 'Someone is here, at every hour.'],
                'contact.hero.text' => ['Hero — paragraph', 'Ali Fatima Hospital is open 24 hours, Monday to Sunday. Call, write, or come to Bhobtian Chowk on Raiwind Road — our team will help with appointments, OPD details, emergency support and guidance for hospital services.'],
                'contact.hero.media' => ['Hero picture', 'hospital', 'media'],
                'contact.reach.title' => ['Contact card — heading', 'Reach the hospital'],
                'contact.form.title' => ['Form — heading', 'Send a message'],
                'contact.form.text' => ['Form — paragraph', 'For appointments or enquiries — medical information, OPD details, emergency support, or guidance for hospital services.'],
                'contact.visiting.eyebrow' => ['Practical information — eyebrow', 'Practical information'],
                'contact.visiting.title' => ['Practical information — heading', 'Visiting, reports and feedback.'],
                'contact.visiting.text' => ['Practical information — paragraph', 'The details that decide how a day at the hospital feels.'],
                'contact.notice.title' => ['Warning notice — bold start', 'Beware of unofficial agents.'],
                'contact.notice.text' => ['Warning notice — text', 'Ali Fatima Hospital does not ask for payments through personal mobile wallets or private numbers. Pay only at hospital counters, and ask for a receipt every time.'],
                'contact.here.eyebrow' => ['Getting here — eyebrow', 'Getting here'],
                'contact.here.title' => ['Getting here — heading', 'On Raiwind Road, the same avenue as the university.'],
                'contact.here.map_title' => ['Map overlay — title', 'Bhobtian Chowk'],
                'contact.here.map_text' => ['Map overlay — text', '9 km from the city end of Raiwind Road, Lahore. Look for the A.F.H crest on the gate.'],
                'contact.here.media' => ['Map picture', 'er', 'media'],

                // shared across the header, footer and all pages
                'site.phone' => ['Shared — phone number (shown)', '042-35459806'],
                'site.phone_href' => ['Shared — phone number (link, e.g. +924235459806)', '+924235459806'],
                'site.phone_alt' => ['Shared — second phone number (shown)', '+92 42 35459805'],
                'site.phone_alt_href' => ['Shared — second phone number (link)', '+924235459805'],
                'site.email' => ['Shared — email address', 'info@afh.org.pk'],
                'site.address' => ['Shared — full address', 'Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore, Punjab, Pakistan'],
                'site.address_short' => ['Shared — short address', 'Bhobtian Avenue, 9 km Raiwind Road, Lahore, Punjab'],
                'site.hours' => ['Shared — opening hours', 'Open 24 hours, Monday to Sunday — including public holidays'],
                'site.hours_short' => ['Shared — opening hours (short)', 'Open 24 hours, all week'],
                'site.maps' => ['Shared — Google Maps link', 'https://www.google.com/maps/search/?api=1&query=Ali+Fatima+Hospital+Raiwind+Road+Lahore'],
                'site.footer.blurb' => ['Footer — about text', 'A 650-bed tertiary-care teaching hospital serving the underprivileged cross-section of Lahore and beyond, under the auspices of the Madinah Foundation.'],
                'site.footer.note' => ['Footer — legal note', 'Certifications as published by AFH. Information on this site is for guidance — it is not medical advice.'],
            ],
            'collections' => [
                'visiting_tiles' => [
                    'label' => 'Visiting, reports and feedback cards',
                    'fields' => [
                        ['title', 'Title'],
                        ['body', 'Text', 'textarea'],
                        ['meta.slug', 'Anchor link (optional, e.g. reports)'],
                    ],
                ],
            ],
        ],
    ],
];
