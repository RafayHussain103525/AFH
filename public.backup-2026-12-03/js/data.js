/* Content layer — every fact below is taken from the AFH intelligence dossier
   (compiled 16 Nov 2026 from afh.org.pk, madinafoundation.org.pk and public
   records). Nothing here is invented. */

const AFH = {
  phone: "042-35459806",
  phoneAlt: "+92 42 35459805",
  emergency: "1122",
  email: "info@afh.org.pk",
  address: "Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore",
  hours: "Open 24 hours, 7 days a week",
};

const SPECIALTIES = [
  { name: "Cardiology", icon: "i-pulse", group: "medicine", blurb: "Heart care with a dedicated cardiac team and diagnostic support." },
  { name: "General Medicine", icon: "i-stethoscope", group: "medicine", blurb: "Internal medicine for adults, from first consult to follow-up." },
  { name: "Gastroenterology", icon: "i-lab", group: "medicine", blurb: "Digestive and liver conditions, investigated and managed in-house." },
  { name: "Nephrology & Dialysis", icon: "i-drop", group: "medicine", blurb: "Kidney care with an on-site dialysis unit." },
  { name: "Pulmonology", icon: "i-lungs", group: "medicine", blurb: "Chest, lung and breathing conditions across all ages." },
  { name: "Pediatrics", icon: "i-baby", group: "medicine", blurb: "Care for infants, children and adolescents — with a neonatal ICU." },
  { name: "Psychiatry", icon: "i-brain", group: "medicine", blurb: "Mental health assessment and ongoing support." },
  { name: "Dermatology", icon: "i-skin", group: "medicine", blurb: "Medical skin care plus an aesthetic dermatology clinic." },
  { name: "General Surgery", icon: "i-cross", group: "surgery", blurb: "Elective and emergency procedures in 13 modular theatres." },
  { name: "Orthopedics", icon: "i-bone", group: "surgery", blurb: "Bone, joint and trauma care with a dedicated surgical unit." },
  { name: "Neurosurgery", icon: "i-brain", group: "surgery", blurb: "Established 13 November 2023, with an outpatient clinic." },
  { name: "Urology", icon: "i-drop", group: "surgery", blurb: "Urinary tract and kidney surgery, including transplant capability." },
  { name: "Gynae & Obs", icon: "i-uterus", group: "surgery", blurb: "Women's health, maternity and gynaecological surgery." },
  { name: "Ophthalmology", icon: "i-eye", group: "surgery", blurb: "Eye department led by a dedicated head of department." },
  { name: "ENT", icon: "i-ear", group: "surgery", blurb: "Ear, nose and throat care with senior registrar cover." },
  { name: "Maxillofacial Surgery", icon: "i-bone", group: "surgery", blurb: "Face, jaw and mouth surgery, supported by dental specialties." },
];

const UNITS = [
  { name: "Emergency", icon: "i-alert", desc: "24/7 emergency department, every day of the year." },
  { name: "Intensive Care", icon: "i-heart", desc: "Separate neonatal, surgical and medical ICUs." },
  { name: "Radiology", icon: "i-scan", desc: "Ultrasound, Doppler, 128-slice CT, 1.5T MRI, angiography." },
  { name: "Medical Laboratory", icon: "i-lab", desc: "On-site laboratory for diagnostics and monitoring." },
  { name: "Operation Theatres", icon: "i-cross", desc: "13 modular theatres with modern anaesthesia support." },
  { name: "Pharmacy", icon: "i-plus", desc: "Hospital pharmacy supporting inpatient and outpatient care." },
];

const DOCTORS = [
  { name: "Dr. Dimple Mustafa", role: "Medical Superintendent", dept: "Administration", tags: ["leadership"], note: "Leads clinical governance; speaker at GIU's World Radiology Day seminar, 2023." },
  { name: "Dr. Muhammad Hanan Jamil", role: "Head of Department", dept: "Ophthalmology", tags: ["surgery"], note: "Leads the eye department and its outreach work." },
  { name: "Dr. Samar Arfeen", role: "Assistant Professor", dept: "Cardiology", tags: ["medicine"], note: "Cardiology consultant and clinical teaching faculty." },
  { name: "Dr. Tariq Bhatti", role: "Consultant Physician", dept: "General Medicine", tags: ["medicine"], note: "Frontline physician; featured in the hospital's public service films." },
  { name: "Madam Samina", role: "Nursing Superintendent", dept: "Nursing", tags: ["leadership"], note: "Leads nursing practice and the GIU clinical training partnership." },
  { name: "Muhammad Haider Amin", role: "Chairman", dept: "Board", tags: ["leadership"], note: "Also Chairman, Board of Governors, Green International University." },
  { name: "Mian Muhammad Hanif (SI)", role: "Patron in Chief", dept: "Board", tags: ["leadership"], note: "Patron-in-Chief of the Madinah Foundation." },
];

const MILESTONES = [
  { date: "13 Nov 2023", title: "Neurosurgery department opens", text: "AFH's neurosurgery service began with a new outpatient clinic at Raiwind Road." },
  { date: "2023", title: "First kidney transplant", text: "Documented on the hospital's own channel — the start of transplant capability under PHOTA licensing." },
  { date: "15 Nov 2023", title: "World Radiology Day seminar", text: "The Medical Superintendent spoke at the Green International University seminar." },
  { date: "15 May 2024", title: "Nursing research partnership", text: "GIU School of Nursing and AFH launched a joint clinical and research programme." },
  { date: "Ongoing", title: "Free physical therapy camps", text: "Held with GIU's Department of Physical Therapy for the surrounding community." },
  { date: "Ongoing", title: "Public awareness series", text: "Dialysis Day, World AIDS Day, breast cancer and dengue campaigns, covered by 92HD News." },
];

const NEWS = [
  { tag: "Community", title: "World Dialysis Day at AFH", text: "The dialysis unit and its team were featured in a 92HD News package on kidney care access.", img: { src: "assets/img/lab-tech-648.webp", srcset: "assets/img/lab-tech-360.webp 360w, assets/img/lab-tech-540.webp 540w, assets/img/lab-tech-648.webp 648w", w: 648, h: 770 } },
  { tag: "Awareness", title: "Breast cancer awareness seminar", text: "A hospital-wide seminar on early detection, covered by regional news media.", img: { src: "assets/img/cpr-625.webp", srcset: "assets/img/cpr-360.webp 360w, assets/img/cpr-540.webp 540w, assets/img/cpr-625.webp 625w", w: 625, h: 800 } },
  { tag: "Clinical", title: "Neurosurgery: year one", text: "The department marked its first year of outpatient and surgical service in Lahore.", img: { src: "assets/img/ct-1200.webp", srcset: "assets/img/ct-480.webp 480w, assets/img/ct-768.webp 768w, assets/img/ct-1200.webp 1200w", w: 1200, h: 801 } },
];

const STATS = [
  { value: "650", label: "Beds across the tertiary-care hospital" },
  { value: "13", label: "Modular operation theatres" },
  { value: "1.5T", label: "MRI, alongside 128-slice CT" },
  { value: "24/7", label: "Emergency, ICU and on-call cover" },
];

const CERTS = ["ISO 9001:2015", "Punjab Healthcare Commission", "PMDC", "CPSP", "PNRA", "Pakistan Nursing Council", "PHOTA", "PBTA — A Category"];

window.AFH = AFH;
window.SPECIALTIES = SPECIALTIES;
window.UNITS = UNITS;
window.DOCTORS = DOCTORS;
window.MILESTONES = MILESTONES;
window.NEWS = NEWS;
window.STATS = STATS;
window.CERTS = CERTS;
