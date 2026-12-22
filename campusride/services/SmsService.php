<?php

function sendTripStartLocationSms(PDO $pdo, int $tripId): array
{
    $stmt = $pdo->prepare(
        "SELECT t.id, t.driver_id, u.phone
         FROM trips t
         JOIN drivers d ON d.id = t.driver_id
         LEFT JOIN campusride_users u ON u.id = d.user_id
         WHERE t.id = ?
         LIMIT 1"
    );
    $stmt->execute([$tripId]);
    $trip = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trip) {
        return ['success' => false, 'message' => 'Trip not found.', 'duplicate' => false];
    }

    $driverId = (int)$trip['driver_id'];
    $phone = trim((string)($trip['phone'] ?? ''));
    $pdo->beginTransaction();

    try {
        $logStmt = $pdo->prepare(
            "SELECT id, status
             FROM sms_notifications
             WHERE trip_id = ? AND event_type = 'trip_start_gps'
             LIMIT 1
             FOR UPDATE"
        );
        $logStmt->execute([$tripId]);
        $existing = $logStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $pdo->commit();
            return [
                'success' => $existing['status'] === 'sent',
                'message' => 'SMS notification was already handled for this trip.',
                'duplicate' => true
            ];
        }

        $accountSid = trim((string)getenv('TWILIO_ACCOUNT_SID'));
        $authToken = trim((string)getenv('TWILIO_AUTH_TOKEN'));
        $fromNumber = trim((string)getenv('TWILIO_FROM_NUMBER'));

        if ($phone === '' || $accountSid === '' || $authToken === '' || $fromNumber === '') {
            $insert = $pdo->prepare(
                "INSERT INTO sms_notifications
                    (trip_id, driver_id, event_type, phone, provider, status)
                 VALUES (?, ?, 'trip_start_gps', ?, 'twilio', 'skipped')"
            );
            $insert->execute([$tripId, $driverId, $phone ?: null]);
            $pdo->commit();
            return [
                'success' => false,
                'message' => 'SMS notification was skipped because provider configuration or phone number is unavailable.',
                'duplicate' => false
            ];
        }

        $insert = $pdo->prepare(
            "INSERT INTO sms_notifications
                (trip_id, driver_id, event_type, phone, provider, status)
             VALUES (?, ?, 'trip_start_gps', ?, 'twilio', 'failed')"
        );
        $insert->execute([$tripId, $driverId, $phone]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SMS notification log failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'SMS notification could not be recorded.', 'duplicate' => false];
    }

    $normalizedPhone = $phone;
    if (strpos($normalizedPhone, '+') !== 0) {
        $digits = preg_replace('/\D/', '', $normalizedPhone);
        $countryCode = trim((string)getenv('SMS_DEFAULT_COUNTRY_CODE'));
        $countryCode = $countryCode !== '' ? $countryCode : '+91';
        $normalizedPhone = (strpos($countryCode, '+') === 0 ? '' : '+') .
            $countryCode . $digits;
    }
    $message = 'CampusRide: Your bus trip has started. Please enable GPS/location on your phone and allow location access on the CampusRide tracking page to share your live bus location.';

    $result = ['success' => false, 'message' => 'SMS provider request failed.', 'provider_message_sid' => null];
    if (!function_exists('curl_init')) {
        return $result;
    }

    $curl = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($accountSid) . '/Messages.json');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'To' => $normalizedPhone,
            'From' => $fromNumber,
            'Body' => $message
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERPWD => $accountSid . ':' . $authToken,
    ]);
    $body = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    $providerData = is_string($body) ? json_decode($body, true) : null;
    $messageSid = is_array($providerData) ? ($providerData['sid'] ?? null) : null;
    $wasSent = $httpCode >= 200 && $httpCode < 300 && is_string($messageSid) && $messageSid !== '';

    try {
        $update = $pdo->prepare(
            "UPDATE sms_notifications
             SET status = ?, provider_message_sid = ?, attempted_at = CURRENT_TIMESTAMP
             WHERE trip_id = ? AND event_type = 'trip_start_gps'"
        );
        $update->execute([$wasSent ? 'sent' : 'failed', $wasSent ? $messageSid : null, $tripId]);
    } catch (PDOException $e) {
        error_log('SMS notification status update failed: ' . $e->getMessage());
    }

    return [
        'success' => $wasSent,
        'message' => $wasSent ? 'SMS notification sent.' : 'SMS provider did not confirm delivery.',
        'provider_message_sid' => $wasSent ? $messageSid : null
    ];
}
