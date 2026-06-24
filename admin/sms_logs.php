<?php
// /admin/sms_logs.php
// Dispatch history and SMS gateway logs

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access

// Filters
$search_matric = isset($_GET['matric']) ? strtoupper(trim($_GET['matric'])) : '';
$search_phone = isset($_GET['phone']) ? trim($_GET['phone']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$query = "
    SELECT l.*, s.matric_no, s.fullname 
    FROM sms_logs l
    LEFT JOIN students s ON l.student_id = s.id
    WHERE 1=1
";
$params = [];

if (!empty($search_matric)) {
    $query .= " AND s.matric_no LIKE ?";
    array_push($params, "%$search_matric%");
}

if (!empty($search_phone)) {
    $query .= " AND l.phone LIKE ?";
    array_push($params, "%$search_phone%");
}

if (!empty($status_filter)) {
    $query .= " AND l.status = ?";
    array_push($params, $status_filter);
}

$query .= " ORDER BY l.id DESC LIMIT 150"; // Cap list size

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "SMS Gateway logs";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-envelope-open-text me-2"></i>SMS Delivery Logs</h3>
            <p class="text-muted mb-0">Monitor Termii network statuses, inspect transmission errors, and retry failed result dispatches.</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form method="GET" action="sms_logs.php" class="row g-3">
            <div class="col-lg-3 col-md-4 col-sm-6">
                <label for="matric" class="form-label fw-semibold small">Matric Number</label>
                <input type="text" class="form-control form-control-fud" id="matric" name="matric" value="<?php echo htmlspecialchars($search_matric); ?>" placeholder="e.g. FUD/CSC/21/1001">
            </div>

            <div class="col-lg-3 col-md-4 col-sm-6">
                <label for="phone" class="form-label fw-semibold small">Phone Number</label>
                <input type="text" class="form-control form-control-fud" id="phone" name="phone" value="<?php echo htmlspecialchars($search_phone); ?>" placeholder="e.g. 234803...">
            </div>

            <div class="col-lg-4 col-md-4">
                <label for="status" class="form-label fw-semibold small">Delivery Status</label>
                <select class="form-select form-control-fud" id="status" name="status" onchange="this.form.submit()">
                    <option value="">-- All Statuses --</option>
                    <option value="sent" <?php echo ($status_filter === 'sent') ? 'selected' : ''; ?>>Sent / Delivered</option>
                    <option value="failed" <?php echo ($status_filter === 'failed') ? 'selected' : ''; ?>>Failed</option>
                    <option value="pending" <?php echo ($status_filter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-12 d-flex align-items-end justify-content-end">
                <a href="sms_logs.php" class="btn btn-outline-secondary w-100 py-2" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
        </form>
    </div>

    <!-- Table Logs -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 8%;">ID</th>
                        <th style="width: 25%;">Student Recipient</th>
                        <th style="width: 15%;">Phone Number</th>
                        <th style="width: 28%;">SMS Message Body</th>
                        <th style="width: 12%;">Termii Msg ID</th>
                        <th style="width: 8%;">Status</th>
                        <th style="width: 4%;" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No transmission logs found matching filters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr id="log-row-<?php echo $log['id']; ?>">
                                <td><?php echo $log['id']; ?></td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($log['fullname']); ?></div>
                                    <small class="text-muted font-monospace"><?php echo htmlspecialchars($log['matric_no']); ?></small>
                                </td>
                                <td class="font-monospace"><?php echo htmlspecialchars($log['phone']); ?></td>
                                <td>
                                    <div class="text-truncate" style="max-width: 220px;" title="<?php echo htmlspecialchars($log['message']); ?>">
                                        <?php echo htmlspecialchars($log['message']); ?>
                                    </div>
                                </td>
                                <td class="font-monospace text-muted small"><?php echo htmlspecialchars($log['termii_message_id'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php if ($log['status'] === 'sent'): ?>
                                        <span class="badge badge-status badge-status-success">Delivered</span>
                                    <?php elseif ($log['status'] === 'failed'): ?>
                                        <span class="badge badge-status badge-status-danger" title="<?php echo htmlspecialchars($log['response_payload'] ?? 'Unknown network failure'); ?>">Failed</span>
                                    <?php else: ?>
                                        <span class="badge badge-status badge-status-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($log['status'] === 'failed'): ?>
                                        <button class="btn btn-sm btn-outline-danger retry-btn" onclick="retrySMS(<?php echo $log['id']; ?>)" title="Retry sending message">
                                            <i class="bi bi-arrow-repeat"></i> Retry
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
function retrySMS(logId) {
    var \$btn = $('#log-row-' + logId + ' .retry-btn');
    var originalHtml = \$btn.html();
    \$btn.prop('disabled', true).html('<span class=\"spinner-border spinner-border-sm\" role=\"status\"></span>');

    $.ajax({
        url: '../ajax/sms_handler.php',
        type: 'POST',
        data: { action: 'retry_failed_sms', log_id: logId },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                showNotification(res.message, 'success');
                // Reload list to refresh logs
                setTimeout(function() { window.location.reload(); }, 1200);
            } else {
                showNotification(res.message, 'error');
                \$btn.prop('disabled', false).html(originalHtml);
            }
        },
        error: function() {
            showNotification('Failed to connect to gateway retry channel.', 'error');
            \$btn.prop('disabled', false).html(originalHtml);
        }
    });
}
</script>
";

require_once '../includes/footer.php';
?>
