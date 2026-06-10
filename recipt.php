<?php
// receipt.php - Live Order Verification View
require_once 'config.php';

$order_id = filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$order_id) {
    die("Invalid access token profile.");
}

// Pull master billing metrics from parent table row
$order_stmt = $pdo->prepare("SELECT * FROM ORDERS WHERE order_id = ?");
$order_stmt->execute([$order_id]);
$order_meta = $order_stmt->fetch();

if (!$order_meta) {
    die("Record lookup trace failed.");
}

// Fetch item row mappings utilizing an optimized JOIN database query line
$items_stmt = $pdo->prepare("
    SELECT oi.quantity, oi.price_at_sale, h.handset_name 
    FROM ORDER_ITEMS oi
    JOIN HANDSETS h ON oi.handset_id = h.handset_id
    WHERE oi.order_id = ?
");
$items_stmt->execute([$order_id]);
$invoice_items = $items_stmt->fetchAll();

// Compile WhatsApp message text content dynamically out of server records
$wa_message = "Hello Karim Mobile, I want to verify payment for Invoice Record: #" . $order_id . "\n";
$wa_message .= "Client Phone Reg: " . $order_meta['client_phone'] . "\n\n";

foreach ($invoice_items as $idx => $item) {
    $wa_message .= ($idx + 1) . ". " . $item['handset_name'] . " x " . $item['quantity'] . " = $" . ($item['price_at_sale'] * $item['quantity']) . "\n";
}
$wa_message .= "\nTotal Bill Invoice Sum: $" . $order_meta['total_sum'] . "\n";
$wa_message .= "Please approve my remote unbrick or handset dispatch clearance ticket!";
$encoded_wa_string = urlencode($wa_message);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $order_id; ?> | Karim Mobile</title>
    <style>
        body { font-family: 'Bookman Old Style', serif; font-style: italic; background: #0d1017; color: #ffffff; padding: 40px; text-align: center; }
        .invoice-card { background: #161b26; border: 1px solid #252d3a; max-width: 500px; margin: 0 auto; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        .yellow-black-alert { background: #000000; padding: 20px; border: 2px solid #f26522; border-radius: 6px; margin-top: 20px; }
        .wa-btn { display: inline-block; background: #2ecc71; color: #fff; text-decoration: none; padding: 12px 24px; font-weight: bold; border-radius: 4px; margin-top: 15px; }
        .total-price { color: #ffff00; font-size: 1.6rem; font-weight: bold; margin: 15px 0; }
    </style>
</head>
<body>

    <div class="invoice-card">
        <h2>✔️ Order Logged Successfully!</h2>
        <p style="color: #a0aab2;">Invoice Ticket Identifier Reference: #<?php echo $order_id; ?></p>
        <hr style="border-color: #252d3a; margin: 20px 0;">
        
        <h3>Items List Summary:</h3>
        <ul style="list-style: none; padding: 0; color: #a0aab2; text-align: left; max-width: 300px; margin: 10px auto;">
            <?php foreach ($invoice_items as $item): ?>
                <li>🔹 <?php echo $item['handset_name']; ?> (Qty: <?php echo $item['quantity']; ?>)</li>
            <?php endstyle; ?>
        </ul>

        <div class="total-price">Grand Total: $<?php echo $order_meta['total_sum']; ?></div>

        <div class="yellow-black-alert">
            <p style="color: #ffff00; font-weight: bold;">⚠️ FINAL VERIFICATION REQUIREMENT:</p>
            <p style="font-size: 0.9rem; color: #ffffff; margin-top: 5px;">Tap below to route your checkout string details straight to our technical desk via WhatsApp to approve payment processing paths:</p>
            <a href="https://wa.me/962770011100?text=<?php echo $encoded_wa_string; ?>" target="_blank" class="wa-btn">💬 Ping WhatsApp Registry</a>
        </div>
    </div>

</body>
</html>