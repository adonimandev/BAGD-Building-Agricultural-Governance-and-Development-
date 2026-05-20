<?php
// chapa_callback.php
// This URL should be set in your Chapa dashboard

// Get the callback data from Chapa
$tx_ref = $_GET['tx_ref'] ?? '';
$status = $_GET['status'] ?? '';

if ($status === 'success') {
    // Verify the transaction with Chapa API
    $chapa_secret_key = 'CHASECK_TEST-ukdlKRCBkfz87x0VadoilcFhVqrOjJDV  ';
    
    $ch = curl_init("https://api.chapa.co/v1/transaction/verify/" . $tx_ref);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $chapa_secret_key
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        $result = json_decode($response, true);
        
        if ($result['status'] === 'success') {
            // Update order status in database to 'paid'
            updateOrderStatus($tx_ref, 'paid');
            
            // Redirect to success page
            header('Location: /payment_success.html?tx_ref=' . $tx_ref);
            exit;
        }
    }
}

// If verification fails, redirect to failure page
header('Location: /payment_failed.html');
exit;

function updateOrderStatus($tx_ref, $status) {
    // Implement your database update logic here
    /*
    $pdo = new PDO('mysql:host=localhost;dbname=your_db', 'username', 'password');
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE tx_ref = ?");
    $stmt->execute([$status, $tx_ref]);
    */
}
?>