<?php
/**
 * live_data.php - Read-only JSON feed powering the static homepage (index.html).
 * Mirrors exactly the data loading logic of index.php so both stay in sync.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

require_once __DIR__ . '/db.php';

$out = array(
    'stats'        => array('students' => 0, 'teachers' => 0, 'classes' => 0),
    'notices'      => array(),
    'events'       => array(),
    'testimonials' => array(),
    'generated_at' => date('c'),
);

// ---- STATS (same queries as index.php) ----
$r = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $out['stats']['students'] = intval($row['c']);
$r = $conn->query("SELECT COUNT(*) as c FROM teachers WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $out['stats']['teachers'] = intval($row['c']);
$r = $conn->query("SELECT COUNT(*) as c FROM school_classes WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $out['stats']['classes'] = intval($row['c']);

// ---- NOTICES / ANNOUNCEMENTS ----
$notice_list = array();
$r = @$conn->query("SELECT * FROM notices WHERE status='active' ORDER BY created_at DESC LIMIT 5");
if ($r) { while ($row = $r->fetch_assoc()) $notice_list[] = $row; }
if (empty($notice_list)) {
    $r = @$conn->query("SELECT title, content, priority AS notice_type, publish_date AS created_at FROM announcements WHERE status='published' AND (expiry_date IS NULL OR expiry_date >= NOW()) ORDER BY is_pinned DESC, publish_date DESC LIMIT 5");
    if ($r) { while ($row = $r->fetch_assoc()) $notice_list[] = $row; }
}
if (empty($notice_list)) {
    $notice_list = array(
        array('title' => 'Welcome', 'content' => 'Welcome to our E-Learning Management System!', 'notice_type' => 'general', 'created_at' => date('Y-m-d H:i:s')),
    );
}
foreach ($notice_list as $n) {
    $out['notices'][] = array(
        'title'   => isset($n['title']) ? $n['title'] : '',
        'content' => isset($n['content']) ? $n['content'] : '',
        'type'    => isset($n['notice_type']) ? strtolower(trim($n['notice_type'])) : 'general',
        'date'    => isset($n['created_at']) ? $n['created_at'] : '',
    );
}

// ---- UPCOMING EVENTS ----
$event_list = array();
$r = @$conn->query("SELECT * FROM school_events WHERE is_active = 1 AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY event_date ASC LIMIT 5");
if ($r) { while ($row = $r->fetch_assoc()) $event_list[] = $row; }
if (empty($event_list)) {
    $event_list = array(
        array('title' => 'Annual Sports Day', 'description' => 'Join us for a day of athletics, games and celebration at the school grounds.', 'event_date' => date('Y-m-d', strtotime('+14 days')), 'event_time' => '09:00:00', 'location' => 'School Grounds', 'color' => '#2563eb'),
        array('title' => 'Parent-Teacher Conference', 'description' => 'Meet your child&rsquo;s teachers to discuss academic progress and set goals for the term.', 'event_date' => date('Y-m-d', strtotime('+21 days')), 'event_time' => '08:30:00', 'location' => 'Main Hall', 'color' => '#7c3aed'),
        array('title' => 'Science & Innovation Fair', 'description' => 'Students showcase their science projects and innovations to the school community.', 'event_date' => date('Y-m-d', strtotime('+30 days')), 'event_time' => '10:00:00', 'location' => 'Science Block', 'color' => '#059669'),
    );
}
foreach ($event_list as $e) {
    $color = (isset($e['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $e['color'])) ? $e['color'] : '#2563eb';
    $out['events'][] = array(
        'title'       => isset($e['title']) ? $e['title'] : '',
        'description' => isset($e['description']) ? $e['description'] : '',
        'date'        => isset($e['event_date']) ? $e['event_date'] : '',
        'time'        => isset($e['event_time']) ? $e['event_time'] : '',
        'location'    => isset($e['location']) ? $e['location'] : '',
        'color'       => $color,
    );
}

// ---- TESTIMONIALS ----
$testimonial_list = array();
$r = @$conn->query("SELECT name, role, message, rating FROM testimonials WHERE is_published=1 ORDER BY id DESC LIMIT 3");
if ($r) { while ($row = $r->fetch_assoc()) $testimonial_list[] = $row; }
foreach ($testimonial_list as $t) {
    $out['testimonials'][] = array(
        'name'    => $t['name'],
        'role'    => isset($t['role']) ? $t['role'] : '',
        'message' => $t['message'],
        'rating'  => min(5, max(0, intval(isset($t['rating']) ? $t['rating'] : 5))),
    );
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
