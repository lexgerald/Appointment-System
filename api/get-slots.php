<?php
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$date = $_GET['date'] ?? '';

if ($date === '' || !isValidDate($date)) {
    http_response_code(400);
    echo json_encode(['error' => 'A valid date (YYYY-MM-DD) is required.']);
    exit;
}

if ($date < date('Y-m-d')) {
    echo json_encode(['date' => $date, 'slots' => []]);
    exit;
}

try {
    $slots = getAvailableSlots($date);
    echo json_encode(['date' => $date, 'slots' => $slots]);
} catch (Throwable $e) {
    error_log('get-slots error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load slots.']);
}
