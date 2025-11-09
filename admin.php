<?php
session_start();
require_once "database.php";

// Redirect if not admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}

// Handle Add Movie
if (isset($_POST['add_movie'])) {
    $title = $_POST['title'];
    $genre = $_POST['genre'];
    $format = $_POST['format'];
    $rating = $_POST['rating'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $show_time = $_POST['show_time'];
    $hall = $_POST['hall'];

    // Handle poster upload
    $poster_name = $_FILES['poster']['name'];
    $poster_tmp = $_FILES['poster']['tmp_name'];
    $poster_path = "uploads/" . time() . "_" . basename($poster_name);
    move_uploaded_file($poster_tmp, $poster_path);

    // Insert into movies table
    $stmt = $conn->prepare("INSERT INTO movies (movie_title, genre, format, rating, description, price, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssds", $title, $genre, $format, $rating, $description, $price, $poster_path);
    $stmt->execute();
    $movie_id = $stmt->insert_id;
    $stmt->close();

    // Insert schedule with hall
    $stmt2 = $conn->prepare("INSERT INTO schedules (movie_id, show_time, hall, status, format) VALUES (?, ?, ?, 'On going', ?)");
    $stmt2->bind_param("isss", $movie_id, $show_time, $hall, $format);
    $stmt2->execute();
    $stmt2->close();

    $msg = "Movie added successfully with price, description, poster, hall, and schedule!";
}

// Handle Remove Movie
if (isset($_POST['remove_movie'])) {
    $movie_id = $_POST['movie_id'];
    $stmt = $conn->prepare("DELETE FROM movies WHERE movie_id=?");
    $stmt->bind_param("i", $movie_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Movie removed successfully!";
}

// Handle Update Schedule
if (isset($_POST['update_schedule'])) {
    $schedule_id = $_POST['schedule_id'];
    $show_time = $_POST['show_time'];
    $status = $_POST['status'];
    $hall = $_POST['hall'];
    $stmt = $conn->prepare("UPDATE schedules SET show_time=?, hall=?, status=? WHERE schedule_id=?");
    $stmt->bind_param("sssi", $show_time, $hall, $status, $schedule_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Schedule updated successfully!";
}

// Fetch movies for dropdowns
$movies = $conn->query("SELECT * FROM movies ORDER BY movie_title ASC");

// Fetch schedules for update
$schedules = $conn->query("SELECT s.schedule_id, m.movie_title, s.show_time, s.hall, s.status 
                           FROM schedules s 
                           JOIN movies m ON s.movie_id = m.movie_id 
                           ORDER BY s.show_time ASC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>KB Cinema - Admin</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
  <div class="container header-inner">
      <div class="logo">KB Cinema Admin</div>
      <nav class="main-nav">
          <a href="index.php">Home</a>
          <a href="logout.php">Logout</a>
      </nav>
  </div>
</header>

<div class="container section">

<?php if(isset($msg)) echo '<p style="color:#00ff99;text-align:center">'.$msg.'</p>'; ?>

<!-- Add Movie -->
<div class="booking-form">
    <h2>Add Movie</h2>
    <form method="post" enctype="multipart/form-data">
        <div class="form-row">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" required>
            </div>
            <div class="form-group">
                <label>Genre</label>
                <input type="text" name="genre" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Format</label>
                <input type="text" name="format" required>
            </div>
            <div class="form-group">
                <label>Rating</label>
                <input type="text" name="rating" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Description</label>
                <input type="text" name="description" required>
            </div>
            <div class="form-group">
                <label>Poster</label>
                <input type="file" name="poster" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Price (RM)</label>
                <input type="number" step="0.01" name="price" required>
            </div>
            <div class="form-group">
                <label>Show Date & Time</label>
                <input type="datetime-local" name="show_time" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Hall</label>
                <input type="text" name="hall" required>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn primary" type="submit" name="add_movie">Add Movie</button>
        </div>
    </form>
</div>

<!-- Remove Movie -->
<div class="booking-form" style="margin-top:30px">
    <h2>Remove Movie</h2>
    <form method="post">
        <div class="form-group">
            <label>Select Movie</label>
            <select name="movie_id" required>
                <option value="">-- Choose Movie --</option>
                <?php while($row = $movies->fetch_assoc()): ?>
                    <option value="<?= $row['movie_id'] ?>"><?= $row['movie_title'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-actions">
            <button class="btn primary" type="submit" name="remove_movie">Remove Movie</button>
        </div>
    </form>
</div>

<!-- Update Schedule -->
<div class="booking-form" style="margin-top:30px">
    <h2>Update Schedule</h2>
    <form method="post">
        <div class="form-group">
            <label>Select Schedule</label>
            <select name="schedule_id" required>
                <option value="">-- Choose Schedule --</option>
                <?php while($row = $schedules->fetch_assoc()): ?>
                    <option value="<?= $row['schedule_id'] ?>">
                        <?= $row['movie_title'] ?> | <?= $row['show_time'] ?> | Hall: <?= $row['hall'] ?> | <?= $row['status'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Show Time</label>
                <input type="datetime-local" name="show_time" required>
            </div>
            <div class="form-group">
                <label>Hall</label>
                <input type="text" name="hall" required>
            </div>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <option value="On going">On going</option>
                <option value="Done">Done</option>
            </select>
        </div>
        <div class="form-actions">
            <button class="btn primary" type="submit" name="update_schedule">Update Schedule</button>
        </div>
    </form>
</div>

</div>
</body>
</html>
