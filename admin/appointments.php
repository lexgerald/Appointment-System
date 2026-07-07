<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdminLogin();

$pdo = getDbConnection();

// Handle status updates (cancel / mark completed).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'], $_POST['action'])) {
    $id = (int) $_POST['appointment_id'];
    $action = $_POST['action'];

    if (in_array($action, ['cancel', 'complete'], true)) {
        $newStatus = $action === 'cancel' ? 'cancelled' : 'completed';
        $stmt = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $id]);
    }
    header('Location: appointments.php' . (isset($_GET['date']) ? '?date=' . urlencode($_GET['date']) : ''));
    exit;
}

$filterDate = $_GET['date'] ?? '';
if ($filterDate !== '' && isValidDate($filterDate)) {
    $stmt = $pdo->prepare('SELECT * FROM appointments WHERE appointment_date = ? ORDER BY appointment_time ASC');
    $stmt->execute([$filterDate]);
} else {
    $filterDate = '';
    $stmt = $pdo->query('SELECT * FROM appointments ORDER BY appointment_date DESC, appointment_time ASC LIMIT 200');
}
$appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Appointments · Pro</title>
    <!-- Google Font & embedded CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        /* ---------- reset & base ---------- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body.admin-body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f2f6fc;
            padding: 2rem 2rem 3rem;
            min-height: 100vh;
            color: #0b1b2f;
        }

        /* ---------- header ---------- */
        .admin-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            padding: 1.2rem 2.2rem;
            border-radius: 28px;
            box-shadow: 0 6px 18px -6px rgba(0, 20, 40, 0.08);
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .admin-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0b1b2f;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-header h1::before {
            content: "📋";
            font-size: 1.6rem;
        }

        .admin-header nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1.2rem 1.8rem;
            font-size: 0.95rem;
        }

        .admin-header nav a {
            color: #1f3a55;
            text-decoration: none;
            font-weight: 500;
            padding: 0.4rem 0.2rem;
            border-bottom: 2px solid transparent;
            transition: 0.2s;
        }

        .admin-header nav a:hover {
            border-bottom-color: #2b7be4;
            color: #0b1b2f;
        }

        .admin-header nav a:last-child {
            color: #b3362a;
            background: #fee9e7;
            padding: 0.4rem 1.2rem;
            border-radius: 40px;
            border-bottom: none;
            font-weight: 600;
        }

        .admin-header nav a:last-child:hover {
            background: #fad4cf;
            color: #8a2a1f;
        }

        /* ---------- filter form ---------- */
        .filter-form {
            background: #ffffff;
            padding: 1.2rem 2rem;
            border-radius: 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 1rem 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 14px -6px rgba(0, 20, 40, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .filter-form label {
            font-weight: 500;
            color: #1f3447;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .filter-form label::before {
            content: "📅";
            font-size: 1.1rem;
        }

        .filter-form input[type="date"] {
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            padding: 0.6rem 1rem;
            border: 1.5px solid #e1e9f0;
            border-radius: 30px;
            background: #fafcff;
            color: #0b1b2f;
            outline: none;
            transition: 0.2s;
            min-width: 160px;
        }

        .filter-form input[type="date"]:focus {
            border-color: #2b7be4;
            box-shadow: 0 0 0 4px rgba(43, 123, 228, 0.08);
        }

        .filter-form button {
            background: #0b1b2f;
            color: #fff;
            border: none;
            border-radius: 40px;
            padding: 0.6rem 1.8rem;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: 0.2s;
            box-shadow: 0 4px 12px -6px rgba(11, 27, 47, 0.2);
        }

        .filter-form button:hover {
            background: #1f3a55;
            transform: translateY(-2px);
        }

        .filter-form a {
            color: #2b7be4;
            font-weight: 500;
            text-decoration: none;
            padding: 0.3rem 0.8rem;
            border-radius: 30px;
            background: #eef4fb;
            transition: 0.2s;
            font-size: 0.9rem;
        }

        .filter-form a:hover {
            background: #dce8f7;
            color: #0b1b2f;
        }

        /* ---------- data table ---------- */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            background: transparent;
        }

        .data-table thead th {
            text-align: left;
            padding: 0.8rem 1.2rem;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #546a7a;
            background: #e9eff6;
            border-radius: 16px 16px 8px 8px;
        }

        .data-table tbody tr {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 12px -4px rgba(0, 20, 40, 0.04);
            transition: 0.2s;
        }

        .data-table tbody tr:hover {
            box-shadow: 0 8px 20px -8px rgba(0, 20, 40, 0.12);
            transform: scale(1.005);
        }

        .data-table tbody td {
            padding: 1rem 1.2rem;
            border: none;
            font-size: 0.95rem;
            color: #1f3447;
            vertical-align: middle;
        }

        .data-table tbody td:first-child {
            border-radius: 20px 0 0 20px;
        }

        .data-table tbody td:last-child {
            border-radius: 0 20px 20px 0;
        }

        /* ---------- status badges ---------- */
        .status-badge {
            display: inline-block;
            padding: 0.25rem 1rem;
            border-radius: 40px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            letter-spacing: 0.02em;
            background: #e9eff6;
            color: #3b5568;
        }

        .status-badge.status-confirmed {
            background: #dce8f7;
            color: #1f4a8a;
        }

        .status-badge.status-completed {
            background: #e0f0e5;
            color: #1b6b3e;
        }

        .status-badge.status-cancelled {
            background: #fee9e7;
            color: #b3362a;
        }

        /* ---------- action buttons ---------- */
        .data-table td form {
            display: inline-block;
            margin-right: 0.3rem;
        }

        .data-table td form button {
            font-family: 'Inter', sans-serif;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.35rem 1rem;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            transition: 0.2s;
            background: #eef4fb;
            color: #1f3a55;
        }

        .data-table td form button:hover {
            background: #dce8f7;
            transform: translateY(-1px);
        }

        .data-table td form .btn-danger {
            background: #fee9e7;
            color: #b3362a;
        }

        .data-table td form .btn-danger:hover {
            background: #fad4cf;
            color: #8a2a1f;
        }

        .data-table td form:last-child {
            margin-right: 0;
        }

        /* ---------- empty state ---------- */
        .data-table tbody td[colspan] {
            text-align: center;
            padding: 2.5rem 1.2rem;
            color: #6b8294;
            font-style: italic;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 12px -4px rgba(0, 20, 40, 0.04);
        }

        /* ---------- responsive ---------- */
        @media (max-width: 768px) {
            body.admin-body {
                padding: 1rem 1rem 2rem;
            }
            .admin-header {
                flex-direction: column;
                align-items: stretch;
                gap: 0.8rem;
                padding: 1.2rem 1.5rem;
            }
            .admin-header nav {
                justify-content: center;
            }
            .filter-form {
                flex-direction: column;
                align-items: stretch;
                padding: 1.2rem 1.5rem;
            }
            .filter-form input[type="date"] {
                width: 100%;
            }
            .filter-form button,
            .filter-form a {
                align-self: flex-start;
            }
            .data-table thead {
                display: none;
            }
            .data-table tbody tr {
                display: block;
                padding: 0.8rem 1rem;
                margin-bottom: 0.8rem;
                border-radius: 20px;
            }
            .data-table tbody td {
                display: flex;
                justify-content: space-between;
                padding: 0.4rem 0.2rem;
                border: none;
                border-radius: 0 !important;
                font-size: 0.9rem;
            }
            .data-table tbody td:first-child {
                border-radius: 0 !important;
            }
            .data-table tbody td:last-child {
                border-radius: 0 !important;
            }
            .data-table tbody td::before {
                content: attr(data-label);
                font-weight: 600;
                color: #546a7a;
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                margin-right: 0.5rem;
            }
            .data-table tbody td[colspan] {
                display: block;
                text-align: center;
            }
            .data-table tbody td[colspan]::before {
                display: none;
            }
            .data-table td form {
                display: inline-block;
            }
        }

        @media (max-width: 480px) {
            .admin-header h1 {
                font-size: 1.4rem;
            }
            .filter-form label {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body class="admin-body">

    <header class="admin-header">
        <h1>Appointments</h1>
        <nav>
            <a href="index.php">Dashboard</a>
            <a href="logout.php">Log Out</a>
        </nav>
    </header>

    <!-- filter form -->
    <form method="get" class="filter-form">
        <label for="date">Filter by date</label>
        <input type="date" id="date" name="date" value="<?= htmlspecialchars($filterDate ?? '') ?>">
        <button type="submit">Filter</button>
        <?php if (!empty($filterDate)): ?>
            <a href="appointments.php">Clear</a>
        <?php endif; ?>
    </form>

    <!-- appointments table -->
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($appointments)): ?>
                <?php foreach ($appointments as $appt): ?>
                    <tr>
                        <td data-label="Date"><?= htmlspecialchars($appt['appointment_date'] ?? '—') ?></td>
                        <td data-label="Time"><?= htmlspecialchars(date('g:i A', strtotime($appt['appointment_time'] ?? 'now'))) ?></td>
                        <td data-label="Customer"><?= htmlspecialchars($appt['customer_name'] ?? '—') ?></td>
                        <td data-label="Phone"><?= htmlspecialchars($appt['customer_phone'] ?? '—') ?></td>
                        <td data-label="Email"><?= htmlspecialchars($appt['customer_email'] ?? '—') ?></td>
                        <td data-label="Status">
                            <span class="status-badge status-<?= htmlspecialchars($appt['status'] ?? '') ?>">
                                <?= htmlspecialchars($appt['status'] ?? 'unknown') ?>
                            </span>
                        </td>
                        <td data-label="Actions">
                            <?php if (($appt['status'] ?? '') === 'confirmed'): ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="appointment_id" value="<?= (int) ($appt['id'] ?? 0) ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit">Mark Done</button>
                                </form>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="appointment_id" value="<?= (int) ($appt['id'] ?? 0) ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn-danger">Cancel</button>
                                </form>
                            <?php else: ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No appointments found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>