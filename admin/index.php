<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdminLogin();

$pdo = getDbConnection();

$today = date('Y-m-d');
$stmt = $pdo->prepare(
    "SELECT * FROM appointments
     WHERE appointment_date = ? AND status = 'confirmed'
     ORDER BY appointment_time ASC"
);
$stmt->execute([$today]);
$todayAppointments = $stmt->fetchAll();

$countStmt = $pdo->query(
    "SELECT
        SUM(CASE WHEN appointment_date >= CURDATE() AND status = 'confirmed' THEN 1 ELSE 0 END) AS upcoming,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM appointments"
);
$counts = $countStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard · Pro</title>
    <!-- Google Font & embedded CSS for demo -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        /* ---------- global reset & base ---------- */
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
            margin-bottom: 2.4rem;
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

        .admin-header nav span {
            color: #3b5568;
            font-weight: 500;
            background: #f0f5fb;
            padding: 0.4rem 1rem;
            border-radius: 30px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .admin-header nav span::before {
            content: "👤";
            font-size: 1rem;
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

        /* ---------- stats row ---------- */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.8rem;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 28px;
            padding: 1.6rem 1.8rem 1.8rem;
            box-shadow: 0 6px 18px -6px rgba(0, 20, 40, 0.06);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s, box-shadow 0.25s;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -12px rgba(0, 20, 40, 0.15);
        }

        .stat-number {
            font-size: 2.8rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0b1b2f;
            line-height: 1.1;
            margin-bottom: 0.2rem;
        }

        .stat-label {
            font-size: 0.9rem;
            font-weight: 500;
            color: #546a7a;
            letter-spacing: 0.01em;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        /* individual card icons (via pseudo) */
        .stat-card:nth-child(1) .stat-label::before {
            content: "📅";
            font-size: 1.2rem;
        }
        .stat-card:nth-child(2) .stat-label::before {
            content: "✅";
            font-size: 1.2rem;
        }
        .stat-card:nth-child(3) .stat-label::before {
            content: "❌";
            font-size: 1.2rem;
        }

        /* ---------- section heading ---------- */
        section h2 {
            font-size: 1.4rem;
            font-weight: 600;
            color: #0b1b2f;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        section h2::after {
            content: "";
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, #dce5ef, transparent);
            margin-left: 0.5rem;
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
            font-weight: 500;
            color: #0b1b2f;
        }

        .data-table tbody td:last-child {
            border-radius: 0 20px 20px 0;
            color: #546a7a;
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ---------- empty state ---------- */
        section p {
            background: #ffffff;
            padding: 1.8rem 2rem;
            border-radius: 28px;
            color: #546a7a;
            font-size: 1rem;
            box-shadow: 0 4px 12px -4px rgba(0, 20, 40, 0.04);
            border: 1px dashed #cbd8e6;
            display: inline-block;
        }

        /* ---------- responsive ---------- */
        @media (max-width: 640px) {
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
                gap: 0.8rem 1.2rem;
            }
            .stats-row {
                grid-template-columns: 1fr 1fr;
            }
            .stat-number {
                font-size: 2.2rem;
            }
            .data-table thead th,
            .data-table tbody td {
                padding: 0.7rem 0.8rem;
                font-size: 0.85rem;
            }
            .data-table tbody td:last-child {
                max-width: 100px;
            }
        }

        @media (max-width: 420px) {
            .stats-row {
                grid-template-columns: 1fr;
            }
            .admin-header nav {
                flex-wrap: wrap;
            }
        }

        /* ---------- small extra: today date in heading ---------- */
        section h2 span {
            font-weight: 400;
            color: #546a7a;
            font-size: 0.9rem;
            background: #e9eff6;
            padding: 0.2rem 1rem;
            border-radius: 30px;
        }

        /* ---------- table wrapper for overflow ---------- */
        section {
            overflow-x: auto;
        }
    </style>
</head>
<body class="admin-body">

    <!-- header -->
    <header class="admin-header">
        <h1>Dashboard</h1>
        <nav>
            <span>Signed in as <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span>
            <a href="appointments.php">All Appointments</a>
            <a href="logout.php">Log Out</a>
        </nav>
    </header>

    <!-- stats row -->
    <section class="stats-row">
        <div class="stat-card">
            <span class="stat-number"><?= (int) ($counts['upcoming'] ?? 0) ?></span>
            <span class="stat-label">Upcoming</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= (int) ($counts['completed'] ?? 0) ?></span>
            <span class="stat-label">Completed</span>
        </div>
        <div class="stat-card">
            <span class="stat-number"><?= (int) ($counts['cancelled'] ?? 0) ?></span>
            <span class="stat-label">Cancelled</span>
        </div>
    </section>

    <!-- today's appointments -->
    <section>
        <h2>Today's Appointments <span><?= htmlspecialchars($today ?? date('M j, Y')) ?></span></h2>

        <?php if (empty($todayAppointments)): ?>
            <p>✨ No appointments scheduled for today.</p>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($todayAppointments as $appt): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('g:i A', strtotime($appt['appointment_time']))) ?></td>
                            <td><?= htmlspecialchars($appt['customer_name']) ?></td>
                            <td><?= htmlspecialchars($appt['customer_phone']) ?></td>
                            <td><?= htmlspecialchars($appt['notes'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <!-- (optional) small demo note: this is a static preview, PHP vars are placeholders -->
</body>
</html>