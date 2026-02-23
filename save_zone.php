<?php
$conn = new mysqli("localhost", "root", "", "zone_manager");
$data = json_decode(file_get_contents('php://input'), true);
$pts = $data['points'];

if (count($pts) >= 3) {
    $wkt_points = [];
    foreach ($pts as $p) {
        $wkt_points[] = $p['x'] . " " . $p['y'];
    }
    // Close the polygon
    $wkt_points[] = $pts[0]['x'] . " " . $pts[0]['y'];
    
    $wkt = "POLYGON((" . implode(", ", $wkt_points) . "))";

    $stmt = $conn->prepare("INSERT INTO delivery_zones (zone_shape) VALUES (ST_GeomFromText(?))");
    $stmt->bind_param("s", $wkt);
    
    if ($stmt->execute()) {
        echo "Zone saved successfully!";
    } else {
        echo "Error: " . $conn->error;
    }
}
?>