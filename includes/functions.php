<?php
/**
 * Shared helper functions used across the app.
 */

require_once __DIR__ . '/../config/database.php';

/** Escape output for safe HTML display. */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Basic input sanitization for text fields. */
function cleanInput(string $value): string
{
    return trim(strip_tags($value));
}

/** Very simple phone validation - digits, spaces, +, -, () allowed, 7-20 chars. */
function isValidPhone(string $phone): bool
{
    return (bool) preg_match('/^[0-9+\-\s()]{7,20}$/', $phone);
}

function isValidEmail(string $email): bool
{
    return $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidDate(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

/**
 * Build the list of bookable time slots for a given date, based on
 * business_hours and excluding slots already booked (status = confirmed).
 *
 * @return array<string> list of "H:i" times still available
 */
function getAvailableSlots(string $date): array
{
    $pdo = getDbConnection();

    $dayOfWeek = (int) date('w', strtotime($date));

    $stmt = $pdo->prepare('SELECT * FROM business_hours WHERE day_of_week = ? LIMIT 1');
    $stmt->execute([$dayOfWeek]);
    $hours = $stmt->fetch();

    if (!$hours || (int) $hours['is_closed'] === 1) {
        return [];
    }

    $slotMinutes = (int) $hours['slot_minutes'];
    $start = new DateTime($date . ' ' . $hours['open_time']);
    $end   = new DateTime($date . ' ' . $hours['close_time']);

    $allSlots = [];
    while ($start < $end) {
        $allSlots[] = $start->format('H:i');
        $start->modify("+{$slotMinutes} minutes");
    }

    // Remove slots that are already booked.
    $stmt = $pdo->prepare(
        "SELECT appointment_time FROM appointments
         WHERE appointment_date = ? AND status = 'confirmed'"
    );
    $stmt->execute([$date]);
    $booked = array_map(function ($row) {
        return substr($row['appointment_time'], 0, 5); // "H:i:s" -> "H:i"
    }, $stmt->fetchAll());

    // If the date is today, also remove slots already in the past.
    $now = new DateTime();
    $isToday = $date === $now->format('Y-m-d');

    $available = array_values(array_filter($allSlots, function ($slot) use ($booked, $isToday, $date, $now) {
        if (in_array($slot, $booked, true)) {
            return false;
        }
        if ($isToday) {
            $slotTime = new DateTime($date . ' ' . $slot);
            if ($slotTime <= $now) {
                return false;
            }
        }
        return true;
    }));

    return $available;
}

/** Require an authenticated admin session, otherwise redirect to login. */
function requireAdminLogin(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}
