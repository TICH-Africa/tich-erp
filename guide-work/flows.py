from render_flows import render

FLOWS = [
    (
        "leave",
        "Leave request - from application to balance",
        [
            {"actor": "Staff member", "label": "Apply for leave", "tone": "start"},
            {"actor": "Line manager", "label": "Approve or return"},
            {"actor": "HR", "label": "Confirm or reject"},
            {"actor": "Staff member", "label": "Days move to taken", "tone": "end"},
        ],
    ),
    (
        "budget",
        "Department budget request - who signs what",
        [
            {"actor": "Department", "label": "Submit request", "tone": "start"},
            {"actor": "Administration", "label": "Review or return"},
            {"actor": "Finance", "label": "Verify the amount"},
            {"actor": "CEO", "label": "Authorise", "tone": "end"},
        ],
    ),
    (
        "requisition",
        "Purchase requisition - pricing then approval",
        [
            {"actor": "Department", "label": "Raise requisition", "tone": "start"},
            {"actor": "Procurement", "label": "Price every line"},
            {"actor": "HOD", "label": "Approve"},
            {"actor": "Finance", "label": "Approve"},
            {"actor": "CEO", "label": "Final sign-off", "tone": "end"},
        ],
    ),
    (
        "plan-quarter",
        "Technical plan - approved one quarter at a time",
        [
            {"actor": "Department", "label": "File quarter plan", "tone": "start"},
            {"actor": "M&E", "label": "Approve that quarter"},
            {"actor": "System", "label": "Opens report draft"},
            {"actor": "Department", "label": "Enter achieved", "tone": "end"},
        ],
    ),
    (
        "quarterly-report",
        "Quarterly report - verification and delivery",
        [
            {"actor": "Department", "label": "Submit achieved", "tone": "start"},
            {"actor": "M&E", "label": "Verify or return"},
            {"actor": "M&E", "label": "Deliver to CEO"},
            {"actor": "CEO", "label": "Sign the report", "tone": "end"},
        ],
    ),
    (
        "student-request",
        "Student request - deferment, supplementary or special exam",
        [
            {"actor": "Student", "label": "Submit with reason", "tone": "start"},
            {"actor": "Registrar + Dean", "label": "Both review"},
            {"actor": "Academics", "label": "Decision recorded"},
            {"actor": "Student", "label": "Sees the outcome", "tone": "end"},
        ],
    ),
    (
        "marks",
        "Marks and grades - entry, viewing and correction",
        [
            {"actor": "Lecturer", "label": "Enter CAT marks", "tone": "start"},
            {"actor": "Lecturer or desk", "label": "Enter exam marks"},
            {"actor": "Student", "label": "Sees the result"},
            {"actor": "Academics", "label": "Correct a wrong mark", "tone": "end"},
        ],
    ),
    (
        "timetable",
        "Timetable - from build to the student's screen",
        [
            {"actor": "Academics", "label": "Build or upload", "tone": "start"},
            {"actor": "Academics", "label": "Check the grid"},
            {"actor": "Academics", "label": "Publish"},
            {"actor": "Students and lecturers", "label": "See it at once", "tone": "end"},
        ],
    ),
    (
        "clearance",
        "Student clearance - what each office releases",
        [
            {"actor": "System", "label": "Opens checklist", "tone": "start"},
            {"actor": "Finance", "label": "Clears fees"},
            {"actor": "Academics", "label": "Clears records"},
            {"actor": "Student", "label": "Cleared", "tone": "end"},
        ],
    ),
    (
        "profile-change",
        "Employee profile change - HR keeps the record clean",
        [
            {"actor": "Staff member", "label": "Edit own profile", "tone": "start"},
            {"actor": "HR", "label": "Approve each field"},
            {"actor": "Staff member", "label": "Profile updated", "tone": "end"},
        ],
    ),
]

for stem, title, steps in FLOWS:
    path, size = render(stem, title, steps)
    print(f"{stem:16s} {size[0]}x{size[1]}px  box_h={size[2]:.1f}pt  steps={len(steps)}")
