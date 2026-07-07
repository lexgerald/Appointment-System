<?php
/**
 * Sends SMS reminders for appointments happening tomorrow that haven't
 * had a reminder sent yet. Intended to be run once a day via cron, e.g.:
 *
 *   0 9 * * * /usr/bin/php /path/to/appointment-system/cron/send-reminders.php
 *
 * This script is meant for CLI use only.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sms.php';

$pdo = getDbConnection();

$targetDate = date('Y-m-d', strtotime('+1 day'));

$stmt = $pdo->prepare(
    "SELECT * FROM appointments
     WHERE appointment_date = ? AND status = 'confirmed' AND reminder_sent = 0"
);
$stmt->execute([$targetDate]);
$appointments = $stmt->fetchAll();

echo "Found " . count($appointments) . " appointment(s) for {$targetDate} needing a reminder.\n";

$sent = 0;
$failed = 0;

foreach ($appointments as $appt) {
    $message = buildReminderMessage($appt);
    $ok = sendSms($appt['customer_phone'], $message);

    if ($ok) {
        $update = $pdo->prepare('UPDATE appointments SET reminder_sent = 1 WHERE id = ?');
        $update->execute([$appt['id']]);
        $sent++;
        echo "  Sent reminder to {$appt['customer_name']} ({$appt['customer_phone']})\n";
    } else {
        $failed++;
        echo "  FAILED to send reminder to {$appt['customer_name']} ({$appt['customer_phone']}) - see error log\n";
    }
}

echo "Done. Sent: {$sent}, Failed: {$failed}\n";
