<?php
require_once './vendor/autoload.php';

use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();



$endpointSecret = $_ENV['STRIPE_WEBHOOK_SECRET'];

$payload = @file_get_contents("php://input");
$sig_header = $_SERVER["HTTP_STRIPE_SIGNATURE"] ?? "";

try {
    $event = Webhook::constructEvent($payload, $sig_header, $endpointSecret);
} catch (UnexpectedValueException $e) {
    http_response_code(400);
    exit("Invalid payload");
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit("Invalid signature");
}

// DB connection
$server = "localhost";
$username = "root";
$password = "";
$dbName = "phpstripedemo";

try {
    $conn = new PDO("mysql:host=$server;dbname=$dbName;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create table if not exists
    $createTableSQL = "
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            event_data TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ";
    $conn->exec($createTableSQL);

    // Store event JSON
    $stmt = $conn->prepare("INSERT INTO payments (event_data) VALUES (:event_data)");
    $stmt->execute([':event_data' => json_encode($event)]);

    http_response_code(200);
    echo "Webhook received";

} catch (PDOException $e) {
    http_response_code(500);
    exit("Database error");
}
?>