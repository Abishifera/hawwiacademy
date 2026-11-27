<?php
/**
 * UNIFIED Notifications Center - cross-role, shared hub for every ELMS portal.
 *
 * This single page gives any authenticated role (admin, teacher, student,
 * parent, owner, director, accountant, registrar, librarian, vdirector,
 * hrm, staff, cashier) one consistent, modern inbox for the platform-wide
 * `notifications` table. It reuses the existing shared notification table,
 * helpers and API so no new tables are required and nothing is duplicated.
 *
 * - Resolves the active user server-side (never from input).
 * - Additive: does not modify or replace any existing per-portal page.
 */

require_once __DIR__ . '/db.php';

// Resolve the current user from the active session.
if (!function_exists('elms_current_user')) {
    header('Location: login.php');
    exit();
}
$cu = elms_current_user();
if (!$cu) {
    header('Location: login.php');
    exit();
}

// Map elms_current_user() type -> stored notifications.user_type + session key.
// Must stay in sync with includes/notify_api.php role_session_map.
$stored_type = $cu['type'];
$role_map = array(
    'admin'      => 'admin',
    'owner'      => 'admin',   // owner notifications are stored as user_type 'admin'
    'director'   => 'director',
    'accountant' => 'accountant',
    'registrar'  => 'registrar',
    'librarian'  => 'librarian',
    'vdirector'  => 'vdirector',
    'teacher'    => 'teacher',
    'student'    => 'student',
    'parent'     => 'parent',
    'hrm'        => 'hrm',
    'hrm_user'   => 'hrm',
    'staff'      => 'staff',
    'cashier'    => 'cashier',
);
$stored_type = isset($role_map[$stored_type]) ? $role_map[$stored_type] : $stored_type;
$user_id     = $cu['id'];
$user_type   = $conn->real_escape_string($stored_type);

// -------------------------------------------------------------------------
// POST actions (JSON API used by the page AJAX)
// -------------------------------------------------------------------------
$nc_method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($nc_method === 'POST') {
    header('Content-Type: application/json');
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $ok  = false;
    $msg = '';

    if ($action === 'mark_read' && isset($_POST['id'])) {
        $nid = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=? AND user_type=?");
        $stmt->bind_param('iis', $nid, $user_id, $user_type);
        if ($stmt->execute() && $conn->affected_rows >= 0) { $ok = true; $msg = 'Marked as read'; }
        $stmt->close();
    } elseif ($action === 'mark_all_read') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type=? AND is_read=0");
        $stmt->bind_param('is', $user_id, $user_type);
        if ($stmt->execute()) { $ok = true; $msg = 'All marked as read'; }
        $stmt->close();
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $nid = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id=? AND user_id=? AND user_type=?");
        $stmt->bind_param('iis', $nid, $user_id, $user_type);
        if ($stmt->execute()) { $ok = true; $msg = 'Deleted'; }
        $stmt->close();
    }

    echo json_encode(array('ok' => $ok, 'message' => $msg));
    exit();
}

// -------------------------------------------------------------------------
// GET: gather data for the page
// -------------------------------------------------------------------------
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
if (!in_array($filter, array('all', 'read', 'unread'), true)) $filter = 'all';

$where = "user_id=$user_id AND user_type='$user_type'";
if ($filter === 'read')   $where .= " AND is_read=1";
if ($filter === 'unread') $where .= " AND is_read=0";

$per_page = 12;
$page     = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset   = ($page - 1) * $per_page;

$total_r    = $conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$user_id AND user_type='$user_type'");
$unread_r   = $conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$user_id AND user_type='$user_type' AND is_read=0");
$total  = $total_r  ? intval($total_r->fetch_assoc()['c'])  : 0;
$unread = $unread_r ? intval($unread_r->fetch_assoc()['c']) : 0;
$read   = $total - $unread;

$filtered_r = $conn->query("SELECT COUNT(*) c FROM notifications WHERE $where");
$filtered   = $filtered_r ? intval($filtered_r->fetch_assoc()['c']) : 0;
$total_pages = max(1, (int)ceil($filtered / $per_page));
if ($page > $total_pages) { $page = $total_pages; $offset = ($page - 1) * $per_page; }

$notifs = array();
$res = $conn->query("SELECT id,title,message,type,link,is_read,created_at FROM notifications WHERE $where ORDER BY created_at DESC, id DESC LIMIT $per_page OFFSET $offset");
if ($res) { while ($r = $res->fetch_assoc()) $notifs[] = $r; }

function nc_time_ago($dt) {
    if (empty($dt)) return '';
    $now = new DateTime();
    $ago = new DateTime($dt);
    $d = $now->diff($ago);
    if ($d->y > 0) return $d->y . 'y ago';
    if ($d->m > 0) return $d->m . 'mo ago';
    if ($d->d > 0) { if ($d->d == 1) return 'Yesterday'; return $d->d . 'd ago'; }
    if ($d->h > 0) return $d->h . 'h ago';
    if ($d->i > 0) return $d->i . 'm ago';
    return 'Just now';
}

// Safe "Back" destination: reuse an in-app referer, otherwise the dashboard.
$nc_back_url = 'index.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $nc_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    $nc_ref  = strtolower(trim($_SERVER['HTTP_REFERER']));
    $nc_root = strtolower('http://' . $nc_host);
    if ($nc_host && strpos($nc_ref, $nc_root) === 0 && strpos($nc_ref, '/notifications_center.php') === false) {
        $nc_back_url = $_SERVER['HTTP_REFERER'];
    }
}
$nc_dash = array('admin'=>'admin/dashboard.php','teacher'=>'teacher/dashboard.php','student'=>'student/dashboard.php',
                 'parent'=>'parent/dashboard.php','owner'=>'owner/dashboard.php','director'=>'director/dashboard.php',
                 'vdirector'=>'vdirector/dashboard.php','accountant'=>'accountant/dashboard.php',
                 'registrar'=>'registrar/dashboard.php','librarian'=>'librarian/dashboard.php',
                 'hrm'=>'hrm/dashboard.php','staff'=>'staff/dashboard.php','cashier'=>'cashier/dashboard.php');
if (isset($nc_dash[$cu['type']])) $nc_back_url = $nc_dash[$cu['type']];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications Center - Hawwi Academy</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
:root{--brand:#4f46e5;--brand-2:#6366f1;--ink:#0f172a;--ink-2:#475569;--muted:#94a3b8;
--bg:#f1f5f9;--surface:#fff;--line:#e2e8f0;--r:14px;--shadow:0 1px 3px rgba(0,0,0,.06),0 1px 2px rgba(0,0,0,.04)}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif;background:var(--bg);color:var(--ink);line-height:1.6;min-height:100vh}
a{text-decoration:none;color:inherit}
.topbar{background:var(--gradient-hero,linear-gradient(135deg,#312e81,#4f46e5));color:#fff;padding:18px 22px}
.topbar-inner{max-width:1080px;margin:0 auto;display:flex;align-items:center;gap:14px}
.topbar img{height:40px;width:auto;border-radius:8px}
.topbar h1{font-size:19px;font-weight:800;letter-spacing:-.01em}
.topbar p{font-size:12.5px;opacity:.85}
.topbar .back{margin-left:auto;background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.25);color:#fff;padding:8px 14px;border-radius:10px;font-size:12.5px;font-weight:600;transition:background .2s}
.topbar .back:hover{background:rgba(255,255,255,.28)}
.wrap{max-width:1080px;margin:0 auto;padding:24px 20px 60px}
/* stats */
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px}
.stat{background:var(--surface);border:1px solid var(--line);border-radius:var(--r);padding:18px 20px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow);transition:transform .2s,box-shadow .2s}
.stat:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(0,0,0,.08)}
.stat-ic{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;flex-shrink:0}
.stat b{display:block;font-size:24px;line-height:1;letter-spacing:-.02em}
.stat span{font-size:11px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;color:var(--muted)}
/* toolbar */
.toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.filters{display:flex;gap:6px;flex-wrap:wrap}
.fbtn{padding:8px 15px;border-radius:10px;border:1.5px solid var(--line);background:var(--surface);color:var(--ink-2);font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit;transition:all .18s}
.fbtn:hover{border-color:var(--brand);color:var(--brand)}
.fbtn.active{background:var(--brand);border-color:var(--brand);color:#fff}
.fbtn .cnt{background:#f1f5f9;padding:1px 7px;border-radius:10px;font-size:10.5px;margin-left:4px;color:var(--ink-2)}
.fbtn.active .cnt{background:rgba(255,255,255,.28);color:#fff}
.mkall{display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border:none;border-radius:10px;background:linear-gradient(135deg,var(--brand),var(--brand-2));color:#fff;font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit;transition:transform .18s,box-shadow .18s}
.mkall:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(79,70,229,.3)}
.mkall:disabled{opacity:.5;cursor:not-allowed;transform:none;box-shadow:none}
/* list */
.list{display:flex;flex-direction:column;gap:10px}
.item{background:var(--surface);border:1.5px solid var(--line);border-radius:var(--r);padding:16px 18px;display:flex;gap:14px;align-items:flex-start;box-shadow:var(--shadow);transition:all .2s;position:relative;overflow:hidden}
.item:hover{box-shadow:0 6px 18px rgba(0,0,0,.08);transform:translateY(-1px)}
.item.unread{border-left:4px solid var(--brand);background:linear-gradient(135deg,#eef2ff,#fff)}
.item.read{opacity:.72}
.item.read:hover{opacity:1}
.icn{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:17px;color:#fff;flex-shrink:0}
.icn-t-info{background:linear-gradient(135deg,#3b82f6,#60a5fa)}
.icn-t-success{background:linear-gradient(135deg,#059669,#10b981)}
.icn-t-warning{background:linear-gradient(135deg,#f59e0b,#fbbf24)}
.icn-t-danger{background:linear-gradient(135deg,#dc2626,#ef4444)}
.icn-t-default{background:linear-gradient(135deg,#8b5cf6,#a78bfa)}
.body{flex:1;min-width:0}
.hd{display:flex;align-items:center;justify-content:space-between;gap:10px}
.ttl{font-size:14.5px;font-weight:700;color:var(--ink)}
.item.unread .ttl{color:#312e81}
.time{font-size:11px;color:var(--muted);white-space:nowrap;flex-shrink:0}
.msg{font-size:13px;color:var(--ink-2);line-height:1.6;margin-top:3px}
.msg:empty{display:none}
.lnk{display:inline-flex;align-items:center;gap:5px;font-size:12px;color:var(--brand);font-weight:600;margin-top:7px}
.lnk:hover{text-decoration:underline}
.acts{display:flex;gap:5px;flex-shrink:0;opacity:0;transition:opacity .18s}
.item:hover .acts,.item:focus-within .acts{opacity:1}
.acts button{width:32px;height:32px;border-radius:9px;border:none;background:#f1f5f9;color:#64748b;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:12.5px;transition:all .18s}
.acts button:hover{background:var(--brand);color:#fff}
.acts button.del:hover{background:#dc2626}
@media(max-width:768px){.acts{opacity:1}.stats{grid-template-columns:1fr}.item{padding:14px 14px}}
/* empty */
.empty{text-align:center;padding:70px 20px;background:var(--surface);border:1.5px dashed var(--line);border-radius:var(--r)}
.empty .ic{width:84px;height:84px;border-radius:50%;background:#f1f5f9;color:#cbd5e1;font-size:34px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.empty h3{font-size:16.5px;color:var(--ink-2);margin-bottom:6px}
.empty p{font-size:13px;color:var(--muted)}
/* toast */
#toast{position:fixed;left:50%;bottom:26px;transform:translate(-50%,20px);background:#0f172a;color:#fff;padding:12px 20px;border-radius:12px;font-size:13px;font-weight:600;box-shadow:0 14px 34px rgba(0,0,0,.25);opacity:0;visibility:hidden;transition:all .3s;z-index:9999}
#toast.show{opacity:1;visibility:visible;transform:translate(-50%,0)}
/* removal animation */
.item.removing{animation:ncOut .3s ease forwards}
@keyframes ncOut{to{opacity:0;transform:translateX(30px);max-height:0;padding:0;margin:0;border:0;overflow:hidden}}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
</style>
</head>
<body>
<div class="topbar">
  <div class="topbar-inner">
    <img src="Logo.png" alt="Hawwi Academy">
    <div>
      <h1>Notifications Center</h1>
      <p>Your hub for announcements, alerts and updates across Hawwi Academy</p>
    </div>
    <a class="back" href="<?php echo htmlspecialchars($nc_back_url); ?>"><i class="fas fa-arrow-left"></i> &nbsp;Back</a>
  </div>
</div>

<div class="wrap">
  <div class="stats">
    <div class="stat">
      <div class="stat-ic" style="background:linear-gradient(135deg,#4f46e5,#6366f1)"><i class="fas fa-inbox"></i></div>
      <div><b id="stTotal"><?php echo $total; ?></b><span>Total</span></div>
    </div>
    <div class="stat">
      <div class="stat-ic" style="background:linear-gradient(135deg,#f59e0b,#fbbf24)"><i class="fas fa-envelope"></i></div>
      <div><b id="stUnread"><?php echo $unread; ?></b><span>Unread</span></div>
    </div>
    <div class="stat">
      <div class="stat-ic" style="background:linear-gradient(135deg,#059669,#10b981)"><i class="fas fa-envelope-open"></i></div>
      <div><b id="stRead"><?php echo $read; ?></b><span>Read</span></div>
    </div>
  </div>

  <div class="toolbar">
    <div class="filters">
      <button class="fbtn <?php echo $filter==='all'?'active':''; ?>" onclick="go('all')">All <span class="cnt"><?php echo $total; ?></span></button>
      <button class="fbtn <?php echo $filter==='unread'?'active':''; ?>" onclick="go('unread')">Unread <span class="cnt"><?php echo $unread; ?></span></button>
      <button class="fbtn <?php echo $filter==='read'?'active':''; ?>" onclick="go('read')">Read <span class="cnt"><?php echo $read; ?></span></button>
    </div>
    <button class="mkall" id="mkall" onclick="markAll()" <?php echo $unread===0?'disabled':''; ?>><i class="fas fa-check-double"></i> Mark all read</button>
  </div>

  <div class="list" id="list">
    <?php if ($filtered === 0): ?>
      <div class="empty">
        <div class="ic"><i class="fas fa-bell-slash"></i></div>
        <h3>No <?php echo $filter==='all'?'notifications yet':($filter==='unread'?'unread notifications':'read notifications'); ?></h3>
        <p><?php echo $filter==='all' ? "You're all caught up! Updates from teachers and administrators will land here." : 'Nothing here to show.'; ?></p>
      </div>
    <?php else: ?>
      <?php foreach ($notifs as $n):
        $t = $n['type']; if (!in_array($t,array('info','success','warning','danger'),true)) $t='default';
        $msg = (string)$n['message'];
        $link = $n['link'] ?: '';
      ?>
      <div class="item <?php echo $n['is_read']?'read':'unread'; ?>" data-id="<?php echo (int)$n['id']; ?>">
        <div class="icn icn-t-<?php echo $t; ?>"><i class="fas fa-<?php echo $t==='default'?'bell':'diamond'; ?>"></i></div>
        <div class="body">
          <div class="hd"><span class="ttl"><?php echo htmlspecialchars($n['title']); ?></span><span class="time"><?php echo nc_time_ago($n['created_at']); ?></span></div>
          <?php if ($msg !== ''): ?><div class="msg"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
          <?php if ($link !== ''): ?><a class="lnk" href="<?php echo htmlspecialchars($link); ?>"><i class="fas fa-external-link-alt"></i> View details</a><?php endif; ?>
        </div>
        <div class="acts">
          <?php if (!$n['is_read']): ?><button title="Mark as read" onclick="readOne(<?php echo (int)$n['id']; ?>)"><i class="fas fa-check"></i></button><?php endif; ?>
          <button class="del" title="Delete" onclick="del(<?php echo (int)$n['id']; ?>)"><i class="fas fa-trash"></i></button>
        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <?php if ($total_pages > 1): ?>
  <div style="display:flex;justify-content:center;gap:8px;margin-top:24px;flex-wrap:wrap">
    <?php for ($p=1; $p<=$total_pages; $p++): ?>
      <a href="?filter=<?php echo $filter; ?>&page=<?php echo $p; ?>" style="min-width:38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:10px;border:1.5px solid var(--line);background:<?php echo $p===$page?'var(--brand)':'var(--surface)'; ?>;color:<?php echo $p===$page?'#fff':'var(--ink-2)'; ?>;font-weight:600;font-size:13px"><?php echo $p; ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<div id="toast"></div>

<script>
var FILTER = <?php echo json_encode($filter); ?>;
function go(f){ location.href='notifications_center.php?filter='+f; }
function toast(m){ var t=document.getElementById('toast'); t.textContent=m; t.classList.add('show'); clearTimeout(t._x); t._x=setTimeout(function(){t.classList.remove('show');},2200); }
function post(data, cb){
  var form = new URLSearchParams();
  Object.keys(data).forEach(function(k){ form.append(k, data[k]); });
  fetch('notifications_center.php', {method:'POST', body: form}).then(function(r){return r.json();}).then(cb).catch(function(){ toast('Request failed'); });
}
function readOne(id){
  post({action:'mark_read', id:id}, function(d){
    if(!d.ok) return toast(d.message||'Failed');
    var el=document.querySelector('.item[data-id="'+id+'"]');
    if(!el) return;
    el.classList.remove('unread'); el.classList.add('read');
    var b=el.querySelector('.acts button'); if(b && b.title==='Mark as read') b.remove();
    var su=document.getElementById('stUnread'), sr=document.getElementById('stRead');
    if(su){su.textContent=Math.max(0,parseInt(su.textContent)-1);}
    if(sr){sr.textContent=parseInt(sr.textContent)+1;}
    maybeDisableMarkAll();
  });
}
function markAll(){
  var btn=document.getElementById('mkall'); btn.disabled=true;
  post({action:'mark_all_read'}, function(d){
    if(!d.ok){ toast(d.message||'Failed'); return; }
    document.querySelectorAll('.item.unread').forEach(function(el){
      el.classList.remove('unread'); el.classList.add('read');
      var b=el.querySelector('.acts button'); if(b && b.title==='Mark as read') b.remove();
    });
    var st=document.getElementById('stUnread'); if(st) st.textContent='0';
    var sr=document.getElementById('stRead'); if(sr) sr.textContent=parseInt(sr.textContent);
    toast('All marked as read');
  });
}
function del(id){
  if(!confirm('Delete this notification?')) return;
  var el=document.querySelector('.item[data-id="'+id+'"]'); if(!el) return;
  var wasUnread=el.classList.contains('unread');
  post({action:'delete', id:id}, function(d){
    if(!d.ok){ toast(d.message||'Failed'); return; }
    el.classList.add('removing');
    setTimeout(function(){
      el.remove();
      var su=document.getElementById('stUnread'), st=document.getElementById('stTotal');
      if(st){st.textContent=Math.max(0,parseInt(st.textContent)-1);}
      if(wasUnread && su){su.textContent=Math.max(0,parseInt(su.textContent)-1);}
      if(!document.querySelector('.item')){ document.getElementById('list').innerHTML='<div class="empty"><div class="ic"><i class="fas fa-bell-slash"></i></div><h3>No notifications</h3><p>You\'re all caught up!</p></div>'; }
      maybeDisableMarkAll();
    },290);
  });
}
function maybeDisableMarkAll(){ if(parseInt(document.getElementById('stUnread').textContent)===0){ document.getElementById('mkall').disabled=true; } }
</script>
</body>
</html>
