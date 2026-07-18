<?php
/**
 * Student Portal - Campus Events with Registrations & Categorized Tabs
 */
require_once __DIR__ . '/includes/header.php';

$success_msg = "";
$error_msg = "";

// Advance journey step if completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_events'])) {
    if ($current_step === 'events') {
        $stmt = $db->prepare("UPDATE journey_progress SET current_step = 'dashboard' WHERE student_id = ?");
        $stmt->execute([$student_id]);

        // Add badge: "First Guide Checked"
        try {
            $badge_stmt = $db->prepare("INSERT INTO achievements (student_id, badge_name, badge_icon) VALUES (?, 'Initiated Senior', 'fa-solid fa-star')");
            $badge_stmt->execute([$student_id]);
            
            $notif_stmt = $db->prepare("INSERT INTO notifications (student_id, message) VALUES (?, '🎉 Onboarding complete! Achievement unlocked: Initiated Senior badge earned!')");
            $notif_stmt->execute([$student_id]);
        } catch (PDOException $e) {}

        echo "<script>window.location.href = 'dashboard.php';</script>";
        exit;
    }
}

// 1. Handle Event Registration POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $event_id = (int)$_POST['event_id'];
    $action = $_POST['action'];

    if ($action === 'register') {
        try {
            $stmt = $db->prepare("INSERT INTO event_registrations (student_id, event_id) VALUES (?, ?)");
            $stmt->execute([$student_id, $event_id]);
            
            // Log Analytics event
            $event_name = $db->query("SELECT title FROM events WHERE id = $event_id")->fetchColumn();
            $log_stmt = $db->prepare("INSERT INTO analytics_logs (event_type, item_name) VALUES ('event_register', ?)");
            $log_stmt->execute([$event_name]);

            $success_msg = "Successfully registered for the event!";
        } catch (PDOException $e) {
            $error_msg = "You are already registered for this event.";
        }
    } elseif ($action === 'cancel') {
        try {
            $stmt = $db->prepare("DELETE FROM event_registrations WHERE student_id = ? AND event_id = ?");
            $stmt->execute([$student_id, $event_id]);
            $success_msg = "Registration cancelled successfully.";
        } catch (PDOException $e) {
            $error_msg = "Operation failed. Try again.";
        }
    }
}

// 2. Fetch events split by tabs: Upcoming, Ongoing, Completed
$today = date('Y-m-d');

$upcoming = $db->prepare("SELECT * FROM events WHERE event_date > ? ORDER BY event_date ASC");
$upcoming->execute([$today]);
$upcoming_events = $upcoming->fetchAll();

$ongoing = $db->prepare("SELECT * FROM events WHERE event_date = ? ORDER BY event_time ASC");
$ongoing->execute([$today]);
$ongoing_events = $ongoing->fetchAll();

$completed = $db->prepare("SELECT * FROM events WHERE event_date < ? ORDER BY event_date DESC");
$completed->execute([$today]);
$completed_events = $completed->fetchAll();

// 3. Fetch student's registered event IDs
$reg_stmt = $db->prepare("SELECT event_id FROM event_registrations WHERE student_id = ?");
$reg_stmt->execute([$student_id]);
$registered_event_ids = $reg_stmt->fetchAll(PDO::FETCH_COLUMN);

// Active Tab parameter
$active_tab = sanitize_input($_GET['tab'] ?? 'upcoming');
?>

<div class="page-header">
    <div class="page-title">🎉 College Events Calendar</div>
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

<!-- Tabs Selector Bar -->
<div class="glass-panel" style="padding: 12px; margin-top: 16px; display: flex; gap: 8px;">
    <a href="events.php?tab=upcoming" class="btn-glass <?php echo $active_tab === 'upcoming' ? 'btn-primary' : ''; ?>" style="padding: 10px 24px; border-radius: 8px; font-size: 0.9rem; text-decoration: none;">Upcoming Events</a>
    <a href="events.php?tab=ongoing" class="btn-glass <?php echo $active_tab === 'ongoing' ? 'btn-primary' : ''; ?>" style="padding: 10px 24px; border-radius: 8px; font-size: 0.9rem; text-decoration: none;">Ongoing Today</a>
    <a href="events.php?tab=completed" class="btn-glass <?php echo $active_tab === 'completed' ? 'btn-primary' : ''; ?>" style="padding: 10px 24px; border-radius: 8px; font-size: 0.9rem; text-decoration: none;">Completed Past</a>
</div>

<div style="display: grid; grid-template-columns: 3fr 1fr; gap: 32px; align-items: flex-start; margin-top: 24px;">
    
    <!-- Left Column: Events Grid list -->
    <div>
        <?php 
            $selected_events = [];
            if ($active_tab === 'upcoming') $selected_events = $upcoming_events;
            elseif ($active_tab === 'ongoing') $selected_events = $ongoing_events;
            elseif ($active_tab === 'completed') $selected_events = $completed_events;
        ?>

        <?php if (empty($selected_events)): ?>
            <div class="glass-panel" style="padding: 40px; text-align: center; color: var(--text-tertiary);">
                No events found under this category.
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 24px;">
                <?php foreach ($selected_events as $ev): 
                    $is_registered = in_array($ev['id'], $registered_event_ids);
                ?>
                    <div class="glass-card" style="display: flex; flex-direction: row; gap: 24px; padding: 24px; align-items: center; flex-wrap: wrap;">
                        <img src="../<?php echo sanitize_input($ev['image_url']); ?>" alt="Event Poster" style="width: 180px; height: 120px; border-radius: 12px; object-fit: cover; border: 1px solid var(--border-glass); flex-shrink: 0;">
                        
                        <div style="flex: 1; min-width: 250px; display: flex; flex-direction: column; gap: 6px;">
                            <h4 style="font-weight: 700; color: var(--text-primary); font-size: 1.25rem;"><?php echo sanitize_input($ev['title']); ?></h4>
                            <div style="font-size: 0.8rem; color: var(--glow-primary); font-weight: 600; display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-map-pin"></i> Venue: <?php echo sanitize_input($ev['venue']); ?>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-calendar-day"></i> Date: <?php echo date('M d, Y', strtotime($ev['event_date'])) . ' at ' . date('h:i A', strtotime($ev['event_time'])); ?>
                            </div>
                            
                            <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; margin-top: 8px;">
                                <?php echo sanitize_input($ev['description']); ?>
                            </p>
                        </div>
                        
                        <div style="display: flex; flex-direction: column; gap: 10px; width: 120px;">
                            <?php if ($active_tab !== 'completed'): ?>
                                <form method="POST" action="events.php?tab=<?php echo $active_tab; ?>">
                                    <input type="hidden" name="event_id" value="<?php echo $ev['id']; ?>">
                                    <?php if ($is_registered): ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <button type="submit" class="btn-glass" style="width: 100%; font-size: 0.8rem; border-color: #ef4444; color: #ef4444; padding: 10px; border-radius: 8px;">CANCEL</button>
                                    <?php else: ?>
                                        <input type="hidden" name="action" value="register">
                                        <button type="submit" class="btn-glass btn-primary" style="width: 100%; font-size: 0.8rem; padding: 10px; border-radius: 8px;">BOOK SLOT</button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <div class="badge-pill badge-medium" style="text-align: center; padding: 8px;">Completed</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Onboarding Control -->
    <div style="display: flex; flex-direction: column; gap: 28px;">
        
        <div class="glass-panel" style="padding: 28px; text-align: center;">
            <h4 style="font-size: 0.95rem; color: var(--text-primary); font-weight: 700; margin-bottom: 12px;">Step 6: Explore Events</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 24px;">
                Check upcoming college orientations, hackathons, or sports schedules. Click below to finish onboarding.
            </p>
            
            <?php if ($current_step === 'events'): ?>
                <form method="POST" action="events.php">
                    <button type="submit" name="complete_events" class="btn-glass btn-primary" style="width: 100%; padding: 14px; border-radius: 50px;">
                        COMPLETE ONBOARDING <i class="fa-solid fa-star" style="margin-left: 8px;"></i>
                    </button>
                </form>
            <?php elseif ($current_step === 'dashboard'): ?>
                <div class="badge-pill badge-low" style="padding: 12px; display: block; font-size: 0.85rem;">
                    🚀 Fully Onboarded Student!
                </div>
            <?php else: ?>
                <button class="btn-glass" style="width: 100%; padding: 14px; border-radius: 50px; cursor: not-allowed;" disabled>
                    LOCKED
                </button>
            <?php endif; ?>
        </div>

        <div class="glass-panel" style="padding: 28px;">
            <h4 style="font-size: 0.9rem; color: var(--text-primary); font-weight: 600; margin-bottom: 12px;">Confused about Events?</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 16px;">
                Ask Buddy directly: <em>"is there any hackathon?"</em> or <em>"freshers day event timings"</em>.
            </p>
            <button onclick="openBuddyChat()" class="btn-glass btn-secondary" style="width: 100%; padding: 8px; border-radius: 8px; font-size: 0.8rem;">ASK BUDDY AI</button>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
