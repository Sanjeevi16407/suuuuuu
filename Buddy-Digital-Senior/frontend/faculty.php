<?php
/**
 * Student Portal - Faculty Directory
 */
require_once __DIR__ . '/includes/header.php';

// Advance journey step if completed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_faculty'])) {
    if ($current_step === 'faculty') {
        $stmt = $db->prepare("UPDATE journey_progress SET current_step = 'timetable' WHERE student_id = ?");
        $stmt->execute([$student_id]);

        // Add badge: "First Guide Checked"
        try {
            $badge_stmt = $db->prepare("INSERT INTO achievements (student_id, badge_name, badge_icon) VALUES (?, 'Academic Networker', 'fa-solid fa-user-tie')");
            $badge_stmt->execute([$student_id]);
            
            $notif_stmt = $db->prepare("INSERT INTO notifications (student_id, message) VALUES (?, '🎉 Achievement unlocked: Academic Networker badge earned!')");
            $notif_stmt->execute([$student_id]);
        } catch (PDOException $e) {}

        echo "<script>window.location.href = 'dashboard.php';</script>";
        exit;
    }
}

// 1. Search & Department filters
$search_query = sanitize_input($_GET['search'] ?? '');
$dept_filter = (int)($_GET['department_id'] ?? 0);

// 2. Fetch faculties
$sql = "SELECT f.*, d.name as dept_name FROM faculty f JOIN departments d ON f.department_id = d.id WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (f.name LIKE ? OR f.subject_specialization LIKE ? OR f.cabin_location LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

if ($dept_filter > 0) {
    $sql .= " AND f.department_id = ?";
    $params[] = $dept_filter;
}

$sql .= " ORDER BY f.name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$faculties = $stmt->fetchAll();

// Fetch departments for select filter
$departments = $db->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
?>

<div class="page-header">
    <div class="page-title">👨‍🏫 Faculty Directory & Cabins</div>
    <span class="badge-pill badge-medium" style="text-transform: uppercase;">Journey Phase: Onboarding</span>
</div>

<!-- Filters Bar -->
<div class="glass-panel" style="padding: 20px; margin-top: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; align-items: flex-end;">
    <form method="GET" action="faculty.php" style="display: contents;">
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" style="font-size: 0.75rem;">Search Teacher</label>
            <input type="text" name="search" value="<?php echo $search_query; ?>" class="form-control" placeholder="Search by name or subject...">
        </div>
        
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" style="font-size: 0.75rem;">Filter Department</label>
            <select name="department_id" class="form-control" style="background: var(--bg-secondary); border-color: var(--border-glass);">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo $dept['id']; ?>" <?php echo $dept_filter === $dept['id'] ? 'selected' : ''; ?>><?php echo sanitize_input($dept['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <button type="submit" class="btn-glass btn-primary" style="padding: 12px; border-radius: 12px; height: 46px;"><i class="fa-solid fa-filter"></i> Apply Filters</button>
    </form>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px; align-items: flex-start; margin-top: 24px;">
    
    <!-- Left Column: Faculty Grid -->
    <div>
        <?php if (empty($faculties)): ?>
            <div class="glass-panel" style="padding: 40px; text-align: center; color: var(--text-tertiary);">
                No faculty members match your query parameters.
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 24px;">
                <?php foreach ($faculties as $fac): ?>
                    <div class="glass-card" style="display: flex; flex-direction: column; align-items: center; text-align: center; padding: 24px;">
                        <img src="../<?php echo sanitize_input($fac['photo_url']); ?>" alt="<?php echo sanitize_input($fac['name']); ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid var(--glow-primary); box-shadow: 0 0 10px var(--glow-primary-alpha); margin-bottom: 16px;">
                        
                        <h4 style="font-size: 1.05rem; color: var(--text-primary); font-weight: 700; margin-bottom: 4px;"><?php echo sanitize_input($fac['name']); ?></h4>
                        <span style="font-size: 0.75rem; color: var(--glow-primary); text-transform: uppercase; font-weight: 600;"><?php echo sanitize_input($fac['dept_name']); ?></span>
                        
                        <div style="margin-top: 16px; display: flex; flex-direction: column; gap: 8px; width: 100%; text-align: left; border-top: 1px solid var(--border-light); padding-top: 16px;">
                            <div style="font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-door-closed" style="color: var(--glow-secondary); width: 16px; text-align: center;"></i>
                                <span>Cabin: <strong><?php echo sanitize_input($fac['cabin_location']); ?></strong></span>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-graduation-cap" style="color: var(--glow-tertiary); width: 16px; text-align: center;"></i>
                                <span>Specialization: <?php echo sanitize_input($fac['subject_specialization']); ?></span>
                            </div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); display: flex; align-items: center; gap: 8px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <i class="fa-solid fa-envelope" style="color: var(--glow-primary); width: 16px; text-align: center;"></i>
                                <span>Email: <a href="mailto:<?php echo $fac['email']; ?>" style="color: var(--text-secondary); text-decoration: none;"><?php echo sanitize_input($fac['email']); ?></a></span>
                            </div>
                        </div>
                        
                        <button onclick="openBuddyChat(); document.getElementById('chat-user-input').value='Where is <?php echo addslashes($fac['name']); ?> cabin?'; sendChatMessage();" class="btn-glass" style="margin-top: 20px; font-size: 0.75rem; width: 100%; border-radius: 8px;"><i class="fa-solid fa-location-dot"></i> Locate Cabin</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Journey Control -->
    <div style="display: flex; flex-direction: column; gap: 28px;">
        
        <!-- Onboarding check -->
        <div class="glass-panel" style="padding: 28px; text-align: center;">
            <h4 style="font-size: 0.95rem; color: var(--text-primary); font-weight: 700; margin-bottom: 12px;">Step 3: Meet Your Faculty</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 24px;">
                Find out who your mentors are, their specialization, and where their cabin office is located inside blocks.
            </p>
            
            <?php if ($current_step === 'faculty'): ?>
                <form method="POST" action="faculty.php">
                    <button type="submit" name="complete_faculty" class="btn-glass btn-primary" style="width: 100%; padding: 14px; border-radius: 50px;">
                        COMPLETE FACULTY INTRO <i class="fa-solid fa-circle-check" style="margin-left: 8px;"></i>
                    </button>
                </form>
            <?php elseif (array_search($current_step, $steps_order) > array_search('faculty', $steps_order)): ?>
                <div class="badge-pill badge-low" style="padding: 12px; display: block; font-size: 0.85rem;">
                    ✅ Faculty Introduction Completed
                </div>
            <?php else: ?>
                <button class="btn-glass" style="width: 100%; padding: 14px; border-radius: 50px; cursor: not-allowed;" disabled>
                    LOCKED
                </button>
            <?php endif; ?>
        </div>

        <!-- Quick Help Card -->
        <div class="glass-panel" style="padding: 28px;">
            <h4 style="font-size: 0.9rem; color: var(--text-primary); font-weight: 600; margin-bottom: 12px;">Need Faculty Cabin?</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 16px;">
                Ask Buddy directly: <em>"Natarajan yenga irupaaru"</em> or <em>"where is physics teacher cabin?"</em>. Buddy will point you to the correct block!
            </p>
            <button onclick="openBuddyChat()" class="btn-glass btn-secondary" style="width: 100%; padding: 8px; border-radius: 8px; font-size: 0.8rem;">ASK BUDDY AI</button>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
