<?php
require_once '../includes/config.php';
if (!isLoggedIn()) redirect('../login.php');
$conn->query("DELETE FROM cart WHERE user_id=" . $_SESSION['user_id']);
redirect('../cart.php');
?>
