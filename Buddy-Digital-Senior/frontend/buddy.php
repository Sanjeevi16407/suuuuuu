<?php
/**
 * Student Portal - Full-Screen Buddy Chat Hub
 */
require_once __DIR__ . '/includes/header.php';

// Fetch buddy details
$buddy_stmt = $db->query("SELECT buddy_name, daily_tips FROM buddy_settings WHERE id = 1 LIMIT 1");
$buddy = $buddy_stmt->fetch();
$buddy_name = $buddy['buddy_name'] ?? 'Buddy';
?>
<!-- Hide the floating bubble when inside the full-screen chat workspace -->
<style>
    .buddy-assist-container {
        display: none !important;
    }
    
    .chat-hub-container {
        display: grid;
        grid-template-columns: 280px 1fr;
        gap: 32px;
        flex: 1;
        min-height: calc(100vh - 160px);
        align-items: stretch;
    }

    /* Left Sidebar: Query Suggestions */
    .suggestions-sidebar {
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .suggestion-card {
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--border-light);
        cursor: pointer;
        font-size: 0.85rem;
        color: var(--text-secondary);
        transition: all var(--transition-fast);
        text-align: left;
    }
    .suggestion-card:hover {
        background: rgba(255, 255, 255, 0.05);
        color: var(--text-primary);
        border-color: var(--glow-primary);
        transform: translateY(-2px);
    }
    
    /* Right Workspace: Immersive chat panel */
    .chat-hub-workspace {
        display: flex;
        flex-direction: column;
        border-radius: 20px;
        overflow: hidden;
    }
    .chat-hub-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: rgba(255, 255, 255, 0.01);
    }
    .chat-hub-body {
        flex: 1;
        overflow-y: auto;
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        max-height: 480px;
        min-height: 420px;
    }
    .chat-hub-footer {
        padding: 20px 24px;
        border-top: 1px solid var(--border-light);
        display: flex;
        gap: 12px;
        align-items: center;
        background: rgba(255, 255, 255, 0.01);
    }
    
    /* Message Bubbles layout overrides */
    .msg-bubble {
        max-width: 70%;
        padding: 12px 18px;
        border-radius: 16px;
        font-size: 0.95rem;
        line-height: 1.5;
        word-wrap: break-word;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
    }
    .msg-bubble-buddy {
        background: rgba(255,255,255,0.03);
        border: 1px solid var(--border-light);
        color: var(--text-primary);
        align-self: flex-start;
        border-bottom-left-radius: 4px;
    }
    .msg-bubble-user {
        background: var(--glow-primary-alpha);
        border: 1px solid rgba(0, 114, 255, 0.3);
        color: var(--text-primary);
        align-self: flex-end;
        border-bottom-right-radius: 4px;
    }
</style>

<div class="chat-hub-container">
    
    <!-- Left Panel: Suggestions -->
    <aside class="glass-panel suggestions-sidebar">
        <h4 style="font-weight: 700; color: var(--text-primary); font-size: 0.95rem; margin-bottom: 8px;"><i class="fa-solid fa-lightbulb" style="color: var(--glow-primary); margin-right: 6px;"></i> Query Suggestions</h4>
        
        <div class="suggestion-card" onclick="triggerSuggestion('Where is the campus library?')">
            📖 Where is the library?
        </div>
        <div class="suggestion-card" onclick="triggerSuggestion('canteen timings?')">
            🍔 What is canteen timing?
        </div>
        <div class="suggestion-card" onclick="triggerSuggestion('Where is Natarajan maths cabin?')">
            👨‍🏫 Find Dr. Natarajan's cabin
        </div>
        <div class="suggestion-card" onclick="triggerSuggestion('is dress code strict or what is cell phone policy?')">
            📱 Dress code & phone policy
        </div>
        <div class="suggestion-card" onclick="triggerSuggestion('en class eppo')">
            🗓️ En class eppo? (Tanglish)
        </div>
        <div class="suggestion-card" onclick="triggerSuggestion('library yenga iruku details pathu sollu')">
            🗣️ Library yenga iruku? (Tamil query)
        </div>

        <button onclick="clearChatHistory()" class="btn-glass" style="margin-top: auto; padding: 12px; border-color: rgba(239, 68, 68, 0.3); color: #ef4444; border-radius: 10px; font-size: 0.85rem;"><i class="fa-solid fa-trash-can"></i> Clear History Memory</button>
    </aside>

    <!-- Right Panel: Workspace Chat Grid -->
    <div class="glass-panel chat-hub-workspace">
        <header class="chat-hub-header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 10px; height: 10px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px #10b981;"></div>
                <div>
                    <h3 style="font-weight: 700; color: var(--text-primary); font-size: 1.1rem;"><?php echo sanitize_input($buddy_name); ?> AI senior</h3>
                    <p style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 2px;">Conversational memory active</p>
                </div>
            </div>
            
            <div style="display: flex; gap: 12px;">
                <button id="hub-speaker-btn" onclick="toggleSpeakerOutput()" class="btn-action btn-edit" title="Toggle Voice Output"><i class="fa-solid fa-volume-high"></i></button>
            </div>
        </header>

        <!-- Conversational Feed Grid -->
        <div class="chat-hub-body" id="hub-conversation-feed">
            <!-- Initial Greeting -->
            <div class="msg-bubble msg-bubble-buddy">
                👋 Hello! I am <?php echo sanitize_input($buddy_name); ?>, your digital senior. You can ask me any questions about our college blocks, exam regulations, syllabus, timetable or cafeteria, in English, Tamil, or Tanglish. I remember our conversation, so ask away!
            </div>
        </div>

        <!-- Chat Input Form Footer -->
        <footer class="chat-hub-footer">
            <?php if ($student_settings['notifications_enabled'] ?? 1): ?>
                <button class="chat-btn-voice" id="hub-mic-btn" onclick="toggleHubVoice()" style="width: 44px; height: 44px; font-size: 1.1rem;"><i class="fa-solid fa-microphone"></i></button>
            <?php endif; ?>
            
            <input type="text" id="hub-user-input" class="form-control chat-input" style="padding: 12px 20px; font-size: 0.95rem;" placeholder="Ask your digital senior..." onkeydown="handleHubKey(event)">
            <button onclick="sendHubMessage()" class="btn-glass btn-primary" style="width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;"><i class="fa-solid fa-paper-plane"></i></button>
        </footer>
    </div>

</div>

<script>
    let speakOutput = <?php echo ($student_settings['notifications_enabled'] ?? 1) ? 'true' : 'false'; ?>;

    // Toggle speech synthesis read out
    function toggleSpeakerOutput() {
        speakOutput = !speakOutput;
        const btn = document.getElementById('hub-speaker-btn');
        if (speakOutput) {
            btn.style.borderColor = 'var(--glow-primary)';
            btn.style.color = 'var(--glow-primary)';
            btn.innerHTML = '<i class="fa-solid fa-volume-high"></i>';
        } else {
            btn.style.borderColor = 'var(--border-glass)';
            btn.style.color = 'var(--text-secondary)';
            btn.innerHTML = '<i class="fa-solid fa-volume-xmark"></i>';
        }
    }

    // Set initial speaker button highlights
    document.addEventListener("DOMContentLoaded", function() {
        toggleSpeakerOutput();
        toggleSpeakerOutput(); // double call triggers default check styling correctly
    });

    function triggerSuggestion(text) {
        document.getElementById('hub-user-input').value = text;
        sendHubMessage();
    }

    function addHubBubble(text, sender) {
        const feed = document.getElementById('hub-conversation-feed');
        const bubble = document.createElement('div');
        bubble.className = `msg-bubble msg-bubble-${sender}`;
        bubble.innerHTML = text.replace(/\n/g, '<br>');
        feed.appendChild(bubble);
        feed.scrollTop = feed.scrollHeight;
    }

    function handleHubKey(e) {
        if (e.key === 'Enter') {
            sendHubMessage();
        }
    }

    function sendHubMessage() {
        const input = document.getElementById('hub-user-input');
        const query = input.value.trim();
        if (query === "") return;

        addHubBubble(query, 'user');
        input.value = "";

        fetch('../api/buddy.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `query=${encodeURIComponent(query)}`
        })
        .then(res => res.json())
        .then(data => {
            addHubBubble(data.answer, 'buddy');
            if (speakOutput && data.answer) {
                speakHubOutput(data.answer);
            }
        })
        .catch(() => {
            addHubBubble("Sorry, I had trouble reaching my AI Senior brain servers. Please check your connection.", 'buddy');
        });
    }

    function clearChatHistory() {
        if (confirm("Are you sure you want to reset Buddy's session memory?")) {
            fetch('../api/buddy.php?clear=1')
            .then(res => res.json())
            .then(data => {
                document.getElementById('hub-conversation-feed').innerHTML = "";
                addHubBubble("Conversation memory reset. 👋 How can I help you now?", 'buddy');
            });
        }
    }

    // Text to Speech
    function speakHubOutput(text) {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            const clean = text.replace(/<[^>]*>/g, '').replace(/👋|📍|📚|🎉|💡|👨‍🏫|🗓️/g, '');
            const utterance = new SpeechSynthesisUtterance(clean);
            utterance.pitch = 1.05;
            utterance.rate = 1.05;
            
            const voices = window.speechSynthesis.getVoices();
            const engVoice = voices.find(v => v.lang.includes('en-IN') || v.lang.includes('en-GB'));
            if (engVoice) utterance.voice = engVoice;
            
            window.speechSynthesis.speak(utterance);
        }
    }

    // Speech to Text Web Recognition
    let hubRecognition;
    let hubRecording = false;

    if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        hubRecognition = new SpeechRecognition();
        hubRecognition.continuous = false;
        hubRecognition.interimResults = false;
        hubRecognition.lang = 'en-IN'; // Indian English accent parser

        hubRecognition.onstart = function() {
            hubRecording = true;
            document.getElementById('hub-mic-btn').classList.add('recording');
        };

        hubRecognition.onresult = function(event) {
            const result = event.results[0][0].transcript;
            document.getElementById('hub-user-input').value = result;
            sendHubMessage();
        };

        hubRecognition.onerror = function() {
            hubRecording = false;
            document.getElementById('hub-mic-btn').classList.remove('recording');
        };

        hubRecognition.onend = function() {
            hubRecording = false;
            document.getElementById('hub-mic-btn').classList.remove('recording');
        };
    }

    function toggleHubVoice() {
        if (!hubRecognition) {
            alert("Speech recognition is not supported in this browser.");
            return;
        }
        if (hubRecording) {
            hubRecognition.stop();
        } else {
            hubRecognition.start();
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
