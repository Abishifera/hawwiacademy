<?php
session_start();
include 'db.php';
global $conn;

$results = [];
$search_performed = false;
$search_name = '';
$search_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['name']) || isset($_GET['class']))) {
    $search_performed = true;
    $search_name = isset($_GET['name']) ? trim($_GET['name']) : '';
    $search_class = isset($_GET['class']) ? trim($_GET['class']) : '';

    $sql = "SELECT id, student_id, registration_no, first_name, middle_name, last_name, full_name, grade, gender, dob, photo, status FROM students WHERE status = 'active'";

    $params = [];
    $types = '';

    if (!empty($search_name)) {
        $like = "%{$search_name}%";
        $sql .= " AND (first_name LIKE ? OR middle_name LIKE ? OR last_name LIKE ? OR full_name LIKE ? OR student_id LIKE ? OR registration_no LIKE ?)";
        $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        $types .= 'ssssss';
    }

    if (!empty($search_class)) {
        $sql .= " AND grade = ?";
        $params[] = $search_class;
        $types .= 's';
    }

    $sql .= " ORDER BY first_name ASC LIMIT 50";

    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    $stmt->close();
}

$classes = [];
$classResult = $conn->query("SELECT DISTINCT grade FROM students WHERE status = 'active' AND grade IS NOT NULL AND grade != '' ORDER BY grade ASC");
if ($classResult) {
    while ($row = $classResult->fetch_assoc()) {
        $classes[] = $row['grade'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Student | Hawwi Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Inter',sans-serif;background:#dbeafe;color:#1e293b;min-height:100vh}
        :root{--primary:#2563eb;--accent:#F59E0B;--bg-dark:#dbeafe;--surface:#ffffff;--glass:rgba(255,255,255,0.7);--glass-border:rgba(37,99,235,0.15);--text-primary:#1e293b;--text-secondary:#64748b;--gradient-gold:linear-gradient(135deg,#F59E0B,#FBBF24,#FDE68A);--gradient-accent:linear-gradient(135deg,#2563eb,#3b82f6)}

        .topbar{background:rgba(255,255,255,0.95);backdrop-filter:blur(20px);border-bottom:1px solid var(--glass-border);padding:1rem 2rem;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:100}
        .topbar a{color:#475569;text-decoration:none;font-size:0.9rem;font-weight:600;display:flex;align-items:center;gap:8px;transition:color 0.3s}
        .topbar a:hover{color:var(--accent)}
        .topbar-brand{display:flex;align-items:center;gap:12px}
        .topbar-brand img{height:40px;border-radius:10px}
        .topbar-brand span{font-weight:800;font-size:1rem;background:var(--gradient-gold);-webkit-background-clip:text;background-clip:text;color:transparent}

        .container{max-width:900px;margin:0 auto;padding:2rem}
        .page-header{text-align:center;margin-bottom:2.5rem}
        .page-header h1{font-size:2rem;font-weight:800;background:linear-gradient(135deg,#1e293b,#2563eb);-webkit-background-clip:text;background-clip:text;color:transparent;margin-bottom:0.5rem}
        .page-header p{color:#475569;font-size:1rem}
        
        .search-card{background:var(--surface);border:1px solid var(--glass-border);border-radius:24px;padding:2rem;margin-bottom:2rem}
        .search-form{display:grid;grid-template-columns:1fr 1fr auto;gap:1rem;align-items:end}
        .form-group label{display:block;font-size:0.8rem;font-weight:600;color:#1e293b;margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px}
        .form-input,.form-select{width:100%;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:14px 18px;color:#1e293b;font-family:inherit;font-size:0.9rem;transition:all 0.3s}
        .form-input::placeholder{color:#94a3b8}
        .form-input:focus,.form-select:focus{border-color:#2563eb;outline:none;box-shadow:0 0 0 3px rgba(37,99,235,0.15)}
        .form-select option{background:#ffffff;color:#1e293b}
        .btn-search{background:var(--gradient-gold);border:none;padding:14px 32px;border-radius:14px;font-weight:700;color:#1e293b;cursor:pointer;font-family:inherit;font-size:0.95rem;transition:all 0.3s;white-space:nowrap;display:flex;align-items:center;gap:8px}
        .btn-search:hover{box-shadow:0 8px 30px rgba(245,158,11,0.3);transform:translateY(-2px)}

        .results-info{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;padding:1rem 1.5rem;background:rgba(37,99,235,0.06);border-radius:14px;border:1px solid rgba(37,99,235,0.1)}
        .results-info span{color:#475569;font-size:0.9rem}
        .results-info strong{color:var(--accent)}

        .student-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(350px,1fr));gap:1.2rem}
        .student-card{background:var(--surface);border:1px solid #e2e8f0;border-radius:20px;padding:1.5rem;transition:all 0.3s cubic-bezier(0.23,1,0.32,1);display:flex;gap:1rem;align-items:center}
        .student-card:hover{border-color:rgba(37,99,235,0.3);transform:translateY(-4px);box-shadow:0 12px 40px rgba(0,0,0,0.08)}
        .student-avatar{width:60px;height:60px;border-radius:16px;background:linear-gradient(135deg,rgba(37,99,235,0.1),rgba(37,99,235,0.05));display:flex;align-items:center;justify-content:center;flex-shrink:0;border:1px solid rgba(37,99,235,0.15);overflow:hidden}
        .student-avatar img{width:100%;height:100%;object-fit:cover;border-radius:16px}
        .student-avatar i{font-size:1.5rem;color:#475569}
        .student-info h4{color:#1e293b;font-size:0.95rem;font-weight:700;margin-bottom:4px}
        .student-info .meta{font-size:0.8rem;color:#475569;display:flex;flex-wrap:wrap;gap:8px}
        .student-info .meta span{display:inline-flex;align-items:center;gap:4px}
        .student-badge{display:inline-block;padding:3px 10px;border-radius:50px;font-size:0.7rem;font-weight:600;margin-top:6px}
        .badge-active{background:rgba(16,185,129,0.1);color:#059669;border:1px solid rgba(16,185,129,0.2)}
        .badge-inactive{background:rgba(239,68,68,0.1);color:#dc2626;border:1px solid rgba(239,68,68,0.2)}
        .badge-graduated{background:rgba(37,99,235,0.1);color:#1d4ed8;border:1px solid rgba(37,99,235,0.2)}

        .no-results{text-align:center;padding:4rem 2rem;color:#64748b}
        .no-results i{font-size:3rem;margin-bottom:1rem;display:block;color:#cbd5e1}
        .no-results p{font-size:1.1rem}
        
        .back-link{display:inline-flex;align-items:center;gap:8px;color:#1e293b;text-decoration:none;font-size:0.9rem;margin-top:2rem;transition:color 0.3s}
        .back-link:hover{color:var(--accent)}

        @media(max-width:768px){
            .search-form{grid-template-columns:1fr}
            .btn-search{width:100%;justify-content:center}
            .student-grid{grid-template-columns:1fr}
            .topbar{padding:0.8rem 1rem}
            .container{padding:1.5rem 1rem}
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-brand">
            <img src="Logo.png" alt="Logo" onerror="this.src='https://placehold.co/40x40?text=HA'">
            <span>HAWWI ACADEMY</span>
        </div>
        <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-search"></i> Find Student</h1>
            <p>Search for a student by name or class to view their details</p>
        </div>

        <div class="search-card">
            <form class="search-form" method="GET" action="find_student.php">
                <div class="form-group">
                    <label>Student Name or ID</label>
                    <input type="text" class="form-input" name="name" placeholder="Enter student name or ID..." value="<?php echo htmlspecialchars($search_name); ?>">
                </div>
                <div class="form-group">
                    <label>Class / Grade</label>
                    <select class="form-select" name="class">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?php echo htmlspecialchars($cls); ?>" <?php echo $search_class === $cls ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cls); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                </div>
            </form>
        </div>

        <?php if ($search_performed): ?>
            <div class="results-info">
                <span>Found <strong><?php echo count($results); ?></strong> student(s)
                <?php if (!empty($search_name)): ?> matching "<strong><?php echo htmlspecialchars($search_name); ?></strong>"<?php endif; ?>
                <?php if (!empty($search_class)): ?> in <strong><?php echo htmlspecialchars($search_class); ?></strong><?php endif; ?>
                </span>
            </div>

            <?php if (count($results) > 0): ?>
                <div class="student-grid">
                    <?php foreach ($results as $student): ?>
                        <div class="student-card">
                            <div class="student-avatar">
                                <?php if (!empty($student['photo']) && file_exists('uploads/' . $student['photo'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($student['photo']); ?>" alt="Photo">
                                <?php else: ?>
                                    <i class="fas fa-user-graduate"></i>
                                <?php endif; ?>
                            </div>
                            <div class="student-info">
                                <h4><?php echo htmlspecialchars(isset($student['full_name']) ? $student['full_name'] : ($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name'])); ?></h4>
                                <div class="meta">
                                    <span><i class="fas fa-id-badge"></i> <?php echo htmlspecialchars($student['student_id']); ?></span>
                                    <?php if (!empty($student['registration_no'])): ?>
                                        <span><i class="fas fa-barcode"></i> <?php echo htmlspecialchars($student['registration_no']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($student['grade'])): ?>
                                        <span><i class="fas fa-school"></i> <?php echo htmlspecialchars($student['grade']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($student['gender'])): ?>
                                        <span><i class="fas fa-venus-mars"></i> <?php echo htmlspecialchars(ucfirst($student['gender'])); ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="student-badge badge-<?php echo $student['status']; ?>"><?php echo ucfirst(htmlspecialchars($student['status'])); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-user-slash"></i>
                    <p>No students found matching your search criteria.</p>
                    <p style="font-size:0.85rem;margin-top:0.5rem">Try different keywords or select a different class.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <p>Enter a student name or select a class to search.</p>
            </div>
        <?php endif; ?>

        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>
</body>
</html>
