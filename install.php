<?php
/**
 * CineMax Movie Booking System - Installation Script
 * 
 * This script helps you set up the database and initial configuration.
 * Run this once after uploading the files to your server.
 */

// Check if already installed
if (file_exists('config/installed.flag')) {
    die('System is already installed. Delete config/installed.flag to reinstall.');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Database configuration form
if ($_POST && $step == 1) {
    $host = trim($_POST['host'] ?? 'localhost');
    $username = trim($_POST['username'] ?? 'root');
    $password = trim($_POST['password'] ?? '');
    $database = trim($_POST['database'] ?? 'movie_booking_system');
    
    // Test database connection
    try {
        $pdo = new PDO("mysql:host=$host", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
        $pdo->exec("USE `$database`");
        
        // Update config file
        $configContent = "<?php
// Database configuration
define('DB_HOST', '$host');
define('DB_USER', '$username');
define('DB_PASS', '$password');
define('DB_NAME', '$database');

class Database {
    private \$host = DB_HOST;
    private \$user = DB_USER;
    private \$password = DB_PASS;
    private \$database = DB_NAME;
    private \$connection;

    public function __construct() {
        \$this->connect();
    }

    private function connect() {
        try {
            \$this->connection = new PDO(
                \"mysql:host={\$this->host};dbname={\$this->database};charset=utf8mb4\",
                \$this->user,
                \$this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException \$e) {
            die(\"Database connection failed: \" . \$e->getMessage());
        }
    }

    public function getConnection() {
        return \$this->connection;
    }

    public function query(\$sql, \$params = []) {
        try {
            \$stmt = \$this->connection->prepare(\$sql);
            \$stmt->execute(\$params);
            return \$stmt;
        } catch (PDOException \$e) {
            throw new Exception(\"Query failed: \" . \$e->getMessage());
        }
    }

    public function fetch(\$sql, \$params = []) {
        \$stmt = \$this->query(\$sql, \$params);
        return \$stmt->fetch();
    }

    public function fetchAll(\$sql, \$params = []) {
        \$stmt = \$this->query(\$sql, \$params);
        return \$stmt->fetchAll();
    }

    public function lastInsertId() {
        return \$this->connection->lastInsertId();
    }
}

// Global database instance
\$db = new Database();
?>";
        
        file_put_contents('config/db.php', $configContent);
        
        // Import database schema
        $schema = file_get_contents('db/schema.sql');
        $pdo->exec($schema);
        
        // Import sample data
        $seed = file_get_contents('db/seed.sql');
        $pdo->exec($seed);
        
        // Create installed flag
        file_put_contents('config/installed.flag', date('Y-m-d H:i:s'));
        
        $success = 'Installation completed successfully! You can now access the system.';
        $step = 3;
        
    } catch (Exception $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineMax - Installation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #141414 0%, #222 100%); color: #fff; min-height: 100vh; }
        .card { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); }
        .btn-primary { background: #e50914; border-color: #e50914; }
        .btn-primary:hover { background: #b20710; border-color: #b20710; }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="text-center mb-5">
                    <i class="bi bi-film text-danger" style="font-size: 4rem;"></i>
                    <h1 class="mt-3">CineMax Installation</h1>
                    <p class="text-muted">Movie Booking System Setup</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($step == 1): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-database me-2"></i>Database Configuration</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="host" class="form-label">Database Host</label>
                                    <input type="text" class="form-control" id="host" name="host" value="localhost" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" value="root" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="database" class="form-label">Database Name</label>
                                    <input type="text" class="form-control" id="database" name="database" value="movie_booking_system" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-gear me-2"></i>Install System
                                </button>
                            </form>
                        </div>
                    </div>
                    
                <?php elseif ($step == 3): ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="bi bi-check-circle text-success mb-3" style="font-size: 4rem;"></i>
                            <h4 class="text-success mb-3">Installation Complete!</h4>
                            <p class="text-muted mb-4">Your CineMax Movie Booking System is ready to use.</p>
                            
                            <div class="row mb-4">
                                <div class="col-6">
                                    <div class="card bg-dark">
                                        <div class="card-body">
                                            <h6 class="text-light">Admin Access</h6>
                                            <p class="text-muted small mb-1">Email: admin@moviebooking.com</p>
                                            <p class="text-muted small">Password: admin123</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="card bg-dark">
                                        <div class="card-body">
                                            <h6 class="text-light">User Access</h6>
                                            <p class="text-muted small mb-1">Email: john@example.com</p>
                                            <p class="text-muted small">Password: password</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="public/index.php" class="btn btn-primary">
                                    <i class="bi bi-house me-2"></i>Go to Homepage
                                </a>
                                <a href="public/admin/index.php" class="btn btn-outline-light">
                                    <i class="bi bi-gear me-2"></i>Admin Panel
                                </a>
                            </div>
                            
                            <div class="mt-4">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Don't forget to set up the cron job for showtime expiry.
                                </small>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
