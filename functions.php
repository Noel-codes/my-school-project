<?php
// functions.php - Contains core application logic, database access functions, and helpers.

// Ensure the database connection is available
require_once 'config/db.php';

// Global variable for database connection (defined in db.php)
global $pdo;

// --- Helper Functions ---

/**
 * Escapes HTML output to prevent XSS.
 * @param string $string $string The string to escape.
 * @return string The escaped string.
 */
function esc($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirects the user to a new location.
 * @param string $location The URL to redirect to.
 */
function redirect($location) {
    header("Location: " . $location);
    exit;
}

// --- Session/Authentication Functions ---

/**
 * Retrieves the currently logged-in user from the session.
 * @return array|null The user array or null if not logged in.
 */
function current_user() {
    return $_SESSION['user'] ?? null;
}

/**
 * Checks if a user is currently logged in.
 * (CRITICAL: This function must be present for index.php to run.)
 * @return bool True if a user is logged in, false otherwise.
 */
function is_logged_in() {
    return (bool)current_user();
}

/**
 * Logs a user into the application by setting session variables.
 * @param array $user_data Associative array containing user details.
 */
function login_user(array $user_data) {
    $_SESSION['user'] = $user_data;
    // Clear any temporary project data upon successful login
    if (isset($_SESSION['temp_project_data'])) {
        unset($_SESSION['temp_project_data']);
    }
}

/**
 * Logs the current user out by destroying the session.
 */
function logout_user() {
    session_unset();
    session_destroy();
    session_start(); // Start a new session to allow for immediate redirection/messages
}


// --- User Database Functions ---

/**
 * Fetches a user by their email address.
 * @param string $email The user's email.
 * @return array|false The user record or false on failure/not found.
 */
function get_user_by_email(string $email) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("DB Error fetching user by email: " . $e->getMessage());
        return false;
    }
}

/**
 * Creates a new user in the database.
 * @param array $data Contains fullname, email, password (plain text), and role.
 * @return bool True on success, false on failure.
 */
function create_user(array $data) {
    global $pdo;
    
    // Hash the password securely
    $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);
    $student_id = $data['student_id'] ?? null; // Null for non-students (supervisors/researchers)
    
    try {
        $sql = "INSERT INTO users (fullname, email, password, role, student_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        
        return $stmt->execute([
            $data['fullname'],
            $data['email'],
            $hashed_password,
            $data['role'],
            $student_id
        ]);

    } catch (PDOException $e) {
        error_log("DB Error creating user: " . $e->getMessage());
        return false;
    }
}

/**
 * Fetches the list of all supervisors.
 * @return array List of supervisors (id, fullname, email).
 */
function get_supervisors() {
    global $pdo;
    try {
        // Ensure the role exactly matches the seeded data.
        $stmt = $pdo->query("SELECT id, fullname, email FROM users WHERE role = 'supervisor' ORDER BY fullname ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("DB Error fetching supervisors: " . $e->getMessage());
        return [];
    }
}

/**
 * Fetches the full name of a user (supervisor) by ID.
 * Used in upload_project.php for display purposes.
 * @param int $id The user ID.
 * @return string The full name or 'Unknown Supervisor'.
 */
function get_supervisor_name_by_id($id) {
    global $pdo;
    if (!$id) return 'N/A';
    try {
        $stmt = $pdo->prepare("SELECT fullname FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() ?: 'Unknown Supervisor';
    } catch (PDOException $e) {
        error_log("DB Error fetching supervisor name: " . $e->getMessage());
        return 'DB Error';
    }
}


// --- Project Database Functions (New and Existing) ---

/**
 * Fetches a single project by its ID.
 * @param int $id The project ID.
 * @return array|false The project record or false on failure/not found.
 */
function get_project_by_id(int $id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("DB Error fetching project by ID: " . $e->getMessage());
        return false;
    }
}

/**
 * Retrieves projects assigned to a specific supervisor.
 * @param int $supervisor_user_id The ID of the supervisor.
 * @return array An array of projects assigned to the supervisor.
 */
function get_projects_for_supervisor(int $supervisor_user_id) {
    global $pdo;
    try {
        // Fetches all projects (pending and reviewed) assigned to the supervisor
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE supervisor_user_id = ? ORDER BY submission_date DESC");
        $stmt->execute([$supervisor_user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("DB Error fetching projects for supervisor: " . $e->getMessage());
        return [];
    }
}

/**
 * Retrieves all approved projects for the public repository.
 * @return array An array of approved projects.
 */
function get_approved_projects() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM projects WHERE status = 'approved' ORDER BY submission_year DESC, title ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("DB Error fetching approved projects: " . $e->getMessage());
        return [];
    }
}

/**
 * Updates a project's status and adds supervisor comments.
 * @param int $project_id The ID of the project to update.
 * @param string $new_status 'approved', 'rejected', or 'pending'.
 * @param string|null $comment Optional comment from the supervisor.
 * @return bool True on success, false on failure.
 */
function update_project_status(int $project_id, string $new_status, ?string $comment) {
    global $pdo;
    try {
        $sql = "UPDATE projects SET status = ?, supervisor_comments = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$new_status, $comment, $project_id]);
    } catch (PDOException $e) {
        error_log("DB Error updating project status: " . $e->getMessage());
        return false;
    }
}

/**
 * Adds a new project submission to the database.
 * @param array $data Project details including metadata and file info.
 * @return bool True on success, false on failure.
 */
function add_project(array $data) {
    global $pdo;
    
    // Define initial status for a new submission
    $status = 'pending'; 
    $submission_date = date('Y-m-d H:i:s');
    
    try {
        $sql = "INSERT INTO projects (
            author_user_id, supervisor_user_id, title, abstract, 
            faculty, department, submission_year, file_path, file_original, status, submission_date
        ) VALUES (
            :author_user_id, :supervisor_user_id, :title, :abstract, 
            :faculty, :department, :year, :file_path, :file_original, :status, :submission_date
        )";
        
        $stmt = $pdo->prepare($sql);
        
        return $stmt->execute([
            ':author_user_id' => $data['author_user_id'],
            ':supervisor_user_id' => $data['supervisor_user_id'],
            ':title' => $data['title'],
            ':abstract' => $data['abstract'],
            ':faculty' => $data['faculty'],
            ':department' => $data['department'],
            ':year' => $data['year'], // submission_year
            ':file_path' => $data['file_path'],
            ':file_original' => $data['file_original'],
            ':status' => $status,
            ':submission_date' => $submission_date
        ]);

    } catch (PDOException $e) {
        error_log("DB Error adding project: " . $e->getMessage());
        return false;
    }
}


// --- File Handling and LLM Extraction Functions ---

/**
 * Checks if a file has an allowed extension.
 * @param string $filename The name of the uploaded file.
 * @return bool True if allowed, false otherwise.
 */
function allowed_file(string $filename) {
    $allowed = ['pdf', 'docx', 'doc', 'txt'];
    $ext = pathinfo($filename, PATHINFO_EXTENSION);
    return in_array(strtolower($ext), $allowed);
}

/**
 * Saves the uploaded file to the 'uploads' directory.
 * @param array $file The $_FILES array entry for the project file.
 * @return array An array with 'ok' status, 'path' (relative), 'realpath' (absolute), and 'error'.
 */
function save_upload(array $file) {
    $upload_dir = 'uploads/';
    
    // Ensure the uploads directory exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safe_filename = uniqid('project_', true) . '.' . strtolower($ext);
    $destination_path = $upload_dir . $safe_filename;
    // CRITICAL: Use BASE_PATH to get the correct absolute path from the root of the application
    $full_destination_path = BASE_PATH . $destination_path; 

    if (move_uploaded_file($file['tmp_name'], $full_destination_path)) {
        return [
            'ok' => true,
            'path' => $destination_path,
            'realpath' => $full_destination_path, // Path needed for LLM extraction (mock content)
            'error' => null
        ];
    } else {
        return [
            'ok' => false,
            'path' => null,
            'realpath' => null,
            'error' => "Failed to move uploaded file. Check directory permissions."
        ];
    }
}

/**
 * Simulates reading a document's content and then calls the Gemini API 
 * for structured metadata extraction.
 * * NOTE: PHP cannot natively parse PDF/DOCX in this environment. We simulate 
 * * the document content based on the filename for the API call prompt.
 * * @param string $filepath The absolute path to the uploaded file (used to retrieve filename).
 * @return array Extracted metadata or default data on failure.
 */
function extract_metadata_via_llm(string $filepath) {
    // 1. Setup API details
    $apiKey = ""; // The key will be provided by the canvas environment
    $apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key={$apiKey}";
    
    // 2. Define required structured output schema
    $responseSchema = [
        'type' => 'OBJECT',
        'properties' => [
            'title' => ['type' => 'STRING', 'description' => 'The full, official title of the project or thesis.'],
            'abstract' => ['type' => 'STRING', 'description' => 'A detailed summary or abstract of the project, at least 50 words long.'],
            'faculty' => ['type' => 'STRING', 'description' => 'The parent faculty of the department. Choose from: Faculty of Engineering, Faculty of Arts and Humanities, or Faculty of Sciences.'],
            'department' => ['type' => 'STRING', 'description' => 'The specific academic department of the project, e.g., Mechanical Engineering.'],
            'year' => ['type' => 'INTEGER', 'description' => 'The year of submission, formatted as a 4-digit number (YYYY).'],
        ],
        'required' => ['title', 'abstract', 'faculty', 'department', 'year'],
    ];

    // 3. Simulate reading the document content (Based on filename as we cannot parse the file binary)
    // NOTE: Using the file path to get the original filename, as SESSION data might not be reliable here.
    $filename = basename($filepath);
    $simulated_document_content = '';

    if (stripos($filename, 'engineering') !== false || stripos($filename, 'robotics') !== false) {
        $simulated_document_content = "Document Title: Advanced Robotics in Manufacturing: Automated Welding. Abstract: This study investigates the implementation of collaborative robots (cobots) in manufacturing enterprises. It details the setup, calibration, and performance metrics of a novel AI-driven automated welding system, demonstrating significant increase in production throughput. Faculty: Engineering, Department: Mechanical Engineering. Year: " . date('Y');
    } elseif (stripos($filename, 'humanities') !== false || stripos($filename, 'literature') !== false) {
        $simulated_document_content = "Document Title: The Role of Diaspora in Post-Colonial Literature: Identity and Belonging. Abstract: An analytical review of contemporary West African literature, focusing on hybrid identity, displacement, and the search for home. The thesis argues that 'home' is fluid and often antagonistic. Faculty: Arts and Humanities, Department: English Literature. Year: " . (date('Y') - 1);
    } else {
        $simulated_document_content = "Document Title: Sustainability in Urban Planning: A Data-Driven Approach. Abstract: This comprehensive study analyzes longitudinal data from the last two decades, focusing on surface temperature anomalies and ocean current shifts. Utilizing advanced statistical models, the research identifies a significant acceleration in the warming trend. Faculty: Sciences, Department: Environmental Science. Year: " . date('Y');
    }

    // 4. Construct the API Payload
    $systemPrompt = "You are a professional academic metadata extraction tool. Analyze the provided document text and extract the Project Title, Abstract, Faculty, Department, and Submission Year. You MUST return a valid JSON object matching the provided schema.";
    $userQuery = "Extract the required metadata from the following academic document text. Focus on accuracy: " . $simulated_document_content;

    $payload = [
        'contents' => [['parts' => [['text' => $userQuery]]]],
        'config' => [
            'responseMimeType' => "application/json",
            'responseSchema' => $responseSchema,
        ],
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
    ];

    $json_payload = json_encode($payload);

    // 5. Make the synchronous API call (Using file_get_contents with context for synchronous POST)
    $context_options = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-type: application/json\r\n",
            'content' => $json_payload,
            'ignore_errors' => true // Allows reading the response even on non-200 codes
        ]
    ];
    $context  = stream_context_create($context_options);
    
    // Exponential backoff loop (max 3 retries)
    $max_retries = 3;
    $delay = 1;

    for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
        $api_response = @file_get_contents($apiUrl, false, $context);
        
        if ($api_response !== false) {
            $response_data = json_decode($api_response, true);
            
            // Check for valid structured response
            if (isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
                $json_text = $response_data['candidates'][0]['content']['parts'][0]['text'];
                $extracted_data = json_decode($json_text, true);
                
                // Final validation before returning
                if ($extracted_data && isset($extracted_data['title'], $extracted_data['abstract'])) {
                    return $extracted_data;
                } else {
                    error_log("LLM extraction error: Valid response structure but invalid JSON content.");
                }
            } else {
                // If structure is not what we expect, check for API errors
                $error_message = $response_data['error']['message'] ?? 'Unknown API error structure.';
                error_log("Gemini API Error (Attempt {$attempt}): " . $error_message);
            }
        } else {
            error_log("Gemini API connection failed (Attempt {$attempt}).");
        }

        // Delay for exponential backoff if not the last attempt
        if ($attempt < $max_retries) {
            sleep($delay);
            $delay *= 2;
        }
    }


    // 6. Return a safe, default structure if API call fails after all retries
    error_log("LLM extraction failed after all retries. Returning fallback data.");
    return [
        'title' => 'LLM Extraction Failed - Please Review Title',
        'abstract' => "The automated metadata extraction failed. Please manually review and enter the project abstract. The default text must be replaced with a summary of at least 50 words.",
        'faculty' => 'Faculty of Sciences',
        'department' => 'Computer Science',
        'year' => date('Y'),
    ];
}