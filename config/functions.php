<?php
// FILE: config/functions.php
// This file contains all core utility and REAL data functions for the DeptRepo application.

// Start the session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection setup
require_once 'db.php';

/**
 * Escapes (sanitizes) string output to prevent XSS attacks.
 * @param string|null $string The string to escape.
 * @return string The escaped string.
 */
function esc($string) {
    return htmlspecialchars((string)$string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirects the user to a specified URL and exits the script.
 * @param string $location The path or URL to redirect to.
 */
function redirect($location) {
    header("Location: " . $location);
    exit;
}

/**
 * Fetches the current user's data from the session.
 * @return array|null The user array or null if not logged in.
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Checks if the current user is logged in and has the required role.
 * If not, redirects them to the login page.
 * @param string $required_role The role required ('student', 'supervisor', 'admin').
 */
function require_role($required_role) {
    $user = current_user();
    if (!$user || ($user['role'] ?? 'guest') !== $required_role) {
        // Clear any half-finished session data before redirecting
        unset($_SESSION['user']);
        redirect('auth/login.php');
    }
}


// --- REAL DATA FUNCTIONS (Database and File System) ---

/**
 * Fetches the full name of a user by their ID.
 * @global PDO $pdo
 * @param int $user_id The ID of the user.
 * @return string The user's full name or 'Unknown User'.
 */
function get_user_fullname($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = :id");
        $stmt->execute(['id' => $user_id]);
        $user = $stmt->fetch();
        return $user['fullname'] ?? 'Unknown User';
    } catch (\PDOException $e) {
        error_log("DB Error in get_user_fullname: " . $e->getMessage());
        return 'DB Error User';
    }
}

/**
 * Fetches all users with the role 'supervisor'.
 * @global PDO $pdo
 * @return array List of supervisors (id and fullname).
 */
function get_supervisors() {
    global $pdo;
    try {
        $sql = "SELECT id, fullname FROM users WHERE role = 'supervisor' ORDER BY fullname ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (\PDOException $e) {
        error_log("DB Error in get_supervisors: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches all projects that have been officially 'approved' for public viewing.
 * Joins with the users table to get the student's name.
 * @global PDO $pdo
 * @return array List of approved projects.
 */
function get_approved_projects() {
    global $pdo;
    try {
        $sql = "SELECT p.*, u_student.fullname AS student_name, u_supervisor.fullname AS supervisor_name 
                FROM projects p
                JOIN users u_student ON p.student_id = u_student.id
                LEFT JOIN users u_supervisor ON p.supervisor_user_id = u_supervisor.id
                WHERE p.status = 'approved'
                ORDER BY p.year DESC, p.title ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (\PDOException $e) {
        error_log("DB Error in get_approved_projects: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches the project submitted by a specific student.
 * @global PDO $pdo
 * @param int $student_id The ID of the student (user ID).
 * @return array|null The project array or null if not found.
 */
function get_student_project($student_id) {
    global $pdo;
    try {
        // Assuming a student submits only one project.
        $sql = "SELECT p.*, u.fullname AS supervisor_name 
                FROM projects p
                LEFT JOIN users u ON p.supervisor_user_id = u.id
                WHERE p.student_id = :student_id
                ORDER BY p.submitted_on DESC
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['student_id' => $student_id]);
        return $stmt->fetch(); // Fetch single row
    } catch (\PDOException $e) {
        error_log("DB Error in get_student_project: " . $e->getMessage());
        return null;
    }
}

/**
 * Fetches all projects assigned to a specific supervisor.
 * It joins the projects table with the users table to get the student's name.
 * @global PDO $pdo
 * @param int $supervisor_id The ID of the supervisor (user ID).
 * @return array List of projects.
 */
function get_supervisor_projects($supervisor_id) {
    global $pdo;
    try {
        $sql = "SELECT p.*, u.fullname AS student_name 
                FROM projects p
                JOIN users u ON p.student_id = u.id
                WHERE p.supervisor_user_id = :supervisor_id
                ORDER BY p.submitted_on DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['supervisor_id' => $supervisor_id]);
        return $stmt->fetchAll();
    } catch (\PDOException $e) {
        error_log("DB Error in get_supervisor_projects: " . $e->getMessage());
        return [];
    }
}

/**
 * Updates an existing project's status and review details.
 * @global PDO $pdo
 * @param int $project_id The ID of the project to update.
 * @param string $status The new status ('pending', 'approved', 'rejected').
 * @param string $comment The review comment.
 * @param string $reviewer_name The name of the reviewer.
 * @return bool True on success.
 */
function update_project_status($project_id, $status, $comment, $reviewer_name) {
    global $pdo;
    try {
        $sql = "UPDATE projects SET 
                status = :status, 
                review_comment = :comment, 
                reviewer_name = :reviewer_name, 
                reviewed_on = NOW()
                WHERE id = :project_id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'status' => $status,
            'comment' => $comment,
            'reviewer_name' => $reviewer_name,
            'project_id' => $project_id,
        ]);
    } catch (\PDOException $e) {
        error_log("DB Error in update_project_status: " . $e->getMessage());
        return false;
    }
}

/**
 * Adds a new project record to the database.
 * @global PDO $pdo
 * @param array $data Project data.
 * @return bool True on success.
 */
function add_project(array $data) {
    global $pdo;
    try {
        $sql = "INSERT INTO projects 
            (student_id, supervisor_user_id, title, abstract, faculty, department, year, original_filename, uploaded_path, submitted_on, status)
            VALUES 
            (:student_id, :supervisor_user_id, :title, :abstract, :faculty, :department, :year, :original_filename, :uploaded_path, NOW(), 'pending')";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            'student_id' => $data['student_id'],
            'supervisor_user_id' => $data['supervisor_user_id'],
            'title' => $data['title'],
            'abstract' => $data['abstract'],
            'faculty' => $data['faculty'],
            'department' => $data['department'],
            'year' => $data['year'],
            'original_filename' => $data['original_filename'],
            'uploaded_path' => $data['uploaded_path'],
        ]);
    } catch (\PDOException $e) {
        error_log("DB Error in add_project: " . $e->getMessage());
        return false;
    }
}

/**
 * Checks if file type is allowed.
 * @param string $filename The name of the file.
 * @return bool
 */
function allowed_file($filename) {
    $allowed_extensions = ['pdf', 'docx', 'doc', 'txt'];
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, $allowed_extensions);
}

// --- FILE SYSTEM FUNCTIONS ---

/**
 * Saves an uploaded file to the designated directory.
 * @param array $file The $_FILES array entry.
 * @return array Contains 'ok', 'path' (database-friendly), and 'realpath' (server-friendly).
 */
function save_upload(array $file) {
    // Define the upload directory (MUST be writable by the web server)
    $upload_dir = __DIR__ . '/../uploads/'; 
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $unique_filename = time() . '_' . basename($file['name']);
    $destination_path = $upload_dir . $unique_filename;
    
    if (move_uploaded_file($file['tmp_name'], $destination_path)) {
        // Return path relative to the application root or web access point
        $db_path = '/uploads/' . $unique_filename;
        return ['ok' => true, 'path' => $db_path, 'realpath' => $destination_path];
    }
    
    return ['ok' => false, 'path' => null, 'realpath' => null];
}

/**
 * Placeholder for metadata extraction via an external service (e.g., LLM API).
 * This function must be implemented with a real API call.
 * @param string $filepath The server path to the file.
 * @return array Extracted metadata.
 */
function extract_metadata_via_llm($filepath) {
    // ------------------------------------------------------------------------
    // TODO: IMPLEMENTATION REQUIRED
    // This is the function that requires integration with a 3rd party service
    // (e.g., Google Gemini API, OpenAI, etc.) to read the file contents 
    // and intelligently extract structured metadata (Title, Abstract, etc.).
    // For now, it returns sensible defaults.
    // ------------------------------------------------------------------------
    
    $year = date('Y');
    
    return [
        'title' => 'Extracted Project Title (REVIEW ME)',
        'abstract' => 'This placeholder abstract should be replaced by content extracted from the document using a text analysis service or LLM.',
        'faculty' => '',
        'department' => '',
        'year' => $year,
        'supervisor_user_id' => 0, // Must be selected by user
    ];
}