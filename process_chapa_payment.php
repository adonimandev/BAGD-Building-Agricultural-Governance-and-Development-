<?php
// process_chapa_payment.php
header('Content-Type: application/json');

// Get the POST data
$input = json_decode(file_get_contents('php://input'), true);

// Your Chapa secret key (get this from your Chapa dashboard)
$chapa_secret_key = 'YOUR_CHAPA_SECRET_KEY_HERE'; // Replace with your actual key

// Prepare the payment data for Chapa API
$payment_data = [
    'amount' => $input['amount'],
    'currency' => $input['currency'],
    'email' => $input['email'],
    'first_name' => $input['first_name'],
    'last_name' => $input['last_name'],
    'phone' => $input['phone'],
    'tx_ref' => $input['tx_ref'],
    'callback_url' => $input['callback_url'],
    'return_url' => $input['return_url'],
    'customization' => [
        'title' => $input['customization']['title'],
        'description' => $input['customization']['description']
    ]
];

// Initialize cURL to Chapa API
$ch = curl_init('https://api.chapa.co/v1/transaction/initialize');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payment_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $chapa_secret_key,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200) {
    $result = json_decode($response, true);
    
    if ($result['status'] === 'success') {
        // Save order to database before redirecting
        saveOrderToDatabase($input['order_data'], $input['tx_ref'], 'pending');
        
        echo json_encode([
            'success' => true,
            'checkout_url' => $result['data']['checkout_url']
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Chapa initialization failed: ' . ($result['message'] ?? 'Unknown error')
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to connect to Chapa API'
    ]);
}

function saveOrderToDatabase($order_data, $tx_ref, $status) {
    // Implement your database saving logic here
    // This is where you save the order before payment
    // You can update the status after payment callback
    
    /*
    Example:
    $pdo = new PDO('mysql:host=localhost;dbname=your_db', 'username', 'password');
    $stmt = $pdo->prepare("INSERT INTO orders (tx_ref, customer_name, customer_email, customer_phone, delivery_address, cart_items, subtotal, delivery_fee, tax, total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $tx_ref,
        $order_data['customer_name'],
        $order_data['customer_email'],
        $order_data['customer_phone'],
        $order_data['delivery_address'],
        json_encode($order_data['cart_items']),
        $order_data['subtotal'],
        $order_data['delivery_fee'],
        $order_data['tax'],
        $order_data['total'],
        $status
    ]);
    */
}
?>