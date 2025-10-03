<?php
$page_title = 'Pricing Rules';
require_once '../../includes/auth.php';

// Check if user is logged in and is admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: login.php');
    exit;
}

require_once '../../src/Services/PricingService.php';
require_once '../../src/Services/I18nService.php';

use MovieBooking\Services\PricingService;
use MovieBooking\Services\I18nService;

$pricingService = new PricingService($db);
$i18n = new I18nService($db);

// Set locale from session or default
$locale = $_SESSION['locale'] ?? 'en';
$i18n->setLocale($locale);

$message = '';
$error = '';

// Handle form submissions
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $ruleType = $_POST['rule_type'] ?? '';
        $multiplier = (float)($_POST['multiplier'] ?? 1.0);
        $priority = (int)($_POST['priority'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        // Parse conditions based on rule type
        $conditions = [];
        switch ($ruleType) {
            case 'OCCUPANCY':
                $conditions = [
                    'occupancy_threshold' => (int)($_POST['occupancy_threshold'] ?? 80)
                ];
                break;
            case 'TIME_BEFORE_SHOW':
                $conditions = [
                    'minutes_before_show' => (int)($_POST['minutes_before_show'] ?? 30)
                ];
                break;
            case 'SEAT_TYPE':
                $seatTypes = $_POST['seat_types'] ?? [];
                $conditions = [
                    'seat_types' => $seatTypes
                ];
                break;
            case 'GLOBAL':
                $conditions = [];
                break;
        }
        
        $result = $pricingService->createRule($name, $ruleType, $conditions, $multiplier, $priority);
        
        if ($result['success']) {
            $message = 'Pricing rule created successfully!';
        } else {
            $error = $result['message'];
        }
    } elseif ($action === 'update') {
        $ruleId = (int)($_POST['rule_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $ruleType = $_POST['rule_type'] ?? '';
        $multiplier = (float)($_POST['multiplier'] ?? 1.0);
        $priority = (int)($_POST['priority'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        // Parse conditions based on rule type
        $conditions = [];
        switch ($ruleType) {
            case 'OCCUPANCY':
                $conditions = [
                    'occupancy_threshold' => (int)($_POST['occupancy_threshold'] ?? 80)
                ];
                break;
            case 'TIME_BEFORE_SHOW':
                $conditions = [
                    'minutes_before_show' => (int)($_POST['minutes_before_show'] ?? 30)
                ];
                break;
            case 'SEAT_TYPE':
                $seatTypes = $_POST['seat_types'] ?? [];
                $conditions = [
                    'seat_types' => $seatTypes
                ];
                break;
            case 'GLOBAL':
                $conditions = [];
                break;
        }
        
        $result = $pricingService->updateRule($ruleId, $name, $ruleType, $conditions, $multiplier, $priority, $isActive);
        
        if ($result['success']) {
            $message = 'Pricing rule updated successfully!';
        } else {
            $error = $result['message'];
        }
    } elseif ($action === 'delete') {
        $ruleId = (int)($_POST['rule_id'] ?? 0);
        
        $result = $pricingService->deleteRule($ruleId);
        
        if ($result['success']) {
            $message = 'Pricing rule deleted successfully!';
        } else {
            $error = $result['message'];
        }
    }
}

// Get all pricing rules
$rules = $pricingService->getAllRules();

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
                        <i class="bi bi-currency-dollar me-2"></i>
                        Pricing Rules
                    </h2>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Dashboard</a></li>
                            <li class="breadcrumb-item active">Pricing Rules</li>
                        </ol>
                    </nav>
                </div>
                <div>
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#createRuleModal">
                        <i class="bi bi-plus-circle me-2"></i>Add Rule
                    </button>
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

    <!-- Pricing Rules List -->
    <div class="row">
        <div class="col-12">
            <div class="card bg-netflix-card">
                <div class="card-header">
                    <h5 class="text-light mb-0">All Pricing Rules (<?php echo count($rules); ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($rules)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-currency-dollar text-muted" style="font-size: 4rem;"></i>
                            <h4 class="mt-3 text-muted">No Pricing Rules Found</h4>
                            <p class="text-muted">Create your first pricing rule to get started.</p>
                            <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#createRuleModal">
                                <i class="bi bi-plus-circle me-2"></i>Add Rule
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Conditions</th>
                                        <th>Multiplier</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rules as $rule): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($rule['name']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $rule['rule_type']; ?></span>
                                            </td>
                                            <td>
                                                <?php
                                                $conditions = json_decode($rule['conditions'], true);
                                                if ($rule['rule_type'] === 'OCCUPANCY') {
                                                    echo "Occupancy > {$conditions['occupancy_threshold']}%";
                                                } elseif ($rule['rule_type'] === 'TIME_BEFORE_SHOW') {
                                                    echo "Within {$conditions['minutes_before_show']} minutes";
                                                } elseif ($rule['rule_type'] === 'SEAT_TYPE') {
                                                    echo "Seat types: " . implode(', ', $conditions['seat_types']);
                                                } else {
                                                    echo "Global rule";
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning"><?php echo $rule['multiplier']; ?>x</span>
                                            </td>
                                            <td><?php echo $rule['priority']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $rule['is_active'] ? 'success' : 'secondary'; ?>">
                                                    <?php echo $rule['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-warning" 
                                                            onclick="editRule(<?php echo htmlspecialchars(json_encode($rule)); ?>)"
                                                            title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="btn btn-outline-danger" 
                                                            onclick="deleteRule(<?php echo $rule['id']; ?>)"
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
</div>

<!-- Create/Edit Rule Modal -->
<div class="modal fade" id="createRuleModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="ruleForm">
                <input type="hidden" name="action" value="create" id="formAction">
                <input type="hidden" name="rule_id" id="ruleId">
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">Rule Name *</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="rule_type" class="form-label">Rule Type *</label>
                            <select class="form-select" id="rule_type" name="rule_type" required onchange="updateConditions()">
                                <option value="">Select Type</option>
                                <option value="OCCUPANCY">Occupancy Based</option>
                                <option value="TIME_BEFORE_SHOW">Time Based</option>
                                <option value="SEAT_TYPE">Seat Type Based</option>
                                <option value="GLOBAL">Global</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="multiplier" class="form-label">Multiplier *</label>
                            <input type="number" class="form-control" id="multiplier" name="multiplier" 
                                   step="0.01" min="0.1" max="10" value="1.0" required>
                            <div class="form-text">e.g., 1.2 = +20%, 0.8 = -20%</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="priority" class="form-label">Priority</label>
                            <input type="number" class="form-control" id="priority" name="priority" 
                                   value="0" min="0" max="100">
                            <div class="form-text">Higher numbers = higher priority</div>
                        </div>
                    </div>
                    
                    <!-- Dynamic conditions based on rule type -->
                    <div id="conditionsContainer">
                        <!-- Conditions will be populated by JavaScript -->
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                        <label class="form-check-label" for="is_active">
                            Rule is active
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Save Rule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Pricing Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this pricing rule? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="rule_id" id="deleteRuleId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateConditions() {
    const ruleType = document.getElementById('rule_type').value;
    const container = document.getElementById('conditionsContainer');
    
    let html = '';
    
    switch (ruleType) {
        case 'OCCUPANCY':
            html = `
                <div class="mb-3">
                    <label for="occupancy_threshold" class="form-label">Occupancy Threshold (%)</label>
                    <input type="number" class="form-control" id="occupancy_threshold" name="occupancy_threshold" 
                           value="80" min="0" max="100">
                    <div class="form-text">Apply multiplier when occupancy exceeds this percentage</div>
                </div>
            `;
            break;
        case 'TIME_BEFORE_SHOW':
            html = `
                <div class="mb-3">
                    <label for="minutes_before_show" class="form-label">Minutes Before Show</label>
                    <input type="number" class="form-control" id="minutes_before_show" name="minutes_before_show" 
                           value="30" min="1" max="1440">
                    <div class="form-text">Apply multiplier when booking within this many minutes of showtime</div>
                </div>
            `;
            break;
        case 'SEAT_TYPE':
            html = `
                <div class="mb-3">
                    <label class="form-label">Seat Types</label>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="seat_type_regular" name="seat_types[]" value="REGULAR">
                        <label class="form-check-label" for="seat_type_regular">Regular</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="seat_type_premium" name="seat_types[]" value="PREMIUM">
                        <label class="form-check-label" for="seat_type_premium">Premium</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="seat_type_vip" name="seat_types[]" value="VIP">
                        <label class="form-check-label" for="seat_type_vip">VIP</label>
                    </div>
                    <div class="form-text">Apply multiplier for selected seat types</div>
                </div>
            `;
            break;
        case 'GLOBAL':
            html = `
                <div class="mb-3">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Global rules apply to all bookings regardless of conditions.
                    </div>
                </div>
            `;
            break;
    }
    
    container.innerHTML = html;
}

function editRule(rule) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('ruleId').value = rule.id;
    document.getElementById('name').value = rule.name;
    document.getElementById('rule_type').value = rule.rule_type;
    document.getElementById('multiplier').value = rule.multiplier;
    document.getElementById('priority').value = rule.priority;
    document.getElementById('is_active').checked = rule.is_active == 1;
    
    // Update conditions
    updateConditions();
    
    // Populate conditions with existing values
    const conditions = JSON.parse(rule.conditions);
    if (rule.rule_type === 'OCCUPANCY' && conditions.occupancy_threshold) {
        document.getElementById('occupancy_threshold').value = conditions.occupancy_threshold;
    } else if (rule.rule_type === 'TIME_BEFORE_SHOW' && conditions.minutes_before_show) {
        document.getElementById('minutes_before_show').value = conditions.minutes_before_show;
    } else if (rule.rule_type === 'SEAT_TYPE' && conditions.seat_types) {
        conditions.seat_types.forEach(seatType => {
            const checkbox = document.getElementById(`seat_type_${seatType.toLowerCase()}`);
            if (checkbox) checkbox.checked = true;
        });
    }
    
    // Update modal title
    document.querySelector('#createRuleModal .modal-title').textContent = 'Edit Pricing Rule';
    
    // Show modal
    new bootstrap.Modal(document.getElementById('createRuleModal')).show();
}

function deleteRule(ruleId) {
    document.getElementById('deleteRuleId').value = ruleId;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// Reset form when modal is hidden
document.getElementById('createRuleModal').addEventListener('hidden.bs.modal', function() {
    document.getElementById('ruleForm').reset();
    document.getElementById('formAction').value = 'create';
    document.getElementById('ruleId').value = '';
    document.querySelector('#createRuleModal .modal-title').textContent = 'Create Pricing Rule';
    document.getElementById('conditionsContainer').innerHTML = '';
});
</script>

<?php include '../../includes/footer.php'; ?>
