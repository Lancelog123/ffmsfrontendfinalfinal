<?php
if (isset($_POST['signup'])) {
    $fullname = $_POST['fullname'] ?? '';
    $username = $_POST['username'] ?? '';
    $email    = $_POST['email'] ?? '';
    $phone    = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    $apiUrl = "http://127.0.0.1:8000/api/register"; // Laravel API endpoint

    $data = [
        "fullname" => $fullname,
        "username" => $username,
        "email"    => $email,
        "phone"    => $phone,
        "password" => $password,
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: applica tion/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['message'])) {
        $successMsg = htmlspecialchars($result['message']);
    } else {
        $errorMsg = "Signup failed.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Signup | Pond Management System</title>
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

        .signup-container {
            background: #ffffff;
            padding: 2.5rem;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            width: 400px;
            text-align: center;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .signup-container img {
            width: 110px;
            height: 110px;
            margin-bottom: 20px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #0077b6;
            box-shadow: 0 0 10px rgba(0,119,182,0.3);
        }

        .signup-container h2 {
            margin-bottom: 1rem;
            font-size: 26px;
            color: #023e8a;
            font-weight: 600;
        }

        .signup-container p {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .signup-container input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .signup-container input:focus {
            border: 1px solid #0077b6;
            box-shadow: 0 0 5px rgba(0,119,182,0.3);
        }

        .signup-container button {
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

        .signup-container button:hover {
            background: #005f8a;
            transform: translateY(-1px);
        }

        .signup-container a {
            color: #0077b6;
            text-decoration: none;
            font-weight: 500;
        }

        .signup-container a:hover {
            text-decoration: underline;
        }

        .success-msg {
            color: green;
            text-align: center;
            margin-top: 15px;
            background: #e6ffe6;
            padding: 8px;
            border-radius: 6px;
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
    <div class="signup-container">
        <!-- 🌊 Your logo -->
        <img src="https://i.pinimg.com/736x/b9/cd/67/b9cd67438e6a0377ecbd6e8054279401.jpg" alt="Logo">

        <h2>Create an Account</h2>
        <p>Join our Pond Management System today.</p>

        <?php if (!empty($successMsg)): ?>
            <p class="success-msg">✅ <?= $successMsg ?></p>
        <?php elseif (!empty($errorMsg)): ?>
            <p class="error-msg">❌ <?= $errorMsg ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="fullname" placeholder="Full Name" required>
            <input type="text" name="username" placeholder="Username" required autocomplete="username">
            <input type="email" name="email" placeholder="Email Address" required>
            <input type="text" name="phone" placeholder="Phone Number">
            <input type="password" name="password" placeholder="Password" required autocomplete="new-password">
            <button type="submit" name="signup">Sign Up</button>
        </form>

        <footer>
            Already have an account? <a href="login.php">Login here</a>
        </footer>
    </div>
</body>
</html>
