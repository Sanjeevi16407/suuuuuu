<?php
/**
 * Buddy AI Character and API Configuration Settings
 */
require_once __DIR__ . '/includes/header.php';

$error_msg = "";
$success_msg = "";

// 1. Fetch current settings row (ID=1)
$settings = $db->query("SELECT * FROM buddy_settings WHERE id = 1 LIMIT 1")->fetch();

if (!$settings) {
    // Fail-safe initialization if database row missing
    $db->query("
        INSERT INTO buddy_settings (id, buddy_name, welcome_message, morning_message, afternoon_message, evening_message, night_message, daily_tips, enable_voice, enable_wheel, enable_predictive, gemini_api_key) 
        VALUES (1, 'Buddy', 'Welcome!', 'Good Morning!', 'Good Afternoon!', 'Good Evening!', 'Good Night!', 'Tip here', 1, 1, 1, '')
    ");
    $settings = $db->query("SELECT * FROM buddy_settings WHERE id = 1 LIMIT 1")->fetch();
}

// 2. Handle Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $buddy_name = sanitize_input($_POST['buddy_name']);
    $welcome = sanitize_input($_POST['welcome_message']);
    $morning = sanitize_input($_POST['morning_message']);
    $afternoon = sanitize_input($_POST['afternoon_message']);
    $evening = sanitize_input($_POST['evening_message']);
    $night = sanitize_input($_POST['night_message']);
    $tips = sanitize_input($_POST['daily_tips']);
    $voice = isset($_POST['enable_voice']) ? 1 : 0;
    $wheel = isset($_POST['enable_wheel']) ? 1 : 0;
    $predictive = isset($_POST['enable_predictive']) ? 1 : 0;
    $api_key = sanitize_input($_POST['gemini_api_key']);

    if (!empty($buddy_name) && !empty($welcome) && !empty($morning) && !empty($afternoon) && !empty($evening) && !empty($night) && !empty($tips)) {
        try {
            $stmt = $db->prepare("
                UPDATE buddy_settings 
                SET buddy_name = ?, welcome_message = ?, morning_message = ?, afternoon_message = ?, 
                    evening_message = ?, night_message = ?, daily_tips = ?, enable_voice = ?, 
                    enable_wheel = ?, enable_predictive = ?, gemini_api_key = ? 
                WHERE id = 1
            ");
            $stmt->execute([$buddy_name, $welcome, $morning, $afternoon, $evening, $night, $tips, $voice, $wheel, $predictive, $api_key]);
            
            $success_msg = "Buddy AI character configuration updated successfully.";
            
            // Reload settings
            $settings = $db->query("SELECT * FROM buddy_settings WHERE id = 1 LIMIT 1")->fetch();
        } catch (PDOException $e) {
            $error_msg = "Error updating database: " . $e->getMessage();
        }
    } else {
        $error_msg = "Please fill in all character message prompts.";
    }
}
?>

<div class="panel-title" style="margin-bottom: 24px;">🤖 Buddy AI Senior Settings</div>

<?php if (!empty($error_msg)): ?>
    <div class="error-banner">⚠️ <?php echo $error_msg; ?></div>
<?php endif; ?>
<?php if (!empty($success_msg)): ?>
    <div class="badge-pill badge-low" style="padding: 12px; margin-bottom: 20px; font-size: 0.9rem; display: block; text-align: left;">
        ✅ <?php echo $success_msg; ?>
    </div>
<?php endif; ?>

<form method="POST" action="buddy_settings.php" autocomplete="off">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 32px; align-items: flex-start;">
        
        <!-- Character & Messages Column -->
        <div class="glass-panel" style="padding: 28px; display: flex; flex-direction: column; gap: 16px;">
            <h3 style="font-size: 1.15rem; color: var(--text-primary); border-bottom: 1px solid var(--border-light); padding-bottom: 12px;">
                <i class="fa-solid fa-face-smile" style="color: var(--glow-primary);"></i> Buddy Character & Messages
            </h3>
            
            <div class="form-group">
                <label class="form-label">Assistant Name</label>
                <input type="text" name="buddy_name" value="<?php echo sanitize_input($settings['buddy_name']); ?>" class="form-control" placeholder="e.g. Buddy" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Welcome Message (First Session)</label>
                <textarea name="welcome_message" class="form-control" style="min-height: 80px; resize: vertical;" required><?php echo sanitize_input($settings['welcome_message']); ?></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Morning Greeting</label>
                    <textarea name="morning_message" class="form-control" style="min-height: 60px; resize: vertical;" required><?php echo sanitize_input($settings['morning_message']); ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Afternoon Greeting</label>
                    <textarea name="afternoon_message" class="form-control" style="min-height: 60px; resize: vertical;" required><?php echo sanitize_input($settings['afternoon_message']); ?></textarea>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Evening Greeting</label>
                    <textarea name="evening_message" class="form-control" style="min-height: 60px; resize: vertical;" required><?php echo sanitize_input($settings['evening_message']); ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Night Greeting</label>
                    <textarea name="night_message" class="form-control" style="min-height: 60px; resize: vertical;" required><?php echo sanitize_input($settings['night_message']); ?></textarea>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Daily Tips & Advice (Rotates randomly)</label>
                <textarea name="daily_tips" class="form-control" style="min-height: 100px; resize: vertical;" required><?php echo sanitize_input($settings['daily_tips']); ?></textarea>
            </div>
        </div>

        <!-- AI Engine & Interfaces Toggles -->
        <div class="glass-panel" style="padding: 28px; display: flex; flex-direction: column; gap: 24px;">
            <h3 style="font-size: 1.15rem; color: var(--text-primary); border-bottom: 1px solid var(--border-light); padding-bottom: 12px;">
                <i class="fa-solid fa-sliders" style="color: var(--glow-secondary);"></i> AI Engine & Interface Switches
            </h3>
            
            <div class="form-group">
                <label class="form-label" style="color: var(--glow-primary); font-weight: 700;">Google Gemini API Key</label>
                <input type="password" name="gemini_api_key" value="<?php echo sanitize_input($settings['gemini_api_key']); ?>" class="form-control" placeholder="AIzaSy...">
                <p style="font-size: 0.75rem; color: var(--text-tertiary); margin-top: 6px;">Used to connect Buddy to the Google Gemini Flash model when local Q&As don't match.</p>
            </div>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <h4 style="font-size: 0.85rem; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">Enable Interfaces</h4>
                
                <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 12px; border-radius: 8px; background: rgba(255,255,255,0.01); border: 1px solid var(--border-light);">
                    <input type="checkbox" name="enable_voice" <?php echo $settings['enable_voice'] ? 'checked' : ''; ?> style="width: 18px; height: 18px; accent-color: var(--glow-primary);">
                    <div>
                        <div style="font-size: 0.95rem; font-weight: 600; color: var(--text-primary);">Enable Voice Input</div>
                        <div style="font-size: 0.75rem; color: var(--text-tertiary);">Allow freshers to speak questions directly.</div>
                    </div>
                </label>
                
                <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 12px; border-radius: 8px; background: rgba(255,255,255,0.01); border: 1px solid var(--border-light);">
                    <input type="checkbox" name="enable_wheel" <?php echo $settings['enable_wheel'] ? 'checked' : ''; ?> style="width: 18px; height: 18px; accent-color: var(--glow-primary);">
                    <div>
                        <div style="font-size: 0.95rem; font-weight: 600; color: var(--text-primary);">Enable Command Wheel</div>
                        <div style="font-size: 0.75rem; color: var(--text-tertiary);">Radial shortcut menu expanding from Buddy sphere.</div>
                    </div>
                </label>
                
                <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 12px; border-radius: 8px; background: rgba(255,255,255,0.01); border: 1px solid var(--border-light);">
                    <input type="checkbox" name="enable_predictive" <?php echo $settings['enable_predictive'] ? 'checked' : ''; ?> style="width: 18px; height: 18px; accent-color: var(--glow-primary);">
                    <div>
                        <div style="font-size: 0.95rem; font-weight: 600; color: var(--text-primary);">Enable Predictive Navigation</div>
                        <div style="font-size: 0.75rem; color: var(--text-tertiary);">Intelligent links recommending what freshers should explore next.</div>
                    </div>
                </label>
            </div>
            
            <button type="submit" class="btn-glass btn-primary" style="padding: 16px; border-radius: 12px; width: 100%;"><i class="fa-solid fa-floppy-disk"></i> SAVE CONFIGURATIONS</button>
        </div>

    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
