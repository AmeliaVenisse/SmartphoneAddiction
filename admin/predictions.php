<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('admin');

$filter = $_GET['result'] ?? 'all';
$where  = $filter === 'addicted' ? 'WHERE p.prediction_result = 1'
        : ($filter === 'safe'    ? 'WHERE p.prediction_result = 0' : '');

$preds = $conn->query("
    SELECT p.*, u.username, u.email
    FROM predictions p
    JOIN users u ON u.id = p.user_id
    $where
    ORDER BY p.created_at DESC
    LIMIT 100
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Predictions — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/app.css">
    <style>
    @keyframes drift{0%,100%{transform:translateY(0) scale(1);}50%{transform:translateY(-20px) scale(1.04);}}
    @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.4}}

    /* Fix row height inconsistency */
    .data-table td, .data-table th { white-space: nowrap; vertical-align: middle; }
    .data-table td:nth-child(2)    { white-space: normal; min-width: 160px; }
    .data-table .badge             { white-space: nowrap; display: inline-flex; align-items: center; gap: 4px; }
    </style>
</head>
<body>

<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- bg orbs -->
<div style="position:fixed;width:500px;height:500px;background:radial-gradient(circle,rgba(124,58,237,0.07) 0%,transparent 70%);top:-100px;right:0;border-radius:50%;pointer-events:none;z-index:0;animation:drift 18s ease-in-out infinite;"></div>
<div style="position:fixed;width:350px;height:350px;background:radial-gradient(circle,rgba(234,88,12,0.05) 0%,transparent 70%);bottom:0;right:300px;border-radius:50%;pointer-events:none;z-index:0;animation:drift 22s ease-in-out infinite reverse;"></div>

<aside class="sidebar">
  <div class="sidebar-brand">
    <div style="width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#7c3aed,#ec4899);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(124,58,237,0.55);flex-shrink:0;">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="3"/><circle cx="12" cy="17" r="1"/><line x1="9" y1="6" x2="15" y2="6"/></svg>
    </div>
    <div class="brand-text">
      <span class="brand-title">SmartPredict</span>
      <span class="brand-sub">Admin Panel</span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="dashboard.php" class="nav-item">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="users.php" class="nav-item">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Users</span>
    </a>
    <a href="predictions.php" class="nav-item active">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      <span>All Predictions</span>
    </a>
  </nav>
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'], 0, 1)) ?></div>
    <div class="user-info">
      <span class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
      <a href="../logout.php" class="logout-link">Sign out</a>
    </div>
  </div>
</aside>

<main class="main-content" style="position:relative;z-index:1;">
    <header class="page-header">
        <div>
            <h1>All Predictions</h1>
            <p>Every prediction submitted by all users</p>
        </div>
        <div class="filter-group">
            <span>Filter:</span>
            <a href="?result=all"      class="filter-btn <?= $filter==='all'      ?'active':'' ?>">All</a>
            <a href="?result=addicted" class="filter-btn <?= $filter==='addicted' ?'active':'' ?>">Addicted</a>
            <a href="?result=safe"     class="filter-btn <?= $filter==='safe'     ?'active':'' ?>">Not Addicted</a>
        </div>
    </header>

    <div class="table-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Age</th>
                        <th>Screen Time</th>
                        <th>Social Media</th>
                        <th>Stress</th>
                        <th>Gender</th>
                        <th>Result</th>
                        <th>Confidence</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($p = $preds->fetch_assoc()): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($p['username']) ?></strong><br>
                            <small style="color:var(--muted)"><?= htmlspecialchars($p['email']) ?></small>
                        </td>
                        <td><?= $p['age'] ?></td>
                        <td><?= $p['daily_screen_time_hours'] ?>h</td>
                        <td><?= $p['social_media_hours'] ?>h</td>
                        <td>
                            <?php
                            $sc = $p['stress_level'];
                            $scls = $sc === 'High' ? 'badge-danger' : ($sc === 'Medium' ? 'badge-warning' : 'badge-success');
                            ?>
                            <span class="badge <?= $scls ?>"><?= htmlspecialchars($sc) ?></span>
                        </td>
                        <td><?= htmlspecialchars($p['gender']) ?></td>
                        <td>
                            <?php
                            $isAddicted = intval($p['prediction_result']) === 1;
                            $label = !empty($p['prediction_status']) ? $p['prediction_status'] : ($isAddicted ? 'Addicted' : 'Not Addicted');
                            ?>
                            <span class="badge <?= $isAddicted ? 'badge-danger' : 'badge-success' ?>">
                                <?= $isAddicted ? '🔴' : '🟢' ?> <?= htmlspecialchars($label) ?>
                            </span>
                        </td>
                        <td><?= round($p['confidence'] * 100) ?>%</td>
                        <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<script>
const cursor=document.getElementById('cursor'),ring=document.getElementById('cursorRing');
let mx=0,my=0,rx=0,ry=0;
document.addEventListener('mousemove',e=>{mx=e.clientX;my=e.clientY;cursor.style.left=mx+'px';cursor.style.top=my+'px';});
(function animRing(){rx+=(mx-rx)*0.12;ry+=(my-ry)*0.12;ring.style.left=rx+'px';ring.style.top=ry+'px';requestAnimationFrame(animRing);})();
document.querySelectorAll('button,a').forEach(el=>{
  el.addEventListener('mouseenter',()=>{cursor.style.width='20px';cursor.style.height='20px';ring.style.width='52px';ring.style.height='52px';});
  el.addEventListener('mouseleave',()=>{cursor.style.width='12px';cursor.style.height='12px';ring.style.width='36px';ring.style.height='36px';});
});
</script>
</body>
</html>