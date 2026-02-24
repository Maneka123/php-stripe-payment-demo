<?php
$server = "localhost";
$username = "root";
$password = "";
$dbName = "phpstripedemo";

try {
    $conn = new PDO("mysql:host=$server;dbname=$dbName;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $conn->query("SELECT event_data FROM payments ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $event = json_decode($row['event_data'], true);
        $status = $event['type'] === 'payment_intent.succeeded' ? 'succeeded' : 'other';
        echo json_encode(['status' => $status]);
    } else {
        echo json_encode(['status' => 'none']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error']);
}
?>