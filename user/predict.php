<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth_check.php';
auth_require('user');
$uid = $_SESSION['user_id'];

// Load current streak
$streak = $conn->query("SELECT * FROM streaks WHERE user_id = $uid")->fetch_assoc();
$current_streak = $streak ? intval($streak['current_streak']) : 0;
$longest_streak = $streak ? intval($streak['longest_streak']) : 0;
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
        <div style="display:flex;align-items:center;gap:10px;">
            <!-- Streak Badge -->
            <div style="display:flex;align-items:center;gap:8px;background:rgba(251,146,60,0.1);border:1px solid rgba(251,146,60,0.25);border-radius:50px;padding:7px 16px;">
                <span style="font-size:16px;">🔥</span>
                <span style="font-size:13px;color:#fb923c;font-weight:700;"><?= $current_streak ?> day streak</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;background:rgba(124,58,237,0.1);border:1px solid rgba(124,58,237,0.25);border-radius:50px;padding:7px 16px;">
                <span style="width:7px;height:7px;background:#a855f7;border-radius:50%;box-shadow:0 0 8px #a855f7;display:inline-block;animation:pulse 2s infinite;"></span>
                <span style="font-size:13px;color:#c4b5fd;font-weight:500;">ML Model Ready</span>
            </div>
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

                <!-- Wellness Score Gauge -->
                <div class="wellness-gauge-wrap">
                    <div class="wellness-label">Digital Wellness Score</div>
                    <div class="gauge-container">
                        <svg viewBox="0 0 120 70" class="gauge-svg">
                            <!-- Background arc -->
                            <path d="M10,65 A55,55 0 0,1 110,65" fill="none" stroke="rgba(255,255,255,0.07)" stroke-width="10" stroke-linecap="round"/>
                            <!-- Colored arc -->
                            <path id="gaugeArc" d="M10,65 A55,55 0 0,1 110,65" fill="none" stroke="#22c55e" stroke-width="10" stroke-linecap="round"
                                  stroke-dasharray="0 173" style="transition:stroke-dasharray 1.4s cubic-bezier(0.4,0,0.2,1),stroke 0.6s;"/>
                        </svg>
                        <div class="gauge-center">
                            <span class="gauge-num" id="gaugeNum">0</span>
                            <span class="gauge-sub">/ 100</span>
                        </div>
                    </div>
                    <div class="gauge-legend">
                        <span style="color:#ef4444">0 Poor</span>
                        <span style="color:#eab308">50 Fair</span>
                        <span style="color:#22c55e">100 Great</span>
                    </div>
                </div>

                <!-- Streak display -->
                <div class="streak-box" id="streakBox">
                    <span class="streak-fire">🔥</span>
                    <div>
                        <div class="streak-num" id="streakNum">0</div>
                        <div class="streak-lbl">day streak</div>
                    </div>
                    <div class="streak-badge" id="streakBadge" style="display:none"></div>
                </div>

                <div class="confidence-bar-wrap" style="margin-top:16px;">
                    <span>Model Confidence</span>
                    <div class="confidence-bar"><div class="confidence-fill" id="confFill"></div></div>
                    <span id="confValue"></span>
                </div>
                <p class="result-note" id="resultNote"></p>
                <button class="btn-again" onclick="resetForm()">↩ Run Another</button>
                <a href="history.php" class="btn-again" style="margin-top:8px">📋 View History</a>
            </div>
        </div>

        <!-- Placeholder before result -->
        <div id="resultPlaceholder" class="result-panel">
            <div class="result-inner" style="text-align:center;padding:48px 32px;">
                <div style="font-size:52px;margin-bottom:20px;opacity:0.3;">🤖</div>
                <p style="font-family:'Cabinet Grotesk',sans-serif;font-size:17px;font-weight:800;color:#fff;margin-bottom:8px;letter-spacing:-0.3px;">Your result will appear here</p>
                <p style="font-size:13px;color:var(--muted);line-height:1.7;">Fill in all fields and click<br>Run Prediction to analyze</p>
                <?php if($current_streak > 0): ?>
                <div style="margin-top:24px;padding:14px;background:rgba(251,146,60,0.08);border:1px solid rgba(251,146,60,0.2);border-radius:12px;">
                    <div style="font-size:24px;">🔥</div>
                    <div style="font-family:'Cabinet Grotesk',sans-serif;font-size:20px;font-weight:900;color:#fb923c;"><?= $current_streak ?> day streak!</div>
                    <div style="font-size:12px;color:var(--muted);margin-top:2px;">Keep it going — predict today!</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<style>
@keyframes pulse{0%,100%{opacity:1}50%{opacity:0.4}}
@keyframes popIn{0%{transform:scale(0.5);opacity:0}70%{transform:scale(1.1)}100%{transform:scale(1);opacity:1}}
@keyframes countUp{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}

/* Wellness Gauge */
.wellness-gauge-wrap{margin:8px 0 16px;text-align:center;}
.wellness-label{font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);margin-bottom:10px;}
.gauge-container{position:relative;width:160px;height:90px;margin:0 auto;}
.gauge-svg{width:100%;height:100%;}
.gauge-center{position:absolute;bottom:0;left:50%;transform:translateX(-50%);text-align:center;line-height:1;}
.gauge-num{font-family:'Cabinet Grotesk',sans-serif;font-size:32px;font-weight:900;color:#fff;display:block;animation:countUp 0.6s ease both;}
.gauge-sub{font-size:12px;color:var(--muted);}
.gauge-legend{display:flex;justify-content:space-between;font-size:10px;font-weight:600;margin-top:8px;padding:0 4px;}

/* Streak Box */
.streak-box{
    display:flex;align-items:center;justify-content:center;gap:12px;
    margin:0 0 8px;padding:14px 20px;
    background:rgba(251,146,60,0.08);
    border:1px solid rgba(251,146,60,0.2);
    border-radius:14px;
    transition:all 0.4s;
}
.streak-fire{font-size:28px;animation:pulse 1.5s ease-in-out infinite;}
.streak-num{font-family:'Cabinet Grotesk',sans-serif;font-size:28px;font-weight:900;color:#fb923c;line-height:1;}
.streak-lbl{font-size:11px;color:var(--muted);font-weight:500;}
.streak-badge{
    background:linear-gradient(135deg,#7c3aed,#ec4899);
    color:#fff;font-size:11px;font-weight:700;
    padding:4px 10px;border-radius:50px;
    animation:popIn 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
}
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

        const saveRes  = await fetch('../save_prediction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...data, ...result })
        });
        const saveData = await saveRes.json();

        showResult(result, saveData);
    } catch (err) {
        alert('Error: ' + err.message + '\n\nMake sure the Flask server (predict.py) is running on port 5000.');
    } finally {
        document.getElementById('btnText').style.display = 'inline';
        document.getElementById('btnLoad').style.display  = 'none';
        btn.disabled = false;
    }
});

function animateGauge(score) {
    const arc     = document.getElementById('gaugeArc');
    const numEl   = document.getElementById('gaugeNum');
    const totalLen = 173; // half-circle arc length for r=55
    const filled  = (score / 100) * totalLen;

    // Color: red → yellow → green
    let color;
    if (score >= 70)      color = '#22c55e';
    else if (score >= 40) color = '#eab308';
    else                  color = '#ef4444';

    arc.setAttribute('stroke', color);
    setTimeout(() => {
        arc.setAttribute('stroke-dasharray', `${filled} ${totalLen}`);
    }, 100);

    // Count up number
    let cur = 0;
    const step = Math.ceil(score / 40);
    const timer = setInterval(() => {
        cur = Math.min(cur + step, score);
        numEl.textContent = cur;
        if (cur >= score) clearInterval(timer);
    }, 30);
}

function showResult(result, saveData) {
    document.getElementById('resultPlaceholder').style.display = 'none';
    const panel  = document.getElementById('resultPanel');
    const inner  = document.getElementById('resultInner');
    const pct    = Math.round(parseFloat(result.confidence) * 100);

    panel.style.display = 'block';
    inner.className = 'result-inner ' + (result.prediction === 1 ? 'addicted' : 'safe');
    document.getElementById('resultIcon').textContent   = result.prediction === 1 ? '🔴' : '🟢';
    document.getElementById('resultStatus').textContent = result.status;
    document.getElementById('confValue').textContent    = pct + '%';

    const fill = document.getElementById('confFill');
    fill.style.width      = pct + '%';
    fill.style.background = result.prediction === 1
        ? 'linear-gradient(90deg,#ea580c,#ef4444)'
        : 'linear-gradient(90deg,#16a34a,#4ade80)';

    document.getElementById('resultNote').textContent = result.prediction === 1
        ? 'You show signs of smartphone addiction. Consider setting screen time limits and taking regular breaks.'
        : 'Your usage patterns appear healthy. Keep maintaining a balanced digital lifestyle!';

    // Wellness gauge
    const ws = saveData.wellness_score || 0;
    animateGauge(ws);

    // Streak
    const streak = saveData.current_streak || 0;
    document.getElementById('streakNum').textContent = streak;

    // Badge milestones
    const milestones = {3:'🥉 3-Day Streak',7:'🥈 Week Warrior',14:'🥇 Fortnight Hero',30:'💎 30-Day Legend'};
    const badgeEl = document.getElementById('streakBadge');
    if (milestones[streak]) {
        badgeEl.textContent = milestones[streak];
        badgeEl.style.display = 'block';
    }
}

function resetForm() {
    document.getElementById('prediction-form').reset();
    document.getElementById('resultPanel').style.display = 'none';
    document.getElementById('resultPlaceholder').style.display = 'block';
}
</script>
</body>
</html>