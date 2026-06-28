<?php
require_once 'config.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullname === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $message = 'Please complete all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = 'An account with that email already exists.';
            $stmt->close();
            $conn->close();
        } else {
            $stmt->close();
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (fullname, email, password) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $fullname, $email, $hashedPassword);

            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();
                redirect('login.php?registered=1');
            }

            $message = 'Unable to create your account. Please try again.';
            $stmt->close();
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Smart GameZone</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #0f172a 0%, #162447 100%);
            font-family: Arial, sans-serif;
            color: #edf2f7;
        }

        .card {
            width: min(460px, calc(100% - 32px));
            background: rgba(15, 23, 42, 0.94);
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
            padding: 40px 34px;
            text-align: center;
        }

        .card h1 {
            margin: 0 0 10px;
            font-size: 30px;
            color: #f8fafc;
        }

        .card p {
            margin: 0 0 24px;
            color: #94a3b8;
            font-size: 15px;
        }

        .form-group {
            text-align: left;
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #cbd5e1;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #334155;
            border-radius: 14px;
            background: #0f172a;
            color: #e2e8f0;
            font-size: 15px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-group input:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.18);
            outline: none;
        }

        .button {
            width: 100%;
            padding: 14px 16px;
            border: none;
            border-radius: 14px;
            background: #38bdf8;
            color: #0f172a;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .button:hover {
            background: #22c55e;
            transform: translateY(-1px);
        }

        .message {
            margin-bottom: 18px;
            color: #f87171;
            font-size: 14px;
        }

        .success {
            margin-bottom: 18px;
            color: #86efac;
            font-size: 14px;
        }

        .footer-text {
            margin-top: 18px;
            font-size: 14px;
            color: #94a3b8;
        }

        .footer-text a {
            color: #38bdf8;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>Create an Account</h1>
        <p>Register to start shopping at Smart GameZone.</p>

        <?php if ($message !== ''): ?>
            <div class="message"><?php echo sanitize($message); ?></div>
        <?php endif; ?>

        <form action="register.php" method="post">
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" value="<?php echo isset($fullname) ? sanitize($fullname) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo isset($email) ? sanitize($email) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Minimum 8 characters" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your password" required>
            </div>
            <button class="button" type="submit">Register</button>
        </form>

        <div class="footer-text">
            Already have an account? <a href="login.php">Sign in</a>
        </div>
    </div>
</body>
</html>
