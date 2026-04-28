<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('user');
$uid = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prediction — SmartPredict</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cabinet+Grotesk:wght@400;500;700;800;900&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/app.css">
</head>
<body>

<div class="cursor" id="cursor"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- USER SIDEBAR -->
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
        <a href="predict.php" class="nav-item active">
            <span class="nav-icon">⚡</span><span>Prediction</span>
        </a>
        <a href="history.php" class="nav-item">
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
            <h1>Run a Prediction</h1>
            <p>Enter your smartphone usage details to analyze addiction risk</p>
        </div>
        <div style="display:flex;align-items:center;gap:8px;background:rgba(124,58,237,0.1);border:1px solid rgba(124,58,237,0.25);border-radius:50px;padding:7px 16px;">
            <span style="width:7px;height:7px;background:#a855f7;border-radius:50%;box-shadow:0 0 8px #a855f7;display:inline-block;animation:pulse 2s infinite;"></span>
            <span style="font-size:13px;color:#c4b5fd;font-weight:500;">ML Model Ready</span>
        </div>
    </header>

    <div class="predict-layout fade-in">
        <!-- Form -->
        <div class="predict-form-card">
            <form id="prediction-form">

                <div class="form-section">
                    <h3 class="section-title">📊 Usage Statistics</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Age</label>
                            <input type="number" name="age" placeholder="e.g., 22" min="1" max="100" required>
                        </div>
                        <div class="form-group">
                            <label>Daily Screen Time (hrs)</label>
                            <input type="number" step="0.1" name="daily_screen_time_hours" placeholder="e.g., 5.5" required>
                        </div>
                        <div class="form-group">
                            <label>Social Media (hrs)</label>
                            <input type="number" step="0.1" name="social_media_hours" placeholder="e.g., 2.5" required>
                        </div>
                        <div class="form-group">
                            <label>Gaming (hrs)</label>
                            <input type="number" step="0.1" name="gaming_hours" placeholder="e.g., 1.0" required>
                        </div>
                        <div class="form-group">
                            <label>Work/Study on Phone (hrs)</label>
                            <input type="number" step="0.1" name="work_study_hours" placeholder="e.g., 3.0" required>
                        </div>
                        <div class="form-group">
                            <label>Sleep (hrs)</label>
                            <input type="number" step="0.1" name="sleep_hours" placeholder="e.g., 7.5" required>
                        </div>
                        <div class="form-group">
                            <label>Notifications per Day</label>
                            <input type="number" name="notifications_per_day" placeholder="e.g., 150" required>
                        </div>
                        <div class="form-group">
                            <label>App Opens per Day</label>
                            <input type="number" name="app_opens_per_day" placeholder="e.g., 100" required>
                        </div>
                        <div class="form-group">
                            <label>Weekend Screen Time (total hrs)</label>
                            <input type="number" step="0.1" name="weekend_screen_time" placeholder="e.g., 12.5" required>
                        </div>
                    </div>
                </div>

                <div class="form-section" style="padding-top:24px;border-top:1px solid var(--border);">
                    <h3 class="section-title">👤 Personal Profile</h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Stress Level</label>
                            <select name="stress_level" required>
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Impact on Academic/Work?</label>
                            <select name="academic_work_impact" required>
                                <option value="Yes">Yes</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-predict" id="submitBtn">
                    <span id="btnText">⚡ Run Prediction</span>
                    <span id="btnLoad" style="display:none">Analyzing your data...</span>
                </button>
            </form>
        </div>

        <!-- Result Panel -->
        <div class="result-panel" id="resultPanel" style="display:none">
            <div class="result-inner" id="resultInner">
                <div class="result-icon" id="resultIcon"></div>
                <h2 id="resultStatus"></h2>
                <div class="confidence-bar-wrap">
                    <span>Confidence Score</span>
                    <div class="confidence-bar"><div class="confidence-fill" id="confFill"></div></div>
                    <span id="confValue"></span>
                </div>
                <p class="result-note" id="resultNote"></p>
                <div id="streakPanel" style="display:none"></div>
                <button class="btn-again" onclick="resetForm()" style="margin-top:16px">↩ Run Another</button>
                <a href="history.php" class="btn-again" style="margin-top:8px">📋 View History</a>
            </div>
        </div>

        <!-- Placeholder before result -->
        <div id="resultPlaceholder" class="result-panel">
            <div class="result-inner" style="text-align:center;padding:48px 32px;">
                <div style="font-size:52px;margin-bottom:20px;opacity:0.3;">🤖</div>
                <p style="font-family:'Cabinet Grotesk',sans-serif;font-size:17px;font-weight:800;color:#fff;margin-bottom:8px;letter-spacing:-0.3px;">Your result will appear here</p>
                <p style="font-size:13px;color:var(--muted);line-height:1.7;">Fill in all fields and click<br>Run Prediction to analyze</p>
            </div>
        </div>
    </div>
</main>

<style>
@keyframes pulse{0%,100%{opacity:1}50%{opacity:0.4}}
</style>

<script>
// Custom cursor
const cursor=document.getElementById('cursor');
const ring=document.getElementById('cursorRing');
let mx=0,my=0,rx=0,ry=0;
document.addEventListener('mousemove',e=>{mx=e.clientX;my=e.clientY;cursor.style.left=mx+'px';cursor.style.top=my+'px';});
function animRing(){rx+=(mx-rx)*0.12;ry+=(my-ry)*0.12;ring.style.left=rx+'px';ring.style.top=ry+'px';requestAnimationFrame(animRing);}
animRing();
document.querySelectorAll('button,a,input,select').forEach(el=>{
    el.addEventListener('mouseenter',()=>{cursor.style.width='20px';cursor.style.height='20px';ring.style.width='52px';ring.style.height='52px';});
    el.addEventListener('mouseleave',()=>{cursor.style.width='12px';cursor.style.height='12px';ring.style.width='36px';ring.style.height='36px';});
});

document.getElementById('prediction-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    document.getElementById('btnText').style.display = 'none';
    document.getElementById('btnLoad').style.display  = 'inline';
    btn.disabled = true;

    const formData = new FormData(e.target);
    const numericFields = ['age','daily_screen_time_hours','social_media_hours','gaming_hours',
        'work_study_hours','sleep_hours','notifications_per_day','app_opens_per_day','weekend_screen_time'];
    const data = {};
    formData.forEach((val, key) => { data[key] = numericFields.includes(key) ? parseFloat(val) : val; });

    try {
        const res    = await fetch('http://127.0.0.1:5000/predict', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if (result.error) throw new Error(result.error);

        const saveRes = await fetch('../save_prediction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...data, ...result })
        });
        const saved = await saveRes.json();

        showResult(result, saved);
    } catch (err) {
        alert('Error: ' + err.message + '\n\nMake sure the Flask server (predict.py) is running on port 5000.');
    } finally {
        document.getElementById('btnText').style.display = 'inline';
        document.getElementById('btnLoad').style.display  = 'none';
        btn.disabled = false;
    }
});

function getStreakMessage(saved) {
    const ev = saved.streak_event || '';
    const msgs = {
        'streak_started':    '🔥 Streak started! Keep going!',
        'streak_extended':   `🔥 ${saved.current_streak}-day streak! Keep it up!`,
        'streak_resumed':    `✅ Back on track! Streak resumed at ${saved.current_streak} days.`,
        'streak_paused':     '⏸️ Streak paused — one bad day. Bounce back tomorrow!',
        'streak_warning':    '⚠️ 2nd bad day! One more and your streak breaks.',
        'streak_broken':     '💔 Streak broken after 3 bad days. Get 3 good days to recover.',
        'streak_recovered':  '🎉 Streak recovered! You\'re back in the game!',
        'shield_used':       `🛡️ Shield used! Streak continues at ${saved.current_streak} days.`,
        'gap_reset':         '🔄 Missed a day — streak reset to 1.',
        'bad_day':           '📉 Bad day recorded. Stay consistent!',
        'already_predicted_today': '✅ Already predicted today. Streak unchanged.',
    };
    if (ev.startsWith('recovering_')) {
        const n = ev.split('_')[1];
        return `🔄 Recovery day ${n}/3. Keep going!`;
    }
    if (ev === 'recovery_reset') return '❌ Recovery reset — bad day during recovery. Start again tomorrow.';
    return msgs[ev] || '';
}

function getStatusLabel(status) {
    const labels = {
        'active': ['🟢 Active', '#22c55e'],
        'paused': ['⏸️ Paused', '#f59e0b'],
        'broken': ['💔 Broken', '#ef4444'],
    };
    return labels[status] || ['⬜ Unknown', '#6b7280'];
}

function showResult(result, saved) {
    document.getElementById('resultPlaceholder').style.display = 'none';
    const panel = document.getElementById('resultPanel');
    const inner = document.getElementById('resultInner');
    const pct   = Math.round(parseFloat(result.confidence) * 100);
    const isAddicted = result.prediction === 1 || result.prediction === '1';

    panel.style.display = 'block';
    inner.className = 'result-inner ' + (isAddicted ? 'addicted' : 'safe');

    document.getElementById('resultIcon').textContent   = isAddicted ? '🔴' : '🟢';
    document.getElementById('resultStatus').textContent = result.status;

    const fill = document.getElementById('confFill');
    fill.style.width      = pct + '%';
    fill.style.background = isAddicted
        ? 'linear-gradient(90deg,#ea580c,#ef4444)'
        : 'linear-gradient(90deg,#16a34a,#4ade80)';
    document.getElementById('confValue').textContent = pct + '%';

    document.getElementById('resultNote').textContent = isAddicted
        ? 'You show signs of smartphone addiction. Consider setting screen time limits and taking regular breaks.'
        : 'Your usage patterns appear healthy. Keep maintaining a balanced digital lifestyle!';

    // ── Streak & Reward Panel ──────────────────────────────
    const rank    = saved.rank   || {title:'Beginner', icon:'🔰', color:'#6b7280'};
    const [statusLabel, statusColor] = getStatusLabel(saved.streak_status);
    const streakMsg = getStreakMessage(saved);
    const wellnessTotal = (saved.wellness_score || 0) + (saved.wellness_bonus || 0);

    let badgeHtml = '';
    if (saved.badge_earned) {
        badgeHtml = `<div style="margin:10px 0;padding:10px 16px;background:rgba(245,158,11,0.15);border:1px solid rgba(245,158,11,0.4);border-radius:12px;text-align:center;">
            <span style="font-size:22px">${saved.badge_earned}</span>
            <span style="font-size:13px;color:#fbbf24;font-weight:700;margin-left:8px;">Badge Earned!</span>
        </div>`;
    }

    let insightHtml = '';
    if (saved.unlocked_insight) {
        insightHtml = `<div style="margin:10px 0;padding:10px 16px;background:rgba(139,92,246,0.15);border:1px solid rgba(139,92,246,0.4);border-radius:12px;text-align:center;">
            <span style="font-size:13px;color:#a78bfa;font-weight:700;">🔓 ${saved.unlocked_insight.label}</span>
        </div>`;
    }

    let shieldHtml = saved.shield_available > 0
        ? `<span title="Shields protect your streak if you miss a day">🛡️ ${saved.shield_available} Shield${saved.shield_available > 1 ? 's' : ''}</span>`
        : '';

    let recoveryHtml = '';
    if (saved.streak_status === 'broken') {
        const days = saved.consecutive_bad || 0;
        recoveryHtml = `<div style="margin-top:10px;padding:8px 14px;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:10px;font-size:12px;color:#fca5a5;text-align:center;">
            Recovery: ${days}/3 good days needed to restore streak
        </div>`;
    }

    let bonusHtml = saved.wellness_bonus > 0
        ? `<span style="color:#4ade80;font-size:12px;">+${saved.wellness_bonus} streak bonus</span>`
        : '';

    const streakPanel = document.getElementById('streakPanel');
    streakPanel.innerHTML = `
        <div style="border-top:1px solid rgba(255,255,255,0.08);margin-top:16px;padding-top:16px;">

            <!-- Rank -->
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                <span style="font-size:24px">${rank.icon}</span>
                <div>
                    <div style="font-family:'Cabinet Grotesk',sans-serif;font-weight:900;font-size:15px;color:${rank.color}">${rank.title}</div>
                    <div style="font-size:11px;color:var(--muted)">Your current rank</div>
                </div>
            </div>

            <!-- Stats row -->
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:10px;">
                <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;text-align:center;">
                    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:20px;font-weight:900;color:#fff">${saved.current_streak || 0}</div>
                    <div style="font-size:10px;color:var(--muted)">Current Streak</div>
                </div>
                <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;text-align:center;">
                    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:20px;font-weight:900;color:#fff">${saved.longest_streak || 0}</div>
                    <div style="font-size:10px;color:var(--muted)">Best Streak</div>
                </div>
                <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:10px;text-align:center;">
                    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:20px;font-weight:900;color:#fff">${wellnessTotal}</div>
                    <div style="font-size:10px;color:var(--muted)">Wellness ${bonusHtml ? '(+bonus)' : 'Score'}</div>
                    ${bonusHtml}
                </div>
            </div>

            <!-- Status + shield -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                <span style="font-size:12px;font-weight:700;color:${statusColor}">${statusLabel}</span>
                <span style="font-size:12px;color:var(--muted)">${shieldHtml}</span>
            </div>

            <!-- Streak message -->
            ${streakMsg ? `<div style="font-size:13px;color:#e2e8f0;margin-bottom:6px;">${streakMsg}</div>` : ''}

            ${badgeHtml}
            ${insightHtml}
            ${recoveryHtml}

            <!-- Badges count -->
            <div style="font-size:11px;color:var(--muted);margin-top:8px;">🏅 Total badges earned: ${saved.total_badges || 0}</div>
        </div>
    `;
    streakPanel.style.display = 'block';
}

function resetForm() {
    document.getElementById('prediction-form').reset();
    document.getElementById('resultPanel').style.display = 'none';
    document.getElementById('streakPanel').style.display = 'none';
    document.getElementById('resultPlaceholder').style.display = 'block';
}
</script>
</body>
</html>