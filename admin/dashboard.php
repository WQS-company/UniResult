<?php
// /admin/dashboard.php
// Main administrative dashboard for FUD results portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Secure staff access gate

$user_role = $_SESSION['role'];

// Fetch general metrics
try {
    // 1. Total Students
    $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    
    // 2. Total Results
    $total_results = $pdo->query("SELECT COUNT(*) FROM results")->fetchColumn();

    // 3. SMS metrics
    $total_sms = $pdo->query("SELECT COUNT(*) FROM sms_logs")->fetchColumn();
    $sms_success = $pdo->query("SELECT COUNT(*) FROM sms_logs WHERE status = 'sent'")->fetchColumn();
    $sms_failed = $pdo->query("SELECT COUNT(*) FROM sms_logs WHERE status = 'failed'")->fetchColumn();
    
    // Calculate Delivery Rate
    $delivery_rate = ($total_sms > 0) ? round(($sms_success / $total_sms) * 100, 1) : 100.0;

    // 4. Fetch recent activity logs (Audit Trail)
    $stmt_logs = $pdo->query("
        SELECT a.*, COALESCE(u.fullname, s.fullname, 'System') as actor_name 
        FROM activity_logs a
        LEFT JOIN users u ON a.user_type = 'admin' AND a.user_id = u.id
        LEFT JOIN students s ON a.user_type = 'student' AND a.user_id = s.id
        ORDER BY a.id DESC LIMIT 8
    ");
    $recent_activities = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database access failure: " . $e->getMessage());
}

$page_title = "Admin Dashboard";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Branding Header Info -->
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-gauge-high me-2"></i>Staff Administration Dashboard</h3>
            <p class="text-muted mb-0">Welcome back! Check live system delivery rate, publish logs, and monitor student registers.</p>
        </div>
    </div>

    <!-- Metric Cards Grid -->
    <div class="row g-3 mb-4">
        <!-- Students Enrolled -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm metric-card">
                <div class="metric-info">
                    <h6>Total Students</h6>
                    <h3><?php echo number_format($total_students); ?></h3>
                </div>
                <div class="metric-icon-box">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
        </div>

        <!-- Grade Sheets Loaded -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #3b82f6;">
                <div class="metric-info">
                    <h6>Raw Scores</h6>
                    <h3><?php echo number_format($total_results); ?></h3>
                </div>
                <div class="metric-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-database"></i>
                </div>
            </div>
        </div>

        <!-- SMS Packets Spooled -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #8b5cf6;">
                <div class="metric-info">
                    <h6>SMS Dispatched</h6>
                    <h3><?php echo number_format($total_sms); ?></h3>
                </div>
                <div class="metric-icon-box bg-purple bg-opacity-10 text-purple" style="color: #8b5cf6; background-color: rgba(139, 92, 246, 0.1);">
                    <i class="fa-solid fa-paper-plane"></i>
                </div>
            </div>
        </div>

        <!-- SMS Success -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #10b981;">
                <div class="metric-info">
                    <h6>Successful SMS</h6>
                    <h3><?php echo number_format($sms_success); ?></h3>
                </div>
                <div class="metric-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
        </div>

        <!-- SMS Failed -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #ef4444;">
                <div class="metric-info">
                    <h6>Failed SMS</h6>
                    <h3><?php echo number_format($sms_failed); ?></h3>
                </div>
                <div class="metric-icon-box bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
            </div>
        </div>

        <!-- Delivery rate percentage -->
        <div class="col-xl-2 col-md-4 col-sm-6">
            <div class="card fud-card fud-card-header-gold border-0 shadow-sm metric-card">
                <div class="metric-info">
                    <h6>Delivery Rate</h6>
                    <h3><?php echo $delivery_rate; ?>%</h3>
                </div>
                <div class="metric-icon-box gold">
                    <i class="fa-solid fa-truck-signal"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="row g-4 mb-4">
        <!-- Left: Results and SMS charts (Pie/Doughnut) -->
        <div class="col-lg-6">
            <div class="row g-4">
                <!-- Result Stats Chart -->
                <div class="col-md-6">
                    <div class="card fud-card border-0 shadow-sm h-100">
                        <h6 class="fw-bold mb-3 text-success">Result Statistics</h6>
                        <div style="position: relative; height: 180px;">
                            <canvas id="resultsChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- SMS Stats Chart -->
                <div class="col-md-6">
                    <div class="card fud-card border-0 shadow-sm h-100">
                        <h6 class="fw-bold mb-3 text-success">SMS Gateway Status</h6>
                        <div style="position: relative; height: 180px;">
                            <canvas id="smsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Department Performance Horizontal bar -->
        <div class="col-lg-6">
            <div class="card fud-card border-0 shadow-sm h-100">
                <h6 class="fw-bold mb-3 text-success">Department Academic Averages (CGPA)</h6>
                <div style="position: relative; height: 180px; width: 100%;">
                    <canvas id="deptPerformanceChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities (Audit Trail) -->
    <div class="row">
        <div class="col-12">
            <div class="card fud-card border-0 shadow-sm">
                <h5 class="fw-bold mb-3 text-success"><i class="fa-solid fa-clock-rotate-left me-2"></i>Security Audit Trail (Activity Logs)</h5>
                
                <div class="fud-table-container">
                    <table class="fud-table table table-hover mb-0" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Timestamp</th>
                                <th style="width: 15%;">User Type</th>
                                <th style="width: 20%;">Actor Name</th>
                                <th style="width: 20%;">Action Perform</th>
                                <th style="width: 20%;">Log Description</th>
                                <th style="width: 10%;" class="text-end">IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_activities)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">No activities logged on portal audit trail.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_activities as $log): ?>
                                    <tr>
                                        <td class="font-monospace text-muted small"><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                                        <td>
                                            <?php if ($log['user_type'] === 'admin'): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border-success border-opacity-10">Admin Staff</span>
                                            <?php else: ?>
                                                <span class="badge bg-info bg-opacity-10 text-info border-info border-opacity-10">Student</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?php echo htmlspecialchars($log['actor_name']); ?></td>
                                        <td class="text-primary fw-semibold"><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td class="text-muted text-truncate" style="max-width: 250px;" title="<?php echo htmlspecialchars($log['details']); ?>"><?php echo htmlspecialchars($log['details']); ?></td>
                                        <td class="font-monospace text-end small"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Hook up dynamic JAVASCRIPT rendering logic
$page_scripts = "
<script>
$(document).ready(function() {
    // Pull chart configurations from ajax
    fetchAjaxData('../ajax/chart_handler.php', { action: 'get_dashboard_charts' }, function(res) {
        if (res.success) {
            
            // 1. Result Status Chart
            new Chart(document.getElementById('resultsChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: res.results_chart.labels,
                    datasets: [{
                        data: res.results_chart.data,
                        backgroundColor: ['#006633', '#C9A227'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { family: 'Outfit', size: 11 } } }
                    }
                }
            });

            // 2. SMS Logs Chart
            new Chart(document.getElementById('smsChart').getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: res.sms_chart.labels,
                    datasets: [{
                        data: res.sms_chart.data,
                        backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { family: 'Outfit', size: 11 } } }
                    }
                }
            });

            // 3. Department performance horizontal bars
            new Chart(document.getElementById('deptPerformanceChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: res.dept_chart.labels,
                    datasets: [{
                        label: 'Average CGPA',
                        data: res.dept_chart.data,
                        backgroundColor: 'rgba(0, 102, 51, 0.85)',
                        borderColor: '#006633',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { min: 0.00, max: 5.00, grid: { color: 'rgba(0,0,0,0.05)' } },
                        y: { grid: { display: false } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    });
});
</script>
";

require_once '../includes/footer.php';
?>
