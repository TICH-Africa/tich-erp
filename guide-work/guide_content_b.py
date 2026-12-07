"""Role-permission matrix, segregation of duties, data classification."""

MATRIX = [
    ("h1", "Role-permission matrix"),
    ("p", "One view of who can see, enter, approve and administer. Your role is set for you by ICT "
          "or the Registrar's office; you do not choose it and you cannot widen it yourself."),
    ("b", [
        "View - what the role can open. Create or edit - what it can enter or change.",
        "Approve - the specific decisions this role signs. \"None\" means the role cannot approve "
        "anything, in any module.",
        "Administer - settings, users and configuration. A role shown with a senior role shares "
        "those rights.",
    ]),
    ("table",
     ["Role", "Where they work", "View", "Create or edit", "Approve", "Administer"],
     [
         ["Head of Academics", "Academics hub", "All academic records, institution-wide",
          "Curriculum, units, programmes, student records", "Academic approvals, institution-wide",
          "Academics and core settings; reads the audit trail"],
         ["Academic Registrar", "Academics hub", "Academics, student records, admissions",
          "Records, admissions, transcripts, curriculum",
          "Transcripts, deferments (Registrar lane), unit allocations",
          "Registry settings, student records, Platform Administration"],
         ["Dean of Students", "Staff portal, suggestion box",
          "Student services, welfare and academics records",
          "Welfare records, suggestions, deferment cases", "Deferment requests (Dean lane)",
          "Student-services records, across any department"],
         ["HOD", "Staff portal, own department", "Own learning department only",
          "Department programmes, allocations, workplans",
          "Supplementary and special exams (own department), requisitions at HOD level, "
          "lesson plans, rosters",
          "Department settings only"],
         ["Lecturer / Tutor", "Staff portal", "Own allocated units and their students",
          "Marks for allocated units, lesson plans, attendance, paper drafts", "None",
          "None beyond own units"],
         ["Finance Manager / Assistant Finance Manager", "Finance",
          "Finance, invoicing, budgets, payroll, financial aid",
          "Invoices, budgets, payroll runs, aid records",
          "Budget verification, requisitions at Finance level, payroll runs",
          "Finance settings, exports, finance audit trail"],
         ["HR Manager / Assistant HR Manager", "HR",
          "Staff records, contracts, leave, appraisals",
          "Employees, contracts, leave recorded on behalf, appraisals",
          "Final leave approval, payroll run approval",
          "HR settings, staff files, exports, HR audit trail"],
         ["Procurement Manager / Assistant Procurement Officer", "Procurement",
          "Suppliers, tenders, orders, stock, logistics",
          "Requisitions, prices, purchase orders, tenders",
          "Procurement approvals; the only role allowed to price a requisition",
          "Procurement settings, exports, audit trail"],
         ["Driver", "Procurement", "Transport and logistics records",
          "Trip and logistics entries", "None in the purchase chain", "Procurement module settings"],
         ["QA Officer / Assistant QA Officer", "QA", "QA plans, compliance, corrective actions",
          "QA plans, audit findings", "QA approvals", "QA settings, exports, audit trail"],
         ["Administration Manager / Assistant Administrator", "Administration",
          "Registry, facilities, general services, administration financial aid",
          "Budget request routing, facilities, aid records",
          "Budget review: route to Finance or return to the department",
          "Administration settings, exports, audit trail"],
         ["Chief Research Officer / Research Officer", "Research",
          "Projects, grants, publications, ethics", "Research records", "Research approvals",
          "Research settings, exports, audit trail"],
         ["Head of ICT / System Administrator / Technician", "ICT",
          "ICT, helpdesk, site settings, staff accounts",
          "ICT assets, tickets, site settings, staff access entries", "ICT approvals",
          "User and role assignment, password resets, Site Settings"],
         ["Chief Marketing Officer / Marketing Officer", "Marketing, Site Settings",
          "Public site and portal content", "Website content, branding", "Marketing approvals",
          "Site Settings"],
         ["Admissions Officer / Assistant Admissions Officer", "Administration applications",
          "Applicants and admissions", "Applications, intake records", "Admission decisions",
          "Applicant records; no audit-trail access"],
         ["Financial Aid Officer / Financial Aid Manager",
          "Listed in configuration; the live aid screens sit under Finance and Administration",
          "Aid opportunities and applications", "Grant and sponsorship records",
          "Listed in configuration", "No separate aid workspace is enforced today"],
         ["M&E Officer / Assistant M&E Officer", "M&E",
          "Technical plans, indicators, quarterly reports", "Technical plans, reports",
          "Quarter approval, report verification and delivery",
          "M&E settings, policy roles, exports, audit trail"],
         ["Super Admin", "Institution dashboard", "Everything", "Everything",
          "Every approval lane", "Everything, including Platform Administration"],
         ["CEO", "CEO portal", "Everything, across all modules", "Does not create or edit records",
          "Final approver: budget authorisation, requisitions, quarterly report signature, "
          "finance and M&E policy sign-off",
          "Executive portal settings, audit and exports across modules"],
         ["Chief Institution Administrator", "Executive portal",
          "Everything the CEO sees", "None", "None - cannot approve, reject or sign",
          "Read, audit and export only"],
         ["Staff (every employee)", "Employee portal",
          "Own records, payslip, leave, notifications", "Own profile, own leave request",
          "None, unless named as someone's line manager", "None"],
         ["Student", "Student portal", "Own academic and finance records",
          "Raises requests; edits own details for approval", "None", "None"],
         ["Alumni", "Portal view", "Alumni records and portal content", "None", "None", "None"],
     ],
     [1.15, 1.05, 1.15, 1.15, 1.15, 0.95], 8.5),
    ("h2", "Limits every approval depends on"),
    ("b", [
        "An HOD sees and approves only their own learning department; another department's screen "
        "is refused.",
        "A lecturer can enter marks only for units they are allocated to, and only for the students "
        "on that unit's roll.",
        "The CEO approves but does not create or edit records. The Chief Institution Administrator "
        "is read-only everywhere, including approvals.",
        "A member of staff with no department and no department role sees only the employee portal. "
        "Department menus stay hidden until ICT assigns them.",
        "Only four roles can be assigned without a department: Super Admin, CEO, Academic Registrar "
        "and Admissions Officer. Every other role is assigned against a department.",
        "Admissions, campus and programme settings are administered from Platform Administration by "
        "Super Admin, CEO, Academic Registrar and the ICT roles.",
    ]),
]

DUTIES = [
    ("h1", "Segregation of duties and approval responsibilities"),
    ("p", "Segregation of duties means the person who asks for something is not the person who "
          "approves it. This section tells auditors and department heads exactly who signs what, "
          "and which separations the system enforces for you and which ones your own practice has "
          "to hold."),
    ("table",
     ["Process", "Who may start it", "Who approves, in order", "The control that must hold"],
     [
         ["Leave", "The employee, for themselves. HR may record a request on someone's behalf.",
          "1. The named line manager. 2. HR.",
          "Enforced: a request cannot reach HR until the line manager on that profile has acted, "
          "and only that manager sees it. Not enforced: an HR officer approving their own leave. "
          "HR leave is therefore signed by another HR officer or the CEO."],
         ["Department budget request", "The department.",
          "1. Administration (route or return). 2. Finance (verify the amount). 3. CEO "
          "(authorise).",
          "Enforced: the steps run in that order and each one checks the role. Practice must hold: "
          "the person who raised the request is not the Administration reviewer."],
         ["Purchase requisition", "Any department user, as a draft.",
          "1. Procurement prices every line. 2. HOD. 3. Finance. 4. CEO.",
          "Enforced: only Procurement can enter prices, and nothing can be approved until every "
          "line is priced. The CEO is the final approver whatever the amount. Practice must hold: "
          "each level is signed by that department's own role holder."],
         ["Student requests (deferment, supplementary, special exam, transcript)", "The student.",
          "Deferment: the Registrar lane and the Dean of Students lane, separately. Supplementary "
          "and special exam: HOD for own department, Registrar or Head of Academics. Transcript: "
          "Registrar or Head of Academics.",
          "Enforced by role. A deferment needs both lanes; one lane alone is not a decision. An HOD "
          "cannot issue a transcript."],
         ["Marks entry and marks correction", "The allocated lecturer enters CAT and exam marks; "
          "the department academics desk enters supplementary marks.",
          "Corrections and deletions are made by the academics desk.",
          "Enforced: only the allocated lecturer can mark a unit's students, and a correction needs "
          "a written reason of at least eight characters, which is logged. Practice must hold: the "
          "person who entered the mark is not the person who corrects it."],
         ["Technical plan and quarterly report", "The department prepares the plan and the report.",
          "1. M&E approves each quarter. 2. The department submits achieved results. 3. M&E "
          "verifies and delivers. 4. The CEO signs.",
          "Enforced: only a delivered report can be signed, and only a submitted report can be "
          "verified. Practice must hold: the quarter of a plan is not approved by the officer who "
          "prepared it."],
         ["Payroll", "Finance or HR builds the monthly run.",
          "1. The run is approved. 2. It is posted to the General Ledger.",
          "Enforced: a run must be approved before it posts, and one month cannot be run twice. "
          "There is no separate payment-release step in the system, so the person who releases "
          "money at the bank must not be the person who approved the run."],
         ["Access and role changes", "The account holder or their head of department, by request.",
          "ICT roles, Academic Registrar, CEO or Super Admin assign the role.",
          "Enforced: a role needs a department, and every assignment and revocation is written to "
          "the audit trail. There is no second-person sign-off inside the system, so access changes "
          "must be requested in writing before they are made."],
     ],
     [1.05, 1.35, 1.85, 2.35], 8.5),
    ("h2", "Approval responsibilities at a glance"),
    ("table",
     ["Decision", "Who signs it", "Who must not sign it"],
     [
         ["Leave, step 1", "The named line manager on the employee's profile",
          "HR, and the employee themselves"],
         ["Leave, final", "HR Manager or Assistant HR Manager", "The employee who applied"],
         ["Budget authorisation", "CEO", "Administration and Finance only recommend"],
         ["Requisition, prices", "Procurement only", "The requesting department"],
         ["Requisition, final", "CEO - always, whatever the amount", "HOD and Finance sign the middle"],
         ["Supplementary or special exam", "Registrar, Head of Academics, or the HOD for own "
          "department", "The teaching lecturer"],
         ["Student deferment", "Both the Registrar lane and the Dean of Students lane",
          "One lane alone"],
         ["Transcript issue", "Academic Registrar or Head of Academics", "An HOD"],
         ["Technical plan quarter", "M&E", "The department that prepared the plan"],
         ["Quarterly report signature", "CEO", "M&E verifies and delivers, it does not sign"],
         ["Payroll run", "HR or Finance", "The person who built the run"],
         ["Admission decision", "Admissions Officer", "Applicants cannot review their own file"],
         ["Lesson plan", "HOD approves", "QA acknowledges; that is not a teaching block"],
         ["User access change", "ICT roles, Academic Registrar, CEO, Super Admin",
          "A role holder granting it to themselves"],
     ],
     [1.9, 2.5, 2.2], 9.5),
    ("h2", "What the audit trail does and does not record"),
    ("b", [
        "Every approval, rejection, return and correction records who acted, when, and the note or "
        "reason they gave.",
        "A mark correction records the reason you typed against the student's record.",
        "Role assignment and revocation are recorded, as are payroll approval and posting.",
        "Access refused by a permission check is recorded as a denied access. Access refused at a "
        "menu or a workflow guard may not appear, so report those to ICT rather than assuming they "
        "were caught.",
        "You can ask ICT for the trail on any record that concerns you; the Chief Institution "
        "Administrator and the CEO can review audits across modules.",
    ]),
]

DATA = [
    ("h1", "Data classification and access principles"),
    ("p", "Four classes describe how carefully information must be handled. The class tells you "
          "what to do with a screen, a printout or an export, not just what you may open."),
    ("table",
     ["Class", "What it means", "Who may open it", "Examples in the ERP"],
     [
         ["Confidential",
          "Personal or financial detail about an identifiable person. Never forwarded, "
          "photographed or pasted into chat.",
          "The person it is about, plus the few named roles that need it to do their job.",
          "National ID, passport and KRA PIN; bank account and M-Pesa details; payroll amounts and "
          "payslips; medical information and next of kin; appraisals and grievances; exam papers "
          "before the sitting; supplier CR12 and compliance certificates; passwords, codes and "
          "tokens."],
         ["Restricted",
          "Institution records that must be controlled, but that many staff legitimately need.",
          "Only the roles, and often only the department, that own the record.",
          "Student fees and ledgers; transcripts, clearance and official documents; attendance and "
          "exam eligibility; admissions uploads; audit trail entries."],
         ["Internal",
          "Working information for staff. Not published, but not personal.",
          "Any signed-in member of staff with the right hub.",
          "Departments and the organisation chart; the staff directory's contact details; process "
          "guides; internal reports; marketing leads and newsletter subscribers."],
         ["Public",
          "Cleared for anyone, including people who have no account.",
          "The world, once published.",
          "Published website pages, blog posts, events, vacancies, hero slides, contact and social "
          "links."],
     ],
     [0.95, 1.7, 1.55, 2.4], 9),
    ("h2", "How the system already applies the class"),
    ("b", [
        "You always see your own record first: your own payslip, your own leave, your own students.",
        "Payroll amounts stay blurred until you deliberately reveal them, so a screen shared on a "
        "call does not expose pay.",
        "Certificate and document downloads go through watermarked routes rather than raw files.",
        "The system never displays passwords, authentication codes, one-time codes or access "
        "tokens; those fields are removed from audit entries.",
        "The Chief Institution Administrator is read-only on every executive screen, and the CEO "
        "approves without creating or editing records.",
        "Anything you export or download is attributable to your signed-in account.",
    ]),
    ("h2", "What everyone is expected to do"),
    ("b", [
        "No shared logins. An approval only means something if the account behind it is one person.",
        "Do not photograph, print to a shared device, or paste confidential screens into chat or "
        "email.",
        "If you are not sure which class a field belongs to, treat it as confidential until the "
        "department that owns the data says otherwise.",
        "Ask for your access to be reduced in the same week you stop doing a role or leave a "
        "department.",
        "Send a request to ICT when a screen shows you something you should not need; widening "
        "access by accident is the most common control failure.",
    ]),
]
