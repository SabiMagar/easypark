<?php
require_once __DIR__ . '/functions/helper.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    } else {
        $user = authenticate_user($email, $password);
        if ($user) {
            // Store only minimal info in session
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            redirect('dashboard.php');
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EasyPark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container header-inner">
            <div class="logo">EasyPark</div>
            <nav class="main-nav">
                <a href="index.html">Home</a>
                <a href="login.php" class="active">Login</a>
                <a href="register.php">Register</a>
                <a href="dashboard.php">Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="auth-main">
        <div class="container auth-container">
            <div class="card auth-card">
                <h1>Login</h1>

                <?php if ($errors): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $e): ?>
                            <p><?php echo htmlspecialchars($e); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" id="login-form" novalidate>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Login</button>
                    <p class="auth-switch">Don't have an account? <a href="register.php">Register</a></p>
                </form>
            </div>
        </div>
    </main>

    <script src="js/main.js"></script>
</body>
</html>

