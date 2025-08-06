<?php
// dashboard.php - Main dashboard that routes users based on their role
require_once 'config.php';

requireAuth();

// Route based on user role
if (hasRole('instructor')) {
    header('Location: instructor_dashboard.php');
    exit();
} elseif (hasRole('student')) {
    header('Location: student_dashboard.php');
    exit();
} else {
    // Invalid role, logout
    session_destroy();
    header('Location: index.php');
    exit();
}
?>