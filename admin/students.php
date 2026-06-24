<?php
// /admin/students.php
// Administrative Student management console

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Both Admin and Result Officers allowed

// 1. Get Filters from request
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$faculty_filter = isset($_GET['faculty']) ? (int)$_GET['faculty'] : 0;
$dept_filter = isset($_GET['dept']) ? (int)$_GET['dept'] : 0;
$level_filter = isset($_GET['level']) ? (int)$_GET['level'] : 0;

// 2. Fetch parameters for dropdowns
try {
    $faculties = $pdo->query("SELECT * FROM faculties ORDER BY faculty_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    
    // If faculty is selected, filter departments accordingly
    if ($faculty_filter > 0) {
        $stmt_dept = $pdo->prepare("SELECT * FROM departments WHERE faculty_id = ? ORDER BY department_name ASC");
        $stmt_dept->execute([$faculty_filter]);
        $departments = $stmt_dept->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    die("Error fetching filters: " . $e->getMessage());
}

// 3. Assemble query for students list
$query = "
    SELECT s.*, f.faculty_name, d.department_name 
    FROM students s
    LEFT JOIN faculties f ON s.faculty_id = f.id
    LEFT JOIN departments d ON s.department_id = d.id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.fullname LIKE ? OR s.matric_no LIKE ? OR s.phone LIKE ? OR s.email LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term);
}

if ($faculty_filter > 0) {
    $query .= " AND s.faculty_id = ?";
    array_push($params, $faculty_filter);
}

if ($dept_filter > 0) {
    $query .= " AND s.department_id = ?";
    array_push($params, $dept_filter);
}

if ($level_filter > 0) {
    $query .= " AND s.level = ?";
    array_push($params, $level_filter);
}

$query .= " ORDER BY s.id DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Query Error: " . $e->getMessage());
}

$page_title = "Manage Students";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Heading -->
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-user-graduate me-2"></i>Students Management</h3>
            <p class="text-muted mb-0">Enroll students, update profiles, and manage system enrollment states.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="fa-solid fa-user-plus"></i> Enroll Student
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form method="GET" action="students.php" class="row g-3">
            <div class="col-lg-3 col-md-6">
                <label for="search" class="form-label fw-semibold small">Search Keywords</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control form-control-fud border-start-0 ps-0" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Matric no, name, phone...">
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="faculty" class="form-label fw-semibold small">Filter Faculty</label>
                <select class="form-select form-control-fud" id="faculty" name="faculty" onchange="this.form.submit()">
                    <option value="0">-- All Faculties --</option>
                    <?php foreach ($faculties as $f): ?>
                        <option value="<?php echo $f['id']; ?>" <?php echo ($faculty_filter == $f['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="dept" class="form-label fw-semibold small">Filter Department</label>
                <select class="form-select form-control-fud" id="dept" name="dept" onchange="this.form.submit()">
                    <option value="0">-- All Departments --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo ($dept_filter == $d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-6">
                <label for="level" class="form-label fw-semibold small">Filter Level</label>
                <select class="form-select form-control-fud" id="level" name="level" onchange="this.form.submit()">
                    <option value="0">-- All Levels --</option>
                    <?php for($i=100; $i<=500; $i+=100): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($level_filter == $i) ? 'selected' : ''; ?>><?php echo $i; ?> Level</option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="col-lg-1 col-md-12 d-flex align-items-end justify-content-end">
                <a href="students.php" class="btn btn-outline-secondary w-100 py-2" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Students Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 8%;">Photo</th>
                        <th style="width: 18%;">Matric Number</th>
                        <th style="width: 22%;">Student Name</th>
                        <th style="width: 22%;">Department</th>
                        <th style="width: 10%;">Level</th>
                        <th style="width: 10%;">Status</th>
                        <th style="width: 10%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No students matching the criteria found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <tr id="student-row-<?php echo $student['id']; ?>">
                                <td>
                                    <div class="avatar-circle rounded-circle border overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                        <?php if ($student['photo'] && file_exists('../uploads/photos/' . $student['photo'])): ?>
                                            <img src="<?php echo PORTAL_URL . 'uploads/photos/' . $student['photo']; ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else: ?>
                                            <i class="bi bi-person-fill text-muted" style="font-size: 1.25rem;"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="fw-semibold text-success"><?php echo htmlspecialchars($student['matric_no']); ?></td>
                                <td>
                                    <div class="fw-bold"><?php echo htmlspecialchars($student['fullname']); ?></div>
                                    <small class="text-muted" style="font-size: 0.75rem;"><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($student['phone']); ?></small>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 200px; font-size: 0.85rem;" title="<?php echo htmlspecialchars($student['department_name']); ?>">
                                        <?php echo htmlspecialchars($student['department_name'] ?? 'N/A'); ?>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border px-2 py-1"><?php echo $student['level']; ?> L</span></td>
                                <td>
                                    <?php if ($student['status'] === 'active'): ?>
                                        <span class="badge badge-status badge-status-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-status badge-status-danger">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border shadow-sm">
                                            <li>
                                                <button class="dropdown-item edit-student-btn" 
                                                        data-id="<?php echo $student['id']; ?>"
                                                        data-matric="<?php echo htmlspecialchars($student['matric_no']); ?>"
                                                        data-name="<?php echo htmlspecialchars($student['fullname']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($student['phone']); ?>"
                                                        data-email="<?php echo htmlspecialchars($student['email']); ?>"
                                                        data-faculty="<?php echo $student['faculty_id']; ?>"
                                                        data-dept="<?php echo $student['department_id']; ?>"
                                                        data-level="<?php echo $student['level']; ?>"
                                                        data-status="<?php echo htmlspecialchars($student['status']); ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editStudentModal">
                                                    <i class="bi bi-pencil-square me-2 text-primary"></i> Edit Profile
                                                </button>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger" onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo addslashes($student['fullname']); ?>')">
                                                    <i class="bi bi-trash-fill me-2 text-danger"></i> Delete Student
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================
MODALS FOR OPERATIONS
========================================== -->

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addStudentModalLabel"><i class="fa-solid fa-user-plus me-2"></i>Enroll Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addStudentForm" action="../ajax/student_handler.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_student">
                <div class="modal-body p-4 row g-3">
                    
                    <div class="col-md-6">
                        <label for="add_matric" class="form-label fw-semibold">Matric Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="add_matric" name="matric_no" placeholder="e.g. FUD/CSC/21/1001" required>
                    </div>

                    <div class="col-md-6">
                        <label for="add_fullname" class="form-label fw-semibold">Student Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="add_fullname" name="fullname" placeholder="e.g. Abdurrashid Sani" required>
                    </div>

                    <div class="col-md-6">
                        <label for="add_phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="add_phone" name="phone" placeholder="e.g. 08031234567" required>
                    </div>

                    <div class="col-md-6">
                        <label for="add_email" class="form-label fw-semibold">Email Address (Optional)</label>
                        <input type="email" class="form-control form-control-fud" id="add_email" name="email" placeholder="e.g. student@fud.edu.ng">
                    </div>

                    <div class="col-md-6">
                        <label for="add_faculty_sel" class="form-label fw-semibold">Faculty Allocation <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud faculty-cascading-trigger" id="add_faculty_sel" name="faculty_id" required>
                            <option value="" disabled selected>-- Select Faculty --</option>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="add_dept_sel" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud department-target-box" id="add_dept_sel" name="department_id" required disabled>
                            <option value="">-- Choose Faculty First --</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="add_level" class="form-label fw-semibold">Academic Level <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="add_level" name="level" required>
                            <option value="" disabled selected>-- Select Level --</option>
                            <?php for($i=100; $i<=500; $i+=100): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> Level</option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="add_status" class="form-label fw-semibold">Status</label>
                        <select class="form-select form-control-fud" id="add_status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Suspended</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="add_photo" class="form-label fw-semibold">Profile Photo (PNG/JPG)</label>
                        <input class="form-control form-control-fud" type="file" id="add_photo" name="photo" accept="image/*">
                    </div>

                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-primary">Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editStudentModalLabel"><i class="fa-solid fa-user-pen me-2"></i>Modify Student Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editStudentForm" action="../ajax/student_handler.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_student">
                <input type="hidden" id="edit_student_id" name="id" value="">
                <div class="modal-body p-4 row g-3">
                    
                    <div class="col-md-6">
                        <label for="edit_matric" class="form-label fw-semibold">Matric Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_matric" name="matric_no" required>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_fullname" class="form-label fw-semibold">Student Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_fullname" name="fullname" required>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_phone" name="phone" required>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_email" class="form-label fw-semibold">Email Address</label>
                        <input type="email" class="form-control form-control-fud" id="edit_email" name="email">
                    </div>

                    <div class="col-md-6">
                        <label for="edit_faculty_sel" class="form-label fw-semibold">Faculty Allocation <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud faculty-cascading-trigger" id="edit_faculty_sel" name="faculty_id" required>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_dept_sel" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud department-target-box" id="edit_dept_sel" name="department_id" required>
                            <option value="">-- Choose Faculty First --</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_level" class="form-label fw-semibold">Academic Level <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="edit_level" name="level" required>
                            <?php for($i=100; $i<=500; $i+=100): ?>
                                <option value="<?php echo $i; ?>"><?php echo $i; ?> Level</option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_status" class="form-label fw-semibold">Status</label>
                        <select class="form-select form-control-fud" id="edit_status" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Suspended</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="edit_photo" class="form-label fw-semibold">Update Profile Photo (Optional)</label>
                        <input class="form-control form-control-fud" type="file" id="edit_photo" name="photo" accept="image/*">
                    </div>

                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update Profile</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_scripts = '
<script>
$(document).ready(function() {
    // Cascading Dropdown trigger
    $(".faculty-cascading-trigger").on("change", function() {
        var facultyId = $(this).val();
        var $deptBox = $(this).closest("form").find(".department-target-box");
        
        $deptBox.prop("disabled", true).html(\'<option value="">Loading departments...</option>\');
        
        if (facultyId) {
            fetchAjaxData("../ajax/student_handler.php", { action: "get_departments", faculty_id: facultyId }, function(data) {
                var options = \'<option value="" disabled selected>-- Select Department --</option>\';
                if (data.length > 0) {
                    $.each(data, function(idx, item) {
                        options += \'<option value="\' + item.id + \'">\' + item.department_name + \'</option>\';
                    });
                    $deptBox.prop("disabled", false);
                } else {
                    options = \'<option value="">No departments found under this faculty</option>\';
                }
                $deptBox.html(options);
            });
        }
    });

    // Handle additions
    setupAjaxForm("#addStudentForm", function(res) {
        if (res.success) {
            showNotification(res.message, "success");
            $("#addStudentModal").modal("hide");
            setTimeout(function() { window.location.reload(); }, 1200);
        } else {
            showNotification(res.message, "error");
        }
    });

    // Populate Edit modal dynamically including cascading dept lists
    $(".edit-student-btn").on("click", function() {
        var id = $(this).data("id");
        var matric = $(this).data("matric");
        var name = $(this).data("name");
        var phone = $(this).data("phone");
        var email = $(this).data("email");
        var faculty = $(this).data("faculty");
        var dept = $(this).data("dept");
        var level = $(this).data("level");
        var status = $(this).data("status");
        
        $("#edit_student_id").val(id);
        $("#edit_matric").val(matric);
        $("#edit_fullname").val(name);
        $("#edit_phone").val(phone);
        $("#edit_email").val(email);
        $("#edit_level").val(level);
        $("#edit_status").val(status);
        $("#edit_faculty_sel").val(faculty);
        
        // Fetch departments for this faculty and set edit_dept value
        var $deptBox = $("#edit_dept_sel");
        $deptBox.prop("disabled", true).html(\'<option value="">Loading...</option>\');
        
        fetchAjaxData("../ajax/student_handler.php", { action: "get_departments", faculty_id: faculty }, function(data) {
            var options = "";
            $.each(data, function(idx, item) {
                var selected = (item.id == dept) ? "selected" : "";
                options += \'<option value="\' + item.id + \'" \' + selected + \'>\' + item.department_name + \'</option>\';
            });
            $deptBox.html(options).prop("disabled", false);
        });
    });

    // Handle Edits
    setupAjaxForm("#editStudentForm", function(res) {
        if (res.success) {
            showNotification(res.message, "success");
            $("#editStudentModal").modal("hide");
            setTimeout(function() { window.location.reload(); }, 1200);
        } else {
            showNotification(res.message, "error");
        }
    });
});

// Delete student
function deleteStudent(id, name) {
    if (confirm("Are you sure you want to permanently delete the profile of student \"" + name + "\"?\nWarning: This deletes all results, GPAs, and SMS records associated with this student.")) {
        $.ajax({
            url: "../ajax/student_handler.php",
            type: "POST",
            data: { action: "delete_student", id: id },
            dataType: "json",
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, "success");
                    $("#student-row-" + id).fadeOut(500, function() { $(this).remove(); });
                } else {
                    showNotification(res.message, "error");
                }
            },
            error: function() { showNotification("Network communication error.", "error"); }
        });
    }
}
</script>
';

require_once '../includes/footer.php';
?>
