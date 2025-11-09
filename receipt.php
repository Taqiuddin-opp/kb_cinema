<?php
require_once 'database.php';
session_start();

// Get receipt ID from URL
$receipt_id = $_GET['receipt_id'] ?? null;
if (!$receipt_id) die("No receipt ID provided.");

// Fetch receipt + booking + movie + schedule + user info
$stmt = $conn->prepare("
    SELECT r.*, u.user_name, b.booking_id, m.movie_title, s.show_time
    FROM receipts r
    JOIN users u ON r.user_id = u.user_id
    JOIN bookings b ON b.receipt_id = r.receipt_id
    JOIN movies m ON b.movie_id = m.movie_id
    JOIN schedules s ON b.schedule_id = s.schedule_id
    WHERE r.receipt_id = ?
");
if (!$stmt) die("SQL Error: " . $conn->error);

$stmt->bind_param("i", $receipt_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) die("Receipt not found.");

// Fetch booked seats for this booking
$stmt = $conn->prepare("SELECT seat_id FROM booking_seats WHERE booking_id = ?");
if (!$stmt) die("SQL Error: " . $conn->error);

$stmt->bind_param("i", $data['booking_id']);
$stmt->execute();
$res = $stmt->get_result();
$seats = [];
while ($r = $res->fetch_assoc()) {
    $seats[] = $r['seat_id'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Booking Receipt</title>
<link rel="stylesheet" href="style.css">
<style>
/* Receipt page custom styles using your CSS variables */
.confirmation-body {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    background: var(--bg);
}
.confirmation-box {
    background: var(--card-bg);
    color: var(--text);
    padding: 26px;
    border-radius: 12px;
    width: 560px;
    max-width: 94%;
    text-align: center;
    border: 1px solid var(--muted);
}
.confirmation-box h2 {
    color: var(--accent);
    margin-bottom: 20px;
}
.confirmation-box p {
    margin: 8px 0;
}
.confirmation-box .seats {
    font-weight: bold;
    color: var(--text);
}
.confirmation-box img.payment-proof {
    display: block;
    margin: 10px auto;
    max-width: 180px;
    max-height: 180px;
    border: 1px solid var(--muted);
    border-radius: 4px;
}
.btn-home {
    display: inline-block;
    margin-top: 20px;
    padding: 10px 20px;
    background: var(--accent);
    color: #fff;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
    transition: 0.3s;
}
.btn-home:hover {
    background: var(--accent-600);
}
</style>
</head>
<body>
<div class="confirmation-body">
    <div class="confirmation-box">
        <h2>🎟️ Booking Receipt</h2>
        <p><strong>Customer:</strong> <?= htmlspecialchars($data['user_name']) ?></p>
        <p><strong>Movie:</strong> <?= htmlspecialchars($data['movie_title']) ?></p>
        <p><strong>Show Time:</strong> <?= date('d M Y, H:i', strtotime($data['show_time'])) ?></p>
        <p><strong>Total Paid:</strong> RM <?= number_format($data['total_price'], 2) ?></p>
        <p><strong>Seats:</strong> <span class="seats"><?= implode(', ', $seats) ?></span></p>
        <p><strong>Payment Proof:</strong></p>
        <img class="payment-proof" src="<?= htmlspecialchars($data['payment_proof']) ?>" alt="Payment Proof">
        <a href="index.php" class="btn-home">Go to Homepage</a>
    </div>
</div>
</body>
</html>
