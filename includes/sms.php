<?php
// /includes/sms.php
// Termii SMS API client wrapper and phone number normalizer

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';

/**
 * Normalizes a phone number to standard Nigerian international format (e.g. 2348030000000).
 */
function formatPhoneNumber($phone) {
    // Strip all non-digit characters
    $phone = preg_replace('/[^\d]/', '', $phone);
    
    // Remove leading international plus if present (already removed by regex but good practice)
    if (strpos($phone, '+') === 0) {
        $phone = substr($phone, 1);
    }
    
    // Replace leading local zero e.g. 0803... with 234803...
    if (strlen($phone) === 11 && strpos($phone, '0') === 0) {
        $phone = '234' . substr($phone, 1);
    }
    
    // Add 234 if starts with 80, 70, 90, etc. (10 digits)
    if (strlen($phone) === 10 && in_array($phone[0], ['7', '8', '9'])) {
        $phone = '234' . $phone;
    }
    
    return $phone;
}

/**
 * Dispatch result summary SMS via Termii API.
 * Keeps an audit trail in sms_logs. Supports simulation mode if API credentials are empty.
 */
function sendSMS($student_id, $phone, $message, $pdo = null) {
    if (!$pdo) {
        global $pdo;
    }
    
    $clean_phone = formatPhoneNumber($phone);
    
    // 1. Log as pending initially
    $stmt = $pdo->prepare("INSERT INTO sms_logs (student_id, phone, message, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$student_id, $clean_phone, $message]);
    $log_id = $pdo->lastInsertId();
    
    $apiKey = TERMII_API_KEY;
    $senderId = TERMII_SENDER_ID;
    $channel = TERMII_CHANNEL;
    
    // 2. Handle Simulation Mode if API Key is not set
    if (empty($apiKey)) {
        $sim_response = json_encode([
            "message" => "Simulated Successful Transmission. Termii API Key not configured.",
            "status" => "simulated"
        ]);
        
        $stmt_update = $pdo->prepare("
            UPDATE sms_logs 
            SET status = 'sent', termii_message_id = ?, response_payload = ? 
            WHERE id = ?
        ");
        $stmt_update->execute([
            'SIM_' . time() . '_' . rand(1000, 9999),
            $sim_response,
            $log_id
        ]);
        
        return [
            'success' => true,
            'status' => 'sent',
            'message' => 'SMS Simulated successfully',
            'log_id' => $log_id
        ];
    }
    
    // 3. Dispatch Live Termii Request
    $url = "https://api.ng.termii.com/api/sms/send";
    $payload = [
        "to" => $clean_phone,
        "from" => $senderId,
        "sms" => $message,
        "type" => "plain",
        "channel" => $channel,
        "api_key" => $apiKey
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($curl_error) {
        $error_msg = "cURL Network Error: " . $curl_error;
        $stmt_update = $pdo->prepare("UPDATE sms_logs SET status = 'failed', response_payload = ? WHERE id = ?");
        $stmt_update->execute([$error_msg, $log_id]);
        return [
            'success' => false,
            'status' => 'failed',
            'message' => $error_msg,
            'log_id' => $log_id
        ];
    }
    
    $resp_data = json_decode($response, true);
    $status = 'failed';
    $messageId = null;
    
    if ($http_code == 200 && (isset($resp_data['message_id']) || (isset($resp_data['code']) && $resp_data['code'] == 'ok'))) {
        $status = 'sent';
        $messageId = $resp_data['message_id'] ?? 'LIVE_' . time();
    } else {
        // Log detailed error from response
        $status = 'failed';
        $messageId = 'FAIL_' . time();
    }
    
    // 4. Update SMS Logs in Database
    $stmt_update = $pdo->prepare("
        UPDATE sms_logs 
        SET status = ?, termii_message_id = ?, response_payload = ? 
        WHERE id = ?
    ");
    $stmt_update->execute([$status, $messageId, $response, $log_id]);
    
    return [
        'success' => ($status === 'sent'),
        'status' => $status,
        'message_id' => $messageId,
        'response' => $resp_data,
        'log_id' => $log_id
    ];
}
