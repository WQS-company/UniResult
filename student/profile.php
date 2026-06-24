<?php
// /student/profile.php
// Student profile management page

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStudent(); // Enforce Student login

$student_id = $_SESSION['student_id'];

try {
    $stmt = $pdo->prepare("
        SELECT s.*, f.faculty_name, d.department_name 
        FROM students s
        LEFT JOIN faculties f ON s.faculty_id = f.id
        LEFT JOIN departments d ON s.department_id = d.id
        WHERE s.id = ?
    ");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "My Profile";
require_once '../includes/student_header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-user-circle me-2"></i>My Profile</h3>
            <p class="text-muted mb-0">Manage your contact information, view your department records, and update your photo.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Student Photo & Metadata Card -->
        <div class="col-lg-4 text-center">
            <div class="card fud-card border-0 shadow-sm py-4 h-100 bg-card">
                <div class="student-avatar-box mb-3" style="width: 140px; height: 140px; border-width: 4px;">
                    <?php if ($student['photo'] && file_exists('../uploads/photos/' . $student['photo'])): ?>
                        <img id="avatarPreview" src="<?php echo PORTAL_URL . 'uploads/photos/' . $student['photo']; ?>" alt="Profile Photo">
                    <?php else: ?>
                        <div id="avatarInitials" class="bg-success text-white w-100 h-100 d-flex align-items-center justify-content-center" style="font-size: 3rem; font-weight: 700;">
                            <?php echo strtoupper(substr($student['fullname'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h4 class="fw-bold text-success mb-1"><?php echo htmlspecialchars($student['fullname']); ?></h4>
                <code class="d-block mb-3 font-monospace" style="font-size: 0.95rem; color: var(--fud-gold);"><?php echo htmlspecialchars($student['matric_no']); ?></code>
                
                <hr class="my-4 mx-3">
                
                <div class="text-start px-3">
                    <div class="mb-3">
                        <small class="text-muted d-block uppercase text-xs fw-semibold">Faculty Allocation</small>
                        <span class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($student['faculty_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block uppercase text-xs fw-semibold">Academic Department</small>
                        <span class="fw-bold text-dark" style="font-size: 0.95rem;"><?php echo htmlspecialchars($student['department_name'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <small class="text-muted d-block uppercase text-xs fw-semibold">Level</small>
                            <span class="badge bg-warning text-dark font-weight-bold"><?php echo $student['level']; ?> Level</span>
                        </div>
                        <div class="col-6 mb-3">
                            <small class="text-muted d-block uppercase text-xs fw-semibold">Portal Status</small>
                            <span class="badge badge-status badge-status-success">Active</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Editable Form Card -->
        <div class="col-lg-8">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm h-100">
                <h5 class="fw-bold mb-4" style="color: var(--fud-green);"><i class="fa-solid fa-user-pen me-2"></i>Update Personal Information</h5>
                
                <form id="profileUpdateForm" action="../ajax/student_profile_handler.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Personal Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                            <input type="email" class="form-control form-control-fud" id="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" placeholder="e.g. sani@gmail.com">
                        </div>
                        <div class="form-text">Used for receiving system updates.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label fw-semibold">Mobile Phone Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-telephone text-muted"></i></span>
                            <input type="text" class="form-control form-control-fud" id="phone" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" placeholder="e.g. 08031234567" required>
                        </div>
                        <div class="form-text">IMPORTANT: This is the number that receives results summaries via Termii SMS API. Keep it active.</div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Upload Profile Photo</label>
                        <input class="form-control form-control-fud" type="file" id="photo" name="photo" accept="image/*" onchange="previewImage(this)">
                        <div class="form-text">Supports JPG, PNG, WEBP formats. Max 2MB.</div>
                    </div>

                    <button type="submit" class="btn btn-fud-primary py-2.5 px-4"><i class="fa-solid fa-save me-2"></i>Update Profile Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    setupAjaxForm('#profileUpdateForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            setTimeout(function() { window.location.reload(); }, 1200);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

// Image preview helper
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var avatarBox = $('.student-avatar-box');
            avatarBox.html('<img id=\"avatarPreview\" src=\"' + e.target.result + '\" style=\"width: 100%; height: 100%; object-fit: cover;\">');
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
";

require_once '../includes/student_footer.php';
?>
