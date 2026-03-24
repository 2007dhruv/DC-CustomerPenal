<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once '../vendor/autoload.php';
require_once '../db.php';

if (!isset($_GET['id'])) {
    die("Customer ID is required.");
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT customer_name, customer_email, expiry_date, username, password FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $name = $row['customer_name'];
    $email = $row['customer_email'];
    $expiry_date = $row['expiry_date'];
    $username = $row['username'];
    $password = $row['password'];
    $today = date('Y-m-d');
    $diff = (strtotime($expiry_date) - strtotime($today)) / (60 * 60 * 24);
    $expiry = date('d-m-Y', strtotime($expiry_date));

    if ($diff == 15) {
        $subject = "15 Days Notice: Domain Expiry";
        $body = "Dear $name,<br><br>Your domain will expire in 15 days on $expiry.<br>Please renew it.<br><br>Your ID: <b>$username</b><br>Password: <b>$password</b>";
    } elseif ($diff == 7) {
        $subject = "7 Days Notice: Domain Expiry";
        $body = "Dear $name,<br><br>Your domain will expire in 7 days on $expiry.<br>Please renew it.<br><br>Your ID: <b>$username</b><br>Password: <b>$password</b>";
    } elseif ($diff <= 6 && $diff >= 1) {
        $subject = "Domain Expiry Reminder";
        $body = "Dear $name,<br><br>Your domain will expire in $diff days on $expiry.<br>Please renew it.<br><br>Your ID: <b>$username</b><br>Password: <b>$password</b>";
    } elseif ($diff == 0) {
        $subject = "Today: Your Domain Expires";
        $body = "Dear $name,<br><br>Today is the last day. Your domain expires on $expiry.<br>Renew now.<br><br>ID: <b>$username</b><br>Password: <b>$password</b>";
    } elseif ($diff < 0) {
        $subject = "Domain Inactive";
        $body = "Dear $name,<br><br>Your domain expired on $expiry and is now inactive.<br><br>ID: <b>$username</b><br>Password: <b>$password</b>";
    } else {
        $subject = "Domain Info";
        $body = "Dear $name,<br><br>Your domain is valid until $expiry.<br><br>ID: <b>$username</b><br>Password: <b>$password</b>";
    }
} else {
    die("Customer not found.");
}

$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = getenv('SMTP_HOST');
    $mail->SMTPAuth = true;
    $mail->Username = getenv('SMTP_USER');
    $mail->Password = getenv('SMTP_PASS');
    $mail->SMTPSecure = 'tls';
    $mail->Port = getenv('SMTP_PORT');

    $mail->setFrom(getenv('SMTP_FROM_EMAIL'), getenv('SMTP_FROM_NAME'));
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $body;

    $mail->send();
    header("Location: ViewCustomer.php?msg=success");
    exit;
} catch (Exception $e) {
    echo "Mailer Error: {$mail->ErrorInfo}";
}
?>