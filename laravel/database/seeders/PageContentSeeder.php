<?php

namespace Database\Seeders;

use App\Features\Content\Models\Content;
use App\Features\Media\Models\Media;
use App\Features\Pages\Models\PageItem;
use Illuminate\Database\Seeder;

/** Seeds the editable page texts and item lists with the website's current content. */
class PageContentSeeder extends Seeder
{
    public function run(): void
    {
        // ---- text blocks (keys and defaults from config/pages.php) ----
        foreach ((array) config('afh.content', []) as $key => $meta) {
            Content::firstOrCreate(['key' => $key], ['label' => $meta[0] ?? $key, 'value' => $meta[1] ?? '']);
        }

        // ---- item lists ----
        foreach ($this->items() as $group => $rows) {
            [$page, $collection] = explode('.', $group, 2);
            if (PageItem::where('page', $page)->where('collection', $collection)->exists()) {
                continue;
            }
            foreach ($rows as $i => $row) {
                $mediaSlug = $row['media'] ?? null;
                PageItem::create([
                    'page' => $page,
                    'collection' => $collection,
                    'position' => $i + 1,
                    'title' => $row['title'] ?? '',
                    'subtitle' => $row['subtitle'] ?? '',
                    'body' => $row['body'] ?? '',
                    'meta' => $row['meta'] ?? [],
                    'media_id' => $mediaSlug ? Media::where('slug', $mediaSlug)->value('id') : null,
                    'published' => true,
                ]);
            }
        }
    }

    /** @return array<string, array<int, array>> */
    private function items(): array
    {
        return [
            'home.hero_slides' => [
                ['media' => 'hospital-hero', 'title' => 'Ali Fatima Hospital, Raiwind Road, Lahore — the front elevation and lawn', 'subtitle' => 'The hospital'],
                ['media' => 'ot', 'title' => 'A surgical team operating in one of the modular theatres', 'subtitle' => 'Operating theatre'],
                ['media' => 'er', 'title' => 'The emergency entrance at Ali Fatima Hospital', 'subtitle' => 'Emergency entrance'],
                ['media' => 'mri', 'title' => 'The MRI suite at Ali Fatima Hospital', 'subtitle' => 'MRI suite'],
                ['media' => 'consult', 'title' => "Clinicians reviewing a patient's imaging together", 'subtitle' => 'Clinical review'],
            ],
            'home.hero_stats' => [
                ['meta' => ['value' => '650'], 'title' => 'beds, tertiary care'],
                ['meta' => ['value' => '13'], 'title' => 'modular theatres'],
                ['meta' => ['value' => '1,100+'], 'title' => 'patients a day'],
                ['meta' => ['value' => '3'], 'title' => 'dedicated ICUs'],
            ],
            'home.quick_actions' => [
                ['title' => 'Book an appointment', 'subtitle' => 'Request an OPD slot in a minute', 'meta' => ['icon' => 'i-calendar', 'href' => 'appointments.html']],
                ['title' => 'Find a doctor', 'subtitle' => 'Search by name or speciality', 'meta' => ['icon' => 'i-stethoscope', 'href' => 'doctors.html']],
                ['title' => 'Lab reports', 'subtitle' => 'Collect from the diagnostic desk', 'meta' => ['icon' => 'i-file', 'href' => 'contact.html#reports']],
                ['title' => 'Visiting & directions', 'subtitle' => 'Hours, address and how to reach us', 'meta' => ['icon' => 'i-pin', 'href' => 'contact.html']],
            ],
            'home.triage_cards' => [
                ['title' => 'It is urgent', 'body' => 'Chest pain, breathing difficulty, stroke signs, severe bleeding, labour, or a very sick infant. Come straight to the Emergency Department — no appointment needed.', 'meta' => ['action' => 'Call 1122', 'href' => 'tel:1122']],
                ['title' => 'I need a consultation', 'body' => 'Book an OPD appointment with the department that fits your concern, or ask for a consultant by name if you already know who you need to see.', 'meta' => ['action' => 'Request an appointment →', 'href' => 'appointments.html']],
                ['title' => 'I have a question', 'body' => "Ask Fatima Care AI about departments, visiting, reports or how to reach us. It answers only from the hospital's own records — and hands you to a human when it should.", 'meta' => ['action' => 'Open the assistant →', 'href' => '#']],
            ],
            'home.facility_points' => [
                ['title' => '1.5T MRI, 128-slice CT, angiography.', 'body' => 'Ultrasound and Doppler alongside a full radiology suite, licensed by PNRA.'],
                ['title' => 'Three intensive care units.', 'body' => 'Separate neonatal, surgical and medical ICUs with 24/7 nursing cover.'],
                ['title' => 'Dialysis under nephrology.', 'body' => 'A dedicated dialysis unit, plus a blood bank licensed at PBTA “A” category.'],
                ['title' => 'On-site medical laboratory.', 'body' => 'Diagnostics and monitoring without sending samples across the city.'],
            ],
            'home.stats' => [
                ['meta' => ['value' => '153000', 'suffix' => '+', 'icon' => 'i-stethoscope'], 'title' => 'Outpatient visits', 'body' => 'Walk-in and referred consultations across fifteen disciplines.'],
                ['meta' => ['value' => '10000', 'suffix' => '', 'icon' => 'i-bed'], 'title' => 'Admissions', 'body' => 'Patients admitted for surgery, medicine and intensive care.'],
                ['meta' => ['value' => '3200', 'suffix' => '', 'icon' => 'i-cross'], 'title' => 'Operations & procedures', 'body' => 'Major and minor surgery across thirteen modular theatres.'],
                ['meta' => ['value' => '1100', 'suffix' => '+', 'icon' => 'i-pulse'], 'title' => 'Outpatients every day', 'body' => 'An average day at the OPD, counting every age group.'],
            ],
            'home.leaders' => [
                ['media' => 'leader-hanif', 'title' => 'Mian Muhammad Hanif (SI)', 'subtitle' => 'Patron in Chief', 'body' => '“Our commitment to healthcare excellence is reflected through our advanced medical facilities, qualified healthcare professionals, and patient-centred approach to treatment and care. At Ali Fatima Hospital, your health and well-being remain our highest priority. We strive to combine compassion, innovation and modern medical practices to provide quality healthcare services for our community.”'],
                ['media' => 'leader-amin', 'title' => 'Muhammad Haider Amin', 'subtitle' => 'Chairman', 'body' => '“We are committed to providing quality healthcare with compassion, professionalism and excellence. As Chairman, I take pride in leading a dedicated team focused on delivering patient-centred care through modern medical facilities, experienced healthcare professionals, and a strong commitment to community well-being.”'],
                ['media' => 'leader-mustafa', 'title' => 'Dr Dimple Mustafa', 'subtitle' => 'Medical Superintendent', 'body' => '“Our hospital stands at the confluence of clinical excellence, academic rigour and humanitarian service, and we remain committed to our founding values: care without discrimination, education without compromise, and innovation with integrity. We take pride in being a referral centre for complex cases, serving not only our immediate community but patients from across the region.”'],
            ],
            'home.charity_stats' => [
                ['meta' => ['value' => '8'], 'title' => 'Regulatory bodies & certifications'],
                ['meta' => ['value' => '15+'], 'title' => 'Clinical disciplines'],
                ['meta' => ['value' => '24/7'], 'title' => 'Emergency, every day'],
                ['meta' => ['value' => '1'], 'title' => 'Community, served since inception'],
            ],
            'home.milestones' => [
                ['meta' => ['date' => '13 Nov 2023'], 'title' => 'Neurosurgery department opens', 'body' => "AFH's neurosurgery service began with a new outpatient clinic at Raiwind Road."],
                ['meta' => ['date' => '2023'], 'title' => 'First kidney transplant', 'body' => "Documented on the hospital's own channel — the start of transplant capability under PHOTA licensing."],
                ['meta' => ['date' => '15 Nov 2023'], 'title' => 'World Radiology Day seminar', 'body' => 'The Medical Superintendent spoke at the Green International University seminar.'],
                ['meta' => ['date' => '15 May 2024'], 'title' => 'Nursing research partnership', 'body' => 'GIU School of Nursing and AFH launched a joint clinical and research programme.'],
                ['meta' => ['date' => 'Ongoing'], 'title' => 'Free physical therapy camps', 'body' => "Held with GIU's Department of Physical Therapy for the surrounding community."],
                ['meta' => ['date' => 'Ongoing'], 'title' => 'Public awareness series', 'body' => 'Dialysis Day, World AIDS Day, breast cancer and dengue campaigns, covered by 92HD News.'],
            ],

            'about.mission_points' => [
                ['title' => 'Modern technology', 'body' => '13 modular theatres, 1.5T MRI, 128-slice CT and three ICUs.'],
                ['title' => 'Professional doctors', 'body' => 'Consultants who also teach at AUMDC and GIU.'],
                ['title' => 'Affordable price', 'body' => 'A charitable model, with free care for those who cannot pay.'],
            ],
            'about.charity_tiles' => [
                ['meta' => ['value' => '153,000'], 'title' => 'Outpatient visits in 2021'],
                ['meta' => ['value' => '10,000'], 'title' => 'Admissions in 2021'],
                ['meta' => ['value' => '3,200'], 'title' => 'Operations & procedures'],
            ],
            'about.academic_tiles' => [
                ['title' => 'MBBS', 'body' => 'AUMDC admits through a published merit formula: MDCAT 50%, FSc/A-Levels 40%, Matric/O-Levels 10%.'],
                ['title' => 'FCPS & MCPS', 'body' => 'CPSP-recognised postgraduate training across medicine and surgery disciplines, advertised annually.'],
                ['title' => 'Nursing', 'body' => "A collaborative programme with GIU's School of Nursing for the clinical development of nursing staff and students."],
            ],
            'about.timeline' => [
                ['meta' => ['date' => '17 March 2002'], 'title' => 'The foundation ecosystem takes shape', 'body' => "The University of Faisalabad is launched and made degree-awarding by Punjab Ordinance No. LX of 2002 — the academic base from which the Madinah Foundation's teaching hospitals, including AFH, later grow."],
                ['meta' => ['date' => '2015'], 'title' => 'Quality management certified', 'body' => 'ISO 9001:2015 certification is published for the hospital, alongside a top-three private-sector HEC ranking for The University of Faisalabad.'],
                ['meta' => ['date' => '2021'], 'title' => 'A year in numbers', 'body' => 'The Madinah Foundation publishes 153,000 outpatient visits, 10,000 admissions and 3,200 operations for the hospital — the most recent patient-volume figures in the public record.'],
                ['meta' => ['date' => '8–9 September 2022'], 'title' => 'Free physical therapy camp', 'body' => "Run with Green International University's Department of Physical Therapy for patients who could not otherwise reach rehabilitation services."],
                ['meta' => ['date' => '13 November 2023'], 'title' => 'Neurosurgery department opens', 'body' => "Outpatient and surgical services begin at Raiwind Road; the first kidney transplant is documented the same year, consistent with the hospital's PHOTA transplant licence."],
                ['meta' => ['date' => '15 May 2024'], 'title' => 'Nursing research partnership', 'body' => "GIU's School of Nursing and AFH launch a joint clinical and research programme, feeding the hospital's monthly clinicopathological conference series."],
                ['meta' => ['date' => '8 August 2025'], 'title' => 'Lifetime Achievement Award', 'body' => 'The University of Faisalabad honours Mian Muhammad Hanif (SI), Patron in Chief, for a career of charitable healthcare and education.'],
            ],

            'departments.specialties' => [
                ['title' => 'Cardiology', 'body' => 'Heart care with a dedicated cardiac team and diagnostic support.', 'meta' => ['icon' => 'i-pulse', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'General Medicine', 'body' => 'Internal medicine for adults, from first consult to follow-up.', 'meta' => ['icon' => 'i-stethoscope', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'Gastroenterology', 'body' => 'Digestive and liver conditions, investigated and managed in-house.', 'meta' => ['icon' => 'i-lab', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'Nephrology & Dialysis', 'body' => 'Kidney care with an on-site dialysis unit.', 'meta' => ['icon' => 'i-drop', 'group' => 'medicine', 'tag' => 'Dialysis unit on site']],
                ['title' => 'Pulmonology', 'body' => 'Chest, lung and breathing conditions across all ages.', 'meta' => ['icon' => 'i-lungs', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'Pediatrics', 'body' => 'Care for infants, children and adolescents — with a neonatal ICU.', 'meta' => ['icon' => 'i-baby', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'Psychiatry', 'body' => 'Mental health assessment and ongoing support.', 'meta' => ['icon' => 'i-brain', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'Dermatology', 'body' => 'Medical skin care plus an aesthetic dermatology clinic.', 'meta' => ['icon' => 'i-skin', 'group' => 'medicine', 'tag' => '']],
                ['title' => 'General Surgery', 'body' => 'Elective and emergency procedures in 13 modular theatres.', 'meta' => ['icon' => 'i-cross', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'Orthopedics', 'body' => 'Bone, joint and trauma care with a dedicated surgical unit.', 'meta' => ['icon' => 'i-bone', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'Neurosurgery', 'body' => 'Established 13 November 2023, with an outpatient clinic.', 'meta' => ['icon' => 'i-brain', 'group' => 'surgery', 'tag' => 'Since Nov 2023']],
                ['title' => 'Urology', 'body' => 'Urinary tract and kidney surgery, including transplant capability.', 'meta' => ['icon' => 'i-drop', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'Gynae & Obs', 'body' => "Women's health, maternity and gynaecological surgery.", 'meta' => ['icon' => 'i-uterus', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'Ophthalmology', 'body' => 'Eye department led by a dedicated head of department.', 'meta' => ['icon' => 'i-eye', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'ENT', 'body' => 'Ear, nose and throat care with senior registrar cover.', 'meta' => ['icon' => 'i-ear', 'group' => 'surgery', 'tag' => '']],
                ['title' => 'Maxillofacial Surgery', 'body' => 'Face, jaw and mouth surgery, supported by dental specialties.', 'meta' => ['icon' => 'i-bone', 'group' => 'surgery', 'tag' => '']],
            ],
            'departments.units' => [
                ['title' => 'Emergency', 'body' => '24/7 emergency department, every day of the year.', 'meta' => ['icon' => 'i-alert']],
                ['title' => 'Intensive Care', 'body' => 'Separate neonatal, surgical and medical ICUs.', 'meta' => ['icon' => 'i-heart']],
                ['title' => 'Radiology', 'body' => 'Ultrasound, Doppler, 128-slice CT, 1.5T MRI, angiography.', 'meta' => ['icon' => 'i-scan']],
                ['title' => 'Medical Laboratory', 'body' => 'On-site laboratory for diagnostics and monitoring.', 'meta' => ['icon' => 'i-lab']],
                ['title' => 'Operation Theatres', 'body' => '13 modular theatres with modern anaesthesia support.', 'meta' => ['icon' => 'i-cross']],
                ['title' => 'Pharmacy', 'body' => 'Hospital pharmacy supporting inpatient and outpatient care.', 'meta' => ['icon' => 'i-plus']],
            ],
            'departments.diag_points' => [
                ['title' => 'Licensed for radiation services', 'body' => 'The radiology service is licensed by the Pakistan Nuclear Regulatory Authority.'],
                ['title' => 'Blood bank at PBTA “A” category', 'body' => 'Transplant oversight runs under PHOTA.'],
                ['title' => 'Radiology teaching', 'body' => 'The department takes part in World Radiology Day programmes with Green International University.'],
            ],

            'doctors.doctors' => [
                ['title' => 'Dr. Dimple Mustafa', 'subtitle' => 'Medical Superintendent', 'body' => "Leads clinical governance; speaker at GIU's World Radiology Day seminar, 2023.", 'meta' => ['dept' => 'Administration', 'tags' => 'leadership']],
                ['title' => 'Dr. Muhammad Hanan Jamil', 'subtitle' => 'Head of Department', 'body' => 'Leads the eye department and its outreach work.', 'meta' => ['dept' => 'Ophthalmology', 'tags' => 'surgery']],
                ['title' => 'Dr. Samar Arfeen', 'subtitle' => 'Assistant Professor', 'body' => 'Cardiology consultant and clinical teaching faculty.', 'meta' => ['dept' => 'Cardiology', 'tags' => 'medicine']],
                ['title' => 'Dr. Tariq Bhatti', 'subtitle' => 'Consultant Physician', 'body' => "Frontline physician; featured in the hospital's public service films.", 'meta' => ['dept' => 'General Medicine', 'tags' => 'medicine']],
                ['title' => 'Madam Samina', 'subtitle' => 'Nursing Superintendent', 'body' => 'Leads nursing practice and the GIU clinical training partnership.', 'meta' => ['dept' => 'Nursing', 'tags' => 'leadership']],
                ['title' => 'Muhammad Haider Amin', 'subtitle' => 'Chairman', 'body' => 'Also Chairman, Board of Governors, Green International University.', 'meta' => ['dept' => 'Board', 'tags' => 'leadership']],
                ['title' => 'Mian Muhammad Hanif (SI)', 'subtitle' => 'Patron in Chief', 'body' => 'Patron-in-Chief of the Madinah Foundation.', 'meta' => ['dept' => 'Board', 'tags' => 'leadership']],
            ],
            'doctors.team_points' => [
                ['title' => 'Nursing partnership with GIU.', 'body' => "A collaborative programme with Green International University's School of Nursing, launched with AFH's nursing leadership."],
                ['title' => 'Postgraduate training.', 'body' => 'CPSP-recognised FCPS and MCPS programmes, advertised by the hospital.'],
                ['title' => 'Monthly clinicopathological conference.', 'body' => "A structured academic-clinical review, published on the hospital's channel."],
            ],

            'research.research_facts' => [
                ['meta' => ['value' => '1'], 'title' => 'Indexed journal article with AFH affiliation'],
                ['meta' => ['value' => 'Monthly'], 'title' => 'Clinicopathological conference series'],
                ['meta' => ['value' => 'CPSP'], 'title' => 'Recognised FCPS & MCPS training'],
                ['meta' => ['value' => '2024'], 'title' => 'Nursing research partnership launched'],
            ],
            'research.publications' => [
                ['title' => 'Knowledge of breast self-examination among nursing students', 'subtitle' => 'Nursing / Community Health', 'body' => 'Indexed nursing-research article; affiliation recorded as School of Nursing, Ali Fatima Teaching Hospital, Green International University, Lahore.', 'meta' => ['author' => 'T. Batool', 'year' => '2026']],
            ],
            'research.cpc_points' => [
                ['title' => 'Multidisciplinary attendance.', 'body' => 'Medicine, surgery, radiology and laboratory staff in one room.'],
                ['title' => 'Trainee-led presentations.', 'body' => 'FCPS and MCPS trainees present under consultant supervision.'],
                ['title' => 'Learning that reaches patients.', 'body' => 'Findings feed directly into departmental protocol review.'],
            ],
            'research.partners' => [
                ['title' => 'Abu Umara Medical & Dental College', 'body' => "AFH is AUMDC's attached teaching hospital — undergraduate clinical rotations and faculty supervision.", 'meta' => ['icon' => 'i-lab']],
                ['title' => 'Green International University', 'body' => "The School of Nursing's collaborative programme with AFH, launched May 2024, covers clinical and research competencies.", 'meta' => ['icon' => 'i-user']],
                ['title' => 'CPSP', 'body' => 'Recognised for FCPS and MCPS postgraduate training across medicine and surgery disciplines.', 'meta' => ['icon' => 'i-star']],
            ],

            'achievements.certifications' => [
                ['media' => 'cert-iso', 'title' => 'ISO 9001:2015'],
                ['media' => 'cert-phc', 'title' => 'Punjab Healthcare Commission'],
                ['media' => 'cert-pmdc', 'title' => 'PMDC'],
                ['media' => 'cert-cpsp', 'title' => 'CPSP'],
                ['media' => 'cert-pnra', 'title' => 'PNRA'],
                ['media' => 'cert-pnc', 'title' => 'Pakistan Nursing Council'],
                ['media' => 'cert-phota', 'title' => 'PHOTA'],
                ['media' => 'cert-pbta', 'title' => 'PBTA — “A” category'],
            ],
            'achievements.scale_stats' => [
                ['meta' => ['value' => '153000', 'suffix' => '+'], 'title' => 'Outpatient visits'],
                ['meta' => ['value' => '10000', 'suffix' => ''], 'title' => 'Admissions'],
                ['meta' => ['value' => '3200', 'suffix' => ''], 'title' => 'Operations & procedures'],
                ['meta' => ['value' => '1100', 'suffix' => '+'], 'title' => 'Outpatients daily'],
            ],
            'achievements.firsts' => [
                ['meta' => ['date' => '2022'], 'title' => 'Free physical therapy camp', 'body' => "Run with GIU's Department of Physical Therapy for the surrounding community."],
                ['meta' => ['date' => '13 Nov 2023'], 'title' => 'Neurosurgery department established', 'body' => 'Outpatient and surgical services begin at Raiwind Road.'],
                ['meta' => ['date' => '15 Nov 2023'], 'title' => 'World Radiology Day seminar', 'body' => 'The Medical Superintendent speaks at Green International University.'],
                ['meta' => ['date' => '2023'], 'title' => 'First kidney transplant', 'body' => 'Documented by the hospital, consistent with PHOTA transplant licensing.'],
                ['meta' => ['date' => '15 May 2024'], 'title' => 'Nursing research partnership', 'body' => 'GIU School of Nursing and AFH launch a joint clinical and research programme.'],
                ['meta' => ['date' => '2024–25'], 'title' => 'Pakistan Medical Commission visit', 'body' => 'Regulatory review of the teaching hospital, recorded by the hospital.'],
            ],

            'news.programmes' => [
                ['title' => 'Monthly clinicopathological conference', 'body' => 'Case review across medicine, surgery, radiology and laboratory — published on the hospital channel.'],
                ['title' => 'Community camps', 'body' => "Free physical therapy and screening camps with GIU's allied-health departments."],
                ['title' => 'Awareness calendar', 'body' => 'Dialysis Day, World AIDS Day, breast cancer and dengue campaigns, each with media coverage.'],
            ],

            'blog.posts' => [
                ['title' => 'Five signs worth asking about', 'subtitle' => 'Kidney health', 'body' => 'Kidneys rarely complain loudly. Swelling in the feet, foamy urine, unusual fatigue, rising blood pressure and a change in how often you pass urine are all reasons to ask a doctor for a simple blood and urine test — especially if you have diabetes or a family history of kidney disease.', 'meta' => ['slug' => 'kidney-health']],
                ['title' => 'Know what is normal for you', 'subtitle' => 'Breast awareness', 'body' => 'Breast self-awareness means noticing change: a new lump, skin dimpling, a nipple that turns inward, or discharge. Most changes are not cancer, but any new change deserves an examination. There is no wrong time to ask for one, and no age at which you should stop checking.', 'meta' => ['slug' => 'breast-awareness']],
                ['title' => 'Dengue: what to watch for', 'subtitle' => 'Seasonal health', 'body' => 'Dengue is spread by the Aedes mosquito, which breeds in clean standing water — tyres, plant pots, roof tanks. Clear standing water weekly. Fever with severe body aches, a rash, or bleeding gums needs medical review the same day, particularly in children.', 'meta' => ['slug' => 'dengue']],
                ['title' => 'Chest pain is not a waiting room symptom', 'subtitle' => 'Emergency care', 'body' => 'Chest pain, pressure or heaviness — especially with sweating, breathlessness, nausea or pain spreading to the arm or jaw — is an emergency. Do not drive yourself and do not wait to see whether it passes. Go to the nearest emergency department or call 1122.', 'meta' => ['slug' => 'chest-pain']],
                ['title' => 'Preparing for an operation', 'subtitle' => 'Before surgery', 'body' => 'Bring your CNIC, previous reports and a written list of every medicine you take, including herbal remedies. Ask three questions before you sign: what exactly is being done, what the recovery will look like, and what warning signs should bring you back.', 'meta' => ['slug' => 'surgery-prep']],
                ['title' => 'How to visit someone in hospital', 'subtitle' => 'Hospital visits', 'body' => 'Keep visits short, keep them quiet, and stay home if you have a cough or fever — especially around newborns and ICU patients. Wash your hands on the way in and on the way out. Ask the nursing desk before bringing children or food.', 'meta' => ['slug' => 'visiting']],
            ],

            'contact.visiting_tiles' => [
                ['title' => 'Visiting inpatients', 'body' => 'Wards are open around the clock, but please keep visitors to two per patient at a time and step out during ward rounds. The neonatal and surgical ICUs limit visiting to protect patients — ask the nursing desk before entering.', 'meta' => ['slug' => '']],
                ['title' => 'Collecting lab reports', 'body' => 'Bring the receipt slip issued at the diagnostic desk. Reports are released from the laboratory counter. Some imaging results are handed over by the radiology team with an explanation — ask when yours will be ready.', 'meta' => ['slug' => 'reports']],
                ['title' => 'Feedback & complaints', 'body' => "Tell the nursing desk or the Medical Superintendent's office. You can also email info@afh.org.pk or call 042-35459806. Complaints about clinical care are reviewed by the MS office.", 'meta' => ['slug' => '']],
            ],
        ];
    }
}
