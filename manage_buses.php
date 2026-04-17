<?php
include '../config/database.php';
check_admin();

$message = '';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$bus_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle Add/Edit/Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_bus'])) {
        $bus_number = sanitize_input($_POST['bus_number']);
        $bus_name = sanitize_input($_POST['bus_name']);
        $capacity = intval($_POST['capacity']);
        $bus_type = sanitize_input($_POST['bus_type']);
        $registration_number = sanitize_input($_POST['registration_number']);
        $status = sanitize_input($_POST['status']);
        
        $sql = "INSERT INTO buses (bus_number, bus_name, capacity, bus_type, registration_number, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssisss", $bus_number, $bus_name, $capacity, $bus_type, $registration_number, $status);
        
        if ($stmt->execute()) {
            $message = "Bus added successfully!";
            $action = 'list';
        } else {
            $message = "Error adding bus: " . $conn->error;
        }
    } elseif (isset($_POST['edit_bus'])) {
        $bus_id = intval($_POST['bus_id']);
        $bus_number = sanitize_input($_POST['bus_number']);
        $bus_name = sanitize_input($_POST['bus_name']);
        $capacity = intval($_POST['capacity']);
        $bus_type = sanitize_input($_POST['bus_type']);
        $registration_number = sanitize_input($_POST['registration_number']);
        $status = sanitize_input($_POST['status']);
        
        $sql = "UPDATE buses SET bus_number=?, bus_name=?, capacity=?, bus_type=?, registration_number=?, status=? WHERE bus_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssisssi", $bus_number, $bus_name, $capacity, $bus_type, $registration_number, $status, $bus_id);
        
        if ($stmt->execute()) {
            $message = "Bus updated successfully!";
            $action = 'list';
        } else {
            $message = "Error updating bus: " . $conn->error;
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $sql = "DELETE FROM buses WHERE bus_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $delete_id);
    
    if ($stmt->execute()) {
        $message = "Bus deleted successfully!";
    } else {
        $message = "Error deleting bus: " . $conn->error;
    }
}

// Fetch bus for editing
$edit_bus = null;
if ($action == 'edit' && $bus_id > 0) {
    $sql = "SELECT * FROM buses WHERE bus_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $bus_id);
    $stmt->execute();
    $edit_bus = $stmt->get_result()->fetch_assoc();
}

// Fetch all buses
$buses = $conn->query("SELECT * FROM buses ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Buses - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dashboard">
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <h1>🚌 Admin Panel</h1>
            </div>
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
            <h2>Manage Buses</h2>
            
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if($action == 'list'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">All Buses</h3>
                        <a href="?action=add" class="btn btn-primary">Add New Bus</a>
                    </div>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bus Number</th>
                                    <th>Bus Name</th>
                                    <th>Type</th>
                                    <th>Capacity</th>
                                    <th>Registration</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($bus = $buses->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $bus['bus_number']; ?></td>
                                    <td><?php echo $bus['bus_name']; ?></td>
                                    <td><?php echo $bus['bus_type']; ?></td>
                                    <td><?php echo $bus['capacity']; ?></td>
                                    <td><?php echo $bus['registration_number']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $bus['status'] == 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo ucfirst($bus['status']); ?>
                                        </span>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="?action=edit&id=<?php echo $bus['bus_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="?delete=<?php echo $bus['bus_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif($action == 'add' || $action == 'edit'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><?php echo $action == 'add' ? 'Add New Bus' : 'Edit Bus'; ?></h3>
                        <a href="manage_buses.php" class="btn btn-secondary">Back to List</a>
                    </div>
                    <form method="POST" action="">
                        <?php if($action == 'edit'): ?>
                            <input type="hidden" name="bus_id" value="<?php echo $edit_bus['bus_id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Bus Number *</label>
                            <input type="text" name="bus_number" value="<?php echo $edit_bus['bus_number'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Bus Name *</label>
                            <input type="text" name="bus_name" value="<?php echo $edit_bus['bus_name'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Bus Type *</label>
                            <select name="bus_type" required>
                                <option value="AC" <?php echo ($edit_bus['bus_type'] ?? '') == 'AC' ? 'selected' : ''; ?>>AC</option>
                                <option value="Non-AC" <?php echo ($edit_bus['bus_type'] ?? '') == 'Non-AC' ? 'selected' : ''; ?>>Non-AC</option>
                                <option value="AC Deluxe" <?php echo ($edit_bus['bus_type'] ?? '') == 'AC Deluxe' ? 'selected' : ''; ?>>AC Deluxe</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Capacity *</label>
                            <input type="number" name="capacity" value="<?php echo $edit_bus['capacity'] ?? ''; ?>" required min="1">
                        </div>
                        
                        <div class="form-group">
                            <label>Registration Number *</label>
                            <input type="text" name="registration_number" value="<?php echo $edit_bus['registration_number'] ?? ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Status *</label>
                            <select name="status" required>
                                <option value="active" <?php echo ($edit_bus['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($edit_bus['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="maintenance" <?php echo ($edit_bus['status'] ?? '') == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="<?php echo $action == 'add' ? 'add_bus' : 'edit_bus'; ?>" class="btn btn-primary">
                            <?php echo $action == 'add' ? 'Add Bus' : 'Update Bus'; ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>