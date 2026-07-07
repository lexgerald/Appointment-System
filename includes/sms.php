<?php
/**
 * SMS sending helper.
 *
 * Ships wired up for Twilio's REST API since it's the most common provider,
 * but sendSms() is the only function the rest of the app calls, so you can
 * swap the internals for any provider (Vonage, Africa's Talking, etc.)
 * without touching admin/, api/, or cron/ code.
 *
 * Set these as real environment variables in production - do not hardcode
 * credentials in this file.
 */

define('SMS_PROVIDER_SID', getenv('TWILIO_SID') ?: '');
define('SMS_PROVIDER_TOKEN', getenv('TWILIO_AUTH_TOKEN') ?: '');
define('SMS_FROM_NUMBER', getenv('TWILIO_FROM_NUMBER') ?: '');

/**
 * Send an SMS message.
 *
 * @return bool true on success, false on failure (check error_log for detail)
 */
function sendSms(string $toNumber, string $message): bool
{
    if (SMS_PROVIDER_SID === '' || SMS_PROVIDER_TOKEN === '' || SMS_FROM_NUMBER === '') {
        error_log('SMS not sent: Twilio credentials are not configured. Set TWILIO_SID, TWILIO_AUTH_TOKEN, TWILIO_FROM_NUMBER.');
        return false;
    }

    $url = "https://api.twilio.com/2010-04-01/Accounts/" . SMS_PROVIDER_SID . "/Messages.json";

    $payload = http_build_query([
        'To'   => $toNumber,
        'From' => SMS_FROM_NUMBER,
        'Body' => $message,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_USERPWD        => SMS_PROVIDER_SID . ':' . SMS_PROVIDER_TOKEN,
        CURLOPT_TIMEOUT        => 10,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        error_log('SMS send failed (cURL error): ' . $curlError);
        return false;
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    }

    error_log("SMS send failed (HTTP {$httpCode}): {$response}");
    return false;
}

/** Build a friendly reminder message for an appointment row. */
function buildReminderMessage(array $appointment): string
{
    $date = date('l, F j', strtotime($appointment['appointment_date']));
    $time = date('g:i A', strtotime($appointment['appointment_time']));
    $name = $appointment['customer_name'];

    return "Hi {$name}, this is a reminder of your appointment on {$date} at {$time}. Reply to reschedule if needed.";
}
