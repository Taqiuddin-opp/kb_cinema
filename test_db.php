<?php
require_once 'database.php';

$result = $conn->query("SELECT * FROM movies");
if (!$result) {
  die("Query failed: " . $conn->error);
}

while ($row = $result->fetch_assoc()) {
  echo $row['movie_title'] . "<br>";
}
?>
