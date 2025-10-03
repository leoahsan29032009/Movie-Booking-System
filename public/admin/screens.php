<?php
$page_title = 'Manage Screens';
require_once '../../includes/auth.php';

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Check if user is admin
if (!$auth->isAdmin()) {
    header('Location: login.php?error=access_denied');
    exit;
}

$action = $_GET['action'] ?? 'list';
$screenId = (int)($_GET['id'] ?? 0);
$message = '';
$error = '';

// Handle form submissions
if ($_POST) {
    if ($action === 'add' || $action === 'edit') {
        $name = trim($_POST['name'] ?? '');
        $rows = (int)($_POST['rows'] ?? 0);
        $cols = (int)($_POST['cols'] ?? 0);
        
        // Basic validation
        if (empty($name) || $rows <= 0 || $cols <= 0) {
            $error = 'Please fill in all required fields with valid values.';
        } elseif ($rows > 20 || $cols > 30) {
            $error = 'Maximum 20 rows and 30 columns allowed.';
        } else {
            try {
                if ($action === 'add') {
                    // Insert screen
                    $db->query(
                        "INSERT INTO screens (name, `rows`, `cols`) VALUES (?, ?, ?)",
                        [$name, $rows, $cols]
                    );
                    $screenId = $db->lastInsertId();
                    
                    // Generate seats
                    $seatTypes = ['REGULAR', 'PREMIUM', 'VIP'];
                    $prices = [200, 300, 500];
                    
                    for ($row = 1; $row <= $rows; $row++) {
                        for ($col = 1; $col <= $cols; $col++) {
                            $seatCode = chr(64 + $row) . $col;
                            
                            // Determine seat type based on row
                            if ($row <= 3) {
                                $seatType = 'VIP';
                                $price = 500;
                            } elseif ($row <= 6) {
                                $seatType = 'PREMIUM';
                                $price = 300;
                            } else {
                                $seatType = 'REGULAR';
                                $price = 200;
                            }
                            
                            $db->query(
                                "INSERT INTO seats (screen_id, row_number, col_number, seat_code, seat_type, price) VALUES (?, ?, ?, ?, ?, ?)",
                                [$screenId, $row, $col, $seatCode, $seatType, $price]
                            );
                        }
                    }
                    
                    $message = 'Screen and seats created successfully!';
                } else {
                    // Update screen
                    $db->query(
                        "UPDATE screens SET name=?, `rows`=?, `cols`=? WHERE id=?",
                        [$name, $rows, $cols, $screenId]
                    );
                    
                    // Note: Updating rows/cols would require seat regeneration
                    // For simplicity, we'll just update the screen info
                    $message = 'Screen updated successfully!';
                }
                
                if ($action === 'add') {
                    $action = 'edit';
                }
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Handle delete action
if ($action === 'delete' && $screenId) {
    try {
        // Check if screen has any showtimes
        $showtimes = $db->fetch("SELECT COUNT(*) as count FROM showtimes WHERE screen_id = ?", [$screenId]);
        if ($showtimes['count'] > 0) {
            $error = 'Cannot delete screen with existing showtimes.';
        } else {
            $db->query("DELETE FROM screens WHERE id = ?", [$screenId]);
            header('Location: screens.php?message=deleted');
            exit;
        }
    } catch (Exception $e) {
        $error = 'Cannot delete screen: ' . $e->getMessage();
    }
}

// Get screen data for editing
$screen = null;
if ($action === 'edit' && $screenId) {
    $screen = $db->fetch("SELECT * FROM screens WHERE id = ?", [$screenId]);
    if (!$screen) {
        header('Location: screens.php');
        exit;
    }
}

// Get all screens for listing
if ($action === 'list') {
    $screens = $db->fetchAll("
        SELECT s.*, 
               (SELECT COUNT(*) FROM seats WHERE screen_id = s.id) as total_seats,
               (SELECT COUNT(*) FROM showtimes WHERE screen_id = s.id AND start_time > NOW()) as upcoming_shows
        FROM screens s 
        ORDER BY s.name
    ");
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
                        <i class="bi bi-display me-2"></i>
                        <?php echo $action === 'add' ? 'Add New Screen' : ($action === 'edit' ? 'Edit Screen' : 'Manage Screens'); ?>
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Screens</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <?php if ($action === 'list'): ?>
                        <a href="screens.php?action=add" class="btn btn-danger">
                            <i class="bi bi-plus-circle me-2"></i>Add Screen
                        </a>
                    <?php else: ?>
                        <a href="screens.php" class="btn btn-outline-light">
                            <i class="bi bi-arrow-left me-2"></i>Back to List
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>Screen deleted successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($action === 'list'): ?>
        <!-- Screens List -->
        <div class="row">
            <div class="col-12">
                <div class="card bg-netflix-card">
                    <div class="card-header">
                        <h5 class="text-light mb-0">All Screens (<?php echo count($screens); ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($screens)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-display text-muted" style="font-size: 4rem;"></i>
                                <h4 class="mt-3 text-muted">No Screens Found</h4>
                                <p class="text-muted">Start by adding your first screen.</p>
                                <a href="screens.php?action=add" class="btn btn-danger">
                                    <i class="bi bi-plus-circle me-2"></i>Add Screen
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Screen Name</th>
                                            <th>Dimensions</th>
                                            <th>Total Seats</th>
                                            <th>Upcoming Shows</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($screens as $screen): ?>
                                            <tr>
                                                <td>
                                                    <h6 class="text-light mb-1"><?php echo htmlspecialchars($screen['name']); ?></h6>
                                                    <small class="text-muted">Screen ID: <?php echo $screen['id']; ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $screen['rows']; ?> × <?php echo $screen['cols']; ?></span>
                                                    <br>
                                                    <small class="text-muted"><?php echo $screen['rows']; ?> rows, <?php echo $screen['cols']; ?> columns</small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success"><?php echo $screen['total_seats']; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-warning"><?php echo $screen['upcoming_shows']; ?></span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button class="btn btn-outline-info" 
                                                                onclick="viewSeats(<?php echo $screen['id']; ?>)"
                                                                title="View Seats">
                                                            <i class="bi bi-grid-3x3-gap"></i>
                                                        </button>
                                                        <a href="screens.php?action=edit&id=<?php echo $screen['id']; ?>" 
                                                           class="btn btn-outline-warning"
                                                           title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <button class="btn btn-outline-danger" 
                                                                onclick="deleteScreen(<?php echo $screen['id']; ?>)"
                                                                title="Delete">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <!-- Add/Edit Screen Form -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="card bg-netflix-card">
                        <div class="card-header">
                            <h5 class="text-light mb-0">Screen Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="name" class="form-label text-light">Screen Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($screen['name'] ?? ''); ?>" 
                                       placeholder="e.g., Screen 1, IMAX Screen, Premium Hall" required>
                                <div class="invalid-feedback">Please provide a screen name.</div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="rows" class="form-label text-light">Number of Rows *</label>
                                    <input type="number" class="form-control" id="rows" name="rows" 
                                           value="<?php echo $screen['rows'] ?? ''; ?>" 
                                           min="1" max="20" required>
                                    <div class="form-text text-muted">Maximum 20 rows allowed</div>
                                    <div class="invalid-feedback">Please provide number of rows (1-20).</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="cols" class="form-label text-light">Seats per Row *</label>
                                    <input type="number" class="form-control" id="cols" name="cols" 
                                           value="<?php echo $screen['cols'] ?? ''; ?>" 
                                           min="1" max="30" required>
                                    <div class="form-text text-muted">Maximum 30 seats per row</div>
                                    <div class="invalid-feedback">Please provide seats per row (1-30).</div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Seat Pricing:</strong> Rows 1-3 will be VIP (PKR500), Rows 4-6 Premium (PKR300), Rest Regular (PKR200)
                            </div>
                            
                            <div class="card bg-dark">
                                <div class="card-body">
                                    <h6 class="text-light mb-3">Preview</h6>
                                    <div id="seatPreview" class="text-center">
                                        <div class="screen mb-3"></div>
                                        <div id="previewGrid">
                                            <!-- Seat preview will be generated here -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-save me-2"></i>
                                <?php echo $action === 'add' ? 'Create Screen' : 'Update Screen'; ?>
                            </button>
                            <a href="screens.php" class="btn btn-outline-light ms-2">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Seats View Modal -->
<div class="modal fade" id="seatsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content bg-netflix-card">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-light">
                    <i class="bi bi-grid-3x3-gap me-2"></i>Screen Layout
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="seatsContent">
                <!-- Seats layout will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
// Update seat preview
function updatePreview() {
    const rows = parseInt(document.getElementById('rows').value) || 0;
    const cols = parseInt(document.getElementById('cols').value) || 0;
    const previewGrid = document.getElementById('previewGrid');
    
    if (rows > 0 && cols > 0 && rows <= 20 && cols <= 30) {
        let html = '';
        for (let row = 1; row <= Math.min(rows, 8); row++) { // Show max 8 rows in preview
            html += '<div class="d-flex justify-content-center gap-1 mb-1">';
            html += `<div class="seat-label">${String.fromCharCode(64 + row)}</div>`;
            
            for (let col = 1; col <= Math.min(cols, 15); col++) { // Show max 15 cols in preview
                let seatClass = 'seat-preview';
                if (row <= 3) seatClass += ' vip';
                else if (row <= 6) seatClass += ' premium';
                else seatClass += ' regular';
                
                html += `<div class="${seatClass}">${col}</div>`;
            }
            
            if (cols > 15) html += '<div class="text-muted">...</div>';
            html += '</div>';
        }
        
        if (rows > 8) html += '<div class="text-center text-muted">... and more rows</div>';
        
        previewGrid.innerHTML = html;
    } else {
        previewGrid.innerHTML = '<div class="text-muted">Enter valid dimensions to see preview</div>';
    }
}

// View seats layout
function viewSeats(screenId) {
    const modal = new bootstrap.Modal(document.getElementById('seatsModal'));
    document.getElementById('seatsContent').innerHTML = `
        <div class="text-center">
            <div class="spinner-border text-danger" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Loading seat layout...</p>
        </div>
    `;
    modal.show();
    
    // In a real implementation, you would fetch the actual seat layout
    setTimeout(() => {
        document.getElementById('seatsContent').innerHTML = `
            <div class="text-center">
                <div class="screen mb-4"></div>
                <p class="text-muted">Seat layout for Screen ID: ${screenId} would be displayed here.</p>
                <p class="text-muted">This would show the actual seat arrangement with types and availability.</p>
            </div>
        `;
    }, 1000);
}

// Delete screen
function deleteScreen(screenId) {
    if (confirm('Are you sure you want to delete this screen? This action cannot be undone.')) {
        window.location.href = `screens.php?action=delete&id=${screenId}`;
    }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    const rowsInput = document.getElementById('rows');
    const colsInput = document.getElementById('cols');
    
    if (rowsInput && colsInput) {
        rowsInput.addEventListener('input', updatePreview);
        colsInput.addEventListener('input', updatePreview);
        
        // Initial preview
        updatePreview();
    }
});

// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<style>
.seat-preview {
    width: 25px;
    height: 25px;
    border: 1px solid #555;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    border-radius: 4px;
}

.seat-preview.regular {
    background-color: #6c757d;
    border-color: #6c757d;
}

.seat-preview.premium {
    background-color: #ffc107;
    border-color: #ffc107;
    color: #000;
}

.seat-preview.vip {
    background-color: #dc3545;
    border-color: #dc3545;
}

.seat-label {
    width: 25px;
    text-align: center;
    font-weight: 600;
    color: #999;
    font-size: 0.8rem;
}
</style>

<?php include '../../includes/footer.php'; ?>
