<?php
// signup.php — Admin registration
require_once '../db.php';

$signup_error = '';
$signup_success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $middle_name = $conn->real_escape_string($_POST['middle_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $phone = $conn->real_escape_string($_POST['phone']);

    if (strlen($password) < 6 || strlen($password) > 8) {
        $signup_error = "Password must be between 6 and 8 characters.";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (first_name, middle_name, last_name, email, password, phone)
                VALUES ('$first_name', '$middle_name', '$last_name', '$email', '$hashed_password', '$phone')";
        if ($conn->query($sql) === TRUE) {
            $signup_success = "Registration successful! <a href='login.php'>Login here</a>.";
        } else {
            $signup_error = "Error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Admin Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm rounded">
                    <div class="card-body">
                        <h3 class="card-title text-center mb-4">Admin Sign Up</h3>
                        <?php if (!empty($signup_error)): ?>
                            <div class="alert alert-danger">
                                <?php echo $signup_error; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($signup_success)): ?>
                            <div class="alert alert-success">
                                <?php echo $signup_success; ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name:</label>
                                <input type="text" name="first_name" id="first_name" class="form-control" required />
                            </div>
                            <div class="mb-3">
                                <label for="middle_name" class="form-label">Middle Name:</label>
                                <input type="text" name="middle_name" id="middle_name" class="form-control" />
                            </div>
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name:</label>
                                <input type="text" name="last_name" id="last_name" class="form-control" required />
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email:</label>
                                <input type="email" name="email" id="email" class="form-control" required />
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password (6-8 characters):</label>
                                <input type="password" name="password" id="password" class="form-control" minlength="6"
                                    maxlength="8" required />
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number:</label>
                                <input type="tel" name="phone" id="phone" class="form-control" pattern="[0-9]{10,15}"
                                    required />
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Sign Up</button>
                            </div>
                        </form>
                        <a href="login.php" class="btn btn-secondary w-100 mt-2">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>