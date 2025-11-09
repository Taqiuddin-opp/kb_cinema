<?php
session_start();
require_once 'database.php';

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_id'])) {
        $message = "Please login first to book seats.";
    } else {
        $user_id = $_SESSION['user_id'];
        $schedule_id = $_POST['schedule_id'] ?? null;
        $seat_id = $_POST['seat_id'] ?? [];
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $payment_proof = $_FILES['payment_proof'] ?? null;

        if (!$schedule_id || empty($seat_id) || !$full_name || !$phone || !$payment_proof) {
            $message = "Please fill all fields and select seats.";
        } else {
            // Handle proof of payment upload
            $upload_dir = "uploads/proofs/";
            if(!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $proof_name = time() . '_' . basename($payment_proof['name']);
            $proof_tmp = $payment_proof['tmp_name'];
            $proof_path = $upload_dir . $proof_name;
            move_uploaded_file($proof_tmp, $proof_path);

            // Get movie_id and price from schedule
            $stmt = $conn->prepare("SELECT movie_id FROM schedules WHERE schedule_id = ?");
            $stmt->bind_param("i", $schedule_id);
            $stmt->execute();
            $res = $stmt->get_result()->fetch_assoc();
            $movie_id = $res['movie_id'];
            $stmt->close();

            $stmt2 = $conn->prepare("SELECT price FROM movies WHERE movie_id = ?");
            $stmt2->bind_param("i", $movie_id);
            $stmt2->execute();
            $price = $stmt2->get_result()->fetch_assoc()['price'];
            $stmt2->close();

            $total_price = $price * count($seat_id);

            // Insert into receipts
            $stmt3 = $conn->prepare("INSERT INTO receipts (user_id, payment_proof, total_price, created_at) VALUES (?, ?, ?, NOW())");
            $stmt3->bind_param("isd", $user_id, $proof_path, $total_price);
            $stmt3->execute();
            $receipt_id = $stmt3->insert_id;
            $stmt3->close();

            // Insert into bookings
            $stmt4 = $conn->prepare("INSERT INTO bookings (movie_id, user_id, receipt_id, schedule_id) VALUES (?, ?, ?, ?)");
            $stmt4->bind_param("iiii", $movie_id, $user_id, $receipt_id, $schedule_id);
            $stmt4->execute();
            $booking_id = $stmt4->insert_id;
            $stmt4->close();

            // Insert each seat into booking_seats
            $stmt5 = $conn->prepare("INSERT INTO booking_seats (booking_id, seat_id, schedule_id) VALUES (?, ?, ?)");
            foreach ($seat_id as $seat) {
                $stmt5->bind_param("isi", $booking_id, $seat, $schedule_id);
                $stmt5->execute();
            }
            $stmt5->close();

            // Redirect to receipt page
            header("Location: receipt.php?receipt_id=" . $receipt_id);
            exit;
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>KB Cinema - Movie Experience</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    .seat-grid { display: flex; flex-direction: column; gap: 10px; }
    .seat-row { display: flex; justify-content: center; gap: 10px; }
    .seat input { display: none; }
    .seat { 
      width: 40px; height: 40px; text-align:center; line-height:40px; cursor:pointer; border-radius:4px; transition:0.2s;
    }
    .seat.selected { background: #4CAF50; color: #fff; }
    .seat.booked { background: #f44336; color: #fff; cursor: not-allowed; }
  </style>
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
    <h1 class="logo" style="cursor:pointer" onclick="window.location='index.php'">KB Cinema</h1>
    <nav class="main-nav" style="display:flex;gap:20px;align-items:center;">
      <a href="#movies">Movies</a>
      <a href="#schedule">Schedule</a>
      <a href="#seating">Seating</a>
      <a href="#booking">Booking</a>

      <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="admin.php" class="btn">Go to Admin Page</a>
      <?php endif; ?>

      <?php if(!isset($_SESSION['user_id'])): ?>
        <a href="login.php" style="margin-left:auto;">Login</a>
      <?php else: ?>
        <a href="logout.php" style="margin-left:auto;">Logout</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>

<!-- Banner -->
<section id="banner" class="banner">
  <div class="container banner-inner">
    <h2>Experience Movies Like Never Before</h2>
    <p>Premium viewing with state-of-the-art projection and sound</p>
  </div>
</section>

<!-- Movies -->
<section id="movies" class="container section">
    <h2>Now Showing</h2>
    <div class="movie-grid">
    <?php
    $movies_result = $conn->query("
        SELECT DISTINCT m.movie_id, m.movie_title, m.image, m.genre, m.format, m.rating, m.description
        FROM movies m
        JOIN schedules s ON s.movie_id = m.movie_id
        WHERE s.status = 'On going'
        ORDER BY m.movie_title ASC
    ");
    if ($movies_result && $movies_result->num_rows > 0):
        while($movie = $movies_result->fetch_assoc()):
            $title = htmlspecialchars($movie['movie_title']);
            $poster = !empty($movie['image']) ? 'uploads/'.basename($movie['image']) : 'default_poster.jpg';
            $genre = htmlspecialchars($movie['genre']);
            $format = htmlspecialchars($movie['format']);
            $rating = htmlspecialchars($movie['rating']);
            $description = htmlspecialchars($movie['description']);
    ?>
<article class="movie-card">
    <div class="poster">
        <img src="<?= $poster ?>" alt="<?= $title ?>" style="width:100%;height:250px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
    </div>
    <div class="info">
        <h3><?= $title ?></h3>
        <div class="meta"><?= $genre ?> | <?= $format ?> | Rated <?= $rating ?></div>
        <p><?= strlen($description) > 120 ? substr($description, 0, 120) . '...' : $description ?></p>
    </div>
</article>
    <?php endwhile; else: ?>
        <p style="text-align:center;opacity:0.7;">No movies currently available.</p>
    <?php endif; ?>
    </div>
</section>

<!-- Movie Schedule -->
<section id="schedule" class="container section">
  <h2>Movie Schedule</h2>
  <div class="schedule-table-wrapper">
    <table class="schedule-table">
      <thead>
        <tr>
          <th>Movie</th>
          <th>Format</th>
          <th>Show Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $schedule_result = $conn->query("
          SELECT m.movie_title, m.format, s.show_time, s.status
          FROM schedules s
          JOIN movies m ON s.movie_id = m.movie_id
          WHERE s.status = 'On going'
          ORDER BY s.show_time ASC
        ");
        if ($schedule_result && $schedule_result->num_rows > 0):
            while($s = $schedule_result->fetch_assoc()):
        ?>
        <tr>
          <td><?= htmlspecialchars($s['movie_title']) ?></td>
          <td><?= htmlspecialchars($s['format']) ?></td>
          <td><?= date('d M Y, H:i', strtotime($s['show_time'])) ?></td>
          <td><?= htmlspecialchars($s['status']) ?></td>
        </tr>
        <?php endwhile; else: ?>
        <tr>
          <td colspan="4" style="text-align:center;">No upcoming schedules available.</td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Seat Layout -->
<section id="seating" class="container section">
  <h2 style="text-align:center;">Seating Layout</h2>
  <div class="seat-grid-wrapper" style="display:flex;justify-content:center;">
    <form id="seatForm" action="purchase.php" method="POST" enctype="multipart/form-data">
      <div class="seat-grid">
        <?php
        $rows = ['A','B','C','D','E'];
        $cols = 10;
        foreach ($rows as $row) {
            echo '<div class="seat-row">';
            for ($i=1; $i<=$cols; $i++) {
                $seat_id = $row.$i;
                echo '<label class="seat">';
                echo '<input type="checkbox" value="'.$seat_id.'">';
                echo $seat_id;
                echo '</label>';
            }
            echo '</div>';
        }
        ?>
      </div>

      <!-- Total Price Display -->
      <div id="totalPrice" 
     style="
        position: fixed; 
        bottom: 20px; 
        left: 20px; 
        font-size: 24px; 
        font-weight: bold; 
        background: #4CAF50; 
        color: #fff; 
        padding: 15px 30px; 
        border-radius: 12px; 
        box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        z-index: 9999;
     ">
  Total Price: RM 0.00
</div>


      <!-- Booking Info -->
      <div style="margin-top:20px;">
        <label>Select Schedule:</label>
        <select name="schedule_id" required style="width:100%;padding:8px;border-radius:4px;border:1px solid #ccc;">
          <option value="">-- Choose Schedule --</option>
          <?php
          $stmt = $conn->prepare("
            SELECT s.schedule_id, m.movie_title, s.show_time, s.format
            FROM schedules s
            JOIN movies m ON s.movie_id = m.movie_id
            WHERE s.status = 'On Going'
            ORDER BY s.show_time ASC
          ");
          $stmt->execute();
          $result = $stmt->get_result();
          $schedules = $result->fetch_all(MYSQLI_ASSOC);
          $stmt->close();
          foreach($schedules as $schedule):
          ?>
            <option value="<?= $schedule['schedule_id'] ?>"><?= $schedule['movie_title'] ?> - <?= date('d M Y H:i', strtotime($schedule['show_time'])) ?> (<?= $schedule['format'] ?>)</option>
          <?php endforeach; ?>
        </select>

        <div style="margin-top:10px;">
          <label>Full Name</label>
          <input type="text" name="full_name" required style="width:100%;padding:8px;border-radius:4px;border:1px solid #ccc;">
        </div>
        <div style="margin-top:10px;">
          <label>Phone Number</label>
          <input type="text" name="phone" required style="width:100%;padding:8px;border-radius:4px;border:1px solid #ccc;">
        </div>
        <div style="margin-top:10px;">
          <label>Proof of Payment</label>
          <input type="file" name="payment_proof" accept="image/*" required style="width:100%;padding:8px;border-radius:4px;border:1px solid #ccc;">
        </div>

        <div style="text-align:center;margin-top:15px;">
          <img src="uploads/qrcodes/qr_code.jpeg" alt="QR Code" style="width:150px;height:150px;">
        </div>

        <div style="text-align:center;margin-top:15px;">
          <button type="submit" class="btn primary" style="padding:10px 20px;border:none;background:#4CAF50;color:white;border-radius:4px;cursor:pointer;">Confirm Booking</button>
        </div>
      </div>
    </form>
  </div>
</section>

<script>
// Seat price & booked seats
let seatPrice = 0;
const totalPriceDiv = document.getElementById('totalPrice');
const scheduleSelect = document.querySelector('select[name="schedule_id"]');

// Update total price
function updateTotalPrice(){
    const selectedSeats = document.querySelectorAll('.seat input:checked').length;
    totalPriceDiv.textContent = "Total Price: RM " + (seatPrice * selectedSeats).toFixed(2);
}

// Toggle seat selection
document.querySelectorAll('.seat').forEach(seat=>{
    const cb = seat.querySelector('input');
    seat.addEventListener('click', e=>{
        if(cb.disabled) return;
        e.preventDefault();
        cb.checked = !cb.checked;
        seat.classList.toggle('selected', cb.checked);
        updateTotalPrice();
    });
});

// When schedule changes, fetch price and booked seats
scheduleSelect.addEventListener('change', function(){
    const scheduleId = this.value;
    if(!scheduleId) return;

    // Reset seats
    document.querySelectorAll('.seat input').forEach(cb=>{
        cb.checked = false;
        cb.disabled = false;
        cb.parentElement.classList.remove('selected','booked');
    });

    // Fetch price
    fetch('get_schedule_price.php?schedule_id='+scheduleId)
    .then(res=>res.json())
    .then(data=>{
        seatPrice = parseFloat(data.price) || 0;
        updateTotalPrice();
    });

    // Fetch booked seats
    fetch('get_booked_seats.php?schedule_id='+scheduleId)
    .then(res=>res.json())
    .then(bookedSeats=>{
        bookedSeats.forEach(seat=>{
            const cb = document.querySelector('.seat input[value="'+seat+'"]');
            if(cb){
                cb.disabled = true;
                cb.parentElement.classList.add('booked');
            }
        });
        updateTotalPrice();
    });
});

// On form submit, add selected seats as hidden inputs
document.getElementById('seatForm').addEventListener('submit', function(e){
    const selectedSeats = [];
    this.querySelectorAll('.seat input:checked').forEach(cb => selectedSeats.push(cb.value));
    if(selectedSeats.length === 0){
        alert("Please select at least one seat.");
        e.preventDefault();
        return false;
    }
    // Remove old hidden inputs
    this.querySelectorAll('input[name="seat_id[]"][type="hidden"]').forEach(el=>el.remove());
    selectedSeats.forEach(seat=>{
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'seat_id[]';
        input.value = seat;
        this.appendChild(input);
    });
});
</script>

</body>
</html>
