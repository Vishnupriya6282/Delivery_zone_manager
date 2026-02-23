<?php
$conn = new mysqli("localhost", "root", "", "zone_manager");

// 1. Fetch ALL saved polygons to have them ready
$all_zones = [];
if (!$conn->connect_error) {
    $result = $conn->query("SELECT ST_AsText(zone_shape) as wkt FROM delivery_zones");
    while ($row = $result->fetch_assoc()) {
        $all_zones[] = $row['wkt'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Global Zone Manager</title>
    <style>
        body { font-family: sans-serif; text-align: center; background: #f0f2f5; }
        canvas { background: #fff; border: 2px solid #333; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .ui { margin-top: 15px; }
        button { padding: 8px 15px; cursor: pointer; margin: 0 5px; }
        /* .viz-btn { background-color: #ff00bf; color: white; border: none; border-radius: 4px; } */
    </style>
</head>
<body>
    <h2>Zone Delivery Manager</h2>
    <canvas id="myCanvas" width="600" height="450"></canvas>
    
    <div class="ui">
        <button onclick="finishAndSave()">Finish & Save Zone</button>
        <button class="viz-btn" onclick="visualizeAllZones()">Visualize All Saved Zones</button>
        <button onclick="toggleMode()" id="btnMode">Switch to Check Mode</button>
        <button onclick="location.reload()">Clear/Reset</button>
    </div>
    <p id="status">Mode: <b>Drawing</b> (Click points to create a zone)</p>

    <script>
    const canvas = document.getElementById("myCanvas");
    const ctx = canvas.getContext("2d");
    const statusText = document.getElementById("status");
    let points = []; 
    let checkMode = false; 

    // --- REQUIREMENT: VISUALIZE ONLY ON BUTTON CLICK ---
    function visualizeAllZones() {
        // This array comes from PHP
        const zones = <?php echo json_encode($all_zones); ?>;
        
        if (zones.length === 0) {
            alert("No zones found in database.");
            return;
        }

        zones.forEach(wkt => {
            drawExistingPolygon(wkt);
        });
        statusText.innerHTML = "<b>All zones visualized!</b> You can now check addresses.";
    }

    function drawExistingPolygon(wkt) {
        // Convert "POLYGON((x y, x y...))" to readable coordinates
        const coords = wkt.replace("POLYGON((", "").replace("))", "").split(",");
        
        ctx.beginPath();
        ctx.fillStyle = "rgba(0, 100, 255, 0.2)"; // Transparent Blue
        ctx.strokeStyle = "blue";
        ctx.lineWidth = 2;

        coords.forEach((c, i) => {
            const p = c.trim().split(" ");
            const x = parseFloat(p[0]);
            const y = parseFloat(p[1]);
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        
        ctx.closePath();
        ctx.fill();
        ctx.stroke();
    }

    // --- INTERACTION ---
    canvas.onclick = function(e) {
        const x = e.offsetX;
        const y = e.offsetY;

        if (!checkMode) {
            points.push({x, y});
            ctx.fillStyle = "black";
            ctx.fillRect(x-2, y-2, 4, 4);
            if (points.length > 1) {
                ctx.beginPath();
                ctx.moveTo(points[points.length-2].x, points[points.length-2].y);
                ctx.lineTo(x, y);
                ctx.stroke();
            }
        } else {
            ctx.fillStyle = "red";
            ctx.beginPath();
            ctx.arc(x, y, 4, 0, Math.PI*2);
            ctx.fill();
            checkInside(x, y);
        }
    };

    function finishAndSave() {
        if (points.length < 3) return alert("Need 3+ points!");
        ctx.lineTo(points[0].x, points[0].y);
        ctx.stroke();
        
        fetch('save_zone.php', {
            method: 'POST',
            body: JSON.stringify({ points: points })
        }).then(res => res.text()).then(msg => {
            alert(msg);
            points = []; // Clear current points to draw another if wanted
        });
    }

    function toggleMode() {
        checkMode = !checkMode;
        statusText.innerHTML = checkMode ? "Mode: <b>Checking</b>" : "Mode: <b>Drawing</b>";
    }

    function checkInside(x, y) {
        fetch('check_address.php', {
            method: 'POST',
            body: JSON.stringify({ x, y })
        }).then(res => res.text()).then(result => alert(result));
    }
    </script>
</body>
</html>