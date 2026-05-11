<?php
require_once 'includes/config.php';
$_SESSION['user_id'] = 1; // Assuming user 1 exists
$_SESSION['user_name'] = 'Test User';
redirect('orders.php');
