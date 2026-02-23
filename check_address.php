<?php
$conn = new mysqli("localhost", "root", "", "zone_manager");
$data = json_decode(file_get_contents('php://input'), true);
$x = $data['x'];
$y = $data['y'];

// Check against ALL polygons in the table
$sql = "SELECT COUNT(*) as count FROM delivery_zones 
        WHERE ST_Contains(zone_shape, ST_GeomFromText(?))";

$pointText = "POINT($x $y)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $pointText);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if ($row['count'] > 0) {
    echo "SUCCESS: Inside a delivery zone!";
} else {
    echo "SORRY: Outside all delivery zones.";
}
?>