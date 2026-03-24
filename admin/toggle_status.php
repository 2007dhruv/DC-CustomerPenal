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
$sql = "SELECT status, expiry_date FROM customers WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $current_status = $row['status'];
    $expiry_date = $row['expiry_date'];

    if ($current_status == 'active') {
        $new_status = 'inactive';
    } else {
        $new_status = 'active';
        $expiry_date = date('Y-m-d', strtotime($expiry_date . ' +1 year'));
    }

    $update = $conn->prepare("UPDATE customers SET status = ?, expiry_date = ? WHERE id = ?");
    $update->bind_param("ssi", $new_status, $expiry_date, $id);
    $update->execute();
}

$redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'ViewCustomer.php';
header("Location: $redirect");
exit;
?>