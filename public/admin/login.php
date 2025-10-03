<?php
$page_title = 'Admin Login';
require_once '../../includes/auth.php';

// If already logged in as admin, redirect to admin dashboard
if ($auth->isLoggedIn() && $auth->isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';
$message = '';

if ($_POST) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $result = $auth->login($email, $password);
        
        if ($result['success']) {
            if ($auth->isAdmin()) {
                header('Location: index.php');
                exit;
            } else {
                $error = 'Access denied. Admin privileges required.';
                $auth->logout(); // Logout non-admin user
            }
        } else {
            $error = $result['message'];
        }
    }
}

include '../../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card bg-netflix-card">
                <div class="card-header text-center">
                    <h4 class="text-light mb-0">
                        <i class="bi bi-shield-lock me-2"></i>Admin Login
                    </h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="email" class="form-label text-light">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label text-light">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-danger btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login to Admin Panel
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center mt-3">
                        <a href="../index.php" class="text-muted text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i>Back to Homepage
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    <strong>Default Admin Credentials:</strong><br>
                    Email: admin@moviebooking.com<br>
                    Password: admin123
                </small>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
