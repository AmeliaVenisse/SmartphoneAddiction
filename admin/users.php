<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('admin');

// ── Base user stats ──────────────────────────────────────────
$users = $conn->query("
    SELECT u.id, u.username, u.email, u.role, u.created_at,
           COUNT(p.id)                                              AS total_preds,
           SUM(CASE WHEN p.prediction_result=1 THEN 1 ELSE 0 END)  AS addicted_count,
           AVG(p.wellness_score)                                    AS avg_wellness
    FROM users u
    LEFT JOIN predictions p ON p.user_id = u.id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");

// ── Per-user improvement calculation ────────────────────────
// Strategy: split each user's predictions into chronological halves.
// Compare first-half addiction rate + wellness vs second-half.
// Result: Improving | Declining | Steady | Not enough data
function getUserImprovement($conn, $uid) {
    $res = $conn->query("
        SELECT prediction_result, wellness_score
        FROM predictions
        WHERE user_id = $uid
        ORDER BY created_at ASC
    ");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;

    $n = count($rows);
    if ($n < 4) return ['status' => 'no_data', 'wellness_delta' => 0, 'addiction_delta' => 0];

    $half  = intval($n / 2);
    $early = array_slice($rows, 0, $half);
    $late  = array_slice($rows, $half);

    $early_add = array_sum(array_column($early, 'prediction_result')) / count($early);
    $late_add  = array_sum(array_column($late,  'prediction_result')) / count($late);

    $early_well = array_sum(array_column($early, 'wellness_score')) / count($early);
    $late_well  = array_sum(array_column($late,  'wellness_score')) / count($late);

    $add_delta  = round(($late_add  - $early_add)  * 100, 1); // negative = good (fewer addicted)
    $well_delta = round($late_well  - $early_well, 1);         // positive = good (higher wellness)

    // Determine status: weight both signals
    $improving = ($well_delta > 3 || $add_delta < -5);
    $declining = ($well_delta < -3 || $add_delta > 5);

    if ($improving && !$declining) $status = 'improving';
    elseif ($declining && !$improving) $status = 'declining';
    else $status = 'steady';

    return [
        'status'         => $status,
        'wellness_delta' => $well_delta,
        'addiction_delta'=> $add_delta,
        'early_well'     => round($early_well, 1),
        'late_well'      => round($late_well, 1),
    ];
}

// Pre-fetch all user IDs so we can call improvement function
$user_rows = [];
while ($u = $users->fetch_assoc()) $user_rows[] = $u;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/app.css">
    <style>
    @keyframes drift{0%,100%{transform:translateY(0) scale(1);}50%{transform:translateY(-20px) scale(1.04);}}
    @keyframes pulse{0%,100%{opacity:1}50%{opacity:0.4}}
    @keyframes fadeUp{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}

    /* Improvement badges */
    .imp-badge {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 5px 12px; border-radius: 50px;
        font-size: 11px; font-weight: 700; letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .imp-improving { background: rgba(34,197,94,0.12);  border: 1px solid rgba(34,197,94,0.25);  color: #4ade80; }
    .imp-declining  { background: rgba(239,68,68,0.12);  border: 1px solid rgba(239,68,68,0.25);  color: #f87171; }
    .imp-steady     { background: rgba(251,146,60,0.12); border: 1px solid rgba(251,146,60,0.25); color: #fb923c; }
    .imp-no_data    { background: rgba(255,255,255,0.04);border: 1px solid rgba(255,255,255,0.08);color: #555; }

    /* Wellness mini bar */
    .well-bar-wrap { display: flex; align-items: center; gap: 8px; }
    .well-bar-track { flex: 1; height: 5px; background: rgba(255,255,255,0.07); border-radius: 3px; overflow: hidden; min-width: 60px; }
    .well-bar-fill  { height: 100%; border-radius: 3px; transition: width 0.8s ease; }
    .well-val { font-size: 12px; font-weight: 600; color: var(--text); min-width: 28px; text-align: right; }

    /* Delta pill */
    .delta { font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 50px; }
    .delta-pos { background: rgba(34,197,94,0.12); color: #4ade80; }
    .delta-neg { background: rgba(239,68,68,0.12); color: #f87171; }
    .delta-zero { background: rgba(255,255,255,0.05); color: #555; }

    /* Summary stat cards */
    .summary-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 12px; margin-bottom: 22px; }
    .summary-card {
        background: var(--surface); border: 1px solid var(--border);
        border-radius: 16px; padding: 18px 20px;
        display: flex; align-items: center; gap: 14px;
        transition: transform 0.2s, border-color 0.2s;
    }
    .summary-card:hover { transform: translateY(-2px); border-color: rgba(124,58,237,0.25); }
    .summary-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 20px; }
    .summary-val { font-family: 'Cabinet Grotesk', sans-serif; font-size: 26px; font-weight: 900; display: block; line-height: 1; }
    .summary-lbl { font-size: 11px; color: var(--muted); margin-top: 3px; display: block; }

    /* Tooltip on hover for delta explanation */
    .imp-tooltip { position: relative; cursor: default; }
    .imp-tooltip .tip {
        display: none; position: absolute; bottom: 130%; left: 50%; transform: translateX(-50%);
        background: rgba(17,14,30,0.97); border: 1px solid rgba(255,255,255,0.1);
        border-radius: 10px; padding: 10px 14px; white-space: nowrap; z-index: 100;
        font-size: 12px; color: var(--muted); line-height: 1.7;
        box-shadow: 0 8px 30px rgba(0,0,0,0.5);
    }
    .imp-tooltip:hover .tip { display: block; animation: fadeUp 0.2s ease; }

    .data-table td, .data-table th { white-space: nowrap; vertical-align: middle; }
    .data-table td:nth-child(2) { white-space: normal; min-width: 120px; }

    /* Make the entire main content scrollable horizontally */
    .main-content { overflow-x: auto; }

    /* Table card fills available width, table scrolls inside */
    .table-card { min-width: 0; }
    .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .table-wrap::-webkit-scrollbar { height: 4px; }
    .table-wrap::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 2px; }
    .table-wrap::-webkit-scrollbar-thumb { background: rgba(124,58,237,0.4); border-radius: 2px; }

    /* Shrink summary grid on tighter viewports */
    @media (max-width: 1280px) {
        .summary-grid { grid-template-columns: repeat(2, 1fr); }
    }

    /* Search bar */
    .search-wrap { position: relative; }
    .search-wrap input {
        background: rgba(255,255,255,0.04); border: 1px solid var(--border);
        border-radius: 10px; padding: 9px 14px 9px 36px;
        font-family: 'DM Sans', sans-serif; font-size: 13px; color: var(--text);
        outline: none; transition: border-color 0.2s; width: 200px;
    }
    .search-wrap input:focus { border-color: rgba(124,58,237,0.4); }
    .search-wrap svg { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); pointer-events: none; }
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
    <a href="users.php" class="nav-item active">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Users</span>
    </a>
    <a href="predictions.php" class="nav-item">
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
    <header class="page-header" style="flex-wrap:wrap;gap:12px;">
        <div>
            <h1>All Users</h1>
            <p>Registered users, their prediction summary, and improvement tracking</p>
        </div>
    </header>

    <?php
    // ── Compute improvement for all users and tally summary counts ──
    $imp_counts = ['improving' => 0, 'declining' => 0, 'steady' => 0, 'no_data' => 0];
    $user_imp   = [];
    foreach ($user_rows as $u) {
        $imp = getUserImprovement($conn, $u['id']);
        $user_imp[$u['id']] = $imp;
        $imp_counts[$imp['status']]++;
    }
    ?>

    <!-- Summary cards -->
    <div class="summary-grid">
        <div class="summary-card">
            <div class="summary-icon" style="background:rgba(168,85,247,0.15);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#a855f7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div>
                <span class="summary-val" style="background:linear-gradient(135deg,#fff,#c4b5fd);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= count($user_rows) ?></span>
                <span class="summary-lbl">Total Users</span>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon" style="background:rgba(34,197,94,0.12);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
            </div>
            <div>
                <span class="summary-val" style="background:linear-gradient(135deg,#fff,#bbf7d0);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['improving'] ?></span>
                <span class="summary-lbl">Improving</span>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon" style="background:rgba(239,68,68,0.12);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
            </div>
            <div>
                <span class="summary-val" style="background:linear-gradient(135deg,#fff,#fca5a5);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['declining'] ?></span>
                <span class="summary-lbl">Declining</span>
            </div>
        </div>
        <div class="summary-card">
            <div class="summary-icon" style="background:rgba(251,146,60,0.12);">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fb923c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/></svg>
            </div>
            <div>
                <span class="summary-val" style="background:linear-gradient(135deg,#fff,#fed7aa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['steady'] ?></span>
                <span class="summary-lbl">Steady</span>
            </div>
        </div>
    </div>

    <!-- Filter + Search row -->
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
        <div style="display:flex;gap:8px;align-items:center;">
            <span style="font-size:13px;color:var(--muted);">Filter:</span>
            <a href="?imp=all"       class="filter-btn <?= ($_GET['imp']??'all')==='all'       ?'active':'' ?>">All</a>
            <a href="?imp=improving" class="filter-btn <?= ($_GET['imp']??'')==='improving'    ?'active':'' ?>">Improving</a>
            <a href="?imp=declining" class="filter-btn <?= ($_GET['imp']??'')==='declining'    ?'active':'' ?>">Declining</a>
            <a href="?imp=steady"    class="filter-btn <?= ($_GET['imp']??'')==='steady'       ?'active':'' ?>">Steady</a>
        </div>
        <div class="search-wrap">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#8b85a8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchInput" placeholder="Search username or email…" oninput="filterTable()">
        </div>
    </div>

    <div class="table-card">
        <div class="table-wrap">
            <table class="data-table" id="userTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Predictions</th>
                        <th>Addicted</th>
                        <th>Avg Wellness</th>
                        <th>Improvement</th>
                        <th>Wellness Trend</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $imp_filter = $_GET['imp'] ?? 'all';
                    $i = 1;
                    foreach ($user_rows as $u):
                        $imp = $user_imp[$u['id']];
                        if ($imp_filter !== 'all' && $imp['status'] !== $imp_filter) continue;

                        $well_avg  = round(floatval($u['avg_wellness'] ?? 0));
                        $well_pct  = min(100, $well_avg);
                        $well_color = $well_avg >= 70 ? '#22c55e' : ($well_avg >= 50 ? '#fb923c' : '#ef4444');

                        $well_delta = $imp['wellness_delta'];
                        $add_delta  = $imp['addiction_delta'];

                        $imp_labels = [
                            'improving' => ['label' => '↑ Improving',   'cls' => 'imp-improving'],
                            'declining' => ['label' => '↓ Declining',   'cls' => 'imp-declining'],
                            'steady'    => ['label' => '→ Steady',      'cls' => 'imp-steady'],
                            'no_data'   => ['label' => 'Not enough data','cls' => 'imp-no_data'],
                        ];
                        $ibadge = $imp_labels[$imp['status']];
                    ?>
                    <tr class="user-row" data-name="<?= strtolower(htmlspecialchars($u['username'])) ?>" data-email="<?= strtolower(htmlspecialchars($u['email'])) ?>">
                        <td style="color:var(--muted)"><?= $i++ ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#ec4899);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-weight:900;font-size:12px;color:#fff;flex-shrink:0;">
                                    <?= strtoupper(substr($u['username'],0,1)) ?>
                                </div>
                                <strong><?= htmlspecialchars($u['username']) ?></strong>
                            </div>
                        </td>
                        <td style="color:var(--muted)"><?= htmlspecialchars($u['email']) ?></td>
                        <td style="color:var(--muted)"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td><?= $u['total_preds'] ?></td>
                        <td>
                            <?php if ($u['addicted_count'] > 0): ?>
                                <span class="badge badge-danger"><?= $u['addicted_count'] ?></span>
                            <?php else: ?>
                                <span class="badge badge-success">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="well-bar-wrap">
                                <div class="well-bar-track">
                                    <div class="well-bar-fill" style="width:<?= $well_pct ?>%;background:<?= $well_color ?>;"></div>
                                </div>
                                <span class="well-val"><?= $well_avg ?></span>
                            </div>
                        </td>
                        <td>
                            <?php if ($imp['status'] === 'no_data'): ?>
                                <span class="imp-badge imp-no_data">— Not enough data</span>
                            <?php else: ?>
                                <div class="imp-tooltip">
                                    <span class="imp-badge <?= $ibadge['cls'] ?>"><?= $ibadge['label'] ?></span>
                                    <div class="tip">
                                        <strong style="color:#fff;display:block;margin-bottom:4px;">Improvement Detail</strong>
                                        Wellness: <?= $imp['early_well'] ?> → <?= $imp['late_well'] ?>
                                        (<?= $well_delta >= 0 ? '+' : '' ?><?= $well_delta ?>pts)<br>
                                        Addiction rate change: <?= $add_delta >= 0 ? '+' : '' ?><?= $add_delta ?>%<br>
                                        <span style="font-size:11px;opacity:0.6;">Based on first vs last half of predictions</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($imp['status'] !== 'no_data'): ?>
                                <?php
                                $wd = $imp['wellness_delta'];
                                $cls = $wd > 0 ? 'delta-pos' : ($wd < 0 ? 'delta-neg' : 'delta-zero');
                                $sign = $wd > 0 ? '+' : '';
                                ?>
                                <span class="delta <?= $cls ?>"><?= $sign . $wd ?> pts</span>
                            <?php else: ?>
                                <span style="color:#444;font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($u['addicted_count'] > 0): ?>
                                <span class="badge badge-danger">⚠ At Risk</span>
                            <?php elseif ($u['total_preds'] > 0): ?>
                                <span class="badge badge-success">✓ Healthy</span>
                            <?php else: ?>
                                <span class="badge" style="background:rgba(255,255,255,0.05);color:#555">No data</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($user_rows)): ?>
                    <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:48px;">No users found</td></tr>
                    <?php endif; ?>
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
document.querySelectorAll('button,a,input').forEach(el=>{
  el.addEventListener('mouseenter',()=>{cursor.style.width='20px';cursor.style.height='20px';ring.style.width='52px';ring.style.height='52px';});
  el.addEventListener('mouseleave',()=>{cursor.style.width='12px';cursor.style.height='12px';ring.style.width='36px';ring.style.height='36px';});
});

// Live search filter
function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.user-row').forEach(row => {
        const name  = row.dataset.name  || '';
        const email = row.dataset.email || '';
        row.style.display = (name.includes(q) || email.includes(q)) ? '' : 'none';
    });
}
</script>
</body>
</html>