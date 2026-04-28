<?php
session_start();
if (!isset($_SESSION['user_id'])) { http_response_code(401); exit; }
require_once 'includes/db.php';

header('Content-Type: application/json');
$uid  = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

// ── 1. Calculate Wellness Score (0–100) ─────────────────────
function calcWellnessScore($d) {
    $score = 0;
    $st = floatval($d['daily_screen_time_hours']);
    if ($st <= 4)      $score += 25;
    elseif ($st <= 6)  $score += 18;
    elseif ($st <= 8)  $score += 10;

    $sm = floatval($d['social_media_hours']);
    if ($sm <= 1)      $score += 20;
    elseif ($sm <= 2)  $score += 14;
    elseif ($sm <= 3)  $score += 8;

    $sl = floatval($d['sleep_hours']);
    if ($sl >= 8)      $score += 20;
    elseif ($sl >= 7)  $score += 15;
    elseif ($sl >= 6)  $score += 8;

    $stress = $d['stress_level'];
    if ($stress === 'Low')        $score += 15;
    elseif ($stress === 'Medium') $score += 8;

    if ($d['academic_work_impact'] === 'No') $score += 10;

    $notif = intval($d['notifications_per_day']);
    if ($notif < 50)       $score += 10;
    elseif ($notif < 100)  $score += 6;
    elseif ($notif < 200)  $score += 3;

    return min(100, max(0, $score));
}

$wellness_score = calcWellnessScore($data);

// ── 2. Is today a good day? ──────────────────────────────────
// Good day = Not Addicted AND wellness score >= 50
$is_good_day = (intval($data['prediction']) === 0) && ($wellness_score >= 50);

// ── 3. Save Prediction ───────────────────────────────────────
$stmt = $conn->prepare("
    INSERT INTO predictions
    (user_id, age, daily_screen_time_hours, social_media_hours, gaming_hours,
     work_study_hours, sleep_hours, notifications_per_day, app_opens_per_day,
     weekend_screen_time, gender, stress_level, academic_work_impact,
     prediction_result, prediction_status, confidence, wellness_score)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");
$stmt->bind_param(
    "iidddddiidsssisdi",
    $uid,
    $data['age'],
    $data['daily_screen_time_hours'],
    $data['social_media_hours'],
    $data['gaming_hours'],
    $data['work_study_hours'],
    $data['sleep_hours'],
    $data['notifications_per_day'],
    $data['app_opens_per_day'],
    $data['weekend_screen_time'],
    $data['gender'],
    $data['stress_level'],
    $data['academic_work_impact'],
    $data['prediction'],
    $data['status'],
    $data['confidence'],
    $wellness_score
);
if (!$stmt->execute()) {
    echo json_encode(['error' => $stmt->error]);
    exit;
}

// ── 4. Auto-create streaks table with new columns ────────────
$conn->query("CREATE TABLE IF NOT EXISTS streaks (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL UNIQUE,
    current_streak      INT DEFAULT 0,
    longest_streak      INT DEFAULT 0,
    last_pred_date      DATE DEFAULT NULL,
    total_badges        INT DEFAULT 0,
    streak_status       VARCHAR(10) DEFAULT 'active',
    consecutive_bad     INT DEFAULT 0,
    shield_available    INT DEFAULT 0,
    wellness_bonus      INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

// Add columns silently if upgrading from old schema
foreach (['streak_status VARCHAR(10) DEFAULT \'active\'','consecutive_bad INT DEFAULT 0','shield_available INT DEFAULT 0','wellness_bonus INT DEFAULT 0'] as $col) {
    @$conn->query("ALTER TABLE streaks ADD COLUMN IF NOT EXISTS $col");
}

// ── 5. Rank helper ───────────────────────────────────────────
function getRank($streak) {
    if ($streak >= 30) return ['title' => 'Digital Wellness Master', 'icon' => '👑', 'color' => '#f59e0b'];
    if ($streak >= 14) return ['title' => 'Focused',                 'icon' => '🎯', 'color' => '#8b5cf6'];
    if ($streak >= 7)  return ['title' => 'Disciplined',             'icon' => '💎', 'color' => '#3b82f6'];
    if ($streak >= 3)  return ['title' => 'Aware',                   'icon' => '🌱', 'color' => '#22c55e'];
    return                    ['title' => 'Beginner',                'icon' => '🔰', 'color' => '#6b7280'];
}

// ── 6. Streak logic ──────────────────────────────────────────
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

$srow = $conn->query("SELECT * FROM streaks WHERE user_id = $uid")->fetch_assoc();

$streak_event   = '';
$badge_earned   = null;

if (!$srow) {
    // First prediction ever
    $cur            = $is_good_day ? 1 : 0;
    $longest        = $cur;
    $status         = 'active';
    $consec_bad     = $is_good_day ? 0 : 1;
    $shield         = 0;
    $wellness_bonus = 0;
    $total_badges   = 0;

    $conn->query("INSERT INTO streaks
        (user_id,current_streak,longest_streak,last_pred_date,total_badges,streak_status,consecutive_bad,shield_available,wellness_bonus)
        VALUES ($uid,$cur,$longest,'$today',0,'$status',$consec_bad,$shield,$wellness_bonus)");

    $streak_event = $is_good_day ? 'streak_started' : 'bad_day';

} else {
    $cur            = intval($srow['current_streak']);
    $longest        = intval($srow['longest_streak']);
    $total_badges   = intval($srow['total_badges']);
    $last_date      = $srow['last_pred_date'];
    $status         = $srow['streak_status'] ?? 'active';
    $consec_bad     = intval($srow['consecutive_bad'] ?? 0);
    $shield         = intval($srow['shield_available'] ?? 0);
    $wellness_bonus = intval($srow['wellness_bonus'] ?? 0);

    if ($last_date === $today) {
        // Already predicted today — freeze everything
        $streak_event = 'already_predicted_today';

    } elseif ($status === 'broken') {
        // ── BROKEN: Need 3 consecutive good days to recover ──
        if ($is_good_day) {
            if ($last_date === $yesterday) {
                $consec_bad++; // reused as recovery_days counter when broken
            } else {
                $consec_bad = 1; // gap during recovery — restart recovery
            }

            if ($consec_bad >= 3) {
                $cur          = 1;
                $status       = 'active';
                $consec_bad   = 0;
                $streak_event = 'streak_recovered';
            } else {
                $streak_event = 'recovering_' . $consec_bad . '_of_3';
            }
        } else {
            // Bad day during recovery — reset recovery counter
            $consec_bad   = 0;
            $streak_event = 'recovery_reset';
        }

    } elseif ($is_good_day) {
        // ── GOOD DAY ─────────────────────────────────────────
        $consec_bad = 0;

        if ($status === 'paused') {
            // Coming back after 1–2 bad days — resume without adding
            $status       = 'active';
            $streak_event = 'streak_resumed';
        } else {
            // Active streak
            if ($last_date === $yesterday) {
                $cur++;
                $streak_event = 'streak_extended';
            } else {
                // Missed a day while active
                if ($shield > 0) {
                    $shield--;
                    $cur++;
                    $streak_event = 'shield_used';
                } else {
                    $cur          = 1;
                    $streak_event = 'gap_reset';
                }
            }
        }

        // Wellness bonus based on streak length
        $wellness_bonus = 0;
        if ($cur >= 30)      $wellness_bonus = 15;
        elseif ($cur >= 14)  $wellness_bonus = 10;
        elseif ($cur >= 7)   $wellness_bonus = 7;
        elseif ($cur >= 3)   $wellness_bonus = 5;

        // Badge milestones
        $milestones = [3 => '🥉', 7 => '🥈', 14 => '🥇', 30 => '🏆'];
        if (isset($milestones[$cur])) {
            $total_badges++;
            $badge_earned = $milestones[$cur];
            // Award a shield at day 7
            if ($cur === 7) $shield = min($shield + 1, 3);
        }

        $longest = max($longest, $cur);

    } else {
        // ── BAD DAY ───────────────────────────────────────────
        $consec_bad++;
        $wellness_bonus = 0;

        if ($status === 'active' || $status === 'paused') {
            if ($consec_bad === 1) {
                // 1st bad day — streak PAUSES (frozen, not lost)
                $status       = 'paused';
                $streak_event = 'streak_paused';
            } elseif ($consec_bad === 2) {
                // 2nd consecutive bad day — still paused, final warning
                $status       = 'paused';
                $streak_event = 'streak_warning';
            } elseif ($consec_bad >= 3) {
                // 3rd consecutive bad day — streak BREAKS
                $status       = 'broken';
                $cur          = 0;
                $consec_bad   = 0; // reset — now counts recovery days
                $streak_event = 'streak_broken';
            }
        }
    }

    $conn->query("UPDATE streaks SET
        current_streak   = $cur,
        longest_streak   = $longest,
        last_pred_date   = '$today',
        total_badges     = $total_badges,
        streak_status    = '$status',
        consecutive_bad  = $consec_bad,
        shield_available = $shield,
        wellness_bonus   = $wellness_bonus
        WHERE user_id    = $uid");
}

$rank = getRank($cur);

// ── 7. Unlockable insights based on streak ───────────────────
$unlocked_insight = null;
if ($cur === 3)  $unlocked_insight = ['type' => 'trend_chart',    'label' => 'Weekly Trend Chart unlocked!'];
if ($cur === 7)  $unlocked_insight = ['type' => 'personal_tip',   'label' => 'Personalized Tips unlocked! + Shield awarded!'];
if ($cur === 14) $unlocked_insight = ['type' => 'progress_report','label' => 'Progress Comparison Report unlocked!'];
if ($cur === 30) $unlocked_insight = ['type' => 'full_report',    'label' => 'Full Addiction Risk Report unlocked!'];

echo json_encode([
    'success'           => true,
    'wellness_score'    => $wellness_score,
    'wellness_bonus'    => $wellness_bonus ?? 0,
    'current_streak'    => $cur ?? 0,
    'longest_streak'    => $longest ?? 0,
    'streak_status'     => $status ?? 'active',
    'consecutive_bad'   => $consec_bad ?? 0,
    'shield_available'  => $shield ?? 0,
    'badge_earned'      => $badge_earned,
    'total_badges'      => $total_badges ?? 0,
    'streak_event'      => $streak_event,
    'rank'              => $rank,
    'is_good_day'       => $is_good_day,
    'unlocked_insight'  => $unlocked_insight,
]);
?>