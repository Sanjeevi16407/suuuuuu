<?php
/**
 * Student Portal - Orientation Guide Onboarding
 */
require_once __DIR__ . '/includes/header.php';

// Check if progress advancement is triggered
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_orientation'])) {
    if ($current_step === 'orientation') {
        $stmt = $db->prepare("UPDATE journey_progress SET current_step = 'campus' WHERE student_id = ?");
        $stmt->execute([$student_id]);
        
        // Add badge: "First Guide Checked"
        try {
            $badge_stmt = $db->prepare("INSERT INTO achievements (student_id, badge_name, badge_icon) VALUES (?, 'Orientation Scholar', 'fa-solid fa-graduation-cap')");
            $badge_stmt->execute([$student_id]);
            
            $notif_stmt = $db->prepare("INSERT INTO notifications (student_id, message) VALUES (?, '🎉 Achievement unlocked: Orientation Scholar badge earned!')");
            $notif_stmt->execute([$student_id]);
        } catch (PDOException $e) {}
        
        header("Location: dashboard.php");
        exit;
    }
}
?>

<div class="page-header">
    <div class="page-title">🎓 Student Orientation Guide</div>
    <span class="badge-pill badge-medium" style="text-transform: uppercase;">Journey Phase: Onboarding</span>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px; align-items: flex-start; margin-top: 16px;">
    
    <!-- Left Column: Core Guide Cards -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Welcome Card -->
        <div class="glass-panel" style="padding: 28px;">
            <h3 style="font-size: 1.15rem; color: var(--glow-primary); margin-bottom: 12px; font-weight: 700;">Vanakkam Freshers!</h3>
            <p style="font-size: 0.95rem; color: var(--text-secondary); line-height: 1.6;">
                Welcome to Saranathan College of Engineering. Founded with the vision of nurturing engineers of high integrity, this campus offers top-tier labs, sports complexes, and a state-of-the-art Central Library. This guide compiles essential rules to help you settle in smoothly.
            </p>
        </div>

        <!-- Academic & Exam Structure -->
        <div class="glass-panel" style="padding: 28px;">
            <h3 style="font-size: 1.15rem; color: var(--text-primary); margin-bottom: 16px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-book-open" style="color: var(--glow-primary);"></i> Academic & Exams Guidelines
            </h3>
            
            <div style="display: flex; flex-direction: column; gap: 16px; font-size: 0.9rem; color: var(--text-secondary); line-height: 1.5;">
                <div>
                    <strong style="color: var(--text-primary);">1. Class Timings:</strong> 
                    Sessions start strictly at 09:15 AM and close at 04:45 PM. Timetable periods consist of 8 slots per day.
                </div>
                <div>
                    <strong style="color: var(--text-primary);">2. Attendance Requirement:</strong> 
                    Minimum 75% attendance is mandatory in each subject to be eligible to sit for Anna University Semester Exams.
                </div>
                <div>
                    <strong style="color: var(--text-primary);">3. Continuous Assessment Tests (CAT):</strong> 
                    Three CAT exams are conducted per semester to gauge academic standings. Internal marks (20%) depend directly on CAT performances and assignments.
                </div>
            </div>
        </div>

        <!-- Code of Conduct & Dress Code -->
        <div class="glass-panel" style="padding: 28px;">
            <h3 style="font-size: 1.15rem; color: var(--text-primary); margin-bottom: 16px; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fa-solid fa-shirt" style="color: var(--glow-secondary);"></i> Campus Code of Conduct
            </h3>
            
            <div style="display: flex; flex-direction: column; gap: 16px; font-size: 0.9rem; color: var(--text-secondary); line-height: 1.5;">
                <div>
                    <strong style="color: var(--text-primary);">Dress Code Regulations:</strong> 
                    Students must wear formal dress. Boys must wear tucked-in collared shirts and leather shoes. Girls must wear formal Salwar Kameez with Dupatta pinned securely. Round-neck T-shirts and jeans are prohibited.
                </div>
                <div>
                    <strong style="color: var(--text-primary);">Identity Cards:</strong> 
                    Wearing College ID card pinned at chest level is mandatory at all times on campus.
                </div>
                <div>
                    <strong style="color: var(--text-primary);">Cell Phone Policy:</strong> 
                    Mobile phone usage inside academic blocks, classrooms, or labs is strictly forbidden. Phones will be confiscated if rules are violated.
                </div>
            </div>
        </div>

    </div>

    <!-- Right Column: Navigation & Action -->
    <div style="display: flex; flex-direction: column; gap: 28px;">
        
        <!-- Onboarding Action Trigger Card -->
        <div class="glass-panel" style="padding: 28px; text-align: center;">
            <h4 style="font-size: 0.95rem; color: var(--text-primary); font-weight: 700; margin-bottom: 12px;">Step 1: Read Onboarding rules</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 24px;">
                Once you have read and understood the rules and regulations, click the button below to proceed to the next step.
            </p>
            
            <?php if ($current_step === 'orientation'): ?>
                <form method="POST" action="orientation.php">
                    <button type="submit" name="complete_orientation" class="btn-glass btn-primary" style="width: 100%; padding: 14px; border-radius: 50px;">
                        COMPLETE ORIENTATION <i class="fa-solid fa-circle-check" style="margin-left: 8px;"></i>
                    </button>
                </form>
            <?php elseif (array_search($current_step, $steps_order) > array_search('orientation', $steps_order)): ?>
                <div class="badge-pill badge-low" style="padding: 12px; display: block; font-size: 0.85rem;">
                    ✅ Completed Orientation Phase
                </div>
            <?php else: ?>
                <button class="btn-glass" style="width: 100%; padding: 14px; border-radius: 50px; cursor: not-allowed;" disabled>
                    LOCKED
                </button>
            <?php endif; ?>
        </div>

        <!-- Quick Help Card -->
        <div class="glass-panel" style="padding: 28px;">
            <h4 style="font-size: 0.9rem; color: var(--text-primary); font-weight: 600; margin-bottom: 12px;">Confused about Dress Codes?</h4>
            <p style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 16px;">
                Ask Buddy directly: <em>"is jeans allowed on campus"</em> or <em>"what is internal CAT marks calculation"</em>.
            </p>
            <button onclick="openBuddyChat()" class="btn-glass btn-secondary" style="width: 100%; padding: 8px; border-radius: 8px; font-size: 0.8rem;">ASK BUDDY AI</button>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
