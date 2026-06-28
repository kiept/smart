<?php
require_once 'config.php';

$message = '';
$registered = isset($_GET['registered']) && $_GET['registered'] === '1';
$loggedOut = isset($_GET['logged_out']) && $_GET['logged_out'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid form submission. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $passwordRaw = $_POST['password'] ?? '';

        if ($email === '' || $passwordRaw === '') {
            $message = 'Please enter both email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Enter a valid email address.';
        } else {
            $conn = db_connect();
            $stmt = $conn->prepare('SELECT user_id, fullname, password, role FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();
            $stmt->bind_result($userId, $fullname, $hashedPassword, $role);

            if ($stmt->num_rows === 1 && $stmt->fetch()) {
                if (password_verify($passwordRaw, $hashedPassword)) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['fullname'] = $fullname;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $role;
                    $stmt->close();
                    $conn->close();
                    if ($role === 'admin') {
                        redirect('admin_dashboard.php');
                    }
                    redirect('dashboard.php');
                } else {
                    $message = 'Invalid email or password.';
                }
            } else {
                $message = 'Invalid email or password.';
            }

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
    <title>Login</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #4a90e2 0%, #1f3c88 100%);
            font-family: Arial, sans-serif;
            color: #333;
        }

        .login-wrapper {
            width: min(420px, calc(100% - 32px));
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.18);
            padding: 40px 32px;
            text-align: center;
        }

        .logo {
            width: 90px;
            height: 90px;
            margin: 0 auto 24px;
            background: radial-gradient(circle at top left, #4a90e2 0%, #1f3c88 100%);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #fff;
            font-size: 32px;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .login-wrapper h1 {
            margin: 0 0 8px;
            font-size: 28px;
            color: #1f2d44;
        }

        .login-wrapper p {
            margin: 0 0 28px;
            color: #6b7a99;
            font-size: 15px;
        }

        .login-form {
            display: grid;
            gap: 18px;
        }

        .login-form label {
            display: block;
            text-align: left;
            font-size: 14px;
            margin-bottom: 6px;
            color: #4d5a7a;
        }

        .login-form input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #d8dee7;
            border-radius: 14px;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .login-form input:focus {
            border-color: #4a90e2;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.15);
        }

        .login-form button {
            width: 100%;
            padding: 14px 16px;
            border: none;
            border-radius: 14px;
            background: #4a90e2;
            color: #fff;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .login-form button:hover {
            background: #3a76c8;
            transform: translateY(-1px);
        }

        .strength-wrapper {
            text-align: left;
            gap: 10px;
            display: grid;
        }

        .strength-text {
            font-size: 13px;
            color: #4d5a7a;
        }

        .strength-bar {
            width: 100%;
            height: 10px;
            background: #e6ebf5;
            border-radius: 999px;
            overflow: hidden;
        }

        .strength-bar span {
            display: block;
            height: 100%;
            width: 0%;
            background: #d32f2f;
            border-radius: 999px;
            transition: width 0.25s ease, background 0.25s ease;
        }

        .message {
            margin-bottom: 16px;
            color: #d32f2f;
            font-size: 14px;
        }

        .login-footer {
            margin-top: 18px;
            font-size: 14px;
            color: #7a85a0;
        }

        .login-footer a {
            color: #4a90e2;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="logo">S</div>
        <h1>Sign In</h1>
        <p>Login with your email and password.</p>

        <?php if ($message !== ''): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form class="login-form" action="login.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" required>
            </div>
            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
            <div class="strength-wrapper">
                <div id="strength-text" class="strength-text">Password strength: <strong>None</strong></div>
                <div class="strength-bar"><span id="strength-bar-fill"></span></div>
            </div>
            <button type="submit">Login</button>
        </form>

        <div class="login-footer">
            <p>Don't have an account? <a href="register.php">Register</a></p>
        </div>
    </div>
    <script>
        const form = document.querySelector('.login-form');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const strengthText = document.getElementById('strength-text');
        const strengthBarFill = document.getElementById('strength-bar-fill');

        function getPasswordStrength(password) {
            let score = 0;
            if (password.length >= 8) score += 1;
            if (/[A-Z]/.test(password)) score += 1;
            if (/[a-z]/.test(password)) score += 1;
            if (/[0-9]/.test(password)) score += 1;
            if (/[^A-Za-z0-9]/.test(password)) score += 1;
            return score;
        }

        function updateStrengthMeter(password) {
            const score = getPasswordStrength(password);
            let label = 'None';
            let width = '0%';
            let color = '#d32f2f';

            if (score === 1) {
                label = 'Very Weak';
                width = '20%';
                color = '#d32f2f';
            } else if (score === 2) {
                label = 'Weak';
                width = '40%';
                color = '#f57c00';
            } else if (score === 3) {
                label = 'Fair';
                width = '60%';
                color = '#fbc02d';
            } else if (score === 4) {
                label = 'Good';
                width = '80%';
                color = '#388e3c';
            } else if (score === 5) {
                label = 'Strong';
                width = '100%';
                color = '#2e7d32';
            }

            strengthText.innerHTML = `Password strength: <strong>${label}</strong>`;
            strengthBarFill.style.width = width;
            strengthBarFill.style.background = color;
        }

        passwordInput.addEventListener('input', () => {
            updateStrengthMeter(passwordInput.value);
        });

        form.addEventListener('submit', (event) => {
            const email = emailInput.value.trim();
            const password = passwordInput.value;
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailPattern.test(email)) {
                event.preventDefault();
                alert('Enter a valid email address.');
                emailInput.focus();
                return;
            }

            if (password.length < 8) {
                event.preventDefault();
                alert('Password must be at least 8 characters long.');
                passwordInput.focus();
            }
        });
    </script>
</html>
