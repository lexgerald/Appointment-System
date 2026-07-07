<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sms.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$name  = cleanInput($input['name'] ?? '');
$phone = cleanInput($input['phone'] ?? '');
$email = cleanInput($input['email'] ?? '');
$date  = cleanInput($input['date'] ?? '');
$time  = cleanInput($input['time'] ?? '');
$notes = cleanInput($input['notes'] ?? '');

$errors = [];
if ($name === '') $errors[] = 'Name is required.';
if (!isValidPhone($phone)) $errors[] = 'A valid phone number is required.';
if (!isValidEmail($email)) $errors[] = 'Email address is invalid.';
if (!isValidDate($date) || $date < date('Y-m-d')) $errors[] = 'Please choose a valid, upcoming date.';
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $errors[] = 'Please choose a valid time slot.';

if ($errors) {
    http_response_code(422);
    echo json_encode(['errors' => $errors]);
    exit;
}

try {
    $pdo = getDbConnection();

    // Re-check the slot is still free right before booking to avoid race conditions.
    $available = getAvailableSlots($date);
    if (!in_array($time, $available, true)) {
        http_response_code(409);
        echo json_encode(['errors' => ['That time slot is no longer available. Please pick another.']]);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO appointments (customer_name, customer_phone, customer_email, appointment_date, appointment_time, notes)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$name, $phone, $email, $date, $time . ':00', $notes]);
    $appointmentId = (int) $pdo->lastInsertId();

    // Best-effort confirmation SMS; booking still succeeds even if this fails.
    $confirmationMessage = "Hi {$name}, your appointment on " . date('l, F j', strtotime($date)) .
        " at " . date('g:i A', strtotime($time)) . " is confirmed. See you then!";
    sendSms($phone, $confirmationMessage);

    echo json_encode([
        'success' => true,
        'appointment_id' => $appointmentId,
        'message' => 'Appointment booked successfully.',
    ]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        http_response_code(409);
        echo json_encode(['errors' => ['That time slot was just booked by someone else. Please pick another.']]);
        exit;
    }
    error_log('book-appointment error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['errors' => ['Could not save your appointment. Please try again.']]);
}
