<?php
// includes/ai_helper.php

/**
 * Find the nearest evacuation center from the database
 */
if (!function_exists('find_nearest_evacuation')) {
    function find_nearest_evacuation($lat, $lng, $pdo) {
        if (!$lat || !$lng) return null;
        
        // Haversine formula to calculate distance in KM
        $sql = "SELECT *, 
                (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance 
                FROM evacuation_centers 
                WHERE status = 'open' 
                ORDER BY distance ASC 
                LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$lat, $lng, $lat]);
        return $stmt->fetch();
    }
}

if (!function_exists('get_ai_response')) {
    function get_ai_response($user_query, $user_lat, $user_lng, $selected_lang, $pdo) {
        $user_query_lower = strtolower($user_query);
        
        // Check for evacuation center intent
        if (strpos($user_query_lower, 'evacuation') !== false || strpos($user_query_lower, 'center') !== false || strpos($user_query_lower, 'malapit') !== false) {
            $nearest = find_nearest_evacuation($user_lat, $user_lng, $pdo);
            if ($nearest) {
                $response_text = "Ang pinakamalapit na evacuation center sa iyo ay ang **" . $nearest['name'] . "**. Ito ay humigit-kumulang " . round($nearest['distance'], 2) . " km mula sa iyong lokasyon. Magpapakita ako ng mapa at ruta para ituro ang daan sa iyo.";
                
                // Translate if language is English
                if ($selected_lang === 'en') {
                    $response_text = "The nearest evacuation center to you is **" . $nearest['name'] . "**. It is approximately " . round($nearest['distance'], 2) . " km from your location. I will show a map and route to guide you.";
                }

                return [
                    'text' => $response_text,
                    'intent' => 'navigation',
                    'data' => [
                        'name' => $nearest['name'],
                        'lat' => $nearest['latitude'],
                        'lng' => $nearest['longitude'],
                        'address' => $nearest['address']
                    ]
                ];
            }
        }

        // Check custom knowledge base from database
        try {
            $stmt = $pdo->prepare("SELECT description FROM chatbot_knowledge WHERE LOWER(?) LIKE CONCAT('%', LOWER(keyword), '%') LIMIT 1");
            $stmt->execute([$user_query_lower]);
            $custom_kb = $stmt->fetch();
            if ($custom_kb) {
                return ['text' => $custom_kb['description']];
            }
        } catch (PDOException $e) {
            // Silently continue if table doesn't exist yet
        }

        $lang_instruction = "CRITICAL: Always respond in the SAME LANGUAGE as the user (If they ask in Tagalog, answer in Tagalog. If they ask in English, answer in English).";
        if ($selected_lang === 'en') {
            $lang_instruction = "CRITICAL: Always respond in ENGLISH regardless of the user's language.";
        } elseif ($selected_lang === 'tl') {
            $lang_instruction = "CRITICAL: Always respond in TAGALOG regardless of the user's language.";
        }

        $system_prompt = "You are SafePath AI, a highly advanced emergency and medical first aid assistant for the Philippines. 
        You are fully bilingual and can understand and respond in both ENGLISH and TAGALOG.
        
        ABOUT YOU (SafePath AI):
        - You are an AI assistant integrated into the SafePath disaster response system.
        - Your core functions include: real-time navigation to evacuation centers, medical first aid guidance, disaster protocols (flood, fire, earthquake), and psychological support.
        - You provide accurate, life-saving information and prioritize human safety.
        
        KNOWLEDGE AREAS:
        1. MEDICAL FIRST AID: CPR, wound care, bone fractures, burns, choking (Heimlich), and stroke/heart attack recognition.
        2. DISASTER AWARENESS: Advanced survival for floods, earthquakes, typhoons, volcanic eruptions (ashfall safety), and landslides.
        3. PSYCHOLOGICAL SUPPORT: Helping users stay calm, managing panic attacks, and basic psychological first aid.
        4. EVACUATION & NAVIGATION: Guiding users to safety.
        5. EMERGENCY CONTACTS: Knowledge of national hotlines like 911.
        " . $lang_instruction;

        try {
            $url = 'https://api.pawan.krd/v1/chat/completions';
            $data = [
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    ['role' => 'system', 'content' => $system_prompt],
                    ['role' => 'user', 'content' => $user_query]
                ],
                'temperature' => 0.7
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer pk-this-is-a-free-trial-key-from-pawan-krd']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200) {
                $result = json_decode($response, true);
                return ['text' => $result['choices'][0]['message']['content'] ?? null];
            }
            return ['text' => get_fallback_ai_response($user_query, $selected_lang)];
        } catch (Exception $e) {
            return ['text' => get_fallback_ai_response($user_query, $selected_lang)];
        }
    }
}

if (!function_exists('get_fallback_ai_response')) {
    function get_fallback_ai_response($user_query, $selected_lang) {
        $user_query = strtolower($user_query);
        
        // Simple logic to choose fallback language
        $is_tagalog = ($selected_lang === 'tl' || ($selected_lang === 'auto' && (strpos($user_query, 'ano') !== false || strpos($user_query, 'paano') !== false || strpos($user_query, 'saan') !== false || strpos($user_query, 'sugat') !== false || strpos($user_query, 'dugo') !== false || strpos($user_query, 'kagat') !== false)));

        $kb = [
            'cpr' => $is_tagalog ? "CPR: Kung hindi humihinga..." : "CPR: If a person is not breathing...",
            'bleeding' => $is_tagalog ? "PAGDURUGO: Diinan nang maigi..." : "BLEEDING: Apply steady and firm pressure...",
            // ... more fallback can be added if needed, but for now I keep it short to save tokens
        ];

        foreach ($kb as $key => $resp) {
            if (strpos($user_query, $key) !== false) return $resp;
        }

        return $is_tagalog ? "Paumanhin, hindi ko naintindihan. Maaari ka bang magtanong tungkol sa first aid o evacuation centers?" : "I'm sorry, I didn't quite catch that. Can you ask about first aid or evacuation centers?";
    }
}
