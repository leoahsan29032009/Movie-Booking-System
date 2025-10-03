<?php
require_once __DIR__ . '/auth.php';
$currentUser = $auth->getCurrentUser();
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-netflix fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="index.php">
            <span class="logo">H&A</span>
            <span class="ms-2" style="color: #ff4b2b; font-weight: bold; font-size: 22px;">MovieNest</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-house me-1"></i>Home
                    </a>
                </li>
                <?php if ($currentUser): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-ticket-perforated me-1"></i>My Bookings
                        </a>
                    </li>
                    <?php if ($auth->isAdmin()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-gear me-1"></i>Admin
                            </a>
                            <ul class="dropdown-menu bg-dark">
                                <li><a class="dropdown-item text-light" href="admin/index.php">Dashboard</a></li>
                                <li><a class="dropdown-item text-light" href="admin/movies.php">Movies</a></li>
                                <li><a class="dropdown-item text-light" href="admin/screens.php">Screens</a></li>
                                <li><a class="dropdown-item text-light" href="admin/showtimes.php">Showtimes</a></li>
                                <li><a class="dropdown-item text-light" href="admin/bookings.php">Bookings</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            
            <!-- Search Form -->
            <form class="d-flex me-3" method="GET" action="index.php">
                <div class="input-group">
                    <input class="form-control bg-dark text-light border-secondary" 
                           type="search" 
                           name="search" 
                           placeholder="Search movies..." 
                           value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button class="btn btn-outline-danger" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav">
                <?php if ($currentUser): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-2 fs-5"></i>
                            <span><?php echo htmlspecialchars($currentUser['name']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end bg-dark">
                            <li><h6 class="dropdown-header text-light"><?php echo htmlspecialchars($currentUser['email']); ?></h6></li>
                            <li><hr class="dropdown-divider bg-secondary"></li>
                            <li><a class="dropdown-item text-light" href="dashboard.php">
                                <i class="bi bi-person me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item text-light" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-outline-danger ms-2 px-3" href="register.php">
                            Sign Up
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Add top padding to body content to account for fixed navbar -->
<div style="padding-top: 80px;"></div>
