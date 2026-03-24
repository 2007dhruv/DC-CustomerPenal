<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
require_once '../db.php';

if (!isset($_GET['id'])) {
    die("No ID provided.");
}

$id = intval($_GET['id']);
$sql = "SELECT expiry_date FROM customers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $current_expiry = $row['expiry_date'];
    
    // If the date is in the past, start from today + 1 year
    // If the date is in the future, add 1 year to existing date
    $today = date('Y-m-d');
    if ($current_expiry < $today) {
        $new_expiry = date('Y-m-d', strtotime('+1 year'));
    } else {
        $new_expiry = date('Y-m-d', strtotime($current_expiry . ' +1 year'));
    }

    $update = $conn->prepare("UPDATE customers SET expiry_date = ?, status = 'active' WHERE id = ?");
    $update->bind_param("si", $new_expiry, $id);
    $update->execute();
}

$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'ViewCustomer.php';
header("Location: $redirect");
exit;
?>
