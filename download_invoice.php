<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    die("Unauthorized access. Please login first.");
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid invoice ID.");
}

$order_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Get order details
$orderQuery = $conn->query("SELECT o.*, u.name as user_name, u.email, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = $order_id AND o.user_id = $user_id");

if ($orderQuery->num_rows == 0) {
    die("Invoice not found or access denied.");
}

$order = $orderQuery->fetch_assoc();

// Get order items
$itemsQuery = $conn->query("SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = $order_id");
$items = $itemsQuery->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: #f8f9fa;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .invoice-box {
            max-width: 800px;
            margin: auto;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #eee;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-details {
            text-align: right;
            font-size: 0.9rem;
            color: #666;
        }
        .company-details strong {
            color: #333;
            font-size: 1.2rem;
            display: block;
            margin-bottom: 5px;
        }
        .invoice-title-wrapper {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .invoice-title h1 {
            font-size: 2.5rem;
            color: #2c3e50;
            margin: 0 0 10px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .invoice-details {
            font-size: 0.95rem;
            color: #555;
        }
        .customer-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .customer-info h3 {
            margin-top: 0;
            color: #2c3e50;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .customer-info p {
            margin: 5px 0;
            color: #555;
        }
        table {
            width: 100%;
            line-height: normal;
            border-collapse: collapse;
        }
        table th {
            background-color: #2c3e50;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            color: #444;
        }
        table td.right, table th.right {
            text-align: right;
        }
        table tr:last-child td {
            border-bottom: none;
        }
        .total-section {
            margin-top: 20px;
            display: flex;
            justify-content: flex-end;
        }
        .total-box {
            width: 300px;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 1rem;
            color: #555;
        }
        .total-row.grand-total {
            font-size: 1.3rem;
            font-weight: 800;
            color: #2c3e50;
            border-top: 2px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
            margin-bottom: 0;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #888;
            font-size: 0.85rem;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-paid {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }
        .print-btn {
            display: block;
            width: 200px;
            margin: 30px auto;
            padding: 12px;
            background: #00C853;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            font-size: 1rem;
            transition: 0.2s;
        }
        .print-btn:hover {
            background: #00E676;
            transform: translateY(-2px);
        }
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .invoice-box {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="header">
            <div style="font-size: 2.2rem; font-weight: 900; color: #E63946; letter-spacing: -1px;">
                HOSTEL<span style="color: #2C3E50;">CART</span>
            </div>
            <div class="company-details">
                <strong>Hostel Cart Services</strong>
                University Campus<br>
                Student Hostel Block, Room 101<br>
                support@hostelcart.com<br>
                +1 (555) 123-4567
            </div>
        </div>

        <div class="invoice-title-wrapper">
            <div class="invoice-title">
                <h1>INVOICE</h1>
                <div class="status-badge status-paid">Paid</div>
            </div>
            <div class="invoice-details">
                <strong>Invoice Number:</strong> #<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?><br>
                <strong>Order Date:</strong> <?= date('F j, Y, h:i A', strtotime($order['created_at'])) ?><br>
                <strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?>
            </div>
        </div>

        <div class="customer-info">
            <h3>Billed To:</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($order['user_name']) ?></p>
            <p><strong>Delivery Room:</strong> <?= htmlspecialchars($order['delivery_room']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item Description</th>
                    <th class="right">Price</th>
                    <th class="right">Qty</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                    <td class="right"><?= formatPrice($item['price']) ?></td>
                    <td class="right"><?= $item['quantity'] ?></td>
                    <td class="right"><?= formatPrice($item['price'] * $item['quantity']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total-section">
            <div class="total-box">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span><?= formatPrice($order['total_amount']) ?></span>
                </div>
                <div class="total-row grand-total">
                    <span>Total</span>
                    <span><?= formatPrice($order['total_amount']) ?></span>
                </div>
            </div>
        </div>
        
        <?php if(!empty($order['notes'])): ?>
        <div style="margin-top: 30px; font-style: italic; color: #666; background: #fff8e1; padding: 15px; border-left: 4px solid #ffb300;">
            <strong>Order Notes:</strong> <?= htmlspecialchars($order['notes']) ?>
        </div>
        <?php endif; ?>

        <div class="footer">
            Thank you for your order! <br>
            If you have any questions about this invoice, please contact our support team.
        </div>
        
        <button class="print-btn" onclick="window.print()">
            <svg style="width: 20px; height: 20px; vertical-align: middle; margin-right: 5px;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg> Download PDF
        </button>
    </div>

    <script>
        // Trigger print dialog automatically when the page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500); // Slight delay for styles to load
        }
    </script>
</body>
</html>
