<?php
// checkout.php - Secure Backend Order Transaction Handler
require_once 'config.php';

// Ensure the request method is strictly POST to prevent unauthorized script scraping
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("HTTP/1.1 405 Method Not Allowed");
    exit("Method Not Allowed");
}

// Capture and sanitize basic user identity parameters
$client_phone = filter_input(INPUT_POST, 'client_phone', FILTER_SANITIZE_SPECIAL_CHARS);
$payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_SPECIAL_CHARS);
$cart_data_json = $_POST['cart_json'] ?? '';

// Decode your JavaScript shoppingCartState JSON string back into a PHP matrix array
$cart_items = json_decode($cart_data_json, true);

if (empty($client_phone) || empty($cart_items)) {
    die("Error: Invalid transaction token payloads. Cart cannot be blank.");
}

try {
    // Start an ACID Database Transaction. If ANY single item insertion breaks, 
    // the database rolls back completely to prevent incomplete billing records.
    $pdo->beginTransaction();

    // Step A: Calculate grand total sum securely on the server side 
    // Never trust price parameters calculated on the client's browser window!
    $calculated_total = 0;
    foreach ($cart_items as $item) {
        // Query the live system stock record to pull the genuine asset price parameters
        $stmt = $pdo->prepare("SELECT base_price FROM HANDSETS WHERE handset_id = ?");
        $stmt->execute([$item['id']]);
        $handset = $stmt->fetch();
        
        if ($handset) {
            $calculated_total += (float)$handset['base_price'] * (int)$item['qty'];
        }
    }

    // Step B: Inject master entry record layout inside your parent ORDERS table
    $order_sql = "INSERT INTO ORDERS (total_sum, client_phone, status) VALUES (?, ?, 'Pending Payment')";
    $order_stmt = $pdo->prepare($order_sql);
    $order_stmt->execute([$calculated_total, $client_phone]);
    
    // Capture the newly generated Primary Key ID auto-incremented by the server
    $new_order_id = $pdo->lastInsertId();

    // Step C: Loop through cart selections and inject items into the ORDER_ITEMS bridge table
    $item_sql = "INSERT INTO ORDER_ITEMS (order_id, handset_id, quantity, price_at_sale) VALUES (?, ?, ?, ?)";
    $item_stmt = $pdo->prepare($item_sql);

    foreach ($cart_items as $item) {
        // Fetch product profile again to capture genuine price variables
        $stmt = $pdo->prepare("SELECT base_price FROM HANDSETS WHERE handset_id = ?");
        $stmt->execute([$item['id']]);
        $base_price = $stmt->fetchColumn();

        if ($base_price !== false) {
            $item_stmt->execute([
                $new_order_id,
                $item['id'],
                (int)$item['qty'],
                $base_price // Freezes historical catalog price right here
            ]);
        }
    }

    // Commit transaction permanently to disk blocks following structural loops success
    $pdo->commit();

    // Step D: Route user directly based on selected payment pathway matrix
    if ($payment_method === 'whastapp_verify') {
        // Clear local variables and push browser straight to secure digital invoice view
        header("Location: receipt.php?order_id=" . $new_order_id);
        exit();
    } else {
        // Fallback or integration placeholder pathway for third-party mock card gateways
        header("Location: payment_gateway.php?order_id=" . $new_order_id . "&amount=" . $calculated_total);
        exit();
    }

} catch (Exception $e) {
    // Undo all partial changes instantly if a query execution encounters a failure
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("Database Transaction Execution Core Failure: " . $e->getMessage());
}
?>