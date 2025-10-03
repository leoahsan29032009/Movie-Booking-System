<?php
require_once __DIR__ . '/auth.php';
$currentUser = $auth->getCurrentUser();
?>

<nav class="navbar navbar-expand-lg navbar-dark bg-netflix fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold fs-3" href="index.php">
            <span class="logo">H&A</span>
            <span class="ms-2" style="color: #ff4b2b; font-weight: bold; font-size: 22px;">MovieNest</span>
            <small class="text-muted ms-2">Admin Panel</small>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="movies.php">
                        <i class="bi bi-film me-1"></i>Movies
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="screens.php">
                        <i class="bi bi-display me-1"></i>Screens
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="showtimes.php">
                        <i class="bi bi-calendar3 me-1"></i>Showtimes
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="bookings.php">
                        <i class="bi bi-ticket-perforated me-1"></i>Bookings
                    </a>
                </li>
            </ul>
            
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" href="../index.php" target="_blank">
                        <i class="bi bi-eye me-1"></i>View Site
                    </a>
                </li>
                <?php if ($currentUser): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-2 fs-5"></i>
                            <span><?php echo htmlspecialchars($currentUser['name']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end bg-dark">
                            <li><h6 class="dropdown-header text-light"><?php echo htmlspecialchars($currentUser['email']); ?></h6></li>
                            <li><hr class="dropdown-divider bg-secondary"></li>
                            <li><a class="dropdown-item text-light" href="../dashboard.php">
                                <i class="bi bi-person me-2"></i>User Profile
                            </a></li>
                            <li><a class="dropdown-item text-light" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Add top padding to body content to account for fixed navbar -->
<div style="padding-top: 80px;"></div>
