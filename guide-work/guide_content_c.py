"""Approval workflow diagrams, everyday process workflows, automation, timeline."""

WORKFLOWS = [
    ("h2", "Approval workflows at a glance"),
    ("p", "Each diagram below is one process, read left to right. The green box is where you start, "
          "the blue box is how it ends. Under every diagram you will find what each step means, and "
          "what to do if the work comes back to you."),
    ("p", "Nothing in these diagrams needs a phone call. The system tells the next person what is "
          "waiting on them."),

    ("h3", "Leave request - from application to balance"),
    ("pic", "leave"),
    ("b", [
        "You apply from the employee portal and give the reason; that reason is what your manager reads.",
        "Your line manager is the person named on your profile. Nothing reaches HR until they have acted.",
        "HR confirms or rejects. A rejection always carries a reason, so read it before applying again.",
        "Once approved, the days leave your balance and appear in the month's payroll.",
        "If it comes back to you: your manager wanted a detail. Add it and submit again - it starts at "
        "the manager again, not at HR.",
        "HR can record leave for you when you cannot use the system; the manager step still applies.",
    ]),

    ("h3", "Department budget request - who signs what"),
    ("pic", "budget"),
    ("b", [
        "Your department raises the request with the amount it needs.",
        "Administration reviews it and either sends it forward or returns it with notes.",
        "Finance verifies the amount against what is available.",
        "The CEO authorises it. Money is only released against an authorised request, and never more "
        "than what remains.",
        "If it comes back to you: resubmitting re-enters at Administration, so the whole chain runs "
        "again. Fix the request fully before you resubmit.",
    ]),

    ("h3", "Purchase requisition - priced first, then approved"),
    ("pic", "requisition"),
    ("b", [
        "Any department user raises a requisition as a draft and can keep editing it until it is submitted.",
        "Procurement puts an estimated price on every line. Until the last line is priced, no one can "
        "approve it - this is why a requisition sometimes looks stuck.",
        "Then the approvals run in order: your HOD, then Finance, then the CEO.",
        "The CEO is the final approver on every requisition, whatever the amount.",
        "If it comes back to you: you get it as the person who raised it. Change the lines, resubmit, "
        "and Procurement prices the changed lines again.",
    ]),

    ("h3", "Technical plan - approved one quarter at a time"),
    ("pic", "plan-quarter"),
    ("b", [
        "Your department files the plan for the quarter, with its indicators.",
        "M&E approves that quarter. Quarters are approved one by one, never as a whole year.",
        "When a quarter is approved, the system opens that quarter's report for you automatically.",
        "The plan's baseline locks once every quarter and the linked budget request are approved.",
        "If a quarter is returned, notes come with it. Correct that quarter only; the approved "
        "quarters stay approved.",
    ]),

    ("h3", "Quarterly report - verification and signature"),
    ("pic", "quarterly-report"),
    ("b", [
        "Your department submits what was actually achieved against the approved indicators.",
        "M&E verifies it or returns it. Only a submitted report can be verified.",
        "M&E delivers the verified report onward.",
        "The CEO signs it. Only a delivered report can be signed - the signature closes the quarter.",
        "If it is returned to you: the note tells you which indicator is short. Resubmit that report; "
        "you do not re-file the plan.",
    ]),

    ("h3", "Student request - deferment, supplementary, special exam or transcript"),
    ("pic", "student-request"),
    ("b", [
        "The student applies from the portal with a reason. A special exam needs supporting documents; "
        "supplementary and deferment attachments are optional.",
        "A deferment is reviewed twice, by two different offices: the Registrar and the Dean of "
        "Students. One of those reviews alone is not a decision.",
        "Supplementary and special exam requests are decided by the Registrar, Head of Academics, or "
        "the HOD of that department. A transcript is issued only by the Registrar or Head of Academics.",
        "The student sees the outcome in the portal, along with the notes if it was rejected.",
        "If it is rejected: the student reads the reason, adds what was missing, and applies again.",
    ]),

    ("h3", "Marks - entry, viewing and correction"),
    ("pic", "marks"),
    ("b", [
        "The lecturer allocated to a unit enters its CAT marks; exam marks are entered by that "
        "lecturer, or by the department's academics desk.",
        "The student sees the result as provisional while the semester is still being finalised.",
        "A wrong mark is corrected by the academics desk, and the person correcting it must type a "
        "reason. That reason is kept on the record.",
        "Removing a student from a unit removes the marks already entered for that unit. Do it only "
        "when the registration itself was wrong.",
        "If a student queries a mark: they raise it to the academics desk, not to the lecturer by "
        "message.",
    ]),

    ("h3", "Timetable - from build to the student's screen"),
    ("pic", "timetable"),
    ("b", [
        "Academics build the timetable by hand or upload one; both routes end in the same grid.",
        "The grid is checked for clashes and for the hours each class actually teaches.",
        "Publishing is the switch. Students and lecturers never see a draft, however complete it looks.",
        "As soon as it is published, the student portal and the phone app show it.",
        "If a class moves to different hours, the classes move with it; re-publish so everyone sees "
        "the change.",
    ]),

    ("h3", "Student clearance - what each office releases"),
    ("pic", "clearance"),
    ("b", [
        "The system opens the student's checklist with the offices that must sign.",
        "Finance clears the fees. Academics clears the records. Each office only touches its own part.",
        "A student is cleared when every part of the checklist is released.",
        "If clearance is blocked, the screen says which office is holding it, so the student knows "
        "where to go.",
    ]),

    ("h3", "Employee profile change - HR keeps the record clean"),
    ("pic", "profile-change"),
    ("b", [
        "You keep your own details up to date from the employee portal.",
        "Contact details such as your email address apply as soon as you save them.",
        "The details that identify you - name, national ID, dates - go to HR for approval, field by "
        "field.",
        "HR approves or rejects with a reason, and you see the outcome on the same screen.",
    ]),
]

DAILY = [
    ("h2", "Everyday process workflows: where you start and what happens next"),
    ("p", "These are the routes people ask about most. Each one is written as the person doing it "
          "would describe it: what you press, who acts next, and what you will see."),

    ("h3", "I need leave"),
    ("b", [
        "Start in the employee portal, on Leave. Choose the type, the dates, and write the reason.",
        "Your line manager is notified in their own portal; you do not have to chase them.",
        "You will see the request move: with your manager, then with HR, then approved.",
        "Approved days come off your balance the moment HR confirms.",
    ]),

    ("h3", "My week's hours"),
    ("b", [
        "Clock in and out on the days you are on site; the system works the hours from those times.",
        "Where a day has no clock-in, fill the day in on the Weekly Time Sheet.",
        "Submit the week. Your line manager endorses it, then HR reviews it.",
        "Lunch is taken out of the day automatically, so do not deduct it yourself.",
    ]),

    ("h3", "I am a lecturer at results time"),
    ("b", [
        "Open your allocated unit in the staff portal and enter CAT marks as you assess.",
        "Enter exam marks after the sitting, for the students on that unit's roll only.",
        "Students see their result; you do not send anything by email.",
        "If a mark was wrong, ask the academics desk to correct it - they will need your reason, and "
        "it is recorded.",
    ]),

    ("h3", "I am a student who missed an exam"),
    ("b", [
        "Apply for a special exam from the portal, state the reason, and attach the supporting "
        "documents - they are required for this one.",
        "Registry and your department review it; you see the decision in the portal.",
        "If you need to pause your studies instead, that is a deferment request, and two offices "
        "must both agree.",
    ]),

    ("h3", "I am a student who wants a transcript or a letter"),
    ("b", [
        "Raise a document request from the portal and say what you need it for.",
        "It shows as pending, then processing, then issued or rejected.",
        "Only the Registrar or Head of Academics can issue a transcript, so an HOD cannot help with "
        "this one.",
    ]),

    ("h3", "My department is planning its budget"),
    ("b", [
        "Raise a budget request with the amount and the reason.",
        "Administration reviews it first; Finance checks the money; the CEO authorises.",
        "You will be able to see where it stands at every step.",
        "If it returns, fix everything the note asked for before resubmitting - the whole chain runs "
        "again.",
    ]),

    ("h3", "I need something bought"),
    ("b", [
        "Raise a requisition listing what you need. Do not worry about prices.",
        "Procurement prices each line; approvals cannot start until that is done.",
        "Your HOD, then Finance, then the CEO approve it.",
        "You are told when it is approved, and Procurement then places the order.",
    ]),

    ("h3", "I am an HOD at the end of a quarter"),
    ("b", [
        "Your approved quarter already has a report open for you; enter what was achieved.",
        "Submit it. M&E verifies or returns it, then delivers it to the CEO for signature.",
        "Approve your department's leave, supplementary and special exam requests, and its "
        "requisitions - all inside your own department.",
        "You will not see another department's records; that is by design.",
    ]),

    ("h3", "It is month end in Finance"),
    ("b", [
        "Build the payroll run; the system pulls the active staff and the month's leave.",
        "Check the totals, then have the run approved.",
        "Post the approved run to the General Ledger; an unapproved run will not post.",
        "The month cannot be run twice, so a correction is made in the next run, not by re-running "
        "the month.",
    ]),

    ("h3", "Someone new joins my team"),
    ("b", [
        "HR creates the employee and the account; the new starter gets an invitation to set a password.",
        "ICT assigns the department and the department role - without a department, the person sees "
        "only the employee portal.",
        "The new starter completes their profile before anything else opens up.",
        "Name a line manager on the profile, or leave requests from that person cannot move.",
    ]),

    ("h3", "I need to change my own details"),
    ("b", [
        "Edit them in the employee portal; contact fields apply straight away.",
        "Identity fields go to HR for approval, and you see each field's outcome.",
        "If HR rejects a change, the reason is on the same screen - attach a better document and try "
        "again.",
    ]),

    ("h3", "I am raising a grievance or a concern"),
    ("b", [
        "Raise it from the employee portal under concerns and issues, or as a grievance to HR.",
        "It is recorded as open, moves to under review, then resolved, then closed.",
        "There is no rejection route: a case is worked to a resolution, not thrown out.",
    ]),
]

AUTOMATION = [
    ("h1", "Where each department can automate further"),
    ("p", "HR used the ERP to remove manual work: leave now finds the right approver by itself, and "
          "balances update themselves. Every department is asked to do the same for its own routine "
          "work. The middle column is what the system already does for you today; the last column is "
          "the kind of thing to bring to us. Nothing in that column is a promise - it is a list of "
          "questions to answer about your own work."),
    ("table",
     ["Department", "Already automatic - stop doing this by hand", "Next to automate (bring us your answer)",
      "What to send us"],
     [
         ["Human Resources",
          "Leave routing to the line manager, balance updates, hours worked out from clock times, "
          "the monthly payroll run population.",
          "Do appraisal cycles still need a reminder email? Do contracts need renewal alerts? Which "
          "HR letters are typed from scratch?",
          "The task, how often it happens, and who does it today."],
         ["Finance",
          "A payroll run cannot post before it is approved; one month cannot be run twice; M-Pesa "
          "payments are matched to what was received.",
          "Which reconciliations are still compared in a spreadsheet? Which fee exceptions always "
          "need the same phone call?",
          "The report you rebuild by hand each month."],
         ["Procurement",
          "A requisition cannot be approved until every line is priced; pricing is locked to "
          "Procurement; orders and receipts are matched.",
          "Should supplier compliance dates raise their own alert? Should repeat purchases become a "
          "one-click requisition?",
          "The three purchases you raise most often."],
         ["Academics",
          "Students only ever see published timetables; exam eligibility is worked out from "
          "attendance; a cohort moves up when its dates start; provisional results reach students by "
          "themselves.",
          "Which lists are still exported and re-typed? Should failed units raise supplementary "
          "sittings automatically?",
          "The weekly task that only copies data between screens."],
         ["Administration and Admissions",
          "Applications move through review to enrolment; invited registrants get their own login "
          "email; student records carry their study mode.",
          "Should offer letters and student letters be generated from the record? Which intake checks "
          "are still manual?",
          "The letter you type most often, and from which screen you need it."],
         ["ICT",
          "A role cannot be assigned without a department; access changes are written to the audit "
          "trail; site settings publish to the public site.",
          "Should new-starter access be one checklist that records itself? Should password resets "
          "have a self-service route with an audit entry?",
          "The request that arrives to you by phone or corridor."],
         ["Quality Assurance",
          "Lesson plans are approved by the HOD and acknowledged by QA in the same record; audits "
          "and corrective actions are tracked.",
          "Should overdue corrective actions raise their own alert? Which audit findings are still "
          "carried in a separate file?",
          "The follow-up you chase by name each month."],
         ["Monitoring and Evaluation",
          "An approved quarter opens its report draft by itself; the baseline locks when every "
          "quarter and the linked budget are approved.",
          "Should departments that have not submitted be chased automatically? Should one department "
          "report feed the CEO pack without re-typing?",
          "The report you assemble from several screens."],
         ["Research",
          "Projects, grants, publications and ethics records sit in one module with their own "
          "approvals.",
          "Should grant deadlines alert the principal investigator? Which returns are still compiled "
          "from emails?",
          "The deadline you currently track outside the system."],
         ["Marketing",
          "Published pages, events, vacancies and news appear on the public site as soon as they are "
          "published.",
          "Should vacancies and events be reflected from other modules instead of re-entered? Which "
          "leads still arrive only as email?",
          "The content you enter twice."],
         ["Student services and Dean of Students",
          "Deferments need both review lanes before a decision; suggestions are tracked until "
          "closed; clearance names the office that is holding it.",
          "Should welfare follow-ups be scheduled from the case? Which letters to students could be "
          "generated from the request itself?",
          "The case type you handle most, and what you write afterwards."],
         ["CEO and executive office",
          "Requisitions and budget requests arrive for authorisation in order; delivered quarterly "
          "reports are the only ones that can be signed.",
          "Should one signed pack combine the reports you already receive? Which approvals are "
          "routine enough to be batched?",
          "The decisions you sign most often, and how long each takes."],
     ],
     [1.15, 2.0, 2.0, 1.45], 8.5),
    ("h2", "How to propose an automation"),
    ("b", [
        "Name the task in one sentence, the way you would say it to a colleague.",
        "Say how often it happens and how long it takes each time.",
        "Say who does it today, and what goes wrong when it is missed.",
        "State the rule that decides the outcome - \"if the fees are clear, the student is cleared\".",
        "Say what you want the system to do instead, in the same sentence.",
        "Send it to HR, who will collate the list for ICT; the departments with the clearest rules "
        "go first.",
    ]),
]

TIMELINE = [
    ("h1", "Guide rollout timeline, 9 to 13 November 2026"),
    ("p", "From this edition to distribution on Friday 13 November 2026. Each day has one owner and "
          "one output, so nothing waits on a meeting."),
    ("table",
     ["Day", "What happens", "Who", "Output"],
     [
         ["Monday 9 November",
          "This edition is issued with the definitions, role matrix, segregation of duties, data "
          "classes, workflow diagrams and everyday routes.",
          "HR issues; every department reads its own part.",
          "Department comments and automation proposals."],
         ["Tuesday 10 November",
          "Each department head marks up their own section and answers the automation questions in "
          "the last table.",
          "HODs and managers, with ICT available for questions.",
          "One automation proposal per department."],
         ["Wednesday 11 November",
          "The role matrix is checked against the access people actually hold, and any gap is "
          "corrected before it is published.",
          "ICT, Academic Registrar, HR.",
          "Confirmed role-permission matrix."],
         ["Thursday 12 November",
          "Wording is finalised, the glossary is closed, diagrams are approved, and the document is "
          "prepared for distribution.",
          "HR.",
          "Final guide, ready to issue."],
         ["Friday 13 November",
          "Distribution to all staff through the employee portal and department heads, with a short "
          "walkthrough for each department.",
          "HR and ICT; each department head runs the walkthrough for their team.",
          "Issued guide and a note of the questions raised."],
     ],
     [1.35, 2.35, 1.4, 1.5], 9),
    ("b", [
        "Building any of the proposed automations is separate work agreed after this guide; nothing "
        "in the automation column changes the system on these dates.",
        "Questions about a screen, a word, or who should approve something go to HR, and the answer "
        "is added to this guide rather than sent around by email.",
    ]),
]
