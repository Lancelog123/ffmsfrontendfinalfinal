<?php
session_start();

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $apiUrl = "http://127.0.0.1:8000/api/login"; // Laravel login endpoint

    $data = [
        "username" => $username,
        "password" => $password
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['user']) && isset($result['token'])) {
        $_SESSION['user_id']  = $result['user']['id'];
        $_SESSION['role']     = $result['user']['role'];
        $_SESSION['fullname'] = $result['user']['fullname'];
        $_SESSION['token']    = $result['token']; // Save token for later API calls
    
        if ($result['user']['role'] === 'admin') {
            header("Location: analytics.php");
        } else {
            header("Location: worker_dashboard.php");
        }
        exit();
    } else {
        $errorMsg = htmlspecialchars($result['message'] ?? 'Login failed.');
    }
    
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Pond Management System</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0077b6, #48cae4);
            display: flex;
            height: 100vh;
            justify-content: center;
            align-items: center;
        }

        .login-container {
            background: #ffffff;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            width: 370px;
            text-align: center;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-container img {
            width: 110px;
            height: 110px;
            margin-bottom: 20px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #0077b6;
            box-shadow: 0 0 10px rgba(0,119,182,0.3);
        }

        .login-container h2 {
            margin-bottom: 1rem;
            font-size: 26px;
            color: #023e8a;
            font-weight: 600;
        }

        .login-container p {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .login-container input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .login-container input:focus {
            border: 1px solid #0077b6;
            box-shadow: 0 0 5px rgba(0,119,182,0.3);
        }

        .login-container button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            background: #0077b6;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .login-container button:hover {
            background: #005f8a;
            transform: translateY(-1px);
        }

        .login-container a {
            color: #0077b6;
            text-decoration: none;
            font-weight: 500;
        }

        .login-container a:hover {
            text-decoration: underline;
        }

        .error-msg {
            color: red;
            text-align: center;
            margin-top: 15px;
            background: #ffe5e5;
            padding: 8px;
            border-radius: 6px;
        }

        footer {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- 🌊 Your logo -->
        <img src="https://i.pinimg.com/736x/b9/cd/67/b9cd67438e6a0377ecbd6e8054279401.jpg" alt="Logo">

        <h2>Pond Management System</h2>
        <p>Welcome back! Please log in to continue.</p>

        <?php if (!empty($errorMsg)): ?>
            <p class="error-msg">❌ <?= $errorMsg ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Username" required autocomplete="username">
            <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
            <button type="submit" name="login">Login</button>
        </form>

        <footer>
            Don’t have an account? <a href="signup.php">Register</a>
        </footer>
    </div>
</body>
</html>
