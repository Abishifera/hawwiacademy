<?php
$school_name = 'Hawwi Academy';
$school_email = 'info@hawwiacademy.com';
$school_phone = '+251910236798';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#35df1d">
    <title>System Objective - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="assets/css/ems-login.css">
    <style>
        .policy-page{padding:30px 0 10px}
        .policy-card{background:#fff;border-radius:15px;box-shadow:0 10px 30px rgba(0,0,0,0.1);padding:44px;margin:20px auto 30px;max-width:1100px}
        .policy-card h1{color:#1d9c5b;font-size:28px;margin-bottom:6px;display:flex;align-items:center;gap:10px}
        .policy-card h1 i{color:#1d9c5b}
        .policy-card .updated{color:#6c757d;font-size:0.85rem;margin-bottom:24px}
        .policy-card h2{color:#2b2d42;font-size:19px;margin:32px 0 12px;padding-left:12px;border-left:4px solid #1d9c5b;display:flex;align-items:center;gap:10px}
        .policy-card h2 i{color:#1d9c5b;width:20px;text-align:center}
        .policy-card h3{color:#3a3f52;font-size:15px;margin:20px 0 8px}
        .policy-card p,.policy-card li{color:#3d4554;font-size:0.95rem;line-height:1.7}
        .policy-card ul{padding-left:22px;margin:8px 0}
        .policy-card ul li{margin-bottom:4px}
        .policy-card strong{color:#2b2d42}
        .badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.4px}
        .badge-green{background:#e6f9f0;color:#00b894}
        .badge-blue{background:#e8f4f8;color:#0984e3}
        .badge-amber{background:#fff3cd;color:#b7791f}
        .obj-box{background:#f8f9ff;border:1px solid #eef0f8;border-radius:12px;padding:18px 20px;margin:14px 0}
        .obj-box p{margin:0}
        .matrix-wrap{overflow-x:auto;margin:12px 0}
        .matrix-wrap table{width:100%;border-collapse:collapse;font-size:0.85rem;min-width:620px}
        .matrix-wrap th{background:#1d9c5b;color:#fff;padding:9px 12px;text-align:left;font-weight:700}
        .matrix-wrap td{border:1px solid #e6e8f0;padding:8px 12px;color:#3d4554}
        .matrix-wrap tr:nth-child(even) td{background:#f8fafc}
        .matrix-wrap td.c{text-align:center;font-weight:700;color:#1d9c5b}
        .matrix-wrap td.x{text-align:center;color:#d63031}
        .status-flow{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}
        .status-chip{background:#fff3cd;color:#b7791f;border:1px solid #fde68a;padding:3px 10px;border-radius:6px;font-size:12px;font-weight:600}
        .back-home{display:inline-flex;align-items:center;gap:8px;color:#1d9c5b;text-decoration:none;font-weight:600;font-size:0.9rem;margin-bottom:6px}
        .back-home:hover{text-decoration:underline}
        .toc{background:#f8f9ff;border:1px solid #eef0f8;border-radius:12px;padding:18px 22px;margin:18px 0 8px}
        .toc a{color:#1d9c5b;text-decoration:none;display:block;padding:3px 0;font-size:0.9rem}
        .toc a:hover{text-decoration:underline}
        @media(max-width:576px){.policy-card{padding:26px 20px}}
        @media print{.policy-card{box-shadow:none;border:1px solid #ccc}}
    </style>
</head>
<body class="ems-body">
    <div class="ems-top-placeholder"></div>
    <div class="ems-container">
        <div class="policy-page">
            <a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Back to Home</a>
            <div class="policy-card">
                <h1><i class="fas fa-bullseye"></i> SYSTEM OBJECTIVE</h1>
                <div class="updated">Education Management System (ELMS) - Master System Specification | Version 1.0 | August 2026</div>

                <div class="obj-box">
                    <p><strong>Build a complete, end-to-end School Management System (ELMS)</strong> covering the entire student lifecycle — from <strong>first inquiry/registration</strong> through <strong>enrollment, daily attendance, academics, discipline, health, finance, transport</strong>, all the way to <strong>graduation/alumni status</strong> — with full <strong>role-based access</strong>, <strong>automated reporting</strong>, and <strong>roster generation</strong> at every level (class, teacher, transport, exam, substitute, staff).</p>
                    <p style="margin-top:10px;">The system must be usable by a KG-12 institution as a <strong>single source of truth</strong>: no parallel spreadsheets for attendance, no manual ID card logs, no disconnected report cards.</p>
                </div>

                <div class="toc">
                    <strong style="color:#2b2d42;">Contents</strong>
                    <a href="#roles">1. Core User Roles</a>
                    <a href="#lifecycle">2. Full Lifecycle Workflow (Registration &rarr; ID Card &rarr; Graduation)</a>
                    <a href="#attendance">3. Attendance Module</a>
                    <a href="#rosters">4. Roster Management</a>
                    <a href="#reports">5. Reports Library</a>
                    <a href="#modules">6. Additional Core Modules</a>
                    <a href="#matrix">7. Role-Based Actions Matrix</a>
                    <a href="#nonfunc">8. Non-Functional / Technical Requirements</a>
                </div>

                <h2 id="roles"><i class="fas fa-user-shield"></i> 1. Core User Roles</h2>
                <p>Each role has a <strong>distinct dashboard and permission set</strong>:</p>
                <div class="matrix-wrap">
                    <table>
                        <tr><th>Role</th><th>Primary Function</th></tr>
                        <tr><td><strong>Super Admin / IT Admin</strong></td><td>Full system config, user provisioning, security, backups, integrations</td></tr>
                        <tr><td><strong>Registrar / Admissions Officer</strong></td><td>Manages inquiries, applications, document verification, enrollment</td></tr>
                        <tr><td><strong>Principal / Head of School</strong></td><td>School-wide oversight, approvals, analytics dashboards</td></tr>
                        <tr><td><strong>Vice Principal / Grade-Level Coordinator</strong></td><td>Grade/section-level oversight, discipline escalations</td></tr>
                        <tr><td><strong>Teacher (Homeroom &amp; Subject)</strong></td><td>Attendance marking, gradebook, lesson plans, behavior notes</td></tr>
                        <tr><td><strong>Substitute Teacher</strong></td><td>Limited temporary access to assigned class roster/attendance only</td></tr>
                        <tr><td><strong>Front Office / Receptionist</strong></td><td>Visitor log, late arrivals, early pickups, ID card issuance desk</td></tr>
                        <tr><td><strong>Accountant / Finance Officer</strong></td><td>Fee invoicing, payments, scholarships, financial reports</td></tr>
                        <tr><td><strong>Transport Coordinator</strong></td><td>Bus routes, student-bus assignment, GPS/roster tracking</td></tr>
                        <tr><td><strong>Librarian</strong></td><td>Book issue/return, library card linkage, overdue tracking</td></tr>
                        <tr><td><strong>School Nurse / Health Officer</strong></td><td>Medical records, immunizations, incident logs, clinic visits</td></tr>
                        <tr><td><strong>Counselor / Psychologist</strong></td><td>Behavioral notes (restricted), counseling session logs</td></tr>
                        <tr><td><strong>HR Officer</strong></td><td>Staff records, contracts, leave, payroll interface</td></tr>
                        <tr><td><strong>Parent/Guardian</strong></td><td>View-only + limited actions (payments, pickup authorization requests, messaging)</td></tr>
                        <tr><td><strong>Student (Grade-appropriate)</strong></td><td>View-only, restricted by age/grade</td></tr>
                        <tr><td><strong>Exam Officer/Registrar (Assessments)</strong></td><td>Exam scheduling, grade entry locking, transcript generation</td></tr>
                        <tr><td><strong>Alumni Officer</strong></td><td>Post-graduation record maintenance</td></tr>
                    </table>
                </div>

                <h2 id="lifecycle"><i class="fas fa-route"></i> 2. Full Lifecycle Workflow</h2>
                <p>Every stage is a <strong>trackable status in the system with timestamps</strong> and the responsible user logged (audit trail).</p>
                <ol>
                    <li><strong>Inquiry</strong> — Prospective family submits inquiry (online form/walk-in). <span class="badge badge-amber">Inquiry Received</span></li>
                    <li><strong>Application</strong> — Application form, document upload (birth certificate, previous school records, immunization record, passport/ID photo). <span class="badge badge-amber">Application Submitted</span></li>
                    <li><strong>Document Verification</strong> — Registrar checks/approves docs. <span class="badge badge-green">Docs Verified</span> / <span class="badge badge-amber">Docs Rejected &ndash; reason</span></li>
                    <li><strong>Assessment/Placement</strong> (if applicable) — Entrance test or interview scheduling &amp; results logged.</li>
                    <li><strong>Admission Decision</strong> — Approve/Waitlist/Reject, with automated notification to parent.</li>
                    <li><strong>Enrollment &amp; Fee Agreement</strong> — Registration fee invoice generated, payment logged, enrollment contract e-signed.</li>
                    <li><strong>Class/Section Placement</strong> — Auto or manual assignment based on age/grade/capacity; triggers roster update.</li>
                    <li><strong>Family/Guardian Profile Creation</strong> — Linked guardians (with custody/pickup permissions flagged).</li>
                    <li><strong>Health &amp; Emergency Profile Setup</strong> — Allergies, medications, emergency contacts, doctor info.</li>
                    <li><strong>Transport Setup</strong> (optional) — Bus route assignment if applicable.</li>
                    <li><strong>Orientation Scheduling</strong> — For new students/parents.</li>
                    <li><strong>Uniform/Supplies Issuance Log</strong> (optional module).</li>
                    <li><strong>ID Card Generation</strong> — Photo capture, QR/barcode/RFID assignment, card printing queue, issuance confirmation with signature/photo capture at handover. <span class="badge badge-green">ID Card Issued</span> (date + issuing officer logged).</li>
                    <li><strong>System Activation</strong> — Student account + parent portal activated; attendance/gradebook access begins.</li>
                    <li><strong>Ongoing Year</strong> — Attendance, academics, discipline, health, library, transport all populate continuously.</li>
                    <li><strong>Promotion/Retention</strong> — End-of-year promotion workflow, auto-updates grade/section for next year.</li>
                    <li><strong>Transfer/Withdrawal</strong> — Transfer certificate generation, record archiving, exit interview log.</li>
                    <li><strong>Graduation</strong> — Diploma/transcript generation, alumni record conversion.</li>
                </ol>
                <div class="status-flow">
                    <span class="status-chip">Inquiry Received</span>
                    <span class="status-chip">Application Submitted</span>
                    <span class="status-chip">Docs Verified</span>
                    <span class="status-chip">Assessment Done</span>
                    <span class="status-chip">Admitted</span>
                    <span class="status-chip">Enrolled</span>
                    <span class="status-chip">Placed</span>
                    <span class="status-chip">ID Card Issued</span>
                    <span class="status-chip">Active</span>
                    <span class="status-chip">Promoted</span>
                    <span class="status-chip">Withdrawn / Graduated</span>
                </div>

                <h2 id="attendance"><i class="fas fa-clipboard-check"></i> 3. Attendance Module</h2>
                <ul>
                    <li><strong>Daily attendance</strong> (homeroom) + <strong>period-by-period attendance</strong> (subject-level, for middle/high school).</li>
                    <li><strong>Multiple capture methods:</strong> manual teacher entry, RFID/barcode card tap, biometric, QR self-check-in (with geofencing for bus/campus).</li>
                    <li><strong>Late arrival / early pickup log</strong> — captured at front office, cross-referenced to guardian authorized-pickup list.</li>
                    <li><strong>Absence types:</strong> excused, unexcused, sick, suspended, field trip, remote/online day.</li>
                    <li><strong>Parent notification automation:</strong> SMS/email/app push within X minutes of unmarked attendance.</li>
                    <li><strong>Chronic absenteeism flagging</strong> (e.g., auto-flag at 3, 5, 10 unexcused absences &mdash; configurable threshold) with escalation to counselor/VP.</li>
                    <li><strong>Substitute teacher attendance handling</strong> — same interface, scoped access.</li>
                    <li><strong>Attendance correction workflow</strong> — teacher requests change, admin approves, logged in audit trail.</li>
                    <li><strong>Bus attendance</strong> — tap-on/tap-off per route, cross-checked against homeroom attendance for safety alerts (student didn't arrive but boarded bus).</li>
                    <li><strong>Extracurricular/after-school program attendance</strong> (separate from academic day).</li>
                    <li><strong>Exam attendance</strong> (separate register, tied to exam roster).</li>
                </ul>

                <h2 id="rosters"><i class="fas fa-list-check"></i> 4. Roster Management</h2>
                <p>Rosters are <strong>generated, not just stored</strong>, and are exportable (PDF/Excel), printable, and filterable by date range, grade, section, teacher:</p>
                <ul>
                    <li><strong>Class Roster</strong> — by grade/section, auto-updates on enrollment/transfer/withdrawal.</li>
                    <li><strong>Teacher Roster / Timetable</strong> — subject load, free periods, substitution assignments.</li>
                    <li><strong>Substitute Teacher Roster</strong> — daily auto-suggested substitutes based on availability.</li>
                    <li><strong>Bus Roster</strong> — by route, with stop-level manifest.</li>
                    <li><strong>Exam Roster / Seating Chart</strong> — auto-generated by room capacity and grade.</li>
                    <li><strong>Duty Roster</strong> — staff supervision duties (recess, lunch, hallway, bus loading).</li>
                    <li><strong>Library Roster</strong> — book club/room booking schedules.</li>
                    <li><strong>Extracurricular Roster</strong> — club/team membership lists.</li>
                    <li><strong>Staff Master Roster</strong> — HR-facing, all employees by department/role.</li>
                </ul>

                <h2 id="reports"><i class="fas fa-chart-bar"></i> 5. Reports Library</h2>
                <h3>Attendance Reports</h3>
                <ul>
                    <li>Daily attendance summary (school-wide, by grade, by section)</li>
                    <li>Individual student attendance history/transcript</li>
                    <li>Chronic absenteeism report</li>
                    <li>Late arrival/early pickup trend report</li>
                    <li>Bus attendance discrepancy report</li>
                </ul>
                <h3>Academic Reports</h3>
                <ul>
                    <li>Report cards / progress reports (per term, configurable grading scale for KG vs. G1-12)</li>
                    <li>Transcripts (cumulative, official/unofficial)</li>
                    <li>Gradebook summary per teacher/class</li>
                    <li>Standardized test results tracking</li>
                    <li>GPA/class rank calculation (Grade 9-12)</li>
                    <li>Curriculum completion/lesson plan compliance report</li>
                </ul>
                <h3>Enrollment/Admissions Reports</h3>
                <ul>
                    <li>Application funnel report (inquiry &rarr; enrolled conversion rates)</li>
                    <li>Enrollment by grade/section/year (headcount trends)</li>
                    <li>Waitlist report</li>
                    <li>Withdrawal/transfer report with reasons</li>
                </ul>
                <h3>Financial Reports</h3>
                <ul>
                    <li>Outstanding fee balances (by student/family/grade)</li>
                    <li>Payment history/receipts</li>
                    <li>Scholarship/discount tracking</li>
                    <li>Revenue by term/year</li>
                    <li>Refund log</li>
                </ul>
                <h3>Health Reports</h3>
                <ul>
                    <li>Immunization compliance report (flags non-compliant students)</li>
                    <li>Clinic visit log/frequency report</li>
                    <li>Allergy/medical alert roster (for teachers/nurse)</li>
                    <li>Incident report log</li>
                </ul>
                <h3>Discipline/Behavior Reports</h3>
                <ul>
                    <li>Incident log by student/grade/type</li>
                    <li>Suspension/detention tracking</li>
                    <li>Repeat-offender flagging</li>
                </ul>
                <h3>Staff/HR Reports</h3>
                <ul>
                    <li>Staff attendance/leave report</li>
                    <li>Certification/training expiry tracking</li>
                    <li>Performance review log</li>
                </ul>
                <h3>Transport &amp; Facility Reports</h3>
                <ul>
                    <li>Route utilization report</li>
                    <li>Vehicle maintenance log</li>
                    <li>Asset/inventory report (books, equipment)</li>
                </ul>
                <h3>ID Card &amp; Security Reports</h3>
                <ul>
                    <li>ID card issuance log (issued/pending/reissued/lost)</li>
                    <li>Visitor log report</li>
                    <li>Access/entry log (if RFID gate-linked)</li>
                </ul>
                <h3>Administrative / Custom</h3>
                <ul>
                    <li>Custom report builder (drag-and-drop fields, filters, export to PDF/Excel/CSV)</li>
                    <li>Scheduled report emailing (e.g., weekly attendance auto-sent to principal)</li>
                    <li>Dashboard widgets (real-time KPIs: today's attendance %, fee collection %, open incidents)</li>
                </ul>

                <h2 id="modules"><i class="fas fa-cubes"></i> 6. Additional Core Modules</h2>
                <ul>
                    <li><strong>Academics:</strong> curriculum mapping, lesson planning, gradebook, homework/assignment portal, standards-based grading option for KG-2.</li>
                    <li><strong>Timetable/Scheduling Engine:</strong> auto-conflict detection for teacher/room double-booking.</li>
                    <li><strong>Fee &amp; Finance:</strong> invoicing, online payment gateway integration, payment plans, refunds.</li>
                    <li><strong>Library:</strong> catalog, issue/return, fines, reservation.</li>
                    <li><strong>Transport:</strong> route mapping, GPS tracking, driver assignment.</li>
                    <li><strong>Health:</strong> immunization records, clinic visits, medication administration log.</li>
                    <li><strong>Discipline:</strong> incident reporting, behavior point systems, parent conferences log.</li>
                    <li><strong>Communication:</strong> SMS/email/push notifications, parent-teacher messaging, schoolwide announcements, permission slip e-signatures.</li>
                    <li><strong>HR/Payroll interface:</strong> staff records, leave requests, contract management.</li>
                    <li><strong>Document Management:</strong> certificate generation (transfer, graduation, character certificates), digital document vault per student.</li>
                    <li><strong>Alumni Module:</strong> post-graduation contact retention, event invitations.</li>
                    <li><strong>Parent Portal:</strong> view attendance, grades, invoices, pay fees, update pickup authorization, message teachers.</li>
                    <li><strong>Student Portal</strong> (age-gated): view own grades/homework, library account.</li>
                    <li><strong>Multi-campus support</strong> (if applicable): shared or isolated data per campus.</li>
                    <li><strong>Audit Trail/Security Log:</strong> every create/edit/delete action logged with user + timestamp.</li>
                    <li><strong>Data Privacy/Compliance:</strong> FERPA/GDPR-style consent tracking, role-based data masking (e.g., teachers shouldn't see fee balances, nurses shouldn't see grades unless authorized).</li>
                </ul>

                <h2 id="matrix"><i class="fas fa-table"></i> 7. Role-Based Actions Matrix</h2>
                <div class="matrix-wrap">
                    <table>
                        <tr><th>Action</th><th>Registrar</th><th>Teacher</th><th>Front Office</th><th>Nurse</th><th>Parent</th><th>Finance</th></tr>
                        <tr><td>Create student record</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                        <tr><td>Mark attendance</td><td class="x">&#10007;</td><td class="c">&#10003;</td><td class="c">&#10003; (late log)</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                        <tr><td>Issue ID card</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                        <tr><td>Enter grades</td><td class="x">&#10007;</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                        <tr><td>View grades</td><td class="c">&#10003;</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="c">&#10003; (own child)</td><td class="x">&#10007;</td></tr>
                        <tr><td>Log medical incident</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                        <tr><td>Generate invoice</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="c">&#10003;</td></tr>
                        <tr><td>Approve fee refund</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="c">&#10003;</td></tr>
                        <tr><td>Update pickup authorization</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="c">&#10003; (request only, needs approval)</td><td class="x">&#10007;</td></tr>
                        <tr><td>Generate transcript</td><td class="c">&#10003;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td><td class="x">&#10007;</td></tr>
                    </table>
                </div>
                <p><small>Legend: <span class="badge badge-green">&#10003; Allowed</span> <span class="badge badge-amber">&#10007; Not allowed</span> &mdash; Build the full matrix for every role &times; every action in the system before development starts.</small></p>

                <h2 id="nonfunc"><i class="fas fa-gears"></i> 8. Non-Functional / Technical Requirements</h2>
                <ul>
                    <li><strong>Role-based access control (RBAC)</strong> with field-level permissions, not just module-level.</li>
                    <li><strong>Full audit logging</strong> (who/what/when for every record change).</li>
                    <li><strong>Data backup &amp; disaster recovery plan.</strong></li>
                    <li><strong>Multi-language support</strong> if needed.</li>
                    <li><strong>Mobile-responsive parent/teacher apps.</strong></li>
                    <li><strong>API/integration support</strong> (payment gateways, SMS gateways, biometric/RFID hardware, government education reporting systems if applicable).</li>
                    <li><strong>Scalable for multi-year historical data</strong> (10+ years of records per student).</li>
                    <li><strong>Configurable grading scales</strong> (different for KG vs. elementary vs. high school).</li>
                    <li><strong>Configurable academic calendar/terms</strong> per school.</li>
                </ul>

                <p style="margin-top:28px;padding-top:16px;border-top:1px solid #eef0f8;color:#6c757d;font-size:0.85rem;">Questions about this specification? Contact <strong><?php echo htmlspecialchars($school_email); ?></strong> or <strong><?php echo htmlspecialchars($school_phone); ?></strong>.</p>
            </div>
        </div>
    </div>

    <footer class="ems-footer">
        <div class="ems-footer-inner">
            <div class="ems-footer-links">
                <a href="index.php">Home</a>
                <a href="system_objective.php">System Objective</a>
                <a href="privacy_policy.php">Privacy Policy</a>
                <a href="terms_of_service.php">Terms of Service</a>
            </div>
            <p class="ems-copyright">&copy; <?php echo date('Y'); ?> Education Management System By ethio telecom</p>
        </div>
    </footer>
</body>
</html>
