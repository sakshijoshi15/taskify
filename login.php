<?php
require_once 'header.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $error = '';
    
    if (empty($login) || empty($password)) {
        $error = "Both fields are required.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user->password)) {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['flash_message'] = "Welcome back, " . htmlspecialchars($user->username) . "!";
            $_SESSION['flash_type'] = "success";
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username/email or password.";
        }
    }
}
?>

<div class="row justify-content-center mt-5 mb-5 w-100 p-3 mx-0">
    <div class="col-md-5">
        <div class="card shadow-sm h-100">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h2 class="fw-bold text-primary-custom">Welcome Back</h2>
                    <p class="text-muted">Log in to Taskify to access your dashboard</p>
                </div>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Username or Email</label>
                        <input type="text" name="login" class="form-control form-control-lg" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-medium">Password</label>
                        <input type="password" name="password" class="form-control form-control-lg" required>
                    </div>
                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold">Login</button>
                    </div>
                    <div class="text-center">
                        <p class="mb-0 text-muted">Don't have an account? <a href="register.php" class="text-primary-custom fw-semibold text-decoration-none">Sign up</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
