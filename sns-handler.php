<?php

// CONFIGURE THIS
$mauticBaseUrl = getenv('MAUTIC_BASE_URL') ?: 'https://mailer.imerzn.com';
$mauticUsername = getenv('MAUTIC_USERNAME') ?: 'api-access';
$mauticPassword = getenv('MAUTIC_PASSWORD') ?: '##Im112358!';
$logFile = getenv('BOUNCE_LOG_PATH') ?: '/var/log/bounce-hook.log';

// Helper: write to log
function writeLog($message) {
    global $logFile;
    error_log("[" . date('c') . "] $message\n", 3, $logFile);
}

// Read raw SNS POST
$rawPost = file_get_contents('php://input');
$data = json_decode($rawPost, true);

if (!$data) {
    writeLog(" Invalid JSON received");
    http_response_code(400);
    exit('Invalid JSON');
}

// Confirm SNS subscription
if ($data['Type'] === 'SubscriptionConfirmation' && isset($data['SubscribeURL'])) {
    file_get_contents($data['SubscribeURL']);
    writeLog(" SNS subscription confirmed: " . $data['SubscribeURL']);
    http_response_code(200);
    exit('Subscription confirmed');
}

// Process SES bounce notification
if ($data['Type'] === 'Notification') {
    $msg = json_decode($data['Message'], true);

    if ($msg && $msg['notificationType'] === 'Bounce') {
        foreach ($msg['bounce']['bouncedRecipients'] as $recipient) {
            $email = $recipient['emailAddress'];
            writeLog("📨 Processing bounce for: $email");

            // Lookup contact
            $searchUrl = "$mauticBaseUrl/api/contacts?search=" . urlencode($email);
            $ch = curl_init($searchUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERPWD, "$mauticUsername:$mauticPassword");
            $resp = curl_exec($ch);
            curl_close($ch);

            $result = json_decode($resp, true);
            writeLog("🔍 Search response: " . json_encode($result));

            if (!empty($result['contacts'])) {
                $id = array_key_first($result['contacts']);
                writeLog(" Found contact ID $id for $email");

                // Mark DNC
                $dncUrl = "$mauticBaseUrl/api/contacts/$id/dnc/email/add";
                $dncData = json_encode(['reason' => 1, 'channel' => 'email']);
                $ch = curl_init($dncUrl);
                curl_setopt_array($ch, [
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => $dncData,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_USERPWD => "$mauticUsername:$mauticPassword",
                ]);
                $dncResp = curl_exec($ch);
                curl_close($ch);
                writeLog("🛑 DNC API response: $dncResp");

                // Update custom field is_bounced = true
                $updateUrl = "$mauticBaseUrl/api/contacts/$id/edit";
                $updateData = json_encode(['is_bounced' => true]);
                $ch = curl_init($updateUrl);
                curl_setopt_array($ch, [
                    CURLOPT_CUSTOMREQUEST => 'PATCH',
                    CURLOPT_POSTFIELDS => $updateData,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_USERPWD => "$mauticUsername:$mauticPassword",
                ]);
                $updateResp = curl_exec($ch);
                curl_close($ch);
                writeLog("🧾 Custom field update response: $updateResp");

                writeLog(" Bounce marked for contact ID $id ($email)");
            } else {
                writeLog("❌ Contact not found for $email");
            }
        }
    } else {
        writeLog("ℹ️ Notification received but not a bounce");
    }
}

http_response_code(200);
echo "OK";