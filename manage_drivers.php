<?php
include '../config/database.php';
check_admin();

$message = '';

// Handle bus assignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_bus'])) {
    $driver_id = intval($_POST['driver_id']);
    $bus_id = intval($_POST['bus_id']);
    $route_id = intval($_POST['route_id']);
    $assignment_date = sanitize_input($_POST['assignment_date']);
    $start_time = sanitize_input($_POST['start_time']);
    $end_time = sanitize_input($_POST['end_time']);
    
    $sql = "INSERT INTO bus_assignments (bus_id, route_id, driver_id, assignment_date, start_time, end_time, status) VALUES (?, ?, ?, ?, ?, ?, 'ongoing')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiisss", $bus_id, $route_id, $driver_id, $assignment_date, $start_time, $end_time);
    
    if ($stmt->execute()) {
        $message = "Bus assigned to driver successfully!";
    } else {
        $message = "Error assigning bus!";
    }
}

// Toggle driver status
if (isset($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    $conn->query("UPDATE users SET status = IF(status='active', 'inactive', 'active') WHERE user_id = $user_id");
    $message = "Driver status updated!";
}

$drivers = $conn->query("SELECT u.*, ba.bus_id, b.bus_number FROM users u LEFT JOIN bus_assignments ba ON u.user_id = ba.driver_id AND ba.status = 'ongoing' LEFT JOIN buses b ON ba.bus_id = b.bus_id WHERE u.user_type = 'driver' ORDER BY u.full_name");
$buses = $conn->query("SELECT * FROM buses WHERE status = 'active'");
$routes = $conn->query("SELECT * FROM routes WHERE status = 'active'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dashboard">
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand"><h1>🚌 Admin Panel</h1></div>
            <ul class="nav-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="manage_buses.php">Buses</a></li>
                <li><a href="manage_routes.php">Routes</a></li>
                <li><a href="manage_drivers.php">Drivers</a></li>
                <li><a href="manage_users.php">Users</a></li>
                <li><a href="live_tracking.php">Live Tracking</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-content">
        <div class="container">
            <h2>Manage Drivers</h2>
            <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>

            <div class="card">
                <div class="card-header"><h3 class="card-title">All Drivers</h3></div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Assigned Bus</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php while($driver = $drivers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $driver['full_name']; ?></td>
                                <td><?php echo $driver['username']; ?></td>
                                <td><?php echo $driver['email']; ?></td>
                                <td><?php echo $driver['phone']; ?></td>
                                <td><?php echo $driver['bus_number'] ?? 'Not Assigned'; ?></td>
                                <td><span class="badge badge-<?php echo $driver['status'] == 'active' ? 'success' : 'danger'; ?>"><?php echo $driver['status']; ?></span></td>
                                <td class="action-buttons">
                                    <button onclick="document.getElementById('assignModal<?php echo $driver['user_id']; ?>').style.display='block'" class="btn btn-sm btn-primary">Assign Bus</button>
                                    <a href="?toggle_status=<?php echo $driver['user_id']; ?>" class="btn btn-sm btn-warning">Toggle Status</a>
                                </td>
                            </tr>
                            
                            <!-- Assignment Modal -->
                            <div id="assignModal<?php echo $driver['user_id']; ?>" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000;">
                                <div style="background:white; max-width:500px; margin:5% auto; padding:2rem; border-radius:10px;">
                                    <h3>Assign Bus to <?php echo $driver['full_name']; ?></h3>
                                    <form method="POST">
                                        <input type="hidden" name="driver_id" value="<?php echo $driver['user_id']; ?>">
                                        <div class="form-group"><label>Select Bus *</label><select name="bus_id" required><?php $buses->data_seek(0); while($bus = $buses->fetch_assoc()): ?><option value="<?php echo $bus['bus_id']; ?>"><?php echo $bus['bus_number'] . ' - ' . $bus['bus_name']; ?></option><?php endwhile; ?></select></div>
                                        <div class="form-group"><label>Select Route *</label><select name="route_id" required><?php $routes->data_seek(0); while($route = $routes->fetch_assoc()): ?><option value="<?php echo $route['route_id']; ?>"><?php echo $route['route_number'] . ' - ' . $route['route_name']; ?></option><?php endwhile; ?></select></div>
                                        <div class="form-group"><label>Date *</label><input type="date" name="assignment_date" value="<?php echo date('Y-m-d'); ?>" required></div>
                                        <div class="form-group"><label>Start Time *</label><input type="time" name="start_time" required></div>
                                        <div class="form-group"><label>End Time *</label><input type="time" name="end_time" required></div>
                                        <button type="submit" name="assign_bus" class="btn btn-primary">Assign</button>
                                        <button type="button" onclick="document.getElementById('assignModal<?php echo $driver['user_id']; ?>').style.display='none'" class="btn btn-secondary">Cancel</button>
                                    </form>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>