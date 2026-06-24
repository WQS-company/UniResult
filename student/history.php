<?php
// /student/history.php
// Student academic performance history and Chart.js trend charts

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStudent(); // Enforce Student login

$student_id = $_SESSION['student_id'];

try {
    // Fetch all semester GPA/CGPA summary cards spooled in gpa_records
    $stmt_history = $pdo->prepare("
        SELECT * 
        FROM gpa_records 
        WHERE student_id = ? 
        ORDER BY session ASC, semester ASC
    ");
    $stmt_history->execute([$student_id]);
    $history = $stmt_history->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

// Compile datasets for Chart.js
$chart_labels = [];
$chart_gpas = [];
$chart_cgpas = [];

foreach ($history as $h) {
    // Shorten label e.g., "First Semester (2024/2025)" to "1st Sem (24/25)"
    $sem = (strpos($h['semester'], 'First') !== false) ? '1st Sem' : '2nd Sem';
    $sess_short = preg_replace('/\d{2}(\d{2})\/\d{2}(\d{2})/', '$1/$2', $h['session']); // e.g., 2024/2025 -> 24/25
    $label = "$sem ($sess_short)";
    
    $chart_labels[] = $label;
    $chart_gpas[] = (float)$h['gpa'];
    $chart_cgpas[] = (float)$h['cgpa'];
}

$page_title = "Academic History";
require_once '../includes/student_header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-8">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-graduation-cap me-2"></i>Academic Performance History</h3>
            <p class="text-muted mb-0">Review your semester GPA tracking charts and details of historical academic records.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <a href="../reports/download_transcript.php" class="btn btn-fud-primary d-flex align-items-center gap-2 py-2 px-3" target="_blank">
                <i class="fa-solid fa-file-pdf"></i> View Full Transcript
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Chart.js Trend Analytics Card -->
        <div class="col-12">
            <div class="card fud-card border-0 shadow-sm">
                <h5 class="fw-bold mb-3 text-success"><i class="fa-solid fa-chart-line me-2"></i>GPA & CGPA Trend Analytics</h5>
                
                <?php if (empty($history)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bar-chart display-5 text-muted mb-2 d-block"></i>
                        No trend data available. Complete results to build analytics profiles.
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 320px; width: 100%;">
                        <canvas id="performanceTrendChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- History Table Grid -->
    <div class="card fud-card border-0 shadow-sm">
        <h5 class="fw-bold mb-3 text-success"><i class="fa-solid fa-clock-rotate-left me-2"></i>Semester GPA Records</h5>
        
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 25%;">Academic Session</th>
                        <th style="width: 20%;">Semester</th>
                        <th style="width: 15%;" class="text-center">Units Registered</th>
                        <th style="width: 12%;" class="text-center">Units Passed</th>
                        <th style="width: 10%;" class="text-center">GPA</th>
                        <th style="width: 10%;" class="text-center">CGPA</th>
                        <th style="width: 8%;" class="text-end">Result Sheet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No academic history records found on your portal.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="fw-bold"><?php echo htmlspecialchars($h['session']); ?> Session</td>
                                <td class="fw-semibold text-success"><?php echo htmlspecialchars($h['semester']); ?></td>
                                <td class="text-center"><?php echo $h['units_registered']; ?></td>
                                <td class="text-center"><?php echo $h['units_passed']; ?></td>
                                <td class="text-center fw-semibold text-primary"><?php echo number_format($h['gpa'], 2); ?></td>
                                <td class="text-center fw-bold text-success"><?php echo number_format($h['cgpa'], 2); ?></td>
                                <td class="text-end">
                                    <a href="../reports/download_pdf.php?semester=<?php echo urlencode($h['semester']); ?>&session=<?php echo urlencode($h['session']); ?>" class="btn btn-sm btn-outline-success" target="_blank">
                                        <i class="fa-solid fa-file-pdf"></i> PDF
                                    </a>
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
// Inject Chart.js code into Footer
if (!empty($history)) {
    $labels_json = json_encode($chart_labels);
    $gpas_json = json_encode($chart_gpas);
    $cgpas_json = json_encode($chart_cgpas);

    $page_scripts = "
    <script>
    $(document).ready(function() {
        var ctx = document.getElementById('performanceTrendChart').getContext('2d');
        var myChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: {$labels_json},
                datasets: [
                    {
                        label: 'Semester GPA',
                        data: {$gpas_json},
                        borderColor: '#006633', // FUD Green
                        backgroundColor: 'rgba(0, 102, 51, 0.05)',
                        borderWidth: 3,
                        pointBackgroundColor: '#006633',
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.2,
                        fill: true
                    },
                    {
                        label: 'Cumulative CGPA',
                        data: {$cgpas_json},
                        borderColor: '#C9A227', // FUD Gold
                        backgroundColor: 'rgba(201, 162, 39, 0.05)',
                        borderWidth: 3,
                        pointBackgroundColor: '#C9A227',
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        tension: 0.2,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        min: 0.00,
                        max: 5.00,
                        ticks: {
                            stepSize: 1.00
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Outfit',
                                size: 12,
                                weight: '500'
                            }
                        }
                    },
                    tooltip: {
                        titleFont: { family: 'Outfit', size: 13 },
                        bodyFont: { family: 'Outfit', size: 12 }
                    }
                }
            }
        });
    });
    </script>
    ";
}

require_once '../includes/student_footer.php';
?>
