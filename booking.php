<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book an Appointment</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="booking-wrap">
        <h1>📅 Book an Appointment</h1>
        <p class="subtitle">Pick a date and time that works for you.</p>

        <div id="form-alert" class="alert" hidden></div>

        <form id="booking-form" novalidate>
            <div class="form-row">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required />
            </div>

            <div class="form-row">
                <label for="time">Time</label>
                <select id="time" name="time" required disabled>
                    <option value="">Select a date first</option>
                </select>
            </div>

            <div class="form-row">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g. Jane Cooper" />
            </div>

            <div class="form-row">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="+1 555 123 4567" required />
                <span class="hint">Include country code if outside US</span>
            </div>

            <div class="form-row">
                <label for="email">Email (optional)</label>
                <input type="email" id="email" name="email" placeholder="jane@example.com" />
            </div>

            <div class="form-row">
                <label for="notes">Notes (optional)</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Any special requests?"></textarea>
            </div>

            <button type="submit" id="submit-btn">✓ Book Appointment</button>
        </form>
    </main>

    <script src="assets/js/booking.js"></script>
</body>
</html>
