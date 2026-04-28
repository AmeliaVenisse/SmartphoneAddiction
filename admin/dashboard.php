<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('admin');

$total_users  = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='user'")->fetch_assoc()['c'];
$total_preds  = $conn->query("SELECT COUNT(*) AS c FROM predictions")->fetch_assoc()['c'];
$addicted     = $conn->query("SELECT COUNT(*) AS c FROM predictions WHERE prediction_result=1")->fetch_assoc()['c'];
$not_addicted = $total_preds - $addicted;

$filter = $_GET['filter'] ?? 'month';
if ($filter === 'day') {
    $group = "DATE(created_at)"; $label = "DATE_FORMAT(created_at,'%b %d')";
    $where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($filter === 'year') {
    $group = "YEAR(created_at)"; $label = "YEAR(created_at)";
    $where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 5 YEAR)";
} else {
    $group = "DATE_FORMAT(created_at,'%Y-%m')"; $label = "DATE_FORMAT(created_at,'%b %Y')";
    $where = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)";
}

$pred_rows = $conn->query("SELECT $label AS lbl, COUNT(*) AS cnt FROM predictions $where GROUP BY $group ORDER BY $group");
$pred_labels = []; $pred_data = [];
while ($r = $pred_rows->fetch_assoc()) { $pred_labels[] = $r['lbl']; $pred_data[] = (int)$r['cnt']; }

$user_rows_chart = $conn->query("SELECT $label AS lbl, COUNT(*) AS cnt FROM users $where AND role='user' GROUP BY $group ORDER BY $group");
$user_labels = []; $user_data = [];
while ($r = $user_rows_chart->fetch_assoc()) { $user_labels[] = $r['lbl']; $user_data[] = (int)$r['cnt']; }

$addicted_users = $conn->query("
    SELECT u.username, u.email,
           COUNT(p.id) AS total_preds,
           SUM(p.prediction_result) AS addicted_count,
           MAX(p.created_at) AS last_pred
    FROM users u
    JOIN predictions p ON p.user_id = u.id
    WHERE p.prediction_result = 1
    GROUP BY u.id, u.username, u.email
    ORDER BY addicted_count DESC
");

// ── Improvement calculation (same logic as users.php) ────────
function getUserImprovement($conn, $uid) {
    $res = $conn->query("
        SELECT prediction_result, wellness_score
        FROM predictions WHERE user_id = $uid ORDER BY created_at ASC
    ");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $n = count($rows);
    if ($n < 4) return ['status' => 'no_data', 'wellness_delta' => 0, 'addiction_delta' => 0, 'early_well' => 0, 'late_well' => 0];
    $half  = intval($n / 2);
    $early = array_slice($rows, 0, $half);
    $late  = array_slice($rows, $half);
    $early_add  = array_sum(array_column($early, 'prediction_result')) / count($early);
    $late_add   = array_sum(array_column($late,  'prediction_result')) / count($late);
    $early_well = array_sum(array_column($early, 'wellness_score'))    / count($early);
    $late_well  = array_sum(array_column($late,  'wellness_score'))    / count($late);
    $add_delta  = round(($late_add  - $early_add)  * 100, 1);
    $well_delta = round($late_well  - $early_well, 1);
    $improving  = ($well_delta > 3 || $add_delta < -5);
    $declining  = ($well_delta < -3 || $add_delta > 5);
    $status     = ($improving && !$declining) ? 'improving' : (($declining && !$improving) ? 'declining' : 'steady');
    return ['status' => $status, 'wellness_delta' => $well_delta, 'addiction_delta' => $add_delta,
            'early_well' => round($early_well,1), 'late_well' => round($late_well,1)];
}

// Fetch all users and their improvement
$all_users_res = $conn->query("
    SELECT u.id, u.username, u.email, u.created_at,
           COUNT(p.id) AS total_preds,
           SUM(CASE WHEN p.prediction_result=1 THEN 1 ELSE 0 END) AS addicted_count,
           AVG(p.wellness_score) AS avg_wellness
    FROM users u
    LEFT JOIN predictions p ON p.user_id = u.id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$all_users  = [];
$imp_counts = ['improving' => 0, 'declining' => 0, 'steady' => 0, 'no_data' => 0];
while ($u = $all_users_res->fetch_assoc()) {
    $imp = getUserImprovement($conn, $u['id']);
    $u['_imp'] = $imp;
    $imp_counts[$imp['status']]++;
    $all_users[] = $u;
}
// Top improvers for dashboard panel (only improving users, sorted by wellness delta desc)
$top_improvers = array_filter($all_users, fn($u) => $u['_imp']['status'] === 'improving');
usort($top_improvers, fn($a,$b) => $b['_imp']['wellness_delta'] <=> $a['_imp']['wellness_delta']);
$top_improvers = array_slice($top_improvers, 0, 5);

// Users needing attention (declining)
$need_attention = array_filter($all_users, fn($u) => $u['_imp']['status'] === 'declining');
usort($need_attention, fn($a,$b) => $a['_imp']['wellness_delta'] <=> $b['_imp']['wellness_delta']);
$need_attention = array_slice($need_attention, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — SmartPredict</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/app.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
@keyframes pulse{0%,100%{opacity:1}50%{opacity:0.4}}
@keyframes drift{0%,100%{transform:translateY(0) scale(1);}50%{transform:translateY(-20px) scale(1.04);}}
@keyframes glow-pulse{0%,100%{box-shadow:0 8px 20px var(--icon-shadow);}50%{box-shadow:0 8px 36px var(--icon-shadow);}}
@keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}

.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
.stat-card{
  position:relative;overflow:hidden;
  background:var(--surface);border:1px solid var(--border);
  border-radius:20px;padding:22px 20px;
  display:flex;align-items:center;gap:16px;
  transition:transform 0.3s,border-color 0.3s,box-shadow 0.3s;
}
.stat-card:hover{transform:translateY(-3px);border-color:var(--glow-border);box-shadow:0 20px 50px var(--glow-shadow);}
.stat-card::after{content:'';position:absolute;width:120px;height:120px;border-radius:50%;right:-30px;top:-30px;background:var(--glow-orb);filter:blur(30px);pointer-events:none;}
.stat-icon{width:50px;height:50px;border-radius:14px;flex-shrink:0;display:flex;align-items:center;justify-content:center;--icon-shadow:rgba(124,58,237,0.4);animation:glow-pulse 3s ease-in-out infinite;}
.stat-icon svg{width:24px;height:24px;}
.stat-value{font-family:'Cabinet Grotesk',sans-serif;font-size:30px;font-weight:900;background:var(--val-grad);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;display:block;line-height:1;letter-spacing:-1px;}
.stat-label{font-size:12px;color:var(--muted);margin-top:5px;display:block;font-weight:500;}

.charts-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;}
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:26px;position:relative;overflow:hidden;}
.chart-card::before{content:'';position:absolute;width:200px;height:200px;border-radius:50%;top:-80px;right:-60px;pointer-events:none;background:var(--card-orb,radial-gradient(circle,rgba(124,58,237,0.12) 0%,transparent 70%));filter:blur(10px);}
.chart-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:22px;position:relative;}
.chart-title{font-family:'Cabinet Grotesk',sans-serif;font-size:15px;font-weight:900;color:#fff;letter-spacing:-0.3px;display:flex;align-items:center;gap:8px;}
.chart-dot{width:8px;height:8px;border-radius:50%;display:inline-block;flex-shrink:0;}
.chart-sub{font-size:12px;color:var(--muted);margin-top:3px;}
.chart-big-num{font-family:'Cabinet Grotesk',sans-serif;font-size:26px;font-weight:900;letter-spacing:-1px;background:var(--num-grad,linear-gradient(135deg,#fff,#c4b5fd));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;}

.bottom-row{display:grid;grid-template-columns:1fr 340px;gap:16px;margin-bottom:16px;}
.donut-wrap{position:relative;width:160px;height:160px;margin:0 auto 16px;}
.donut-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;}
.donut-center-num{font-family:'Cabinet Grotesk',sans-serif;font-size:26px;font-weight:900;background:linear-gradient(135deg,#fff,#c4b5fd);-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;line-height:1;}
.donut-center-lbl{font-size:11px;color:var(--muted);margin-top:2px;}
.legend-row{display:flex;flex-direction:column;gap:10px;margin-top:4px;}
.legend-item{display:flex;align-items:center;justify-content:space-between;}
.legend-left{display:flex;align-items:center;gap:9px;}
.legend-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0;}
.legend-lbl{font-size:13px;color:var(--muted);}
.legend-val{font-family:'Cabinet Grotesk',sans-serif;font-size:15px;font-weight:900;color:#fff;}
.legend-bar-track{height:4px;background:rgba(255,255,255,0.06);border-radius:2px;overflow:hidden;margin-top:4px;}
.legend-bar-fill{height:100%;border-radius:2px;transition:width 1s ease;}

.table-card{background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:26px;}
.table-card-hd{display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;}
.table-card-title{font-family:'Cabinet Grotesk',sans-serif;font-size:15px;font-weight:900;color:#fff;letter-spacing:-0.3px;display:flex;align-items:center;gap:8px;}

/* ── Improvement panel ── */
.imp-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px;}
.imp-panel{background:var(--surface);border:1px solid var(--border);border-radius:20px;padding:24px;}
.imp-panel-title{font-family:'Cabinet Grotesk',sans-serif;font-size:15px;font-weight:900;color:#fff;letter-spacing:-0.3px;display:flex;align-items:center;gap:8px;margin-bottom:6px;}
.imp-panel-sub{font-size:12px;color:var(--muted);margin-bottom:18px;}

.imp-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.04);}
.imp-row:last-child{border-bottom:none;padding-bottom:0;}
.imp-avatar{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-weight:900;font-size:12px;color:#fff;flex-shrink:0;}
.imp-name{font-size:13px;font-weight:600;color:var(--text);}
.imp-email{font-size:11px;color:var(--muted);}
.imp-delta{margin-left:auto;text-align:right;flex-shrink:0;}
.imp-delta-num{font-family:'Cabinet Grotesk',sans-serif;font-size:16px;font-weight:900;display:block;line-height:1;}
.imp-delta-lbl{font-size:10px;color:var(--muted);display:block;margin-top:2px;}

/* Mini well bar */
.mini-well{display:flex;align-items:center;gap:6px;margin-top:4px;}
.mini-well-track{flex:1;height:3px;background:rgba(255,255,255,0.07);border-radius:2px;overflow:hidden;}
.mini-well-fill{height:100%;border-radius:2px;}
.mini-well-val{font-size:10px;color:var(--muted);min-width:22px;text-align:right;}

/* Imp overview strip */
.imp-overview{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:16px 0;}
.imp-ov-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:14px 16px;text-align:center;transition:transform 0.2s;}
.imp-ov-card:hover{transform:translateY(-2px);}
.imp-ov-num{font-family:'Cabinet Grotesk',sans-serif;font-size:24px;font-weight:900;display:block;line-height:1;}
.imp-ov-lbl{font-size:11px;color:var(--muted);margin-top:4px;display:block;}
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
    <a href="dashboard.php" class="nav-item active">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="users.php" class="nav-item">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Users</span>
    </a>
    <a href="predictions.php" class="nav-item">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      <span>All Predictions</span>
    </a>
  </nav>
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($_SESSION['username'],0,1)) ?></div>
    <div class="user-info">
      <span class="user-name"><?= htmlspecialchars($_SESSION['username']) ?></span>
      <a href="../logout.php" class="logout-link">Sign out</a>
    </div>
  </div>
</aside>

<main class="main-content" style="position:relative;z-index:1;">
  <header class="page-header">
    <div>
      <h1 style="font-size:28px;letter-spacing:-1.2px;">Admin Dashboard</h1>
      <p>System-wide overview of users and predictions</p>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
      <div style="display:flex;align-items:center;gap:7px;background:rgba(124,58,237,0.12);border:1px solid rgba(124,58,237,0.28);border-radius:50px;padding:7px 16px;">
        <span style="width:7px;height:7px;background:#a855f7;border-radius:50%;box-shadow:0 0 10px #a855f7;display:inline-block;animation:pulse 2s infinite;"></span>
        <span style="font-size:13px;color:#c4b5fd;font-weight:500;">Live System</span>
      </div>
      <div class="filter-group" style="background:var(--surface2);border:1px solid var(--border);border-radius:50px;padding:4px 6px;gap:3px;">
        <a href="?filter=day"   class="filter-btn <?= $filter==='day'   ?'active':'' ?>">Day</a>
        <a href="?filter=month" class="filter-btn <?= $filter==='month' ?'active':'' ?>">Month</a>
        <a href="?filter=year"  class="filter-btn <?= $filter==='year'  ?'active':'' ?>">Year</a>
      </div>
    </div>
  </header>

  <!-- Stat Cards -->
  <div class="stats-grid">
    <div class="stat-card" style="--glow-border:rgba(168,85,247,0.4);--glow-shadow:rgba(124,58,237,0.15);--glow-orb:radial-gradient(circle,rgba(168,85,247,0.2),transparent);">
      <div class="stat-icon" style="background:linear-gradient(135deg,#6d28d9,#a855f7);--icon-shadow:rgba(124,58,237,0.5);">
        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <div><span class="stat-value" style="--val-grad:linear-gradient(135deg,#fff,#c4b5fd);"><?= number_format($total_users) ?></span><span class="stat-label">Registered Users</span></div>
    </div>
    <div class="stat-card" style="--glow-border:rgba(251,146,60,0.4);--glow-shadow:rgba(234,88,12,0.15);--glow-orb:radial-gradient(circle,rgba(251,146,60,0.2),transparent);">
      <div class="stat-icon" style="background:linear-gradient(135deg,#c2410c,#fb923c);--icon-shadow:rgba(234,88,12,0.5);">
        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
      </div>
      <div><span class="stat-value" style="--val-grad:linear-gradient(135deg,#fff,#fed7aa);"><?= number_format($total_preds) ?></span><span class="stat-label">Total Predictions</span></div>
    </div>
    <div class="stat-card" style="--glow-border:rgba(239,68,68,0.4);--glow-shadow:rgba(239,68,68,0.15);--glow-orb:radial-gradient(circle,rgba(239,68,68,0.2),transparent);">
      <div class="stat-icon" style="background:linear-gradient(135deg,#991b1b,#ef4444);--icon-shadow:rgba(239,68,68,0.5);">
        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
      </div>
      <div><span class="stat-value" style="--val-grad:linear-gradient(135deg,#fff,#fca5a5);"><?= number_format($addicted) ?></span><span class="stat-label">Addicted Results</span></div>
    </div>
    <div class="stat-card" style="--glow-border:rgba(34,197,94,0.4);--glow-shadow:rgba(34,197,94,0.15);--glow-orb:radial-gradient(circle,rgba(34,197,94,0.2),transparent);">
      <div class="stat-icon" style="background:linear-gradient(135deg,#15803d,#22c55e);--icon-shadow:rgba(34,197,94,0.5);">
        <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
      </div>
      <div><span class="stat-value" style="--val-grad:linear-gradient(135deg,#fff,#bbf7d0);"><?= number_format($not_addicted) ?></span><span class="stat-label">Not Addicted</span></div>
    </div>
  </div>

  <!-- Charts Row -->
  <div class="charts-grid">
    <div class="chart-card" style="--card-orb:radial-gradient(circle,rgba(124,58,237,0.18) 0%,transparent 70%);">
      <div class="chart-header">
        <div>
          <div class="chart-title"><span class="chart-dot" style="background:#a855f7;box-shadow:0 0 8px rgba(168,85,247,0.8);"></span>Predictions Over Time</div>
          <div class="chart-sub">Total runs per period</div>
        </div>
        <span class="chart-big-num"><?= number_format($total_preds) ?></span>
      </div>
      <canvas id="predChart" height="180"></canvas>
    </div>
    <div class="chart-card" style="--card-orb:radial-gradient(circle,rgba(251,146,60,0.18) 0%,transparent 70%);">
      <div class="chart-header">
        <div>
          <div class="chart-title"><span class="chart-dot" style="background:#fb923c;box-shadow:0 0 8px rgba(251,146,60,0.8);"></span>New Users Over Time</div>
          <div class="chart-sub">Registrations per period</div>
        </div>
        <span class="chart-big-num" style="--num-grad:linear-gradient(135deg,#fff,#fed7aa);"><?= number_format($total_users) ?></span>
      </div>
      <canvas id="userChart" height="180"></canvas>
    </div>
  </div>

  <!-- Bottom Row -->
  <div class="bottom-row">
    <div class="chart-card" style="--card-orb:radial-gradient(circle,rgba(239,68,68,0.12) 0%,transparent 70%);">
      <div class="chart-header">
        <div>
          <div class="chart-title"><span class="chart-dot" style="background:linear-gradient(135deg,#ef4444,#22c55e);box-shadow:0 0 8px rgba(239,68,68,0.5);"></span>Addiction Breakdown</div>
          <div class="chart-sub">Addicted vs Not Addicted distribution</div>
        </div>
      </div>
      <canvas id="barBreakdown" height="100"></canvas>
    </div>
    <div class="chart-card" style="--card-orb:radial-gradient(circle,rgba(168,85,247,0.15) 0%,transparent 70%);">
      <div class="chart-header" style="margin-bottom:14px;">
        <div class="chart-title"><span class="chart-dot" style="background:linear-gradient(135deg,#7c3aed,#ec4899);box-shadow:0 0 8px rgba(236,72,153,0.6);"></span>Result Split</div>
      </div>
      <div class="donut-wrap">
        <canvas id="donutChart"></canvas>
        <div class="donut-center">
          <span class="donut-center-num"><?= $total_preds ?></span>
          <span class="donut-center-lbl">Total</span>
        </div>
      </div>
      <div class="legend-row">
        <div>
          <div class="legend-item"><div class="legend-left"><span class="legend-dot" style="background:#ef4444;box-shadow:0 0 6px rgba(239,68,68,0.7);"></span><span class="legend-lbl">Addicted</span></div><span class="legend-val"><?= $addicted ?></span></div>
          <div class="legend-bar-track"><div class="legend-bar-fill" style="width:<?= $total_preds>0?round($addicted/$total_preds*100):0 ?>%;background:linear-gradient(90deg,#991b1b,#ef4444);"></div></div>
        </div>
        <div>
          <div class="legend-item"><div class="legend-left"><span class="legend-dot" style="background:#22c55e;box-shadow:0 0 6px rgba(34,197,94,0.7);"></span><span class="legend-lbl">Not Addicted</span></div><span class="legend-val"><?= $not_addicted ?></span></div>
          <div class="legend-bar-track"><div class="legend-bar-fill" style="width:<?= $total_preds>0?round($not_addicted/$total_preds*100):0 ?>%;background:linear-gradient(90deg,#15803d,#22c55e);"></div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Addicted users table -->
  <div class="table-card" style="margin-bottom:16px;">
    <div class="table-card-hd">
      <div class="table-card-title">
        <span style="width:8px;height:8px;border-radius:50%;background:#ef4444;box-shadow:0 0 10px rgba(239,68,68,0.8);display:inline-block;animation:pulse 2s infinite;"></span>
        Users with Addicted Predictions
      </div>
      <span class="badge badge-danger"><?= $addicted_users->num_rows ?> users</span>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Total Predictions</th><th>Addicted Count</th><th>Last Prediction</th></tr></thead>
        <tbody>
          <?php $i=1; while($u=$addicted_users->fetch_assoc()): ?>
          <tr>
            <td style="color:var(--muted)"><?= $i++ ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#ec4899);display:flex;align-items:center;justify-content:center;font-family:'Cabinet Grotesk',sans-serif;font-weight:900;font-size:11px;color:#fff;flex-shrink:0;box-shadow:0 2px 10px rgba(124,58,237,0.4);"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                <strong><?= htmlspecialchars($u['username']) ?></strong>
              </div>
            </td>
            <td style="color:var(--muted)"><?= htmlspecialchars($u['email']) ?></td>
            <td><?= $u['total_preds'] ?></td>
            <td><span class="badge badge-danger"><?= $u['addicted_count'] ?> addicted</span></td>
            <td style="color:var(--muted)"><?= date('M d, Y', strtotime($u['last_pred'])) ?></td>
          </tr>
          <?php endwhile; ?>
          <?php if($addicted_users->num_rows===0): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:48px;">No addicted results yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── USER IMPROVEMENT SECTION ─────────────────────────────── -->
  <div style="margin-top:28px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
      <div>
        <h2 style="font-family:'Cabinet Grotesk',sans-serif;font-size:20px;font-weight:900;color:#fff;letter-spacing:-0.5px;margin:0;">User Improvement Tracker</h2>
        <p style="font-size:13px;color:var(--muted);margin-top:4px;">Comparing first half vs latest half of each user's predictions</p>
      </div>
      <a href="users.php?imp=all" class="filter-btn" style="font-size:12px;">View All →</a>
    </div>

    <!-- Overview strip -->
    <div class="imp-overview">
      <div class="imp-ov-card">
        <span class="imp-ov-num" style="background:linear-gradient(135deg,#fff,#c4b5fd);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= count($all_users) ?></span>
        <span class="imp-ov-lbl">Users tracked</span>
      </div>
      <div class="imp-ov-card">
        <span class="imp-ov-num" style="background:linear-gradient(135deg,#fff,#bbf7d0);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['improving'] ?></span>
        <span class="imp-ov-lbl">↑ Improving</span>
      </div>
      <div class="imp-ov-card">
        <span class="imp-ov-num" style="background:linear-gradient(135deg,#fff,#fca5a5);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['declining'] ?></span>
        <span class="imp-ov-lbl">↓ Declining</span>
      </div>
      <div class="imp-ov-card">
        <span class="imp-ov-num" style="background:linear-gradient(135deg,#fff,#fed7aa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp_counts['steady'] ?></span>
        <span class="imp-ov-lbl">→ Steady</span>
      </div>
    </div>

    <!-- Two panels: top improvers + needs attention -->
    <div class="imp-grid">

      <!-- Top Improvers -->
      <div class="imp-panel" style="border-color:rgba(34,197,94,0.15);">
        <div class="imp-panel-title">
          <span style="width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 8px rgba(34,197,94,0.7);display:inline-block;"></span>
          Top Improvers
        </div>
        <p class="imp-panel-sub">Users with the biggest wellness score gains</p>
        <?php if (empty($top_improvers)): ?>
          <p style="color:var(--muted);font-size:13px;text-align:center;padding:24px 0;">No improving users yet — needs 4+ predictions per user.</p>
        <?php else: foreach ($top_improvers as $u): $imp = $u['_imp'];
            $well_pct = min(100, round($imp['late_well']));
            $well_col = $well_pct >= 70 ? '#22c55e' : ($well_pct >= 50 ? '#fb923c' : '#ef4444');
        ?>
          <div class="imp-row">
            <div class="imp-avatar" style="background:linear-gradient(135deg,#15803d,#22c55e);"><?= strtoupper(substr($u['username'],0,1)) ?></div>
            <div style="flex:1;min-width:0;">
              <div class="imp-name"><?= htmlspecialchars($u['username']) ?></div>
              <div class="imp-email"><?= htmlspecialchars($u['email']) ?></div>
              <div class="mini-well">
                <div class="mini-well-track"><div class="mini-well-fill" style="width:<?= $well_pct ?>%;background:<?= $well_col ?>;"></div></div>
                <span class="mini-well-val"><?= $well_pct ?></span>
              </div>
            </div>
            <div class="imp-delta">
              <span class="imp-delta-num" style="background:linear-gradient(135deg,#22c55e,#4ade80);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">+<?= $imp['wellness_delta'] ?></span>
              <span class="imp-delta-lbl">wellness pts</span>
              <span style="font-size:10px;color:var(--muted);display:block;margin-top:2px;"><?= $imp['early_well'] ?> → <?= $imp['late_well'] ?></span>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Needs Attention -->
      <div class="imp-panel" style="border-color:rgba(239,68,68,0.15);">
        <div class="imp-panel-title">
          <span style="width:8px;height:8px;border-radius:50%;background:#ef4444;box-shadow:0 0 8px rgba(239,68,68,0.8);display:inline-block;animation:pulse 2s infinite;"></span>
          Needs Attention
        </div>
        <p class="imp-panel-sub">Users whose wellness is declining — may need intervention</p>
        <?php if (empty($need_attention)): ?>
          <p style="color:var(--muted);font-size:13px;text-align:center;padding:24px 0;">No declining users — great news!</p>
        <?php else: foreach ($need_attention as $u): $imp = $u['_imp'];
            $well_pct = min(100, round($imp['late_well']));
            $well_col = $well_pct >= 70 ? '#22c55e' : ($well_pct >= 50 ? '#fb923c' : '#ef4444');
        ?>
          <div class="imp-row">
            <div class="imp-avatar" style="background:linear-gradient(135deg,#991b1b,#ef4444);"><?= strtoupper(substr($u['username'],0,1)) ?></div>
            <div style="flex:1;min-width:0;">
              <div class="imp-name"><?= htmlspecialchars($u['username']) ?></div>
              <div class="imp-email"><?= htmlspecialchars($u['email']) ?></div>
              <div class="mini-well">
                <div class="mini-well-track"><div class="mini-well-fill" style="width:<?= $well_pct ?>%;background:<?= $well_col ?>;"></div></div>
                <span class="mini-well-val"><?= $well_pct ?></span>
              </div>
            </div>
            <div class="imp-delta">
              <span class="imp-delta-num" style="background:linear-gradient(135deg,#ef4444,#f87171);-webkit-background-clip:text;-webkit-text-fill-color:transparent;"><?= $imp['wellness_delta'] ?></span>
              <span class="imp-delta-lbl">wellness pts</span>
              <span style="font-size:10px;color:var(--muted);display:block;margin-top:2px;"><?= $imp['early_well'] ?> → <?= $imp['late_well'] ?></span>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>

    </div>
  </div>
  <!-- ── END IMPROVEMENT SECTION ───────────────────────────────── -->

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

const gridColor='rgba(255,255,255,0.05)',tickColor='#8b85a8',fontFam='DM Sans';
const tooltipBase={
  backgroundColor:'rgba(17,14,30,0.96)',borderWidth:1,padding:12,cornerRadius:10,
  titleColor:'#fff',bodyColor:'#8b85a8',
  titleFont:{family:'Cabinet Grotesk',weight:'900',size:14},
  bodyFont:{family:fontFam,size:13}
};

const pCtx=document.getElementById('predChart').getContext('2d');
const pGrad=pCtx.createLinearGradient(0,0,0,280);
pGrad.addColorStop(0,'rgba(168,85,247,0.95)');pGrad.addColorStop(1,'rgba(109,40,217,0.25)');
new Chart(pCtx,{type:'bar',data:{labels:<?= json_encode($pred_labels) ?>,datasets:[{label:'Predictions',data:<?= json_encode($pred_data) ?>,backgroundColor:pGrad,borderRadius:8,borderSkipped:false,hoverBackgroundColor:'rgba(192,132,252,1)'}]},
  options:{responsive:true,plugins:{legend:{display:false},tooltip:{...tooltipBase,borderColor:'rgba(168,85,247,0.3)'}},
  scales:{x:{ticks:{color:tickColor,font:{family:fontFam,size:12}},grid:{color:gridColor},border:{display:false}},y:{ticks:{color:tickColor,font:{family:fontFam,size:12}},grid:{color:gridColor},border:{display:false},beginAtZero:true}}}});

const uCtx=document.getElementById('userChart').getContext('2d');
const uGrad=uCtx.createLinearGradient(0,0,0,250);
uGrad.addColorStop(0,'rgba(251,146,60,0.35)');uGrad.addColorStop(1,'rgba(234,88,12,0.0)');
new Chart(uCtx,{type:'line',data:{labels:<?= json_encode($user_labels) ?>,datasets:[{label:'New Users',data:<?= json_encode($user_data) ?>,borderColor:'#fb923c',backgroundColor:uGrad,borderWidth:2.5,fill:true,tension:0.45,pointBackgroundColor:'#fb923c',pointBorderColor:'#08060f',pointBorderWidth:2,pointRadius:5,pointHoverRadius:7}]},
  options:{responsive:true,plugins:{legend:{display:false},tooltip:{...tooltipBase,borderColor:'rgba(251,146,60,0.3)'}},
  scales:{x:{ticks:{color:tickColor,font:{family:fontFam,size:12}},grid:{color:gridColor},border:{display:false}},y:{ticks:{color:tickColor,font:{family:fontFam,size:12}},grid:{color:gridColor},border:{display:false},beginAtZero:true}}}});

const bCtx=document.getElementById('barBreakdown').getContext('2d');
const addG=bCtx.createLinearGradient(0,0,600,0);addG.addColorStop(0,'rgba(153,27,27,0.95)');addG.addColorStop(1,'rgba(239,68,68,0.6)');
const safG=bCtx.createLinearGradient(0,0,600,0);safG.addColorStop(0,'rgba(21,128,61,0.95)');safG.addColorStop(1,'rgba(34,197,94,0.6)');
new Chart(bCtx,{type:'bar',data:{labels:['Addicted','Not Addicted'],datasets:[{data:[<?= $addicted ?>,<?= $not_addicted ?>],backgroundColor:[addG,safG],borderRadius:8,borderSkipped:false}]},
  options:{indexAxis:'y',responsive:true,plugins:{legend:{display:false},tooltip:{...tooltipBase,borderColor:'rgba(255,255,255,0.1)'}},
  scales:{x:{ticks:{color:tickColor,font:{family:fontFam,size:12}},grid:{color:gridColor},border:{display:false},beginAtZero:true},y:{ticks:{color:'#fff',font:{family:'Cabinet Grotesk',size:14,weight:'700'}},grid:{display:false},border:{display:false}}}}});

new Chart(document.getElementById('donutChart'),{type:'doughnut',
  data:{labels:['Addicted','Not Addicted'],datasets:[{data:[<?= $addicted ?>,<?= $not_addicted ?>],backgroundColor:['rgba(239,68,68,0.9)','rgba(34,197,94,0.9)'],borderColor:['#1a1630','#1a1630'],borderWidth:3,hoverOffset:10}]},
  options:{responsive:true,cutout:'74%',plugins:{legend:{display:false},tooltip:{...tooltipBase,borderColor:'rgba(255,255,255,0.1)'}}}});
</script>
</body>
</html>