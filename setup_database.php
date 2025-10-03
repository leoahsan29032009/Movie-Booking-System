<?php
/**
 * Web-based Database Setup
 * Visit this page in your browser to set up the database
 */

$message = '';
$error = '';

if ($_POST) {
    $host = $_POST['host'] ?? 'localhost';
    $username = $_POST['username'] ?? 'root';
    $password = $_POST['password'] ?? '';
    $database = $_POST['database'] ?? 'movie_booking_system';
    
    try {
        // Connect to MySQL server
        $pdo = new PDO("mysql:host=$host", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
        
        // Use the database
        $pdo->exec("USE `$database`");
        
        // Read and execute schema
        $schema = file_get_contents('db/schema.sql');
        // Split schema into individual statements
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^(--|\/\*)/', $statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Read and execute seed data
        $seed = file_get_contents('db/seed.sql');
        // Split seed data into individual statements
        $statements = array_filter(array_map('trim', explode(';', $seed)));
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^(--|\/\*)/', $statement)) {
                $pdo->exec($statement);
            }
        }
        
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
        
        // Test the connection
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM movies");
        $result = $stmt->fetch();
        
        $message = "✅ Database setup completed successfully!<br>";
        $message .= "✅ Found {$result['count']} movies in the database<br>";
        $message .= "✅ You can now access the system!";
        
    } catch (Exception $e) {
        $error = "❌ Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - CineMax</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #141414 0%, #222 100%); 
            color: #fff; 
            min-height: 100vh; 
        }
        .card { 
            background: rgba(255,255,255,0.1); 
            backdrop-filter: blur(10px); 
            border: 1px solid rgba(255,255,255,0.2); 
        }
        .btn-primary { 
            background: #e50914; 
            border-color: #e50914; 
        }
        .btn-primary:hover { 
            background: #b20710; 
            border-color: #b20710; 
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="text-center mb-5">
                    <i class="bi bi-database-gear text-danger" style="font-size: 4rem;"></i>
                    <h1 class="mt-3">Database Setup</h1>
                    <p class="text-muted">CineMax Movie Booking System</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i>
                        <?php echo $message; ?>
                        <div class="mt-3">
                            <a href="public/index.php" class="btn btn-primary me-2">
                                <i class="bi bi-house me-2"></i>Go to Homepage
                            </a>
                            <a href="public/admin/index.php" class="btn btn-outline-light">
                                <i class="bi bi-gear me-2"></i>Admin Panel
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$message): ?>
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
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter your MySQL password">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="database" class="form-label">Database Name</label>
                                    <input type="text" class="form-control" id="database" name="database" value="movie_booking_system" required>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-gear me-2"></i>Setup Database
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <div class="card bg-dark">
                            <div class="card-body">
                                <h6 class="text-light">Default Login Credentials:</h6>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Admin:</small><br>
                                        <code>admin@moviebooking.com</code><br>
                                        <code>admin123</code>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">User:</small><br>
                                        <code>john@example.com</code><br>
                                        <code>password</code>
                                    </div>
                                </div>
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
