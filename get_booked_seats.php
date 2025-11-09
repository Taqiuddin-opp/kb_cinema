<?php
require_once 'database.php';
$schedule_id = intval($_GET['schedule_id'] ?? 0);
if(!$schedule_id){ echo json_encode([]); exit; }

$stmt = $conn->prepare("SELECT seat_id FROM booking_seats WHERE schedule_id = ?");
$stmt->bind_param("i", $schedule_id);
$stmt->execute();
$res = $stmt->get_result();
$booked = [];
while($row = $res->fetch_assoc()) $booked[] = $row['seat_id'];
$stmt->close();
echo json_encode($booked);
?>
