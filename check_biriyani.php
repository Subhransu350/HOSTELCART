<?php
require_once 'includes/config.php';
$conn->query("UPDATE products SET image = 'chicken_biriyani_platter.png' WHERE id = 43");
echo "Updated ID 43. Affected: " . $conn->affected_rows . "\n";

// Verify
$res = $conn->query("SELECT id, name, price, image FROM products WHERE name LIKE '%iriyani%'");
while ($row = $res->fetch_assoc()) {
    echo "ID={$row['id']} Price={$row['price']} Image=[{$row['image']}]\n";
}
