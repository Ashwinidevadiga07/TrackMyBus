<?php
include '../config/database.php';
check_admin();

// Get Statistics
$total_buses = $conn->query("SELECT COUNT(*) as count FROM buses")->fetch_assoc()['count'];
$active_buses = $conn->query("SELECT COUNT(*) as count FROM buses WHERE status='active'")->fetch_assoc()['count'];
$total_routes = $conn->query("SELECT COUNT(*) as count FROM routes")->fetch_assoc()['count'];
$total_drivers = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type='driver'")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type='user'")->fetch_assoc()['count'];

// Recent Activities
$recent_buses = $conn->query("SELECT * FROM buses ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Track My Bus</title>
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
                <li><a href="logout.php" class="btn-logout">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-content">
        <div class="container">
            <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
            <p>Admin Dashboard Overview</p>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_buses; ?></div>
                    <div class="stat-label">Total Buses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $active_buses; ?></div>
                    <div class="stat-label">Active Buses</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_routes; ?></div>
                    <div class="stat-label">Total Routes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_drivers; ?></div>
                    <div class="stat-label">Total Drivers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Quick Actions</h3>
                </div>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="manage_buses.php?action=add" class="btn btn-primary">Add New Bus</a>
                    <a href="manage_routes.php?action=add" class="btn btn-primary">Add New Route</a>
                    <a href="manage_drivers.php" class="btn btn-primary">Manage Drivers</a>
                    <a href="live_tracking.php" class="btn btn-success">View Live Tracking</a>
                </div>
            </div>

            <!-- Recent Buses -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recently Added Buses</h3>
                    <a href="manage_buses.php" class="btn btn-sm btn-outline">View All</a>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Bus Number</th>
                                <th>Bus Name</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Added On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($bus = $recent_buses->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $bus['bus_number']; ?></td>
                                <td><?php echo $bus['bus_name']; ?></td>
                                <td><?php echo $bus['capacity']; ?></td>
                                <td>
                                    <span class="badge <?php echo $bus['status'] == 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo ucfirst($bus['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($bus['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- System Information -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">System Information</h3>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <strong>PHP Version:</strong><br>
                        <?php echo phpversion(); ?>
                    </div>
                    <div>
                        <strong>Server Time:</strong><br>
                        <?php echo date('Y-m-d H:i:s'); ?>
                    </div>
                    <div>
                        <strong>Database:</strong><br>
                        MySQL <?php echo $conn->server_info; ?>
                    </div>
                    <div>
                        <strong>Last Login:</strong><br>
                        <?php echo date('Y-m-d H:i:s'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
</body>
</html>