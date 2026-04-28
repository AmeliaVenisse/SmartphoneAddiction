<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('user');
$uid = (int)$_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT age, daily_screen_time_hours, social_media_hours, stress_level,
     prediction_status, confidence, created_at
     FROM predictions WHERE user_id = ? ORDER BY created_at DESC"
);
if (!$stmt) { die('Query error: ' . $conn->error); }
$stmt->bind_param("i", $uid);
$stmt->execute();
$history = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My History — SmartPredict</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/app.css">
</head>
<body>

<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursorRing"></div>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div style="width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#7c3aed,#ec4899);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(124,58,237,0.55);flex-shrink:0;"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="3"/><circle cx="12" cy="17" r="1"/><line x1="9" y1="6" x2="15" y2="6"/></svg></div>
        <div class="brand-text">
            <span class="brand-title">SmartPredict</span>
            <span class="brand-sub">Addiction System</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section">Menu</div>
        <a href="predict.php" class="nav-item">
            <span class="nav-icon">⚡</span><span>Prediction</span>
        </a>
        <a href="history.php" class="nav-item active">
            <span class="nav-icon">📋</span><span>My History</span>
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

<main class="main-content">
    <header class="page-header">
        <div>
            <h1>My History</h1>
            <p>All your previous prediction results</p>
        </div>
        <a href="predict.php" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:linear-gradient(135deg,#7c3aed,#ec4899);border-radius:50px;font-family:'Cabinet Grotesk',sans-serif;font-size:14px;font-weight:700;color:#fff;text-decoration:none;transition:transform 0.2s,box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 12px 32px rgba(124,58,237,0.5)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
            ⚡ New Prediction
        </a>
    </header>

    <div class="table-card fade-in">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Age</th>
                        <th>Screen Time</th>
                        <th>Social Media</th>
                        <th>Stress</th>
                        <th>Result</th>
                        <th>Confidence</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while ($r = $history->fetch_assoc()): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $i++ ?></td>
                        <td style="color:var(--muted)"><?= date('M d, Y · H:i', strtotime($r['created_at'])) ?></td>
                        <td><?= $r['age'] ?></td>
                        <td><?= $r['daily_screen_time_hours'] ?>h</td>
                        <td><?= $r['social_media_hours'] ?>h</td>
                        <td>
                            <?php
                            $sc = $r['stress_level'];
                            $cls = $sc === 'High' ? 'badge-danger' : ($sc === 'Medium' ? 'badge-warning' : 'badge-success');
                            ?>
                            <span class="badge <?= $cls ?>"><?= htmlspecialchars($sc) ?></span>
                        </td>
                        <td>
                            <?php if ($r['prediction_status'] === 'Addicted'): ?>
                                <span class="badge badge-danger">🔴 Addicted</span>
                            <?php else: ?>
                                <span class="badge badge-success">🟢 Not Addicted</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-family:'Cabinet Grotesk',sans-serif;font-weight:800;color:#fff;">
                                <?= round($r['confidence'] * 100) ?>%
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($history->num_rows === 0): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <span class="empty-icon">🤖</span>
                                <p>No predictions yet. <a href="predict.php" style="color:#a855f7">Run your first one →</a></p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
const cursor=document.getElementById('cursor');
const ring=document.getElementById('cursorRing');
let mx=0,my=0,rx=0,ry=0;
document.addEventListener('mousemove',e=>{mx=e.clientX;my=e.clientY;cursor.style.left=mx+'px';cursor.style.top=my+'px';});
function animRing(){rx+=(mx-rx)*0.12;ry+=(my-ry)*0.12;ring.style.left=rx+'px';ring.style.top=ry+'px';requestAnimationFrame(animRing);}
animRing();
document.querySelectorAll('button,a').forEach(el=>{
    el.addEventListener('mouseenter',()=>{cursor.style.width='20px';cursor.style.height='20px';ring.style.width='52px';ring.style.height='52px';});
    el.addEventListener('mouseleave',()=>{cursor.style.width='12px';cursor.style.height='12px';ring.style.width='36px';ring.style.height='36px';});
});
</script>
</body>
</html>