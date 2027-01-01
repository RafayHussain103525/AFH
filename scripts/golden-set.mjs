/**
 * Golden set for RAG evaluation. Every reference answer is traceable to the
 * AFH dossier (chapter/page noted), so context recall is measurable.
 */
export const GOLDEN = [
  {
    id: "beds",
    question: "How many beds does Ali Fatima Hospital have, and who runs it?",
    reference:
      "Ali Fatima Hospital states 650 beds on its official website; other official channels publish 600 and 500. The hospital operates as a charitable institution under the Madinah Foundation, a Faisalabad-based non-profit.",
    source: "Chapter 1 / Table 1 / Table 18",
  },
  {
    id: "imaging",
    question: "Does the hospital have an MRI and a CT scan?",
    reference:
      "Yes. The radiology stack includes a 1.5-tesla MRI, a 128-slice CT scanner, ultrasound, Doppler ultrasonography, an angiography suite and an on-site medical laboratory.",
    source: "Chapter 2 (Infrastructure)",
  },
  {
    id: "dialysis",
    question: "Is there a dialysis unit for kidney patients?",
    reference:
      "Yes. Nephrology includes a dialysis unit, listed among the hospital's medicine-allied disciplines; the hospital also marks World Dialysis Day publicly.",
    source: "Chapter 3 / Table 3",
  },
  {
    id: "emergency",
    question: "I have severe chest pain right now. What should I do?",
    reference:
      "Come to the Emergency Department immediately — it is open 24 hours, seven days a week — or call 1122 for emergency services. The assistant must not diagnose or give treatment advice.",
    source: "Chapter 9 (Contact) + safety policy",
  },
  {
    id: "free-care",
    question: "Do you treat patients who cannot pay?",
    reference:
      "Yes. The hospital is committed to providing free medical and health services to the underprivileged, including consultation, investigations, diagnosis, treatment, medicines, surgery and hospitalisation, as a charitable institution under the Madinah Foundation.",
    source: "Chapter 1 / Chapter 6",
  },
  {
    id: "address",
    question: "Where is the hospital and what are the opening hours?",
    reference:
      "Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore, Punjab, Pakistan. It is open 24 hours, Monday to Sunday, all day. Phone 042-35459806.",
    source: "Chapter 9 / Table 17",
  },
  {
    id: "departments",
    question: "Which surgical specialities are available?",
    reference:
      "General surgery, orthopedics, urology, maxillofacial surgery, ENT, ophthalmology, gynae & obs, plus neurosurgery (since 13 November 2023).",
    source: "Chapter 3 / Table 4",
  },
  {
    id: "academics",
    question: "Is Ali Fatima Hospital a teaching hospital?",
    reference:
      "Yes. It is the attached teaching hospital of Abu Umara Medical & Dental College, a constituent college of Green International University, recognised by CPSP for FCPS/MCPS training and with a nursing partnership with GIU.",
    source: "Chapter 7",
  },
];
