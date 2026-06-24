<?php
// /includes/functions.php
// Core utilities, GPA Engine, Audit Trail, and Academic Remarks

require_once __DIR__ . '/db.php';

/**
 * Returns FUD Grade and Grade Point (GP) for a given score.
 * FUD standard 5-point scale:
 * 70 - 100 : A (5.00)
 * 60 - 69  : B (4.00)
 * 50 - 59  : C (3.00)
 * 45 - 49  : D (2.00)
 * 40 - 44  : E (1.00)
 * 0 - 39   : F (0.00)
 */
function getGradeAndGP($score) {
    $score = (int) $score;
    if ($score >= 70) {
        return ['grade' => 'A', 'gp' => 5.00];
    } elseif ($score >= 60) {
        return ['grade' => 'B', 'gp' => 4.00];
    } elseif ($score >= 50) {
        return ['grade' => 'C', 'gp' => 3.00];
    } elseif ($score >= 45) {
        return ['grade' => 'D', 'gp' => 2.00];
    } elseif ($score >= 40) {
        return ['grade' => 'E', 'gp' => 1.00];
    } else {
        return ['grade' => 'F', 'gp' => 0.00];
    }
}

/**
 * Determines academic remark for a single grade.
 */
function getGradeRemark($grade) {
    switch ($grade) {
        case 'A': return 'Excellent';
        case 'B': return 'Very Good';
        case 'C': return 'Good';
        case 'D': return 'Pass';
        case 'E': return 'Pass';
        case 'F': return 'Fail';
        default: return 'N/A';
    }
}

/**
 * Determines the student's Academic Status based on CGPA.
 */
function getAcademicStatus($cgpa) {
    $cgpa = (float) $cgpa;
    if ($cgpa >= 4.50) {
        return 'First Class';
    } elseif ($cgpa >= 3.50) {
        return 'Second Class Upper';
    } elseif ($cgpa >= 2.40) {
        return 'Second Class Lower';
    } elseif ($cgpa >= 1.50) {
        return 'Third Class';
    } else {
        return 'Probation';
    }
}

/**
 * Logs user activities for Audit Trail.
 */
function logActivity($user_type, $user_id, $action, $details = null) {
    global $pdo;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    // Fallback if session user_id isn't ready
    if (!$user_id) {
        if ($user_type === 'admin' && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        } elseif ($user_type === 'student' && isset($_SESSION['student_id'])) {
            $user_id = $_SESSION['student_id'];
        } else {
            $user_id = 0; // Anonymous
        }
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_type, user_id, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_type, $user_id, $action, $details, $ip]);
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

/**
 * Calculates GPA and CGPA for a student and saves it to gpa_records.
 * CGPA is calculated as: Total Cumulative GP Earned / Total Cumulative Credit Units.
 * Results must be published to be calculated.
 */
function recalculateStudentGPA($student_id, $semester, $session) {
    global $pdo;
    
    // 1. Calculate GPA for the requested semester & session
    $stmt = $pdo->prepare("
        SELECT credit_unit, grade_point, score, level 
        FROM results 
        WHERE student_id = ? AND semester = ? AND session = ? AND status = 'published'
    ");
    $stmt->execute([$student_id, $semester, $session]);
    $semester_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $units_registered = 0;
    $units_passed = 0;
    $grade_points_earned = 0.00;
    $level = $semester_results[0]['level'] ?? NULL;
    
    foreach ($semester_results as $res) {
        $cu = (int)$res['credit_unit'];
        $gp = (float)$res['grade_point'];
        
        $units_registered += $cu;
        if ($res['score'] >= 40) { // Grade E or better is passed
            $units_passed += $cu;
        }
        $grade_points_earned += ($cu * $gp);
    }
    
    $gpa = ($units_registered > 0) ? round($grade_points_earned / $units_registered, 2) : 0.00;
    
    // 2. Calculate CGPA (Across all semesters & sessions up to now)
    $stmt_c = $pdo->prepare("
        SELECT credit_unit, grade_point 
        FROM results 
        WHERE student_id = ? AND status = 'published'
    ");
    $stmt_c->execute([$student_id]);
    $cumulative_results = $stmt_c->fetchAll(PDO::FETCH_ASSOC);
    
    $cum_units = 0;
    $cum_points = 0.00;
    
    foreach ($cumulative_results as $c_res) {
        $cu = (int)$c_res['credit_unit'];
        $gp = (float)$c_res['grade_point'];
        $cum_units += $cu;
        $cum_points += ($cu * $gp);
    }
    
    $cgpa = ($cum_units > 0) ? round($cum_points / $cum_units, 2) : 0.00;
    
    // 3. Upsert into gpa_records
    $stmt_upsert = $pdo->prepare("
        INSERT INTO gpa_records (student_id, semester, session, level, gpa, cgpa, units_registered, units_passed, grade_points_earned)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            level = VALUES(level),
            gpa = VALUES(gpa),
            cgpa = VALUES(cgpa),
            units_registered = VALUES(units_registered),
            units_passed = VALUES(units_passed),
            grade_points_earned = VALUES(grade_points_earned)
    ");
    $stmt_upsert->execute([
        $student_id, $semester, $session, $level, $gpa, $cgpa, 
        $units_registered, $units_passed, $grade_points_earned
    ]);
    
    return [
        'gpa' => $gpa,
        'cgpa' => $cgpa,
        'units_registered' => $units_registered,
        'units_passed' => $units_passed,
        'points_earned' => $grade_points_earned
    ];
}

/**
 * Sanitizes input data.
 */
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
