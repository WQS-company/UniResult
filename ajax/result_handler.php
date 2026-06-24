<?php
// /ajax/result_handler.php
// AJAX controller for parsing, inserting, editing, deleting, and publishing student results

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/sms.php';

// Access Control
if (!isStaff()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Staff login required.']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. BULK FILE UPLOAD (XLSX & CSV)
    // ==========================================
    if ($action === 'bulk_upload') {
        $session = sanitizeInput($_POST['session'] ?? '');
        $semester = sanitizeInput($_POST['semester'] ?? '');

        if (empty($session) || empty($semester)) {
            $response['message'] = "Please select both Session and Semester.";
            echo json_encode($response);
            exit;
        }

        if (!isset($_FILES['result_file']) || $_FILES['result_file']['error'] !== UPLOAD_ERR_OK) {
            $response['message'] = "Please upload a valid spreadsheet file.";
            echo json_encode($response);
            exit;
        }

        $fileTmpPath = $_FILES['result_file']['tmp_name'];
        $fileName = $_FILES['result_file']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $total_inserted = 0;
        $skipped_rows = [];

        try {
            $rows_data = [];

            // Case A: Read CSV File
            if ($fileExtension === 'csv') {
                if (($handle = fopen($fileTmpPath, "r")) !== FALSE) {
                    $header = fgetcsv($handle, 1000, ","); // Skip header row
                    $row_num = 1;
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $row_num++;
                        if (count($data) < 6) {
                            $skipped_rows[] = ['row' => $row_num, 'reason' => 'Incomplete columns'];
                            continue;
                        }
                        $rows_data[] = [
                            'row'         => $row_num,
                            'matric_no'   => trim($data[0]),
                            'level'       => (int)$data[1],
                            'course_code' => trim($data[2]),
                            'course_title'=> trim($data[3]),
                            'credit_unit' => (int)$data[4],
                            'score'       => (int)$data[5]
                        ];
                    }
                    fclose($handle);
                }
            } 
            // Case B: Read Excel .xlsx File (using PhpSpreadsheet)
            elseif ($fileExtension === 'xlsx') {
                require_once '../vendor/autoload.php';
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fileTmpPath);
                $sheet = $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray();
                
                foreach ($rows as $idx => $row) {
                    if ($idx === 0) continue; // skip header
                    $row_num = $idx + 1;
                    
                    if (empty(trim($row[0] ?? ''))) continue;

                    $rows_data[] = [
                        'row'         => $row_num,
                        'matric_no'   => trim($row[0] ?? ''),
                        'level'       => (int)($row[1] ?? 0),
                        'course_code' => trim($row[2] ?? ''),
                        'course_title'=> trim($row[3] ?? ''),
                        'credit_unit' => (int)($row[4] ?? 0),
                        'score'       => (int)($row[5] ?? 0)
                    ];
                }
            } else {
                $response['message'] = "Unsupported file type. Upload .csv or .xlsx.";
                echo json_encode($response);
                exit;
            }

            if (empty($rows_data)) {
                $response['message'] = "The file contains no readable data.";
                echo json_encode($response);
                exit;
            }

            $pdo->beginTransaction();

            $stmt_stud = $pdo->prepare("SELECT id FROM students WHERE matric_no = ?");
            $stmt_check = $pdo->prepare("
                SELECT id FROM results 
                WHERE student_id = ? AND course_code = ? AND semester = ? AND session = ? AND level = ?
            ");
            $stmt_insert = $pdo->prepare("
                INSERT INTO results (student_id, course_code, course_title, credit_unit, score, grade, grade_point, semester, session, level, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
            ");
            $stmt_update = $pdo->prepare("
                UPDATE results 
                SET course_title = ?, credit_unit = ?, score = ?, grade = ?, grade_point = ?, level = ?, status = 'draft'
                WHERE id = ?
            ");

            foreach ($rows_data as $r) {
                $matric = strtoupper($r['matric_no']);
                $stmt_stud->execute([$matric]);
                $student_id = $stmt_stud->fetchColumn();

                if (!$student_id) {
                    $skipped_rows[] = ['row' => $r['row'], 'reason' => "Matric '$matric' not found."];
                    continue;
                }

                if (empty($r['course_code']) || empty($r['course_title']) || $r['credit_unit'] <= 0 || $r['score'] < 0 || $r['score'] > 100) {
                    $skipped_rows[] = ['row' => $r['row'], 'reason' => "Invalid score parameters."];
                    continue;
                }

                $gradeDetails = getGradeAndGP($r['score']);
                $stmt_check->execute([$student_id, $r['course_code'], $semester, $session, $r['level']]);
                $existing_id = $stmt_check->fetchColumn();

                if ($existing_id) {
                    $stmt_update->execute([
                        $r['course_title'], $r['credit_unit'], $r['score'], 
                        $gradeDetails['grade'], $gradeDetails['gp'], $r['level'], $existing_id
                    ]);
                } else {
                    $stmt_insert->execute([
                        $student_id, $r['course_code'], $r['course_title'], 
                        $r['credit_unit'], $r['score'], $gradeDetails['grade'], 
                        $gradeDetails['gp'], $semester, $session, $r['level']
                    ]);
                }
                $total_inserted++;
            }

            $pdo->commit();

            logActivity('admin', $_SESSION['user_id'], 'Upload Results Sheet', "Imported $total_inserted entries for $semester, session $session");

            $response['success'] = true;
            $response['message'] = "Import completed. $total_inserted entries successfully saved as drafts.";
            $response['total_inserted'] = $total_inserted;
            $response['skipped_rows'] = $skipped_rows;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response['message'] = "Failed to process: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. MANUAL ENTRY ACTION
    // ==========================================
    elseif ($action === 'manual_insert') {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $session = sanitizeInput($_POST['session'] ?? '');
        $semester = sanitizeInput($_POST['semester'] ?? '');
        $level = (int)($_POST['level'] ?? 0);
        $course_code = sanitizeInput($_POST['course_code'] ?? '');
        $course_title = sanitizeInput($_POST['course_title'] ?? '');
        $credit_unit = (int)($_POST['credit_unit'] ?? 0);
        $score = (int)($_POST['score'] ?? -1);

        if ($student_id === 0 || empty($session) || empty($semester) || empty($course_code) || empty($course_title) || $credit_unit <= 0 || $score < 0 || $score > 100 || $level === 0) {
            $response['message'] = "All entry fields (including Level) are required. Score must be between 0 and 100.";
            echo json_encode($response);
            exit;
        }

        try {
            $gradeDetails = getGradeAndGP($score);

            $stmt_check = $pdo->prepare("SELECT id FROM results WHERE student_id = ? AND course_code = ? AND semester = ? AND session = ? AND level = ?");
            $stmt_check->execute([$student_id, $course_code, $semester, $session, $level]);
            $existing_id = $stmt_check->fetchColumn();

            if ($existing_id) {
                $stmt = $pdo->prepare("
                    UPDATE results 
                    SET course_title = ?, credit_unit = ?, score = ?, grade = ?, grade_point = ?, level = ?, status = 'draft'
                    WHERE id = ?
                ");
                $stmt->execute([$course_title, $credit_unit, $score, $gradeDetails['grade'], $gradeDetails['gp'], $level, $existing_id]);
                $msg = "Result updated successfully in drafts.";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO results (student_id, course_code, course_title, credit_unit, score, grade, grade_point, semester, session, level, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')
                ");
                $stmt->execute([$student_id, $course_code, $course_title, $credit_unit, $score, $gradeDetails['grade'], $gradeDetails['gp'], $semester, $session, $level]);
                $msg = "Manual entry saved as draft.";
            }

            logActivity('admin', $_SESSION['user_id'], 'Manual Result Entry', "Logged score for course $course_code to student ID $student_id");
            
            $response['success'] = true;
            $response['message'] = $msg;
        } catch (PDOException $e) {
            $response['message'] = "Failed to save: " . $e->getMessage();
        }
    }

    // ==========================================
    // 3. EDIT SINGLE ENTRY ACTION
    // ==========================================
    elseif ($action === 'edit_result') {
        $id = (int)($_POST['id'] ?? 0);
        $course_code = sanitizeInput($_POST['course_code'] ?? '');
        $course_title = sanitizeInput($_POST['course_title'] ?? '');
        $credit_unit = (int)($_POST['credit_unit'] ?? 0);
        $score = (int)($_POST['score'] ?? -1);

        if ($id === 0 || empty($course_code) || empty($course_title) || $credit_unit <= 0 || $score < 0 || $score > 100) {
            $response['message'] = "Invalid input values. Please complete all fields.";
            echo json_encode($response);
            exit;
        }

        try {
            $gradeDetails = getGradeAndGP($score);

            $stmt = $pdo->prepare("
                UPDATE results 
                SET course_code = ?, course_title = ?, credit_unit = ?, score = ?, grade = ?, grade_point = ?
                WHERE id = ?
            ");
            $stmt->execute([$course_code, $course_title, $credit_unit, $score, $gradeDetails['grade'], $gradeDetails['gp'], $id]);

            logActivity('admin', $_SESSION['user_id'], 'Modify Result Score', "Modified score for result ID: $id");

            $response['success'] = true;
            $response['message'] = "Result record updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Update failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 4. DELETE SINGLE ENTRY ACTION
    // ==========================================
    elseif ($action === 'delete_result') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid result ID.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM results WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Result Score', "Deleted result entry ID: $id");

            $response['success'] = true;
            $response['message'] = "Result record deleted.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 5. FETCH STUDENTS WITH DRAFT RESULTS
    // ==========================================
    elseif ($action === 'get_draft_students') {
        $session = sanitizeInput($_POST['session'] ?? '');
        $semester = sanitizeInput($_POST['semester'] ?? '');
        $department_id = (int)($_POST['department_id'] ?? 0);

        if (empty($session) || empty($semester) || $department_id === 0) {
            $response['message'] = "Please specify Session, Semester, and Department filters.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("
                SELECT DISTINCT s.id, s.fullname, s.matric_no, COUNT(r.id) as draft_count 
                FROM students s
                INNER JOIN results r ON r.student_id = s.id
                WHERE r.status = 'draft' 
                  AND r.session = ? 
                  AND r.semester = ? 
                  AND s.department_id = ?
                GROUP BY s.id
                ORDER BY s.fullname ASC
            ");
            $stmt->execute([$session, $semester, $department_id]);
            $draft_students = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $response['success'] = true;
            $response['students'] = $draft_students;
            $response['message'] = "Fetched " . count($draft_students) . " students with draft records.";
        } catch (PDOException $e) {
            $response['message'] = "Query failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 6. PUBLISH INDIVIDUAL STUDENT RESULTS WITH SMS
    // ==========================================
    elseif ($action === 'publish_individual') {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $session = sanitizeInput($_POST['session'] ?? '');
        $semester = sanitizeInput($_POST['semester'] ?? '');

        if ($student_id === 0 || empty($session) || empty($semester)) {
            $response['message'] = "Incomplete query variables for publishing.";
            echo json_encode($response);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // 1. Lock drafts to published
            $stmt_lock = $pdo->prepare("
                UPDATE results 
                SET status = 'published' 
                WHERE student_id = ? AND session = ? AND semester = ? AND status = 'draft'
            ");
            $stmt_lock->execute([$student_id, $session, $semester]);
            $affected_rows = $stmt_lock->rowCount();

            if ($affected_rows === 0) {
                // Check if they are already published
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM results WHERE student_id = ? AND session = ? AND semester = ? AND status = 'published'");
                $stmt_check->execute([$student_id, $session, $semester]);
                if ($stmt_check->fetchColumn() === 0) {
                    $pdo->rollBack();
                    $response['message'] = "No draft results found for this student in the selected term.";
                    echo json_encode($response);
                    exit;
                }
            }

            // 2. Perform GPA/CGPA recalculations
            $gpa_data = recalculateStudentGPA($student_id, $semester, $session);

            $pdo->commit();

            // 3. Fetch student profile to get phone and name
            $stmt_student = $pdo->prepare("SELECT fullname, phone FROM students WHERE id = ?");
            $stmt_student->execute([$student_id]);
            $student = $stmt_student->fetch(PDO::FETCH_ASSOC);

            $fullname = $student['fullname'];
            $phone = $student['phone'];

            // 4. Calculate Passed vs Failed count for this semester
            $stmt_stats = $pdo->prepare("
                SELECT 
                    SUM(CASE WHEN score >= 40 THEN 1 ELSE 0 END) as passed_courses,
                    SUM(CASE WHEN score < 40 THEN 1 ELSE 0 END) as failed_courses
                FROM results 
                WHERE student_id = ? AND semester = ? AND session = ? AND status = 'published'
            ");
            $stmt_stats->execute([$student_id, $semester, $session]);
            $course_stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

            $passed = $course_stats['passed_courses'] ?? 0;
            $failed = $course_stats['failed_courses'] ?? 0;

            // Academic remark status PASS / PROBATION
            $status_remark = ($gpa_data['cgpa'] >= 1.50) ? 'PASS' : 'PROBATION';

            // 5. Compile SMS Alert (Concise format to fit single SMS: 160 characters target)
            $sms_message = "Dear {$fullname},\n\n";
            $sms_message .= "Your {$semester} Result for {$session} Session:\n\n";
            $sms_message .= "GPA: " . number_format($gpa_data['gpa'], 2) . "\n";
            $sms_message .= "CGPA: " . number_format($gpa_data['cgpa'], 2) . "\n";
            $sms_message .= "Passed: {$passed}\n";
            $sms_message .= "Failed: {$failed}\n";
            $sms_message .= "Status: {$status_remark}\n\n";
            $sms_message .= "Login to FUD Result Portal to view complete result.\n\n";
            $sms_message .= "Federal University Dutse";

            // 6. Dispatch SMS Gateway request
            $sms_dispatch = sendSMS($student_id, $phone, $sms_message, $pdo);

            // Log activity
            logActivity('admin', $_SESSION['user_id'], 'Publish Result', "Published results for $fullname ($semester, $session) and queued SMS");

            $response['success'] = true;
            $response['student_name'] = $fullname;
            $response['gpa'] = $gpa_data['gpa'];
            $response['cgpa'] = $gpa_data['cgpa'];
            $response['sms_status'] = $sms_dispatch['status'];
            $response['sms_message_id'] = $sms_dispatch['message_id'] ?? 'N/A';
            $response['message'] = "Published successfully. SMS alert status: " . strtoupper($sms_dispatch['status']);

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response['message'] = "DB Transaction failed: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
