<?php
// FILE: upload_project.php

// 1. Load Core Initialization and Dependencies (Auth, DB, Functions)
require_once 'config/init.php';
require_once 'config/functions.php'; // Ensure real functions are available

// 2. Authorization Check (Uses current_user() from config/functions.php)
if (!current_user() || current_user()['role'] !== 'student') {
    redirect('auth/login.php');
}

$user = current_user();
$errors = [];
$success_message = '';
$form_data = [];
$supervisors = get_supervisors(); // REAL DB CALL

// FIX: Initialize $step for initial page load (GET request)
$step = 'upload';

// 3. Handle Form Submission (POST Request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Get the step from POST data, defaulting to 'upload' if missing.
    $step = esc($_POST['step'] ?? 'upload');

    if ($step === 'upload') {
        // --- STEP 1: Process File Upload & Metadata Extraction ---
        if (empty($_FILES['project_file']['name'])) {
            $errors[] = 'Please select a project file to upload.';
        } else {
            $file = $_FILES['project_file'];
            $filename = basename($file['name']);

            if (!allowed_file($filename)) { // REAL FUNCTION CALL
                $errors[] = 'Invalid file type. Only PDF, DOCX, DOC, and TXT files are allowed.';
            }

            if (empty($errors)) {
                // Save the file (REAL FILE SYSTEM OPERATION)
                $upload_result = save_upload($file);

                if ($upload_result['ok']) {
                    // LLM call to extract metadata (REAL FUNCTION, currently a placeholder)
                    $llm_metadata = extract_metadata_via_llm($upload_result['realpath']);

                    // Pre-fill form data with extracted metadata
                    $form_data = array_merge([
                        'student_id' => $user['id'],
                        'original_filename' => $filename,
                        'uploaded_path' => $upload_result['path'],
                    ], $llm_metadata);
                    
                    // Move to the validation/confirmation step
                    $step = 'confirm';
                } else {
                    $errors[] = 'File upload failed due to an internal server error. Check server permissions.';
                }
            }
        }

    } elseif ($step === 'confirm') {
        // --- STEP 2: Validate & Finalize Submission ---

        // 3a. Capture and Sanitize Final Form Data
        $form_data = [
            'student_id'            => $user['id'],
            'original_filename'     => esc($_POST['original_filename'] ?? ''),
            'uploaded_path'         => esc($_POST['uploaded_path'] ?? ''),
            'title'                 => esc($_POST['title'] ?? ''),
            'abstract'              => esc($_POST['abstract'] ?? ''),
            'faculty'               => esc($_POST['faculty'] ?? ''),
            'department'            => esc($_POST['department'] ?? ''),
            'year'                  => esc($_POST['year'] ?? ''),
            'supervisor_user_id'    => (int)($_POST['supervisor_user_id'] ?? 0),
        ];

        // 3b. Final Validation
        if (strlen($form_data['title']) < 10) {
            $errors[] = 'The project title must be at least 10 characters long.';
        }
        if (strlen($form_data['abstract']) < 50) {
            $errors[] = 'The abstract must be at least 50 characters long.';
        }
        if (empty($form_data['supervisor_user_id'])) {
            $errors[] = 'Please select a supervisor.';
        }

        // 3c. Save Project to DB (REAL DB INSERT)
        if (empty($errors)) {
            if (add_project($form_data)) { // REAL DB CALL
                // Clear form data and set success message
                $success_message = 'Project "' . $form_data['title'] . '" successfully submitted for approval!';
                $step = 'success'; // Move to success step
            } else {
                $errors[] = 'An error occurred while saving the project to the database.';
                $step = 'confirm'; // Remain in confirmation step to show errors
            }
        } else {
            // Revert to confirmation step to allow corrections
            $step = 'confirm';
        }
    }
}

// 4. Start HTML Output (HTML is unchanged)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload New Project - DeptRepo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f7f9fb; }
        .card { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1); background-color: #1A535C; }
        input[type="file"]::file-selector-button {
            background-color: #1A535C;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        input[type="file"]::file-selector-button:hover {
            background-color:  #0D3E45;
        }
    </style>
</head>
<body class="min-h-screen flex items-start pt-10 justify-center">

    <div class="w-full max-w-4xl p-4 md:p-8">
        <div class="bg-white card rounded-xl p-6 md:p-10">
            <h1 class="text-3xl font-bold text-gray-800 mb-6 border-b pb-4">
                <?php echo ($step === 'upload' ? 'Upload Project Document' : 
                            ($step === 'confirm' ? 'Review & Finalize Details' : 
                            'Submission Complete')); ?>
            </h1>

            <?php if ($step === 'success'): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg" role="alert">
                    <p class="font-bold">Success!</p>
                    <p><?php echo esc($success_message); ?></p>
                    <div class="mt-4">
                        <a href="student_dashboard.php" class="text-sm font-semibold text-green-700 hover:text-green-900 underline">Go to Dashboard</a>
                    </div>
                </div>
            
            <?php elseif (!empty($errors)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg" role="alert">
                    <p class="font-bold">Submission Failed</p>
                    <ul class="list-disc ml-5">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo esc($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($step === 'upload'): ?>
                <form action="upload_project.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="step" value="upload">
                    
                    <div class="mb-4">
                        <label for="project_file" class="block text-gray-700 font-semibold mb-2">Select Project File</label>
                        <p class="text-sm text-gray-500 mb-2">Supported formats: PDF, DOCX, DOC, TXT.</p>
                        <input type="file" name="project_file" id="project_file" required
                            class="w-full p-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    <div class="flex justify-end pt-4 border-t mt-6">
                        <button type="submit" 
                            class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg transition duration-150 ease-in-out">
                            Upload & Extract Details
                        </button>
                    </div>
                </form>

            <?php elseif ($step === 'confirm'): ?>
                <p class="text-gray-600 mb-6">
                    We have successfully uploaded your file (<?php echo esc($form_data['original_filename']); ?>) and extracted the following metadata. Please review and make any necessary corrections.
                </p>

                <form action="upload_project.php" method="POST">
                    <input type="hidden" name="step" value="confirm">
                    <input type="hidden" name="original_filename" value="<?php echo esc($form_data['original_filename']); ?>">
                    <input type="hidden" name="uploaded_path" value="<?php echo esc($form_data['uploaded_path']); ?>">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <div>
                            <label for="title" class="block text-gray-700 font-semibold mb-2">Project Title</label>
                            <input type="text" name="title" id="title" required
                                value="<?php echo esc($form_data['title'] ?? ''); ?>"
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="year" class="block text-gray-700 font-semibold mb-2">Completion Year</label>
                            <input type="number" name="year" id="year" required
                                value="<?php echo esc($form_data['year'] ?? date('Y')); ?>"
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="faculty" class="block text-gray-700 font-semibold mb-2">Faculty</label>
                            <input type="text" name="faculty" id="faculty" required
                                value="<?php echo esc($form_data['faculty'] ?? ''); ?>"
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <label for="department" class="block text-gray-700 font-semibold mb-2">Department</label>
                            <input type="text" name="department" id="department" required
                                value="<?php echo esc($form_data['department'] ?? ''); ?>"
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div class="col-span-1 md:col-span-2">
                            <label for="supervisor" class="block text-gray-700 font-semibold mb-2">Supervisor</label>
                            <select name="supervisor_user_id" id="supervisor" required
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Select Supervisor --</option>
                                <?php foreach ($supervisors as $supervisor): ?>
                                    <option value="<?php echo esc($supervisor['id']); ?>"
                                        <?php echo ((int)($form_data['supervisor_user_id'] ?? 0) === (int)$supervisor['id'] ? 'selected' : ''); ?>>
                                        <?php echo esc($supervisor['fullname']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-span-1 md:col-span-2">
                            <label for="abstract" class="block text-gray-700 font-semibold mb-2">Abstract (Min 50 chars)</label>
                            <textarea name="abstract" id="abstract" rows="6" required
                                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500"><?php echo esc($form_data['abstract'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end pt-4 border-t mt-6 space-x-4">
                        <a href="upload_project.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-6 rounded-lg transition duration-150 ease-in-out self-end">
                            Start Over
                        </a>
                        <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition duration-150 ease-in-out">
                            Finalize & Submit Project
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <div class="mt-8 pt-4 border-t text-sm text-gray-500">
                Logged in as: <strong><?php echo esc($user['fullname']); ?> (<?php echo esc($user['role']); ?>)</strong>
            </div>

        </div>
    </div>
</body>
</html>