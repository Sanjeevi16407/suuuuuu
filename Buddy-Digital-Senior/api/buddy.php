<?php
/**
 * Buddy AI Chatbot AJAX API Endpoint (Updated with Session Memory & History)
 * Processes queries, matches local keywords, or queries Gemini model with multi-turn history.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../backend/db.php';

// Initialize session conversation history if missing
if (!isset($_SESSION['buddy_history'])) {
    $_SESSION['buddy_history'] = [];
}

// Clear history if requested
if (isset($_GET['clear']) && $_GET['clear'] == 1) {
    $_SESSION['buddy_history'] = [];
    echo json_encode(["status" => "cleared", "answer" => "Conversation history reset successfully."]);
    exit;
}

$response = ["answer" => ""];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $query = trim($_POST['query'] ?? '');
    
    if (!empty($query)) {
        // Log query event to analytics
        try {
            $log_stmt = $db->prepare("INSERT INTO analytics_logs (event_type, item_name) VALUES ('buddy_query', ?)");
            $log_stmt->execute([substr($query, 0, 100)]);
        } catch (PDOException $e) {}

        // 1. Scan Local Knowledge Base (buddy_knowledge table)
        $found_local_match = false;
        $faq_stmt = $db->query("SELECT * FROM buddy_knowledge WHERE status = 'active'");
        $faqs = $faq_stmt->fetchAll();

        foreach ($faqs as $faq) {
            $keywords = array_map('trim', explode(',', $faq['question_keywords']));
            foreach ($keywords as $kw) {
                if (!empty($kw) && stripos($query, $kw) !== false) {
                    $response["answer"] = $faq['answer'];
                    $found_local_match = true;
                    
                    // Add this local round to history to maintain context
                    $_SESSION['buddy_history'][] = [
                        "role" => "user",
                        "parts" => [["text" => $query]]
                    ];
                    $_SESSION['buddy_history'][] = [
                        "role" => "model",
                        "parts" => [["text" => $faq['answer']]]
                    ];
                    break 2;
                }
            }
        }

        // 2. Fallback: Google Gemini API with Conversational Memory
        if (!$found_local_match) {
            // Append current user message to session memory
            $_SESSION['buddy_history'][] = [
                "role" => "user",
                "parts" => [["text" => $query]]
            ];

            // Keep conversation history capped at last 10 messages (5 turns) to prevent prompt bloat
            if (count($_SESSION['buddy_history']) > 10) {
                $_SESSION['buddy_history'] = array_slice($_SESSION['buddy_history'], -10);
            }

            // Fetch settings
            $buddy_settings = $db->query("SELECT gemini_api_key, buddy_name FROM buddy_settings WHERE id = 1 LIMIT 1")->fetch();
            $api_key = $buddy_settings['gemini_api_key'] ?? GEMINI_API_KEY;
            $buddy_name = $buddy_settings['buddy_name'] ?? 'Buddy';

            if (!empty($api_key)) {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $api_key;
                
                $system_instruction = "You are $buddy_name, a warm, friendly and helpful Digital Senior (mentor) guiding first-year engineering freshers at Saranathan College of Engineering. " .
                                     "You are extremely supportive, witty, and knowledgeable. You speak English, Tamil, and Tanglish (e.g. 'library Block A la ground floor la iruku buddy'). " .
                                     "If the student queries you in Tamil or Tanglish, reply in a warm Tamil/Tanglish mix to make them feel comfortable! " .
                                     "You have memory of previous messages. Maintain continuity. Keep your answers brief, clear, and structured. Do not use placeholders or markdown formatting.";

                $payload = [
                    "contents" => array_values($_SESSION['buddy_history']), // reset keys for JSON array
                    "systemInstruction" => [
                        "parts" => [
                            ["text" => $system_instruction]
                        ]
                    ],
                    "generationConfig" => [
                        "maxOutputTokens" => 350,
                        "temperature" => 0.7
                    ]
                ];

                // Send request via cURL
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                $curl_response = curl_exec($ch);
                
                if (curl_errno($ch)) {
                    $response["answer"] = "I had trouble matching that query locally and couldn't establish a secure bridge to the Gemini network. Try asking: 'Where is library?'";
                    // Remove last user turn from history since API failed
                    array_pop($_SESSION['buddy_history']);
                } else {
                    $result = json_decode($curl_response, true);
                    $answer = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
                    
                    if (!empty($answer)) {
                        $response["answer"] = trim($answer);
                        // Save model turn to history
                        $_SESSION['buddy_history'][] = [
                            "role" => "model",
                            "parts" => [["text" => trim($answer)]]
                        ];
                    } else {
                        $response["answer"] = "I received a blank output from my AI core. Try asking me in another way!";
                        array_pop($_SESSION['buddy_history']);
                    }
                }
                curl_close($ch);
            } else {
                $response["answer"] = "My online Gemini API key is currently inactive. Ask me local questions like 'Where is library?' or 'Canteen timings'.";
                array_pop($_SESSION['buddy_history']);
            }
        }
    } else {
        $response["answer"] = "Tell me something, buddy!";
    }
} else {
    $response["answer"] = "Invalid request method.";
}

echo json_encode($response);
exit;
?>
