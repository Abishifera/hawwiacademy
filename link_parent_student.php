<?php
/**
 * Parent-Student Auto-Linking Helper
 * 
 * Ensures the parent_student table exists and provides functions
 * to automatically link parents to students by name matching.
 * 
 * Usage:
 *   require_once '../link_parent_student.php';
 *   auto_link_parent_student($conn, $student_db_id, $middle_name);
 *   auto_link_parent_by_student_id($conn, $student_db_id, $student_id_code);
 *   auto_link_student_by_parent($conn, $parent_db_id, $student_id_code);
 */

if (!function_exists('ensure_parent_student_table')) {
    function ensure_parent_student_table($conn) {
        $conn->query("CREATE TABLE IF NOT EXISTS parent_student (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            student_id INT NOT NULL,
            relationship VARCHAR(50) DEFAULT 'parent',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_link (parent_id, student_id),
            KEY idx_student (student_id),
            KEY idx_parent (parent_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

if (!function_exists('auto_link_parent_student')) {
    /**
     * After a student is created, search for parents whose name matches
     * the student's middle_name and auto-create the parent_student link.
     *
     * Matching rules (in priority order):
     *  1. parent.first_name = student.middle_name (exact match)
     *  2. parent.full_name LIKE '%middle_name%' (contains match)
     *  3. parent.last_name = student.middle_name (fallback)
     *
     * @param mysqli $conn
     * @param int    $student_db_id  The student's auto-increment ID
     * @param string $middle_name    The student's middle name
     * @return int Number of parents linked
     */
    function auto_link_parent_student($conn, $student_db_id, $middle_name) {
        if (empty($middle_name) || $student_db_id <= 0) return 0;

        ensure_parent_student_table($conn);

        $middle = trim($middle_name);
        $linked = 0;

        // 1) Exact match on parent first_name
        $sql = "SELECT id FROM parents WHERE first_name = '" . $conn->real_escape_string($middle) . "' AND status = 'active'";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $pid = intval($row['id']);
                // Check if link already exists
                $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $pid AND student_id = $student_db_id");
                if (!$chk || $chk->num_rows == 0) {
                    $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $student_db_id, 'parent', NOW())");
                    if ($conn->affected_rows > 0) $linked++;
                }
            }
        }

        // 2) Contains match on parent full_name
        if ($linked == 0) {
            $sql = "SELECT id FROM parents WHERE full_name LIKE '%" . $conn->real_escape_string($middle) . "%' AND status = 'active'";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $pid = intval($row['id']);
                    $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $pid AND student_id = $student_db_id");
                    if (!$chk || $chk->num_rows == 0) {
                        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $student_db_id, 'parent', NOW())");
                        if ($conn->affected_rows > 0) $linked++;
                    }
                }
            }
        }

        // 3) Exact match on parent last_name
        if ($linked == 0) {
            $sql = "SELECT id FROM parents WHERE last_name = '" . $conn->real_escape_string($middle) . "' AND status = 'active'";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $pid = intval($row['id']);
                    $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $pid AND student_id = $student_db_id");
                    if (!$chk || $chk->num_rows == 0) {
                        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $student_db_id, 'parent', NOW())");
                        if ($conn->affected_rows > 0) $linked++;
                    }
                }
            }
        }

        return $linked;
    }
}

if (!function_exists('normalize_contact_phone')) {
    function normalize_contact_phone($value) {
        $digits = preg_replace('/\D+/', '', (string)$value);
        if ($digits === '') return '';
        if (strlen($digits) > 9) $digits = substr($digits, -9);
        return $digits;
    }
}

if (!function_exists('link_parent_student_pair')) {
    function link_parent_student_pair($conn, $parent_db_id, $student_db_id, $relationship = 'parent') {
        $parent_db_id = intval($parent_db_id);
        $student_db_id = intval($student_db_id);
        if ($parent_db_id <= 0 || $student_db_id <= 0) return 0;
        ensure_parent_student_table($conn);
        $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $parent_db_id AND student_id = $student_db_id");
        if ($chk && $chk->num_rows > 0) return 0;
        $rel = $conn->real_escape_string($relationship ? $relationship : 'parent');
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($parent_db_id, $student_db_id, '$rel', NOW())");
        if ($conn->affected_rows > 0) return 1;
        return 0;
    }
}

if (!function_exists('auto_link_parent_student_phone')) {
    /**
     * After a student is created, link every active parent whose phone number
     * matches the student's guardian phone (last 9 digits, format agnostic).
     * Falls back to a middle/last name match against the parent full name.
     */
    function auto_link_parent_student_phone($conn, $student_db_id, $allow_name_fallback = true) {
        $student_db_id = intval($student_db_id);
        if ($student_db_id <= 0) return 0;

        ensure_parent_student_table($conn);

        $sres = $conn->query("SELECT id, first_name, middle_name, last_name, guardian_name, guardian_phone, guardian2_phone FROM students WHERE id = $student_db_id LIMIT 1");
        if (!$sres || $sres->num_rows == 0) return 0;
        $student = $sres->fetch_assoc();

        $phones = array();
        foreach (array('guardian_phone', 'guardian2_phone') as $field) {
            $norm = normalize_contact_phone($student[$field]);
            if ($norm !== '') $phones[$norm] = true;
        }

        $name_tokens = array();
        foreach (array('middle_name', 'last_name') as $field) {
            $token = strtolower(trim((string)$student[$field]));
            if ($token !== '' && strlen($token) > 1) $name_tokens[$token] = true;
        }

        $linked = 0;
        $pres = $conn->query("SELECT id, full_name, first_name, last_name, phone, linked_student_id FROM parents WHERE status = 'active'");
        if ($pres) {
            while ($parent = $pres->fetch_assoc()) {
                $pid = intval($parent['id']);
                $parent_norm = normalize_contact_phone($parent['phone']);
                $phone_match = ($parent_norm !== '' && isset($phones[$parent_norm]));

                $name_match = false;
                if ($allow_name_fallback && !$phone_match && empty($phones) && !empty($name_tokens)) {
                    $haystack = strtolower(trim($parent['full_name'] . ' ' . $parent['first_name'] . ' ' . $parent['last_name']));
                    foreach ($name_tokens as $token => $unused) {
                        if ($haystack !== '' && strpos($haystack, $token) !== false) { $name_match = true; break; }
                    }
                }
                if (!$phone_match && !$name_match) continue;

                if (link_parent_student_pair($conn, $pid, $student_db_id, 'parent') > 0) {
                    $linked++;
                    $sid = $conn->query("SELECT student_id FROM students WHERE id = $student_db_id");
                    if ($sid && $sid->num_rows > 0) {
                        $srow = $sid->fetch_assoc();
                        $code = $conn->real_escape_string($srow['student_id']);
                        $conn->query("UPDATE parents SET linked_student_id = '$code', student_id = '$code' WHERE id = $pid AND (linked_student_id IS NULL OR linked_student_id = '')");
                    }
                    $conn->query("UPDATE students SET linked_parent_id = $pid, parent_id = $pid WHERE id = $student_db_id AND (linked_parent_id IS NULL OR linked_parent_id = 0)");
                }
            }
        }

        return $linked;
    }
}

if (!function_exists('backfill_parent_student_phone_links')) {
    function backfill_parent_student_phone_links($conn) {
        ensure_parent_student_table($conn);
        $total = 0;
        $res = $conn->query("SELECT id FROM students WHERE status = 'active'");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $total += auto_link_parent_student_phone($conn, $row['id'], false);
            }
        }
        return $total;
    }
}

if (!function_exists('auto_link_parent_by_student_id')) {
    /**
     * Link parent to student using the student_id code (e.g. "HA260001").
     * Parents table has a student_id column that stores the student_id code.
     *
     * @param mysqli $conn
     * @param int    $student_db_id   The student's auto-increment ID
     * @param string $student_id_code The student's student_id string (e.g. HA260001)
     * @return int Number of parents linked
     */
    function auto_link_parent_by_student_id($conn, $student_db_id, $student_id_code) {
        if (empty($student_id_code) || $student_db_id <= 0) return 0;

        ensure_parent_student_table($conn);

        $code = trim($student_id_code);
        $linked = 0;

        // Find parents who reference this student_id
        $sql = "SELECT id FROM parents WHERE student_id = '" . $conn->real_escape_string($code) . "' AND status = 'active'";
        $result = $conn->query($sql);
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $pid = intval($row['id']);
                $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $pid AND student_id = $student_db_id");
                if (!$chk || $chk->num_rows == 0) {
                    $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $student_db_id, 'parent', NOW())");
                    if ($conn->affected_rows > 0) $linked++;
                }
                // Also update parent's linked_student_id
                $conn->query("UPDATE parents SET linked_student_id = '" . $conn->real_escape_string($code) . "' WHERE id = $pid AND (linked_student_id IS NULL OR linked_student_id = '')");
            }
        }

        // Also check linked_student_id
        $sql2 = "SELECT id FROM parents WHERE linked_student_id = '" . $conn->real_escape_string($code) . "' AND status = 'active'";
        $result2 = $conn->query($sql2);
        if ($result2 && $result2->num_rows > 0) {
            while ($row = $result2->fetch_assoc()) {
                $pid = intval($row['id']);
                $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $pid AND student_id = $student_db_id");
                if (!$chk || $chk->num_rows == 0) {
                    $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $student_db_id, 'parent', NOW())");
                    if ($conn->affected_rows > 0) $linked++;
                }
            }
        }

        return $linked;
    }
}

if (!function_exists('auto_link_student_by_parent')) {
    /**
     * When a parent is created, find matching students and create the link.
     * Checks: parent.student_id matches student.student_id, or parent name matches student middle_name.
     *
     * @param mysqli $conn
     * @param int    $parent_db_id     The parent's auto-increment ID
     * @param string $student_id_code  The parent's student_id reference (e.g. HA260001)
     * @param string $parent_name      The parent's full_name
     * @return int Number of students linked
     */
    function auto_link_student_by_parent($conn, $parent_db_id, $student_id_code, $parent_name = '') {
        if ($parent_db_id <= 0) return 0;

        ensure_parent_student_table($conn);

        $linked = 0;

        // 1) Match by student_id code
        if (!empty($student_id_code)) {
            $code = trim($student_id_code);
            $sql = "SELECT id FROM students WHERE student_id = '" . $conn->real_escape_string($code) . "' AND status = 'active'";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $sid = intval($row['id']);
                    $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $parent_db_id AND student_id = $sid");
                    if (!$chk || $chk->num_rows == 0) {
                        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($parent_db_id, $sid, 'parent', NOW())");
                        if ($conn->affected_rows > 0) $linked++;
                    }
                }
            }
        }

        // 2) Match parent name = student guardian_name
        if (!empty($parent_name) && $linked == 0) {
            $pn = trim($parent_name);
            $esc_pn = $conn->real_escape_string($pn);
            $sql = "SELECT id FROM students WHERE (LOWER(guardian_name) = LOWER('$esc_pn') OR LOWER(guardian_name) LIKE '%$esc_pn%' OR LOWER('$esc_pn') LIKE CONCAT('%',LOWER(guardian_name),'%')) AND status = 'active' AND guardian_name IS NOT NULL AND guardian_name != ''";
            $result = $conn->query($sql);
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $sid = intval($row['id']);
                    $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $parent_db_id AND student_id = $sid");
                    if (!$chk || $chk->num_rows == 0) {
                        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($parent_db_id, $sid, 'parent', NOW())");
                        if ($conn->affected_rows > 0) $linked++;
                    }
                }
            }
        }

        // 3) Match by parent name = student middle_name (original logic)
        if (!empty($parent_name) && $linked == 0) {
            $name_parts = explode(' ', trim($parent_name));
            $search_name = $name_parts[0];
            if (!empty($search_name)) {
                $sql = "SELECT id FROM students WHERE middle_name = '" . $conn->real_escape_string($search_name) . "' AND status = 'Active'";
                $result = $conn->query($sql);
                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $sid = intval($row['id']);
                        $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $parent_db_id AND student_id = $sid");
                        if (!$chk || $chk->num_rows == 0) {
                            $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($parent_db_id, $sid, 'parent', NOW())");
                            if ($conn->affected_rows > 0) $linked++;
                        }
                    }
                }
            }
        }

        // 4) Match by phone number: parent.phone = student guardian phone
        $pres = $conn->query("SELECT phone, full_name FROM parents WHERE id = $parent_db_id LIMIT 1");
        if ($pres && $pres->num_rows > 0) {
            $prow = $pres->fetch_assoc();
            $parent_phone = normalize_contact_phone($prow['phone']);
            if ($parent_phone !== '') {
                $sres = $conn->query("SELECT id, guardian_phone, guardian2_phone FROM students WHERE status = 'active'");
                if ($sres) {
                    while ($srow = $sres->fetch_assoc()) {
                        $g1 = normalize_contact_phone($srow['guardian_phone']);
                        $g2 = normalize_contact_phone($srow['guardian2_phone']);
                        if ($parent_phone === $g1 || $parent_phone === $g2) {
                            $sid = intval($srow['id']);
                            if (link_parent_student_pair($conn, $parent_db_id, $sid, 'parent') > 0) $linked++;
                        }
                    }
                }
            }
        }

        return $linked;
    }
}

if (!function_exists('claim_child_by_id')) {
    function claim_child_by_id($conn, $parent_db_id, $child_code) {
        if ($parent_db_id <= 0 || empty($child_code)) {
            return array('success' => false, 'message' => 'Please enter a valid Student ID or Registration Number.', 'student' => null);
        }
        ensure_parent_student_table($conn);
        $code = trim($child_code);
        $esc_code = $conn->real_escape_string($code);
        $s = $conn->query("SELECT * FROM students WHERE (student_id = '$esc_code' OR registration_no = '$esc_code') AND status = 'active'");
        if (!$s || $s->num_rows == 0) {
            return array('success' => false, 'message' => 'No active student found with ID: ' . htmlspecialchars($code), 'student' => null);
        }
        $student = $s->fetch_assoc();
        $sid = intval($student['id']);
        $chk = $conn->query("SELECT id FROM parent_student WHERE parent_id = $parent_db_id AND student_id = $sid");
        if ($chk && $chk->num_rows > 0) {
            return array('success' => true, 'message' => htmlspecialchars($student['first_name']) . ' is already linked.', 'student' => $student);
        }
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($parent_db_id, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) {
            $conn->query("UPDATE parents SET linked_student_id = '" . $conn->real_escape_string($student['student_id']) . "', student_id = '" . $conn->real_escape_string($student['student_id']) . "' WHERE id = $parent_db_id");
            return array('success' => true, 'message' => 'Successfully linked ' . htmlspecialchars($student['first_name']) . ' to your account!', 'student' => $student);
        }
        return array('success' => false, 'message' => 'Failed to create link. Please try again.', 'student' => null);
    }
}
