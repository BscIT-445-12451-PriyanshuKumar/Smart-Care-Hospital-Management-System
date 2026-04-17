<?php
require_once 'includes/config.php';
requireLogin();
switch($_SESSION['role']){
    case 'admin':        header('Location: pages/admin/dashboard.php'); break;
    case 'doctor':       header('Location: pages/doctor/dashboard.php'); break;
    case 'receptionist': header('Location: pages/receptionist/dashboard.php'); break;
    default: header('Location: index.php');
}
exit;
