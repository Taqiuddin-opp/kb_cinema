<?php
session_start();
require_once 'database.php';

$message = "";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Please login first to book tickets.");
}

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_id = $_SESSION['user_id'];
    $schedule_id = intval($_POST['schedule_id'] ?? 0);
    $seat_id = $_POST['seat_id'] ?? [];
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $payment_proof = $_FILES['payment_proof'] ?? null;

    // Validation
    if (!$schedule_id || empty($seat_id) || !$full_name || !$phone || !$payment_proof) {
        $message = "Please fill all fields and select at least one seat.";
    } else {

        // Upload proof of payment
        $upload_dir = "uploads/proofs/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $proof_name = time() . "_" . basename($payment_proof['name']);
        $proof_path = $upload_dir . $proof_name;
        if (!move_uploaded_file($payment_proof['tmp_name'], $proof_path)) {
            die("Failed to upload payment proof.");
        }

        // Get movie_id and price from schedule
        $stmt = $conn->prepare("
            SELECT m.movie_id, m.price 
            FROM schedules s 
            JOIN movies m ON s.movie_id = m.movie_id 
            WHERE s.schedule_id = ?
        ");
        if (!$stmt) die("Prepare failed (get movie & price): " . $conn->error);
        $stmt->bind_param("i", $schedule_id);
        $stmt->execute();
        $movie_data = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$movie_data) die("Invalid schedule selected.");
        $movie_id = $movie_data['movie_id'];
        $price = $movie_data['price'];

        // Calculate total price
        $total_price = $price * count($seat_id);

        // Insert into receipts
        $stmt = $conn->prepare("
            INSERT INTO receipts (user_id, payment_proof, total_price, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        if (!$stmt) die("Prepare failed (insert receipt): " . $conn->error);
        $stmt->bind_param("isd", $user_id, $proof_path, $total_price);
        $stmt->execute();
        $receipt_id = $stmt->insert_id;
        $stmt->close();

        // Convert seat array to comma-separated string for bookings table
        $seat_list = implode(',', $seat_id);

        // Insert into bookings (with seat_id)
        $stmt = $conn->prepare("
            INSERT INTO bookings (movie_id, user_id, receipt_id, schedule_id, seat_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        if (!$stmt) die("Prepare failed (insert booking): " . $conn->error);
        $stmt->bind_param("iiiis", $movie_id, $user_id, $receipt_id, $schedule_id, $seat_list);
        $stmt->execute();
        $booking_id = $stmt->insert_id;
        $stmt->close();


         // Insert into booking_seats (with seat_id)
        // Convert selected seats array to comma-separated string
$seat_string = implode(',', $seat_id);

// Insert all seats as a single string into booking_seats
$stmt = $conn->prepare("
    INSERT INTO booking_seats (booking_id, seat_id, schedule_id)
    VALUES (?, ?, ?)
");
if (!$stmt) die("Prepare failed (insert seats): " . $conn->error);

$stmt->bind_param("ssi", $booking_id, $seat_string, $schedule_id);
$stmt->execute();
$stmt->close();


        // Redirect to receipt
        header("Location: receipt.php?receipt_id=" . $receipt_id);
        exit;
    }
}

// Fetch schedules for dropdown
$schedules = $conn->query("
    SELECT s.schedule_id, m.movie_title, s.show_time, s.format
    FROM schedules s
    JOIN movies m ON s.movie_id = m.movie_id
    WHERE s.status = 'On going'
    ORDER BY s.show_time ASC
");

// Fetch booked seats for selected schedule
$selected_schedule_id = $_POST['schedule_id'] ?? 0;
$booked_seats = [];
if ($selected_schedule_id) {
    $res = $conn->query("SELECT seat_id FROM booking_seats WHERE schedule_id = " . intval($selected_schedule_id));
    while($row = $res->fetch_assoc()) $booked_seats[] = $row['seat_id'];
}

$rows = ['A','B','C','D','E'];
$cols = 10;

?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>KB Cinema - Book Tickets</title>
<link rel="stylesheet" href="style.css">
<style>
.seat-grid { display:flex; flex-direction:column; gap:10px; margin-bottom:20px; }
.seat-row { display:flex; justify-content:center; gap:10px; }
.seat input { display:none; }
.seat { width:40px; height:40px; text-align:center; line-height:40px; cursor:pointer; border-radius:4px; background:#ccc; }
.seat.booked { background:#f44336; color:#fff; cursor:not-allowed; }
.seat.selected { background:#4CAF50; color:#fff; }

/* Total price bottom-left */
#total-price {
    position: fixed; bottom: 20px; left: 20px;
    background: #222; color: #fff;
    padding: 10px 15px; border-radius: 10px;
    font-size: 18px; font-weight: bold;
}
</style>
</head>
<body>

<h2 style="text-align:center;">Select Your Seats</h2>
<form method="POST" enctype="multipart/form-data" onsubmit="return validateSeats();">

<div class="seat-grid">
<?php foreach($rows as $row): ?>
    <div class="seat-row">
    <?php for($i=1; $i<=$cols; $i++):
        $seat = $row.$i;
        $is_booked = in_array($seat, $booked_seats);
    ?>
        <label class="seat <?= $is_booked ? 'booked' : '' ?>">
            <input type="checkbox" name="seat_id[]" value="<?= $seat ?>" <?= $is_booked ? 'disabled' : '' ?>>
            <?= $seat ?>
        </label>
    <?php endfor; ?>
    </div>
<?php endforeach; ?>
</div>

<!-- Schedule Dropdown -->
<div style="text-align:center; margin-bottom:15px;">
    <label>Select Schedule</label>
    <select name="schedule_id" required>
        <option value="">-- Choose Schedule --</option>
        <?php while($s = $schedules->fetch_assoc()): ?>
            <option value="<?= $s['schedule_id'] ?>">
                <?= $s['movie_title'] ?> | <?= date('d M Y H:i', strtotime($s['show_time'])) ?> (<?= $s['format'] ?>)
            </option>
        <?php endwhile; ?>
    </select>
</div>

<!-- User Info -->
<div style="text-align:center; margin-bottom:15px;">
    <input type="text" name="full_name" placeholder="Full Name" required>
    <input type="text" name="phone" placeholder="Phone Number" required>
    <input type="file" name="payment_proof" accept="image/*" required>
</div>

<div style="text-align:center;">
    <button type="submit">Confirm Booking</button>
</div>

<?php if($message): ?>
<p style="color:red;text-align:center;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

</form>

<!-- Total price display -->
<div id="total-price">Total: RM 0.00</div>

<script>
function validateSeats(){
    const checkboxes = document.querySelectorAll('input[name="seat_id[]"]:checked');
    if(checkboxes.length === 0){
        alert('Please select at least one seat!');
        return false;
    }
    return true;
}

// Toggle seat selection
document.querySelectorAll('.seat').forEach(label=>{
    const checkbox = label.querySelector('input');
    if(!checkbox.disabled){
        label.addEventListener('click', ()=>{
            if(checkbox.checked){
                label.classList.remove('selected');
            } else {
                label.classList.add('selected');
            }
            updateTotalPrice();
        });
    }
});

// Update total price dynamically
const pricePerTicket = <?= isset($price) ? $price : 14 ?>;
const totalPriceDisplay = document.getElementById('total-price');
function updateTotalPrice(){
    const checkedSeats = document.querySelectorAll('input[name="seat_id[]"]:checked');
    const total = checkedSeats.length * pricePerTicket;
    totalPriceDisplay.textContent = "Total: RM " + total.toFixed(2);
}
</script>

</body>
</html>
