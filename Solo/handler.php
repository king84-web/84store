<?php
require_once 'db_connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

try {
    // Sanitize and validate input
    $national_id = filter_var($_POST['national_id'], FILTER_SANITIZE_STRING);
    $full_name = filter_var($_POST['full_name'], FILTER_SANITIZE_STRING);
    $date_of_birth = $_POST['date_of_birth'];
    $address = filter_var($_POST['address'], FILTER_SANITIZE_STRING);
    $phone = filter_var($_POST['phone'], FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    // Validate age (must be 18 or older)
    $birthDate = new DateTime($date_of_birth);
    $today = new DateTime();
    $age = $birthDate->diff($today)->y;
    
    if ($age < 18) {
        echo json_encode(['error' => 'You must be 18 or older to register']);
        exit;
    }

    // Check if national ID or email already exists
    $stmt = $conn->prepare("SELECT id FROM voters WHERE national_id = ? OR email = ?");
    $stmt->bind_param("ss", $national_id, $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(['error' => 'National ID or Email already registered']);
        exit;
    }

    // Insert new voter
    $stmt = $conn->prepare("INSERT INTO voters (national_id, full_name, date_of_birth, address, phone, email) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $national_id, $full_name, $date_of_birth, $address, $phone, $email);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        throw new Exception('Registration failed');
    }

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();