<?php
/**
 * Migration: Link all existing parents to students
 * Matches by:
 *   1. parent.student_id = student.student_id (code match)
 *   2. parent.full_name = student.guardian_name (name match)
 *   3. parent.first_name matches student.guardian_name parts
 *   4. parent.phone = student.guardian_phone (phone match)
 *   5. student middle_name = parent first_name (original logic)
 */
require_once __DIR__ . '/link_parent_student.php';
require_once __DIR__ . '/db.php';

ensure_parent_student_table($conn);

$linked_count = 0;

// ── Strategy 1: parent.student_id matches student.student_id ──
$r1 = $conn->query("SELECT p.id as pid, s.id as sid, p.student_id 
    FROM parents p 
    INNER JOIN students s ON s.student_id = p.student_id 
    WHERE p.status = 'active' AND s.status = 'active'");
if ($r1 && $r1->num_rows > 0) {
    while ($row = $r1->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) {
            $linked_count++;
            // Also update parent's linked_student_id
            $conn->query("UPDATE parents SET linked_student_id = (SELECT student_id FROM students WHERE id=$sid LIMIT 1) WHERE id = $pid AND (linked_student_id IS NULL OR linked_student_id = '')");
        }
    }
}
echo "Strategy 1 (student_id match): linked " . $conn->affected_rows . " pairs\n";

// ── Strategy 2: parent.student_id matches student.registration_no ──
$r2 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON s.registration_no = p.student_id 
    WHERE p.status = 'active' AND s.status = 'active'");
if ($r2 && $r2->num_rows > 0) {
    while ($row = $r2->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 2 (registration_no match)\n";

// ── Strategy 3: parent linked_student_id matches student.student_id ──
$r3 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON s.student_id = p.linked_student_id 
    WHERE p.status = 'active' AND s.status = 'active' AND p.linked_student_id IS NOT NULL AND p.linked_student_id != ''");
if ($r3 && $r3->num_rows > 0) {
    while ($row = $r3->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 3 (linked_student_id match)\n";

// ── Strategy 4: parent full_name matches student guardian_name (exact) ──
$r4 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON LOWER(TRIM(p.full_name)) = LOWER(TRIM(s.guardian_name)) 
    WHERE p.status = 'active' AND s.status = 'active' 
    AND p.full_name IS NOT NULL AND p.full_name != '' 
    AND s.guardian_name IS NOT NULL AND s.guardian_name != ''");
if ($r4 && $r4->num_rows > 0) {
    while ($row = $r4->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 4 (full_name = guardian_name)\n";

// ── Strategy 5: parent name contains guardian_name or vice versa ──
$r5 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON (
        LOWER(p.full_name) LIKE CONCAT('%', LOWER(TRIM(s.guardian_name)), '%')
        OR LOWER(s.guardian_name) LIKE CONCAT('%', LOWER(TRIM(p.full_name)), '%')
    )
    WHERE p.status = 'active' AND s.status = 'active' 
    AND p.full_name IS NOT NULL AND p.full_name != '' 
    AND s.guardian_name IS NOT NULL AND s.guardian_name != ''");
if ($r5 && $r5->num_rows > 0) {
    while ($row = $r5->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 5 (name contains match)\n";

// ── Strategy 6: parent phone matches student guardian_phone ──
$r6 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON REPLACE(REPLACE(TRIM(p.phone), '+', ''), ' ', '') = REPLACE(REPLACE(TRIM(s.guardian_phone), '+', ''), ' ', '')
    WHERE p.status = 'active' AND s.status = 'active' 
    AND p.phone IS NOT NULL AND p.phone != '' 
    AND s.guardian_phone IS NOT NULL AND s.guardian_phone != ''");
if ($r6 && $r6->num_rows > 0) {
    while ($row = $r6->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 6 (phone match)\n";

// ── Strategy 7: parent first_name = student middle_name (original) ──
$r7 = $conn->query("SELECT p.id as pid, s.id as sid 
    FROM parents p 
    INNER JOIN students s ON LOWER(TRIM(p.first_name)) = LOWER(TRIM(s.middle_name))
    WHERE p.status = 'active' AND s.status = 'active'
    AND p.first_name IS NOT NULL AND p.first_name != ''
    AND s.middle_name IS NOT NULL AND s.middle_name != ''");
if ($r7 && $r7->num_rows > 0) {
    while ($row = $r7->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 7 (first_name = middle_name)\n";

// ── Strategy 8: student.parent_id matches parent.id ──
$r8 = $conn->query("SELECT s.id as sid, s.parent_id as pid 
    FROM students s 
    INNER JOIN parents p ON s.parent_id = p.id
    WHERE p.status = 'active' AND s.status = 'active'
    AND s.parent_id IS NOT NULL AND s.parent_id > 0");
if ($r8 && $r8->num_rows > 0) {
    while ($row = $r8->fetch_assoc()) {
        $pid = intval($row['pid']);
        $sid = intval($row['sid']);
        $conn->query("INSERT IGNORE INTO parent_student (parent_id, student_id, relationship, created_at) VALUES ($pid, $sid, 'parent', NOW())");
        if ($conn->affected_rows > 0) $linked_count++;
    }
}
echo "Strategy 8 (student.parent_id = parent.id)\n";

echo "\n=== TOTAL NEW LINKS CREATED: $linked_count ===\n";

// Show final state
$final = $conn->query("SELECT ps.*, p.full_name as parent_name, s.first_name, s.last_name 
    FROM parent_student ps 
    JOIN parents p ON ps.parent_id = p.id 
    JOIN students s ON ps.student_id = s.id");
echo "\n=== ALL LINKS NOW ===\n";
if ($final && $final->num_rows > 0) {
    while ($row = $final->fetch_assoc()) {
        echo "Parent: {$row['parent_name']} → Student: {$row['first_name']} {$row['last_name']} (link_id={$row['id']})\n";
    }
} else {
    echo "STILL EMPTY - no matching data found\n";
}
