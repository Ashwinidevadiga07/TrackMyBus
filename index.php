<?php
// Redirect to dashboard if logged in, otherwise to login
include '../config/database.php';

if (isset($_SESSION['user_id']) && $_SESSION['user_type'] == 'admin') {
    header("Location: dashboard.php");
} else {
    header("Location: ../login.php");
}
exit();
?>