<?php
session_start();

// If already logged in, keep redirect behavior based on role
if (isset($_SESSION['username'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin_panel.php');
            break;
        case 'coordinator':
            header('Location: coordinator_panel.php');
            break;
        default:
            header('Location: user_panel.php');
    }
    exit;
}

// Otherwise, redirect admins/coordinators to the shared login.php page
$query = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
header('Location: login.php' . $query);
exit;
?>
