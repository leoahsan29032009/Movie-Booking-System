<?php
$page_title = 'Reports & Analytics';
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: login.php');
    exit;
}

require_once '../../src/Services/ReportService.php';
require_once '../../src/Services/I18nService.php';

use MovieBooking\Services\ReportService;
use MovieBooking\Services\I18nService;

$reportService = new ReportService($db);
$i18n = new I18nService($db);

// Set locale from session or default
$locale = $_SESSION['locale'] ?? 'en';
$i18n->setLocale($locale);

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$endDate = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get reports
$occupancyReport = $reportService->getOccupancyReport($startDate, $endDate);
$revenueReport = $reportService->getRevenueReport($startDate, $endDate);
$dashboardStats = $reportService->getDashboardStats();

// Handle export requests
if ($_POST && isset($_POST['export_type'])) {
    $exportType = $_POST['export_type'];
    $exportParams = [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'status' => $_POST['status'] ?? null
    ];
    
    $result = $reportService->generateCSVExport($exportType, $exportParams, $_SESSION['user_id']);
    
    if ($result['success']) {
        $_SESSION['export_download'] = $result['export_id'];
        header('Location: reports.php?export=' . $result['export_id']);
        exit;
    } else {
        $error = $result['message'];
    }
}

// Handle export download
$exportId = $_GET['export'] ?? null;
$exportFile = null;
if ($exportId) {
    $exportResult = $reportService->getExportFile($exportId, $_SESSION['user_id']);
    if ($exportResult['success']) {
        $exportFile = $exportResult;
    }
}

include '../../includes/header.php';
include '../../includes/admin_navbar.php';
?>

<div class="container-fluid py-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="text-light mb-1">
                        <i class="bi bi-graph-up me-2"></i>
                        Reports & Analytics
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Reports</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <button class="btn btn-outline-light" onclick="refreshReports()">
                        <i class="bi bi-arrow-clockwise me-2"></i>Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Download Alert -->
    <?php if ($exportFile): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-download me-2"></i>
            Export ready! <a href="<?php echo $exportFile['file_path']; ?>" download="<?php echo $exportFile['filename']; ?>" class="alert-link">Click here to download</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Error Alert -->
    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Date Range Filter -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="start_date" class="form-label text-light">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="end_date" class="form-label text-light">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-danger me-2">Apply Filter</button>
                            <a href="reports.php" class="btn btn-outline-light">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-calendar-check text-success" style="font-size: 2rem;"></i>
                    <h4 class="mt-2 text-light"><?php echo $dashboardStats['today']['bookings'] ?? 0; ?></h4>
                    <p class="text-muted mb-0">Today's Bookings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-currency-dollar text-warning" style="font-size: 2rem;"></i>
                    <h4 class="mt-2 text-light">PKR <?php echo number_format($dashboardStats['today']['revenue'] ?? 0, 0); ?></h4>
                    <p class="text-muted mb-0">Today's Revenue</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-clock text-info" style="font-size: 2rem;"></i>
                    <h4 class="mt-2 text-light"><?php echo $dashboardStats['active_holds'] ?? 0; ?></h4>
                    <p class="text-muted mb-0">Active Holds</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-netflix-card text-center">
                <div class="card-body">
                    <i class="bi bi-list-ul text-primary" style="font-size: 2rem;"></i>
                    <h4 class="mt-2 text-light"><?php echo $dashboardStats['waitlist_entries'] ?? 0; ?></h4>
                    <p class="text-muted mb-0">Waitlist Entries</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Buttons -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Export Data</h5>
                </div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <input type="hidden" name="start_date" value="<?php echo $startDate; ?>">
                        <input type="hidden" name="end_date" value="<?php echo $endDate; ?>">
                        
                        <div class="col-md-3">
                            <button type="submit" name="export_type" value="OCCUPANCY" class="btn btn-outline-light w-100">
                                <i class="bi bi-download me-2"></i>Export Occupancy
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="export_type" value="REVENUE" class="btn btn-outline-light w-100">
                                <i class="bi bi-download me-2"></i>Export Revenue
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" name="export_type" value="BOOKINGS" class="btn btn-outline-light w-100">
                                <i class="bi bi-download me-2"></i>Export Bookings
                            </button>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">All Status</option>
                                <option value="PENDING">Pending</option>
                                <option value="PAID">Paid</option>
                                <option value="CANCELLED">Cancelled</option>
                            </select>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Occupancy Report -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Occupancy Report</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Movie</th>
                                    <th>Showtime</th>
                                    <th>Screen</th>
                                    <th>Occupancy</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($occupancyReport as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['movie_title']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($row['start_time'])); ?></td>
                                        <td><?php echo htmlspecialchars($row['screen_name']); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="progress me-2" style="width: 100px; height: 20px;">
                                                    <div class="progress-bar" style="width: <?php echo $row['occupancy_percentage']; ?>%"></div>
                                                </div>
                                                <span><?php echo $row['occupancy_percentage']; ?>%</span>
                                            </div>
                                        </td>
                                        <td>PKR <?php echo number_format($row['revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Report -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Revenue Report</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Bookings</th>
                                    <th>Base Revenue</th>
                                    <th>Dynamic Pricing</th>
                                    <th>Total Revenue</th>
                                    <th>Avg Multiplier</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($revenueReport as $row): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y', strtotime($row['date'])); ?></td>
                                        <td><?php echo $row['total_bookings']; ?></td>
                                        <td>PKR <?php echo number_format($row['base_revenue'], 2); ?></td>
                                        <td>PKR <?php echo number_format($row['dynamic_pricing_revenue'], 2); ?></td>
                                        <td>PKR <?php echo number_format($row['total_revenue'], 2); ?></td>
                                        <td><?php echo number_format($row['avg_multiplier'], 2); ?>x</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Movies -->
    <?php if (!empty($dashboardStats['top_movies'])): ?>
    <div class="row">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">Top Movies This Month</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Movie</th>
                                    <th>Bookings</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dashboardStats['top_movies'] as $movie): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($movie['title']); ?></td>
                                        <td><?php echo $movie['bookings']; ?></td>
                                        <td>PKR <?php echo number_format($movie['revenue'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function refreshReports() {
    window.location.reload();
}
</script>

<?php include '../../includes/footer.php'; ?>
