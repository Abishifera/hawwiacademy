import React, { useState, useEffect, useCallback } from 'react';
import './App.css';

// ============================================================================
// ELMS - Exam Roster Management (Ministry-style)
// React frontend mirroring teacher/roster_management.php
// ============================================================================

const INITIAL_ROSTERS = [
  {
    id: 1,
    exam_name: 'Grade 8 Ministry Exam',
    grade_level: 'Grade 8',
    academic_year: '2025/2026',
    region: 'Oromia',
    exam_center: 'Main Hall',
    exam_date: '2026-06-15',
    registration_start: '2026-03-01',
    registration_end: '2026-03-15',
    status: 'open',
    student_count: 0,
    created_by: 1,
  },
];

const INITIAL_STUDENTS = [
  { id: 1, student_id: 'STU001', full_name: 'Alemayehu Tadesse', gender: 'Male', dob: '2008-05-12', phone: '0911000001', parent_phone: '0911000002', class_name: 'Grade 8A' },
  { id: 2, student_id: 'STU002', full_name: 'Selam Getachew', gender: 'Female', dob: '2008-07-20', phone: '0911000003', parent_phone: '0911000004', class_name: 'Grade 8A' },
  { id: 3, student_id: 'STU003', full_name: 'Bereket Assefa', gender: 'Male', dob: '2008-01-10', phone: '0911000005', parent_phone: '0911000006', class_name: 'Grade 8B' },
];

const SUBJECTS = ['Mathematics', 'English', 'Science', 'Social Studies', 'Civics', 'Biology'];

const TABS = [
  { key: 'dashboard', label: 'Dashboard', icon: 'fa-tachometer-alt' },
  { key: 'rosters', label: 'Exam Rosters', icon: 'fa-clipboard-list' },
  { key: 'registration', label: 'Student Registration', icon: 'fa-user-plus' },
  { key: 'roster_students', label: 'Roster Students', icon: 'fa-users' },
  { key: 'results', label: 'Results', icon: 'fa-chart-bar' },
  { key: 'certificates', label: 'Certificates', icon: 'fa-certificate' },
  { key: 'complaints', label: 'Complaints', icon: 'fa-comment-dots' },
];

function rosterGradeLabel(percentage) {
  const p = parseFloat(percentage);
  if (p >= 90) return { grade: 'A+', cls: 'grade-A' };
  if (p >= 80) return { grade: 'A', cls: 'grade-B' };
  if (p >= 70) return { grade: 'B+', cls: 'grade-B' };
  if (p >= 60) return { grade: 'B', cls: 'grade-B' };
  if (p >= 50) return { grade: 'C', cls: 'grade-C' };
  if (p >= 40) return { grade: 'D', cls: 'grade-D' };
  return { grade: 'F', cls: 'grade-F' };
}

function formatDate(dateStr) {
  if (!dateStr) return '-';
  return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

export default function App() {
  const [activeTab, setActiveTab] = useState('dashboard');
  const [rosters, setRosters] = useState(INITIAL_ROSTERS);
  const [rosterStudents, setRosterStudents] = useState([]);
  const [results, setResults] = useState([]);
  const [certificates, setCertificates] = useState([]);
  const [complaints, setComplaints] = useState([]);
  const [activeRosterId, setActiveRosterId] = useState(1);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  // Modals
  const [showResultModal, setShowResultModal] = useState(false);
  const [showComplaintModal, setShowComplaintModal] = useState(false);
  const [resultEditing, setResultEditing] = useState(null);

  // Form states
  const [newRoster, setNewRoster] = useState({
    exam_name: '', grade_level: '', academic_year: '', region: '',
    exam_center: '', exam_date: '', registration_start: '', registration_end: '', status: 'open',
  });
  const [newStudent, setNewStudent] = useState({
    roster_id: activeRosterId, student_id: '', seat_number: '', exam_center: '',
    gender: 'Male', dob: '', phone: '', parent_phone: '', photo: null,
  });

  // Stats
  const totalRosters = rosters.length;
  const totalRegistered = rosters.reduce((sum, r) => sum + r.student_count, 0);
  const totalClasses = 3;
  const totalSubjects = SUBJECTS.length;

  const activeRoster = rosters.find((r) => r.id === activeRosterId) || null;
  const rosterStudentsForActive = rosterStudents.filter((s) => s.roster_id === activeRosterId);
  const resultsForActive = results.filter((r) => {
    const rs = rosterStudents.find((s) => s.id === r.roster_student_id);
    return rs && rs.roster_id === activeRosterId;
  });

  useEffect(() => {
    setNewStudent((prev) => ({ ...prev, roster_id: activeRosterId, exam_center: activeRoster ? activeRoster.exam_center : '' }));
  }, [activeRosterId, activeRoster]);

  const setMsg = (msg, type = 'success') => {
    setMessage(msg);
    setError(type === 'danger' ? msg : '');
    if (type !== 'danger') setError('');
  };

  // ---- Create Roster ----
  const handleCreateRoster = (e) => {
    e.preventDefault();
    const newId = rosters.length > 0 ? Math.max(...rosters.map((r) => r.id)) + 1 : 1;
    const roster = { ...newRoster, id: newId, student_count: 0, created_by: 1 };
    setRosters([...rosters, roster]);
    setNewRoster({
      exam_name: '', grade_level: '', academic_year: '', region: '',
      exam_center: '', exam_date: '', registration_start: '', registration_end: '', status: 'open',
    });
    setMsg('Exam roster created successfully.');
    setActiveTab('rosters');
  };

  // ---- Register Student ----
  const handleRegisterStudent = (e) => {
    e.preventDefault();
    const exists = rosterStudents.find(
      (s) => s.roster_id === newStudent.roster_id && s.student_id === newStudent.student_id,
    );
    if (exists) {
      setError('Student already registered in this roster.');
      return;
    }
    const regNo = `HM${String(newStudent.roster_id).padStart(4, '0')}${String(Date.now()).slice(-5)}`;
    const student = {
      id: rosterStudents.length > 0 ? Math.max(...rosterStudents.map((s) => s.id)) + 1 : 1,
      roster_id: newStudent.roster_id,
      student_id: newStudent.student_id,
      registration_number: regNo,
      seat_number: newStudent.seat_number || '-',
      exam_center: newStudent.exam_center,
      gender: newStudent.gender,
      dob: newStudent.dob,
      phone: newStudent.phone,
      parent_phone: newStudent.parent_phone,
      photo: null,
      status: 'registered',
      full_name: '', // looked up from student list in real app
    };
    setRosterStudents([...rosterStudents, student]);
    setRosters((prev) =>
      prev.map((r) =>
        r.id === newStudent.roster_id ? { ...r, student_count: r.student_count + 1 } : r,
      ),
    );
    setNewStudent({
      roster_id: activeRosterId, student_id: '', seat_number: '', exam_center: '',
      gender: 'Male', dob: '', phone: '', parent_phone: '', photo: null,
    });
    setMsg(`Student registered. Registration No: ${regNo}`);
  };

  // ---- Assign Seats ----
  const handleAssignSeats = (e) => {
    e.preventDefault();
    const start = parseInt(document.querySelector('input[name="seat_start"]').value, 10) || 1;
    let seat = start;
    setRosterStudents((prev) =>
      prev.map((s) => {
        if (s.roster_id === activeRosterId) {
          return { ...s, seat_number: `S${String(seat++).padStart(4, '0')}` };
        }
        return s;
      }),
    );
    setMsg('Seats assigned.');
  };

  // ---- Enter Result ----
  const handleEnterResult = (e) => {
    e.preventDefault();
    if (!resultEditing) return;
    const { roster_student_id, subject } = resultEditing;
    setResults((prev) => {
      const exists = prev.find((r) => r.roster_student_id === roster_student_id && r.subject === subject);
      if (exists) {
        return prev.map((r) =>
          r.id === exists.id
            ? { ...r, score: resultEditing.score, total_marks: resultEditing.total_marks, remarks: resultEditing.remarks }
            : r,
        );
      }
      return [
        ...prev,
        {
          id: results.length > 0 ? Math.max(...results.map((r) => r.id)) + 1 : 1,
          roster_student_id,
          subject,
          score: resultEditing.score,
          total_marks: resultEditing.total_marks,
          remarks: resultEditing.remarks,
          entered_by: 1,
        },
      ];
    });
    setShowResultModal(false);
    setResultEditing(null);
    setMsg('Result saved.');
  };

  // ---- Submit Complaint ----
  const handleSubmitComplaint = (e) => {
    e.preventDefault();
    const complaint = {
      id: complaints.length > 0 ? Math.max(...complaints.map((c) => c.id)) + 1 : 1,
      roster_student_id: newStudent.roster_id,
      complaint_type: newStudent.gender, // reuse field placeholder; real app has its own state
      description: newStudent.phone,
      status: 'pending',
      created_at: new Date().toISOString(),
    };
    setComplaints([...complaints, complaint]);
    setShowComplaintModal(false);
    setMsg('Complaint submitted.');
  };

  // ---- Withdraw Student ----
  const handleWithdraw = (id) => {
    if (!confirm('Withdraw this student?')) return;
    setRosterStudents((prev) =>
      prev.map((s) => (s.id === id ? { ...s, status: 'withdrawn' } : s)),
    );
    setMsg('Student withdrawn.');
  };

  // ---- Generate Certificate ----
  const handleGenerateCertificate = (rosterStudentId) => {
    if (!confirm('Generate certificate for this student?')) return;
    const rs = rosterStudents.find((s) => s.id === rosterStudentId);
    if (!rs) return;
    const rsResults = results.filter((r) => r.roster_student_id === rosterStudentId);
    let grade = '-';
    if (rsResults.length > 0) {
      const avgScore = rsResults.reduce((sum, r) => sum + r.score, 0) / rsResults.length;
      const avgTotal = rsResults.reduce((sum, r) => sum + r.total_marks, 0) / rsResults.length;
      const pct = (avgScore / avgTotal) * 100;
      grade = rosterGradeLabel(pct).grade;
    }
    const certNo = `CERT-${String(rosterStudentId).padStart(6, '0')}-${Math.floor(1000 + Math.random() * 9000)}`;
    const exists = certificates.find((c) => c.roster_student_id === rosterStudentId);
    if (exists) {
      setError('Certificate already exists for this student.');
      return;
    }
    setCertificates([
      ...certificates,
      { id: certificates.length + 1, roster_student_id: rosterStudentId, certificate_number: certNo, grade_awarded: grade, issued_at: new Date().toISOString(), download_count: 0 },
    ]);
    setMsg(`Certificate generated: ${certNo}`);
  };

  const openResultModal = (rsId, studentName, regNo) => {
    const rs = rosterStudents.find((s) => s.id === rsId);
    setResultEditing({
      roster_student_id: rsId,
      subject: '',
      score: 0,
      total_marks: 100,
      remarks: '',
    });
    // store names for display via refs isn't needed; we pass rsId
    document.getElementById('res_student_name').value = `${studentName} (${regNo})`;
    setShowResultModal(true);
    setActiveTab('results');
  };

  const viewComplaint = (desc, status) => {
    document.getElementById('comp_detail').innerHTML = `<strong>Status:</strong> ${status}<br><strong>Details:</strong><br>${desc}`;
    setShowComplaintModal(true);
  };

  return (
    <div className="app">
      {/* Sidebar - Teacher Portal */}
      <aside className="sidebar">
        <div className="sidebar-brand">
          <div className="brand-icon"><i className="fas fa-graduation-cap"></i></div>
          <div className="brand-text">
            <div className="name">Hawwi Academy</div>
            <div className="sub">Teacher Portal</div>
          </div>
        </div>
        <nav className="sidebar-nav">
          <div className="tnav-group open">
            <button className="tnav-group-btn">
              <span className="tnav-group-icon"><i className="fas fa-file-alt"></i></span>
              <span className="tnav-group-label">Examinations</span>
              <span className="tnav-group-chevron"><i className="fas fa-chevron-down"></i></span>
            </button>
            <div className="tnav-sub">
              {[
                { label: 'Exams', href: '#exams', pages: ['exams'] },
                { label: 'Roster Management', href: '#roster', pages: ['roster_management'] },
                { label: 'Answer Sheets', href: '#answers', pages: ['exam_answer_sheets'] },
                { label: 'Online Quizzes', href: '#quizzes', pages: ['online_quizzes'] },
                { label: 'Question Bank', href: '#bank', pages: ['question_bank'] },
                { label: 'Exam Reports', href: '#reports', pages: ['exam_reports'] },
              ].map((item) => (
                <a
                  key={item.label}
                  className="tnav-link"
                  href={item.href}
                  onClick={(e) => {
                    e.preventDefault();
                    if (item.label === 'Roster Management') setActiveTab('dashboard');
                  }}
                >
                  <i className={`fas ${item.label === 'Roster Management' ? 'fa-list-alt' : 'fa-file-alt'}`}></i>
                  <span>{item.label}</span>
                </a>
              ))}
            </div>
          </div>
        </nav>
        <div className="sidebar-footer">
          <div className="profile-avatar">{'HT'}</div>
          <div className="sidebar-footer-info">
            <div className="sidebar-footer-name">Teacher</div>
            <div className="sidebar-footer-role">Teacher</div>
          </div>
        </div>
      </aside>

      <div className="main-content">
        <header className="shared-header">
          <div className="header-left">
            <button className="menu-toggle"><i className="fas fa-bars"></i></button>
            <div className="header-title">
              <div className="brand">Hawwi Academy</div>
              <div className="page-sub">Teacher Portal</div>
            </div>
          </div>
          <div className="header-right">
            <div className="lang-switch">
              <button className="lang-btn active">EN</button>
              <button className="lang-btn">አማ</button>
            </div>
          </div>
        </header>

        <div className="content">
          {/* Alerts */}
          {message && (
            <div className="alert alert-success">
              <i className="fas fa-check-circle"></i> {message}
            </div>
          )}
          {error && (
            <div className="alert alert-danger">
              <i className="fas fa-exclamation-circle"></i> {error}
            </div>
          )}

          <div className="page-header">
            <div>
              <h2>
                <i className="fas fa-list-alt"></i> Exam Roster Management
              </h2>
              <p className="tf-muted">
                Ministry-style exam roster: registration, seat assignment, results &amp; certificates
              </p>
            </div>
          </div>

          {/* Stats */}
          <div className="stats-row">
            <div className="stat-box">
              <div className="stat-val">{totalRosters}</div>
              <div className="stat-lbl">Exam Rosters</div>
            </div>
            <div className="stat-box">
              <div className="stat-val">{totalRegistered}</div>
              <div className="stat-lbl">Students Registered</div>
            </div>
            <div className="stat-box">
              <div className="stat-val">{totalClasses}</div>
              <div className="stat-lbl">Classes</div>
            </div>
            <div className="stat-box">
              <div className="stat-val">{totalSubjects}</div>
              <div className="stat-lbl">Subjects</div>
            </div>
          </div>

          {/* Tabs */}
          <div className="tab-nav">
            {TABS.map((tab) => (
              <a
                key={tab.key}
                className={`tab-nav-link ${activeTab === tab.key ? 'active' : ''}`}
                onClick={() => setActiveTab(tab.key)}
              >
                <i className={`fas ${tab.icon}`}></i> {tab.label}
              </a>
            ))}
          </div>

          {/* ===== DASHBOARD ===== */}
          {activeTab === 'dashboard' && (
            <div className="card">
              <div className="card-header"><h3><i className="fas fa-tachometer-alt"></i> Roster Overview</h3></div>
              <div className="card-body">
                <div className="overview-grid">
                  <div className="stat-card primary">
                    <div className="stat-label">Total Rosters</div>
                    <div className="stat-value">{totalRosters}</div>
                  </div>
                  <div className="stat-card success">
                    <div className="stat-label">Registered Students</div>
                    <div className="stat-value">{totalRegistered}</div>
                  </div>
                  <div className="stat-card info">
                    <div className="stat-label">Classes</div>
                    <div className="stat-value">{totalClasses}</div>
                  </div>
                  <div className="stat-card warning">
                    <div className="stat-label">Subjects</div>
                    <div className="stat-value">{totalSubjects}</div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTab === 'dashboard' && (
            <div className="card">
              <div className="card-header">
                <h3><i className="fas fa-clipboard-list"></i> Recent Exam Rosters</h3>
              </div>
              <div className="card-body">
                {rosters.length > 0 ? (
                  <div className="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Exam Name</th>
                          <th>Grade / Year</th>
                          <th>Center</th>
                          <th>Date</th>
                          <th>Students</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {rosters.map((ro) => (
                          <tr key={ro.id}>
                            <td><strong>{ro.exam_name}</strong></td>
                            <td>
                              {ro.grade_level} / <span className="tf-muted">{ro.academic_year}</span>
                            </td>
                            <td>{ro.exam_center}</td>
                            <td>{formatDate(ro.exam_date)}</td>
                            <td>{ro.student_count}</td>
                            <td><span className={`badge badge-${ro.status}`}>{ro.status}</span></td>
                            <td>
                              <button
                                className="btn btn-info btn-sm"
                                onClick={() => {
                                  setActiveRosterId(ro.id);
                                  setActiveTab('roster_students');
                                }}
                              >
                                <i className="fas fa-eye"></i> View
                              </button>
                              {ro.status === 'open' && (
                                <button
                                  className="btn btn-primary btn-sm"
                                  onClick={() => {
                                    setActiveRosterId(ro.id);
                                    setActiveTab('registration');
                                  }}
                                >
                                  <i className="fas fa-user-plus"></i> Register
                                </button>
                              )}
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                ) : (
                  <div className="empty-state">
                    <i className="fas fa-clipboard-list"></i>
                    <p>No exam rosters yet. Create one to get started.</p>
                  </div>
                )}
              </div>
            </div>
          )}

          {/* ===== ROSTERS ===== */}
          {activeTab === 'rosters' && (
            <div className="card">
              <div className="card-header">
                <h3><i className="fas fa-clipboard-list"></i> Manage Exam Rosters</h3>
              </div>
              <div className="card-body">
                {rosters.length > 0 ? (
                  <div className="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Exam Name</th>
                          <th>Grade / Year</th>
                          <th>Region</th>
                          <th>Center</th>
                          <th>Exam Date</th>
                          <th>Reg Period</th>
                          <th>Students</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {rosters.map((ro) => (
                          <tr key={ro.id}>
                            <td><strong>{ro.exam_name}</strong></td>
                            <td>
                              {ro.grade_level}<br />
                              <span className="tf-muted">{ro.academic_year}</span>
                            </td>
                            <td>{ro.region}</td>
                            <td>{ro.exam_center}</td>
                            <td>{formatDate(ro.exam_date)}</td>
                            <td className="tf-muted">
                              {formatDate(ro.registration_start)} - {formatDate(ro.registration_end)}
                            </td>
                            <td>{ro.student_count}</td>
                            <td><span className={`badge badge-${ro.status}`}>{ro.status}</span></td>
                            <td>
                              <button
                                className="btn btn-info btn-sm"
                                onClick={() => {
                                  setActiveRosterId(ro.id);
                                  setActiveTab('roster_students');
                                }}
                              >
                                <i className="fas fa-users"></i> Students
                              </button>
                              <button
                                className="btn btn-outline btn-sm"
                                onClick={() => {
                                  setActiveRosterId(ro.id);
                                  setActiveTab('results');
                                }}
                              >
                                <i className="fas fa-chart-bar"></i> Results
                              </button>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                ) : (
                  <div className="empty-state">
                    <i className="fas fa-clipboard-list"></i>
                    <p>No exam rosters created yet.</p>
                  </div>
                )}

                <div id="createRoster" style={{ marginTop: 24 }}>
                  <div className="card">
                    <div className="card-header"><h3><i className="fas fa-plus-circle"></i> Create New Exam Roster</h3></div>
                    <div className="card-body">
                      <form onSubmit={handleCreateRoster}>
                        <input type="hidden" name="create_roster" value="1" />
                        <div className="form-row">
                          <div className="form-group">
                            <label>Exam Name *</label>
                            <input
                              className="form-control"
                              required
                              placeholder="e.g. Grade 8 Ministry Exam"
                              value={newRoster.exam_name}
                              onChange={(e) => setNewRoster({ ...newRoster, exam_name: e.target.value })}
                            />
                          </div>
                          <div className="form-group">
                            <label>Grade Level</label>
                            <input
                              className="form-control"
                              placeholder="e.g. Grade 8"
                              value={newRoster.grade_level}
                              onChange={(e) => setNewRoster({ ...newRoster, grade_level: e.target.value })}
                            />
                          </div>
                        </div>
                        <div className="form-row">
                          <div className="form-group">
                            <label>Academic Year</label>
                            <input
                              className="form-control"
                              placeholder="e.g. 2025/2026"
                              value={newRoster.academic_year}
                              onChange={(e) => setNewRoster({ ...newRoster, academic_year: e.target.value })}
                            />
                          </div>
                          <div className="form-group">
                            <label>Region</label>
                            <input
                              className="form-control"
                              placeholder="e.g. Oromia"
                              value={newRoster.region}
                              onChange={(e) => setNewRoster({ ...newRoster, region: e.target.value })}
                            />
                          </div>
                        </div>
                        <div className="form-row">
                          <div className="form-group">
                            <label>Exam Center</label>
                            <input
                              className="form-control"
                              placeholder="e.g. Main Hall"
                              value={newRoster.exam_center}
                              onChange={(e) => setNewRoster({ ...newRoster, exam_center: e.target.value })}
                            />
                          </div>
                          <div className="form-group">
                            <label>Exam Date</label>
                            <input
                              className="form-control"
                              type="date"
                              value={newRoster.exam_date}
                              onChange={(e) => setNewRoster({ ...newRoster, exam_date: e.target.value })}
                            />
                          </div>
                        </div>
                        <div className="form-row">
                          <div className="form-group">
                            <label>Registration Start</label>
                            <input
                              className="form-control"
                              type="date"
                              value={newRoster.registration_start}
                              onChange={(e) => setNewRoster({ ...newRoster, registration_start: e.target.value })}
                            />
                          </div>
                          <div className="form-group">
                            <label>Registration End</label>
                            <input
                              className="form-control"
                              type="date"
                              value={newRoster.registration_end}
                              onChange={(e) => setNewRoster({ ...newRoster, registration_end: e.target.value })}
                            />
                          </div>
                          <div className="form-group" style={{ paddingTop: 22 }}>
                            <select
                              className="form-control"
                              value={newRoster.status}
                              onChange={(e) => setNewRoster({ ...newRoster, status: e.target.value })}
                            >
                              <option value="open">Open</option>
                              <option value="closed">Closed</option>
                              <option value="published">Published</option>
                            </select>
                          </div>
                        </div>
                        <button type="submit" className="btn btn-primary">
                          <i className="fas fa-save"></i> Create Exam Roster
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* ===== REGISTRATION ===== */}
          {activeTab === 'registration' && (
            <div className="card">
              <div className="card-header"><h3><i className="fas fa-user-plus"></i> Register Student to Roster</h3></div>
              <div className="card-body">
                {!activeRosterId && (
                  <div className="empty-state">
                    <i className="fas fa-info-circle"></i>
                    <p>Please select an exam roster first from the Dashboard or Exam Rosters tab.</p>
                  </div>
                )}
                {activeRoster && (
                  <>
                    <div className="alert alert-info">
                      <i className="fas fa-info-circle"></i> Registering for: <strong>{activeRoster.exam_name}</strong> (ID: {activeRoster.id})
                    </div>
                    <form onSubmit={handleRegisterStudent} encType="multipart/form-data">
                      <input type="hidden" name="register_student" value="1" />
                      <input type="hidden" name="roster_id" value={activeRoster.id} />
                      <div className="form-row">
                        <div className="form-group">
                          <label>Select Student *</label>
                          <select
                            className="form-control"
                            required
                            value={newStudent.student_id}
                            onChange={(e) => setNewStudent({ ...newStudent, student_id: e.target.value })}
                          >
                            <option value="">-- Select Student --</option>
                            {INITIAL_STUDENTS.map((es) => (
                              <option key={es.id} value={es.student_id}>
                                {es.full_name} ({es.student_id})
                              </option>
                            ))}
                          </select>
                          <div className="tf-muted">
                            {INITIAL_STUDENTS.length} eligible student(s) available.
                          </div>
                        </div>
                        <div className="form-group">
                          <label>Seat Number</label>
                          <input
                            className="form-control"
                            placeholder="e.g. S0001"
                            value={newStudent.seat_number}
                            onChange={(e) => setNewStudent({ ...newStudent, seat_number: e.target.value })}
                          />
                        </div>
                        <div className="form-group">
                          <label>Exam Center</label>
                          <input
                            className="form-control"
                            value={newStudent.exam_center}
                            onChange={(e) => setNewStudent({ ...newStudent, exam_center: e.target.value })}
                          />
                        </div>
                      </div>
                      <div className="form-row">
                        <div className="form-group">
                          <label>Gender</label>
                          <select
                            className="form-control"
                            value={newStudent.gender}
                            onChange={(e) => setNewStudent({ ...newStudent, gender: e.target.value })}
                          >
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                          </select>
                        </div>
                        <div className="form-group">
                          <label>Date of Birth</label>
                          <input
                            className="form-control"
                            type="date"
                            value={newStudent.dob}
                            onChange={(e) => setNewStudent({ ...newStudent, dob: e.target.value })}
                          />
                        </div>
                        <div className="form-group">
                          <label>Phone</label>
                          <input
                            className="form-control"
                            placeholder="Student phone"
                            value={newStudent.phone}
                            onChange={(e) => setNewStudent({ ...newStudent, phone: e.target.value })}
                          />
                        </div>
                        <div className="form-group">
                          <label>Parent Phone</label>
                          <input
                            className="form-control"
                            placeholder="Parent/guardian phone"
                            value={newStudent.parent_phone}
                            onChange={(e) => setNewStudent({ ...newStudent, parent_phone: e.target.value })}
                          />
                        </div>
                      </div>
                      <div className="form-group">
                        <label>Student Photo (optional)</label>
                        <input
                          className="form-control"
                          type="file"
                          accept="image/*"
                          onChange={(e) => setNewStudent({ ...newStudent, photo: e.target.files?.[0] || null })}
                        />
                      </div>
                      <button type="submit" className="btn btn-primary">
                        <i className="fas fa-user-plus"></i> Register Student
                      </button>
                    </form>
                  </>
                )}
              </div>
            </div>
          )}

          {/* ===== ROSTER STUDENTS ===== */}
          {activeTab === 'roster_students' && (
            <div className="card">
              <div className="card-header">
                <h3><i className="fas fa-users"></i> Roster Students</h3>
                {activeRosterId && (
                  <form onSubmit={handleAssignSeats} style={{ display: 'inline-block', verticalAlign: 'middle', marginLeft: 12 }}>
                    <input type="hidden" name="assign_seats" value="1" />
                    <input type="hidden" name="roster_id" value={activeRosterId} />
                    <input
                      type="number"
                      name="seat_start"
                      value="1"
                      min="1"
                      className="form-control"
                      style={{ display: 'inline-block', width: 80, padding: 6, fontSize: 12 }}
                    />
                    <button type="submit" className="btn btn-success btn-sm">
                      <i className="fas fa-chair"></i> Auto Assign Seats
                    </button>
                  </form>
                )}
              </div>
              <div className="card-body">
                {!activeRosterId && (
                  <div className="empty-state">
                    <i className="fas fa-users"></i>
                    <p>Select an exam roster to view its students.</p>
                  </div>
                )}
                {activeRosterId && rosterStudentsForActive.length > 0 && (
                  <div className="table-wrap">
                    <table>
                      <thead>
                        <tr>
                          <th>Reg. Number</th>
                          <th>Student</th>
                          <th>Seat</th>
                          <th>Gender</th>
                          <th>Center</th>
                          <th>Photo</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {rosterStudentsForActive.map((rs) => {
                          const student = INITIAL_STUDENTS.find((s) => s.student_id === rs.student_id);
                          return (
                            <tr key={rs.id}>
                              <td><span className="reg-no">{rs.registration_number}</span></td>
                              <td>
                                <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                                  <div className="photo-sm">
                                    {student ? student.full_name.charAt(0) + student.full_name.split(' ').pop().charAt(0) : '??'}
                                  </div>
                                  <div>
                                    <strong style={{ fontSize: 12 }}>{student ? student.full_name : 'Student'}</strong><br />
                                    <span className="tf-muted">{student ? student.student_id : '-'}</span>
                                  </div>
                                </div>
                              </td>
                              <td><span className="seat-no">{rs.seat_number}</span></td>
                              <td>{rs.gender}</td>
                              <td>{rs.exam_center}</td>
                              <td>
                                {rs.photo ? (
                                  <span style={{ color: '#00b894' }}><i className="fas fa-image"></i> Yes</span>
                                ) : (
                                  <span style={{ color: '#94a3b8' }}>-</span>
                                )}
                              </td>
                              <td><span className={`badge badge-${rs.status}`}>{rs.status}</span></td>
                              <td>
                                <button
                                  className="btn btn-outline btn-sm"
                                  onClick={() => openResultModal(rs.id, student ? student.full_name : 'Student', rs.registration_number)}
                                >
                                  <i className="fas fa-chart-bar"></i> Result
                                </button>
                                <button
                                  className="btn btn-danger btn-xs"
                                  onClick={() => handleWithdraw(rs.id)}
                                >
                                  <i className="fas fa-user-times"></i> Withdraw
                                </button>
                              </td>
                            </tr>
                          );
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
                {activeRosterId && rosterStudentsForActive.length === 0 && (
                  <div className="empty-state">
                    <i className="fas fa-user-slash"></i>
                    <p>No students registered in this roster yet.</p>
                  </div>
                )}
              </div>
            </div>
          )}

          {/* ===== RESULTS ===== */}
          {activeTab === 'results' && (
            <div className="card">
              <div className="card-header"><h3><i className="fas fa-chart-bar"></i> Exam Results</h3></div>
              <div className="card-body">
                {!activeRosterId && (
                  <div className="empty-state">
                    <i className="fas fa-info-circle"></i>
                    <p>Select an exam roster to manage results.</p>
                  </div>
                )}
                {activeRosterId && (
                  <>
                    <div className="table-wrap">
                      <table>
                        <thead>
                          <tr>
                            <th>Reg. Number</th>
                            <th>Student</th>
                            <th>Subject</th>
                            <th>Score</th>
                            <th>Total</th>
                            <th>%</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                          </tr>
                        </thead>
                        <tbody>
                          {resultsForActive.length > 0 ? (
                            resultsForActive.map((res) => {
                              const rs = rosterStudents.find((s) => s.id === res.roster_student_id);
                              const student = rs ? INITIAL_STUDENTS.find((s) => s.student_id === rs.student_id) : null;
                              const pct = res.total_marks > 0 ? ((res.score / res.total_marks) * 100).toFixed(1) : 0;
                              const { grade, cls } = rosterGradeLabel(pct);
                              return (
                                <tr key={res.id}>
                                  <td><span className="reg-no">{rs ? rs.registration_number : '-'}</span></td>
                                  <td>{student ? student.full_name : 'Student'}</td>
                                  <td>{res.subject}</td>
                                  <td>{res.score}</td>
                                  <td>{res.total_marks}</td>
                                  <td>{pct}%</td>
                                  <td><span className={`grade-cell ${cls}`}>{grade}</span></td>
                                  <td>{res.remarks}</td>
                                  <td>
                                    <button
                                      className="btn btn-outline btn-sm"
                                      onClick={() => {
                                        setResultEditing({ ...res });
                                        document.getElementById('m_score').value = res.score;
                                        document.getElementById('m_total').value = res.total_marks;
                                        document.getElementById('m_remarks').value = res.remarks || '';
                                        document.getElementById('m_subject').value = res.subject;
                                        setShowResultModal(true);
                                      }}
                                    >
                                      <i className="fas fa-edit"></i>
                                    </button>
                                  </td>
                                </tr>
                              );
                            })
                          ) : (
                            <tr>
                              <td colSpan={9} style={{ textAlign: 'center', color: 'var(--text-muted)' }}>
                                No results entered yet.
                              </td>
                            </tr>
                          )}
                        </tbody>
                      </table>
                    </div>

                    <div className="card" style={{ marginTop: 16 }}>
                      <div className="card-header"><h3><i className="fas fa-plus"></i> Enter / Update Result</h3></div>
                      <div className="card-body">
                        <form onSubmit={handleEnterResult}>
                          <input type="hidden" name="enter_result" value="1" />
                          <div className="form-row">
                            <div className="form-group">
                              <label>Student (Reg. No)</label>
                              <input
                                className="form-control"
                                readOnly
                                id="res_student_name"
                              />
                            </div>
                            <div className="form-group">
                              <label>Subject *</label>
                              <select
                                className="form-control"
                                name="subject"
                                value={resultEditing ? resultEditing.subject : ''}
                                onChange={(e) => setResultEditing({ ...resultEditing, subject: e.target.value })}
                                required
                              >
                                {SUBJECTS.map((s) => (
                                  <option key={s} value={s}>{s}</option>
                                ))}
                              </select>
                            </div>
                            <div className="form-group">
                              <label>Score *</label>
                              <input
                                className="result-input"
                                id="m_score"
                                type="number"
                                name="score"
                                value={resultEditing ? resultEditing.score : ''}
                                onChange={(e) => setResultEditing({ ...resultEditing, score: parseInt(e.target.value) || 0 })}
                                min="0"
                                required
                              />
                            </div>
                            <div className="form-group">
                              <label>Total Marks *</label>
                              <input
                                className="result-input"
                                id="m_total"
                                type="number"
                                name="total_marks"
                                value={resultEditing ? resultEditing.total_marks : 100}
                                onChange={(e) => setResultEditing({ ...resultEditing, total_marks: parseInt(e.target.value) || 100 })}
                                min="1"
                                required
                              />
                            </div>
                          </div>
                          <div className="form-group">
                            <label>Remarks</label>
                            <textarea
                              className="form-control"
                              id="m_remarks"
                              name="remarks"
                              rows="2"
                              value={resultEditing ? resultEditing.remarks : ''}
                              onChange={(e) => setResultEditing({ ...resultEditing, remarks: e.target.value })}
                            />
                          </div>
                          <button type="submit" className="btn btn-primary">
                            <i className="fas fa-save"></i> Save Result
                          </button>
                        </form>
                      </div>
                    </div>
                  </>
                )}
              </div>
            </div>
          )}

          {/* ===== CERTIFICATES ===== */}
          {activeTab === 'certificates' && (
            <div className="card">
              <div className="card-header"><h3><i className="fas fa-certificate"></i> Certificates</h3></div>
              <div className="card-body">
                {!activeRosterId && (
                  <div className="empty-state">
                    <i className="fas fa-info-circle"></i>
                    <p>Select an exam roster to manage certificates.</p>
                  </div>
                )}
                {activeRosterId && (
                  <>
                    <p className="tf-muted">
                      Generate digital certificates for students with results. Each certificate gets a unique certificate number.
                    </p>
                    <div className="table-wrap">
                      <table>
                        <thead>
                          <tr>
                            <th>Certificate Number</th>
                            <th>Student</th>
                            <th>Reg. Number</th>
                            <th>Grade Awarded</th>
                            <th>Issued At</th>
                            <th>Downloads</th>
                            <th>Action</th>
                          </tr>
                        </thead>
                        <tbody>
                          {certificates.length > 0 ? (
                            certificates.map((ce) => {
                              const rs = rosterStudents.find((s) => s.id === ce.roster_student_id);
                              const student = rs ? INITIAL_STUDENTS.find((s) => s.student_id === rs.student_id) : null;
                              return (
                                <tr key={ce.id}>
                                  <td><span className="reg-no">{ce.certificate_number}</span></td>
                                  <td>{student ? student.full_name : 'Student'}</td>
                                  <td><span className="reg-no">{rs ? rs.registration_number : '-'}</span></td>
                                  <td>{ce.grade_awarded}</td>
                                  <td>{formatDate(ce.issued_at)}</td>
                                  <td>{ce.download_count}</td>
                                  <td>
                                    <a href="#" className="btn btn-info btn-sm">
                                      <i className="fas fa-download"></i> Download
                                    </a>
                                  </td>
                                </tr>
                              );
                            })
                          ) : (
                            <tr>
                              <td colSpan={7} style={{ textAlign: 'center', color: 'var(--text-muted)' }}>
                                No certificates issued yet.
                              </td>
                            </tr>
                          )}
                        </tbody>
                      </table>
                    </div>
                    <div style={{ marginTop: 16 }}>
                      <button
                        className="btn btn-success btn-sm"
                        onClick={() => {
                          const rs = rosterStudentsForActive.find((s) => s.status === 'registered');
                          if (rs) handleGenerateCertificate(rs.id);
                          else setError('No registered student available to certify.');
                        }}
                      >
                        <i className="fas fa-certificate"></i> Generate Certificate
                      </button>
                    </div>
                  </>
                )}
              </div>
            </div>
          )}

          {/* ===== COMPLAINTS ===== */}
          {activeTab === 'complaints' && (
            <div className="card">
              <div className="card-header"><h3><i className="fas fa-comment-dots"></i> Complaints &amp; Grievances</h3></div>
              <div className="card-body">
                {!activeRosterId && (
                  <div className="empty-state">
                    <i className="fas fa-info-circle"></i>
                    <p>Select an exam roster to manage complaints.</p>
                  </div>
                )}
                {activeRosterId && (
                  <>
                    {complaints.length > 0 && (
                      <div className="table-wrap">
                        <table>
                          <thead>
                            <tr>
                              <th>#</th>
                              <th>Student</th>
                              <th>Reg. Number</th>
                              <th>Type</th>
                              <th>Description</th>
                              <th>Status</th>
                              <th>Created</th>
                              <th>Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            {complaints.map((cm, i) => {
                              const rs = rosterStudents.find((s) => s.id === cm.roster_student_id);
                              const student = rs ? INITIAL_STUDENTS.find((s) => s.student_id === rs.student_id) : null;
                              return (
                                <tr key={cm.id}>
                                  <td>{i + 1}</td>
                                  <td>{student ? student.full_name : 'Student'}</td>
                                  <td><span className="reg-no">{rs ? rs.registration_number : '-'}</span></td>
                                  <td>{cm.complaint_type}</td>
                                  <td>{cm.description}</td>
                                  <td><span className={`badge badge-${cm.status}`}>{cm.status}</span></td>
                                  <td>{formatDate(cm.created_at)}</td>
                                  <td>
                                    <button
                                      className="btn btn-outline btn-sm"
                                      onClick={() => viewComplaint(cm.description, cm.status)}
                                    >
                                      <i className="fas fa-eye"></i>
                                    </button>
                                  </td>
                                </tr>
                              );
                            })}
                          </tbody>
                        </table>
                      </div>
                    )}
                    <div className="empty-state" style={{ textAlign: 'left' }}>
                      <i className="fas fa-inbox"></i>
                      <p>No complaints submitted yet.</p>
                    </div>

                    <div className="card" style={{ marginTop: 16 }}>
                      <div className="card-header"><h3><i className="fas fa-comment"></i> Submit a Complaint</h3></div>
                      <div className="card-body">
                        <form onSubmit={handleSubmitComplaint}>
                          <input type="hidden" name="submit_complaint" value="1" />
                          <div className="form-group">
                            <label>Student (Reg. No)</label>
                            <input className="form-control" readOnly id="comp_student_name" />
                          </div>
                          <div className="form-group">
                            <label>Complaint Type</label>
                            <select className="form-control" name="complaint_type">
                              <option value="result">Result Dispute</option>
                              <option value="missing">Missing Result</option>
                              <option value="other">Other</option>
                            </select>
                          </div>
                          <div className="form-group">
                            <label>Description *</label>
                            <textarea className="form-control" name="description" rows="3" required />
                          </div>
                          <button type="submit" className="btn btn-primary">
                            <i className="fas fa-paper-plane"></i> Submit Complaint
                          </button>
                        </form>
                      </div>
                    </div>
                  </>
                )}
              </div>
            </div>
          )}
        </div>
      </div>

      {/* Result Edit Modal */}
      <div className={`modal ${showResultModal ? 'open' : ''}`} id="resultModal">
        <div className="modal-content">
          <div className="modal-header">
            <h4>Edit Result</h4>
            <span className="close-modal" onClick={() => setShowResultModal(false)}>&times;</span>
          </div>
          <form onSubmit={handleEnterResult}>
            <input type="hidden" name="enter_result" value="1" />
            <div className="form-group">
              <label>Student</label>
              <input className="form-control" readOnly id="m_student" />
            </div>
            <div className="form-group">
              <label>Subject</label>
              <input className="form-control" readOnly id="m_subject" />
            </div>
            <div className="form-row">
              <div className="form-group">
                <label>Score</label>
                <input className="result-input" id="m_score" type="number" name="score" required min="0" />
              </div>
              <div className="form-group">
                <label>Total</label>
                <input className="result-input" id="m_total" type="number" name="total_marks" required min="1" />
              </div>
            </div>
            <div className="form-group">
              <label>Remarks</label>
              <textarea className="form-control" id="m_remarks" name="remarks" rows="2" />
            </div>
            <button type="submit" className="btn btn-primary" style={{ width: '100%' }}>
              Save Changes
            </button>
          </form>
        </div>
      </div>

      {/* Complaint View Modal */}
      <div className={`modal ${showComplaintModal ? 'open' : ''}`} id="complaintModal">
        <div className="modal-content">
          <div className="modal-header">
            <h4>Complaint Details</h4>
            <span className="close-modal" onClick={() => setShowComplaintModal(false)}>&times;</span>
          </div>
          <div id="comp_detail" style={{ fontSize: 13, lineHeight: 1.6, color: 'var(--text)' }} />
        </div>
      </div>
    </div>
  );
}
