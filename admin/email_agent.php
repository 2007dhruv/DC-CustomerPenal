<?php
// email_agent.php — Run via cron job to auto-send expiry reminders
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../vendor/autoload.php';

$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

$sql = "SELECT * FROM customers WHERE status = 'active'";
$result = $conn->query($sql);

function alreadySent($conn, $customerId, $expiry, $type)
{
    $stmt = $conn->prepare("SELECT * FROM mail_log WHERE customer_id = ? AND expiry_date = ? AND mail_type = ?");
    $stmt->bind_param("iss", $customerId, $expiry, $type);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $email = $row['customer_email'];
    $name = $row['customer_name'];
    $expiry = $row['expiry_date'];
    $days_to_expiry = (strtotime($expiry) - strtotime($today)) / (60 * 60 * 24);
    $subject = "Reminder: Service Expiry";
    $message = "";
    $mail_type = "";

    if ($days_to_expiry == 15 && !alreadySent($conn, $id, $expiry, '15days')) {
        $message = "Hi $name, your service expires in 15 days on $expiry.";
        $mail_type = '15days';
    } elseif ($days_to_expiry == 7 && !alreadySent($conn, $id, $expiry, '7days')) {
        $message = "Hi $name, your service expires in 7 days on $expiry.";
        $mail_type = '7days';
    } elseif ($days_to_expiry <= 6 && $days_to_expiry >= 1 && !alreadySent($conn, $id, $expiry, "day$days_to_expiry")) {
        $message = "Reminder: your service expires in $days_to_expiry days on $expiry.";
        $mail_type = "day$days_to_expiry";
    } elseif ($days_to_expiry == 0 && !alreadySent($conn, $id, $expiry, 'onexpiry')) {
        $message = "Today is the expiry date ($expiry) for your service.";
        $mail_type = 'onexpiry';
    } elseif ($days_to_expiry == -1 && !alreadySent($conn, $id, $expiry, 'afterexpiry')) {
        $message = "Your service expired yesterday ($expiry). Please renew.";
        $mail_type = 'afterexpiry';
    }

    if ($message != "") {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'dhruvgohel03@gmail.com';
            $mail->Password = 'qosf jbwt vqih cbly';
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('dhruvgohel03@gmail.com', 'Design Club');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;

            $mail->send();
            echo "Email sent to $email<br>";

            $stmt = $conn->prepare("INSERT INTO mail_log (customer_id, expiry_date, mail_type, sent_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $id, $expiry, $mail_type, $now);
            $stmt->execute();
        } catch (Exception $e) {
            echo "Failed to send to $email. Mailer Error: {$mail->ErrorInfo}<br>";
        }
    }
}

$conn->close();
?>