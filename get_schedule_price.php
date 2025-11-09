<?php
require_once 'database.php';
$schedule_id = intval($_GET['schedule_id'] ?? 0);
if(!$schedule_id){ echo json_encode(['price'=>0]); exit; }

$stmt = $conn->prepare("
    SELECT m.price 
    FROM movies m
    JOIN schedules s ON s.movie_id = m.movie_id
    WHERE s.schedule_id = ?
");
$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode(['price' => $res['price'] ?? 0]);
?>
