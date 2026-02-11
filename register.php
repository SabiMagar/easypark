<?php
require_once __DIR__ . '/functions/helper.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if ($name === '' || $email === '' || $password === '' || $confirm_password === '') {
        $errors[] = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } else {
        if (find_user_by_email($email)) {
            $errors[] = 'Email is already registered.';
        } else {
            if (!in_array($role, ['user', 'owner'], true)) {
                $role = 'user';
            }
            if (create_user($name, $email, $password, $role)) {
                $user = authenticate_user($email, $password);
                if ($user) {
                    $_SESSION['user'] = [
                        'id'    => $user['id'],
                        'name'  => $user['name'],
                        'email' => $user['email'],
                        'role'  => $user['role'],
                    ];
                    redirect('dashboard.php');
                } else {
                    redirect('login.php');
                }
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EasyPark</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="main-header">
        <div class="container header-inner">
            <div class="logo">EasyPark</div>
            <nav class="main-nav">
                <a href="index.html">Home</a>
                <a href="login.php">Login</a>
                <a href="register.php" class="active">Register</a>
                <a href="dashboard.php">Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="auth-main">
        <div class="container auth-container">
            <div class="card auth-card">
                <h1>Create Account</h1>

                <?php if ($errors): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $e): ?>
                            <p><?php echo htmlspecialchars($e); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" id="register-form" novalidate>
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role">
                            <option value="user">User (Driver)</option>
                            <option value="owner">Owner (Parking Space Owner)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Register</button>
                    <p class="auth-switch">Already have an account? <a href="login.php">Login</a></p>
                </form>
            </div>
        </div>
    </main>

    <script src="js/main.js"></script>
</body>
</html>

