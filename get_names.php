<?php
require 'includes/config.php';
$res = $conn->query("SELECT id, name FROM products WHERE is_available=1 ORDER BY id DESC LIMIT 8");
while($row = $res->fetch_assoc()) {
    echo $row['id'] . " || " . $row['name'] . "\n";
}
?>
