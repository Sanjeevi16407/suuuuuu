<?php
/**
 * Student Portal - Clubs Directory with Join/Leave Actions
 */
require_once __DIR__ . '/includes/header.php';

$success_msg = "";
$error_msg = "";

// Advance journey step if completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_clubs'])) {
    if ($current_step === 'clubs') {
        $stmt = $db->prepare("UPDATE journey_progress SET current_step = 'events' WHERE student_id = ?");
        $stmt->execute([$student_id]);

        // Add badge: "First Guide Checked"
        try {
            $badge_stmt = $db->prepare("INSERT INTO achievements (student_id, badge_name, badge_icon) VALUES (?, 'Social Butterfly', 'fa-solid fa-people-group')");
            $badge_stmt->execute([$student_id]);
            
            $notif_stmt = $db->prepare("INSERT INTO notifications (student_id, message) VALUES (?, '🎉 Achievement unlocked: Social Butterfly badge earned!')");
            $notif_stmt->execute([$student_id]);
        } catch (PDOException $e) {}

        echo "<script>window.location.href = 'dashboard.php';</script>";
        exit;
    }
}

// 1. Handle Join / Leave POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $club_id = (int)$_POST['club_id'];
    $action = $_POST['action'];

    if ($action === 'join') {
        try {
            $stmt = $db->prepare("INSERT INTO club_registrations (student_id, club_id) VALUES (?, ?)");
            $stmt->execute([$student_id, $club_id]);
            
            // Log Analytics event
            $club_name = $db->query("SELECT name FROM clubs WHERE id = $club_id")->fetchColumn();
            $log_stmt = $db->prepare("INSERT INTO analytics_logs (event_type, item_name) VALUES ('club_join', ?)");
            $log_stmt->execute([$club_name]);

            $success_msg = "Successfully joined the club!";
        } catch (PDOException $e) {
            $error_msg = "You are already registered for this club.";
        }
    } elseif ($action === 'leave') {
        try {
            $stmt = $db->prepare("DELETE FROM club_registrations WHERE student_id = ? AND club_id = ?");
            $stmt->execute([$student_id, $club_id]);
            $success_msg = "Successfully left the club.";
        } catch (PDOException $e) {
            $error_msg = "Operation failed. Try again.";
        }
    }
}

// 2. Fetch all clubs
$clubs = $db->query("SELECT * FROM clubs ORDER BY name ASC")->fetchAll();

// 3. Fetch current student's registered club IDs
$reg_stmt = $db->prepare("SELECT club_id FROM club_registrations WHERE student_id = ?");
$reg_stmt->execute([$student_id]);
$registered_club_ids = $reg_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="page-header">
    <div class="page-title">👥 Extracurricular Clubs Directory</div>
    <span class="badge-pill badge-medium" style="text-transform: uppercase;">Journey Phase: Onboarding</span>
</div>

<?php if (!empty($success_msg)): ?>
    <div class="badge-pill badge-low" style="padding: 12px; margin-top: 16px; margin-bottom: 8px; font-size: 0.85rem; display: block; text-align: left;">
        ✅ <?php echo $success_msg; ?>
    </div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="error-banner" style="margin-top: 16px; margin-bottom: 8px;">⚠️ <?php echo $error_msg; ?></div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 3fr 1fr; gap: 32px; align-items: flex-start; margin-top: 16px;">
    
    <!-- Left Column: Clubs Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
        <?php if (empty($clubs)): ?>
            <div class="glass-panel" style="padding: 40px; text-align: center; color: var(--text-tertiary); grid-column: 1 / -1;">
                No extracurricular clubs registered yet. Check back later!
            </div>
        <?php else: ?>
            <?php foreach ($clubs as $club): 
                $is_joined = in_array($club['id'], $registered_club_ids);
            ?>
                <div class="glass-card" style="padding: 24px; display: flex; flex-direction: column; gap: 16px; position: relative;">
                    
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <img src="../<?php echo sanitize_input($club['logo_url']); ?>" alt="Club Logo" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border-glass);">
                        <div>
                            <h4 style="font-weight: 700; color: var(--text-primary); font-size: 1.05rem;"><?php echo sanitize_input($club['name']); ?></h4>
                            <span style="font-size: 0.75rem; color: var(--text-secondary);">Mentor: <?php echo sanitize_input($club['faculty_coordinator']); ?></span>
                        </div>
                    </div>
                    
                    <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; flex-grow: 1;">
                        <?php echo sanitize_input($club['description']); ?>
                    </p>

                    <div style="font-size: 0.75rem; color: var(--glow-primary); font-weight: 600; display: flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-clock"></i> Meetings: Every Saturday 03:15 PM
                    </div>
                    
                    <form method="POST" action="clubs.php" style="margin-top: 8px;">
                        <input type="hidden" name="club_id" value="<?php echo $club['id']; ?>">
                        <?php if ($is_joined): ?>
                            <input type="hidden" name="action" value="leave">
                            <button type="submit" class="btn-glass" style="width: 100%; padding: 10px; border-radius: 8px; border-color: #ef4444; color: #ef4444;">LEAVE CLUB</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="join">
                            <button type="submit" class="btn-glass btn-primary" style="width: 100%; padding: 10px; border-radius: 8px;">JOIN CLUB</button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Right Column: Onboarding Control -->
    <div style="display: flex; flex-direction: column; gap: 28px;">
        
        <div class="glass-panel" style="padding: 28px; text-align: center;">
            <h4 style="font-size: 0.95rem; color: var(--text-primary); font-weight: 700; margin-bottom: 12px;">Step 5: Explore Clubs</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 24px;">
                Joining clubs helps you develop skills and networks outside regular classes. Feel free to join or skip.
            </p>
            
            <?php if ($current_step === 'clubs'): ?>
                <form method="POST" action="clubs.php">
                    <button type="submit" name="complete_clubs" class="btn-glass btn-primary" style="width: 100%; padding: 14px; border-radius: 50px;">
                        COMPLETE CLUBS CHECK <i class="fa-solid fa-circle-check" style="margin-left: 8px;"></i>
                    </button>
                </form>
            <?php elseif (array_search($current_step, $steps_order) > array_search('clubs', $steps_order)): ?>
                <div class="badge-pill badge-low" style="padding: 12px; display: block; font-size: 0.85rem;">
                    ✅ Clubs Directory Checked
                </div>
            <?php else: ?>
                <button class="btn-glass" style="width: 100%; padding: 14px; border-radius: 50px; cursor: not-allowed;" disabled>
                    LOCKED
                </button>
            <?php endif; ?>
        </div>

        <div class="glass-panel" style="padding: 28px;">
            <h4 style="font-size: 0.9rem; color: var(--text-primary); font-weight: 600; margin-bottom: 12px;">Confused about Clubs?</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 16px;">
                Ask Buddy directly: <em>"is there coding club?"</em> or <em>"photography club faculty coordinator name?"</em>.
            </p>
            <button onclick="openBuddyChat()" class="btn-glass btn-secondary" style="width: 100%; padding: 8px; border-radius: 8px; font-size: 0.8rem;">ASK BUDDY AI</button>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
