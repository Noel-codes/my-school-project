<?php
// config/functions.php - Core utilities, authentication, and project management logic.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- MOCK DATABASE SETUP (Using $_SESSION for persistence) ---

// Initialize mock data stores if they don't exist
if (!isset($_SESSION['mock_data'])) {
    // Default password for dummy users: 'password123' (hashed using bcrypt)
    $hashed_password = password_hash('password123', PASSWORD_BCRYPT);
    
    $_SESSION['mock_data'] = [
        'users' => [
            'student1@example.com' => ['id' => 101, 'fullname' => 'Alice Johnson', 'email' => 'student1@example.com', 'role' => 'student', 'password' => $hashed_password],
            'supervisor1@example.com' => ['id' => 201, 'fullname' => 'Dr. Bob Smith', 'email' => 'supervisor1@example.com', 'role' => 'supervisor', 'password' => $hashed_password],
        ],
        'projects' => [
            // Project 1 (Approved)
            ['project_id' => 1, 'title' => 'Quantum Computing for Dummies', 'abstract' => 'An easy-to-read guide on the complex world of quantum algorithms and their practical applications in solving NP-hard problems.', 'student_id' => 101, 'student_name' => 'Alice Johnson', 'file_path' => 'uploads/project_1.pdf', 'status' => 'approved', 'reviewer_id' => 201, 'reviewer_name' => 'Dr. Bob Smith', 'reviewed_on' => '2025-10-20', 'review_comment' => 'Excellent work, clear writing, and novel approach.'],
            // Project 2 (Pending)
            ['project_id' => 2, 'title' => 'Blockchain in Supply Chain', 'abstract' => 'Investigating the immutability and transparency of distributed ledger technology in optimizing logistics and reducing fraud in complex supply chains.', 'student_id' => 101, 'student_name' => 'Alice Johnson', 'file_path' => 'uploads/project_2.pdf', 'status' => 'pending', 'reviewer_id' => null, 'reviewer_name' => null, 'reviewed_on' => null, 'review_comment' => null],
        ],
        'next_user_id' => 300,
        'next_project_id' => 3,
    ];
}

// Helper function to access the mock data
function get_data_store() {
    return $_SESSION['mock_data'];
}

// Helper function to save the mock data
function save_data_store($data) {
    $_SESSION['mock_data'] = $data;
}


// --- UTILITY FUNCTIONS ---

/**
 * Escape and sanitize output data.
 * @param mixed $data The data to escape.
 * @return string The escaped data.
 */
function esc($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Check if the user is currently logged in.
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Get the current user's data array.
 * @return array|null
 */
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    $data = get_data_store();
    $users = $data['users'];

    // Find the user by ID (robust search)
    foreach ($users as $user) {
        if ($user['id'] === $_SESSION['user_id']) {
            // Remove sensitive password hash before returning
            unset($user['password']);
            return $user;
        }
    }
    return null; // Should not happen if session is set correctly
}

/**
 * Redirects the user to the login page if not logged in.
 */
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['message'] = 'You must be logged in to access that page.';
        header('Location: auth/login.php');
        exit;
    }
}

/**
 * Enforces that the logged-in user has a specific role.
 * Redirects to the index if the user is unauthorized.
 * * @param string $required_role The role required ('student' or 'supervisor').
 */
function require_role($required_role) {
    require_login(); // Ensure user is logged in first
    
    $user = current_user();
    
    if ($user['role'] !== $required_role) {
        $_SESSION['message'] = 'You do not have permission to view this page.';
        header('Location: index.php');
        exit;
    }
}


// --- AUTHENTICATION FUNCTIONS ---

/**
 * Registers a new user.
 * @param string $fullname
 * @param string $email
 * @param string $password
 * @param string $role ('student' or 'supervisor')
 * @return string|bool Error message or true on success.
 */
function register_user($fullname, $email, $password, $role) {
    $data = get_data_store();
    
    // 1. Check if email already exists
    if (isset($data['users'][strtolower($email)])) {
        return 'Email address is already registered.';
    }

    // 2. Validate role
    if (!in_array($role, ['student', 'supervisor'])) {
        return 'Invalid user role specified.';
    }

    // 3. Create new user record
    $new_id = $data['next_user_id']++;
    $data['users'][strtolower($email)] = [
        'id' => $new_id,
        'fullname' => $fullname,
        'email' => strtolower($email),
        'password' => password_hash($password, PASSWORD_BCRYPT),
        'role' => $role,
    ];
    
    save_data_store($data);
    return true;
}

/**
 * Logs in a user.
 * @param string $email
 * @param string $password
 * @return string|bool Error message or true on success.
 */
function login_user($email, $password) {
    $data = get_data_store();
    $email = strtolower($email);

    if (!isset($data['users'][$email])) {
        return 'Invalid email or password.';
    }

    $user = $data['users'][$email];

    if (password_verify($password, $user['password'])) {
        // Success: Set session variables
        $_SESSION['user_id'] = $user['id'];
        return true;
    } else {
        return 'Invalid email or password.';
    }
}


// --- PROJECT MANAGEMENT FUNCTIONS ---

/**
 * Submits a new project abstract.
 * @param int $student_id
 * @param string $student_name
 * @param string $title
 * @param string $abstract
 * @param string $file_path
 * @return bool True on success.
 */
function submit_project($student_id, $student_name, $title, $abstract, $file_path) {
    $data = get_data_store();
    $new_id = $data['next_project_id']++;
    
    $new_project = [
        'project_id' => $new_id,
        'title' => $title,
        'abstract' => $abstract,
        'student_id' => $student_id,
        'student_name' => $student_name,
        'file_path' => $file_path, // Mock file path for demonstration
        'status' => 'pending', // Always pending upon submission
        'reviewer_id' => null,
        'reviewer_name' => null,
        'reviewed_on' => null,
        'review_comment' => null,
    ];

    $data['projects'][] = $new_project;
    save_data_store($data);
    return true;
}

/**
 * Get all projects submitted by the current user (Student dashboard).
 * @param int $student_id
 * @return array
 */
function get_user_projects($student_id) {
    $data = get_data_store();
    return array_filter($data['projects'], fn($p) => $p['student_id'] === $student_id);
}

/**
 * Get all projects currently pending review (Supervisor dashboard).
 * @return array
 */
function get_pending_projects() {
    $data = get_data_store();
    return array_filter($data['projects'], fn($p) => $p['status'] === 'pending');
}

/**
 * Get all approved projects (Public Repository).
 * @return array
 */
function get_approved_projects() {
    $data = get_data_store();
    return array_filter($data['projects'], fn($p) => $p['status'] === 'approved');
}

/**
 * Finds a project by its ID.
 * @param int $project_id
 * @return array|null
 */
function get_project_by_id($project_id) {
    $data = get_data_store();
    foreach ($data['projects'] as $project) {
        if ($project['project_id'] == $project_id) {
            return $project;
        }
    }
    return null;
}

/**
 * Updates the status of a project to approved.
 * @param int $project_id
 * @param int $reviewer_id
 * @param string $reviewer_name
 * @param string $comment
 * @return bool
 */
function approve_project($project_id, $reviewer_id, $reviewer_name, $comment) {
    $data = get_data_store();
    foreach ($data['projects'] as $key => $project) {
        if ($project['project_id'] == $project_id) {
            $data['projects'][$key]['status'] = 'approved';
            $data['projects'][$key]['reviewer_id'] = $reviewer_id;
            $data['projects'][$key]['reviewer_name'] = $reviewer_name;
            $data['projects'][$key]['reviewed_on'] = date('Y-m-d');
            $data['projects'][$key]['review_comment'] = $comment;
            save_data_store($data);
            return true;
        }
    }
    return false;
}

/**
 * Updates the status of a project to rejected.
 * @param int $project_id
 * @param int $reviewer_id
 * @param string $reviewer_name
 * @param string $comment
 * @return bool
 */
function reject_project($project_id, $reviewer_id, $reviewer_name, $comment) {
    $data = get_data_store();
    foreach ($data['projects'] as $key => $project) {
        if ($project['project_id'] == $project_id) {
            $data['projects'][$key]['status'] = 'rejected';
            $data['projects'][$key]['reviewer_id'] = $reviewer_id;
            $data['projects'][$key]['reviewer_name'] = $reviewer_name;
            $data['projects'][$key]['reviewed_on'] = date('Y-m-d');
            $data['projects'][$key]['review_comment'] = $comment;
            save_data_store($data);
            return true;
        }
    }
    return false;
}

?>