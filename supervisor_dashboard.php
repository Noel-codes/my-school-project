<?php
// supervisor_dashboard.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include functions file from the 'config' directory
require_once 'config/functions.php';

// Ensure the user is logged in and has the 'supervisor' role
require_role('supervisor');

$user = current_user();
$supervisor_id = $user['id']; // Get the supervisor's ID
$supervisor_name = $user['fullname'];

// --- 1. Handle Project Review Submission (REAL DB CALL) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['project_id'])) {
    $project_id = (int)$_POST['project_id'];
    $new_status = $_POST['status'] ?? 'pending';
    $review_comment = $_POST['review_comment'] ?? '';
    
    // Server-side validation
    if (empty(trim($review_comment))) {
        $_SESSION['error'] = "Review comment is required to change the project status.";
    } elseif (update_project_status($project_id, $new_status, $review_comment, $supervisor_name)) {
        $_SESSION['message'] = "Review for Project #{$project_id} updated successfully to '" . esc($new_status) . "'.";
    } else {
        $_SESSION['error'] = "Failed to update project #{$project_id}. Database error occurred.";
    }

    // Redirect to clear POST data and display the message
    redirect('supervisor_dashboard.php');
}

// --- 2. Fetch Assigned Projects from DB ---
// Only fetch projects assigned to the current supervisor using their ID
$all_projects = get_supervisor_projects($supervisor_id);

// Handle messages
$success_message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
$error_message = $_SESSION['error'] ?? null;
unset($_SESSION['error']);


// Helper for dynamic styling
function get_status_data($status) {
    return match($status) {
        'pending' => ['text' => 'Pending Review', 'class' => 'status-badge status-pending'],
        'approved' => ['text' => 'Approved', 'class' => 'status-badge status-approved'],
        'rejected' => ['text' => 'Revisions Required', 'class' => 'status-badge status-rejected'],
        default => ['text' => 'Unknown', 'class' => 'status-badge status-unknown'],
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Dashboard</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap'); 

        /* General Setup */
        :root {
            --color-primary: #4f46e5; /* Indigo */
            --color-primary-hover: #4338ca;
            --color-success: #10b981; /* Green */
            --color-warning: #f59e0b; /* Yellow */
            --color-danger: #ef4444; /* Red */
            --color-danger-hover: #dc2626;
            --color-background: #f3f4f6;
            --color-text: #1f2937;
            --color-text-light: #6b7280;
            --color-border: #d1d5db;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--color-background);
            color: var(--color-text);
            min-height: 100vh;
            margin: 0;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 3rem 1rem; /* py-12 px-4 */
        }
        
        .header {
            max-width: 100%;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        
        /* Navigation Bar */
        .nav {
            background-color: #ffffff;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
            height: 5rem;
            display: flex;
            align-items: center;
        }

        .nav-content {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 1rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: #1A535C;
        }

        .welcome-text {
            color: var(--color-text-light);
            margin-right: 1rem;
        }

        /* Buttons and Form Elements */
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.75rem; /* rounded-xl */
            font-size: 0.875rem;
            font-weight: 500;
            transition: background-color 0.2s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            border: 1px solid transparent;
            cursor: pointer;
        }

        .btn-logout {
            background-color: var(--color-danger);
            color: white;
        }
        .btn-logout:hover {
            background-color: var(--color-danger-hover);
        }

        .btn-submit {
            width: 100%;
            padding: 0.5rem 1rem;
            background-color: #4b5563;
            color: white;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .btn-submit:hover {
            background-color: #0D3E45
        }
        .btn-submit:focus {
            outline: 2px solid transparent;
            outline-offset: 2px;
            box-shadow: 0 0 0 2px var(--color-background), 0 0 0 4px var(--color-primary);
        }
        
        .btn-link {
            color: var(--color-primary);
            font-weight: 600;
            text-decoration: underline;
        }
        .btn-link:hover {
            color: var(--color-primary-hover);
        }

        /* Project Card */
        .card {
            background-color: #ffffff;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            border-radius: 0.75rem; /* rounded-xl */
            padding: 1.5rem;
            border-left: 8px solid #4ECDC4;
            margin-bottom: 1.5rem; /* space-y-6 equivalent */
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .card h2 {
            font-size: 1.5rem; /* text-2xl */
            font-weight: 600;
            color: var(--color-text);
            margin: 0;
        }

        .card p {
            margin: 0;
        }

        .card-meta {
            color: var(--color-text-light);
            margin-top: 0.25rem;
        }

        .card-id {
            font-size: 0.875rem;
            color: #9ca3af; /* text-gray-400 */
        }

        /* Status Badge */
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 9999px; /* full rounded */
            border: 2px solid;
            font-weight: 700;
            font-size: 0.875rem;
            white-space: nowrap;
            margin-left: 1rem;
        }
        .status-pending { background-color: #fef3c7; color: #b45309; border-color: #fcd34d; }
        .status-approved { background-color: #d1fae5; color: #065f46; border-color: #a7f3d0; }
        .status-rejected { background-color: #fee2e2; color: #991b1b; border-color: #fca5a5; }

        /* Abstract/Description Section */
        .abstract-section {
            margin-top: 1rem;
            margin-bottom: 1rem;
            padding: 1rem 0;
            border-top: 1px solid var(--color-border);
            border-bottom: 1px solid var(--color-border);
            font-size: 0.875rem;
            line-height: 1.625;
            color: #4b5563; /* text-gray-700 */
        }

        .abstract-section .font-bold {
            font-weight: 700;
            color: #6b7280; /* text-gray-500 */
            margin-bottom: 0.25rem;
        }
        
        /* Review Section */
        .review-form-section {
            margin-top: 1.5rem;
        }
        .review-form-section h3 {
            font-size: 1.125rem;
            font-weight: 700;
            color: var(--color-primary-hover);
            margin-bottom: 0.75rem;
        }

        /* Previous Review Box */
        .last-review {
            background-color: #eff6ff; /* bg-blue-50 */
            border-left: 4px solid #4ECDC4;
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 0.5rem;
        }
        .last-review p {
            font-size: 0.875rem;
            margin: 0;
        }
        .last-review .font-medium {
            font-weight: 500;
            color: #1e40af; /* text-blue-900 */
        }
        .last-review .text-gray-700 {
            color: #4b5563;
            margin-top: 0.25rem;
        }


        /* Form elements */
        .form-group {
            margin-bottom: 1rem;
        }
        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151; /* text-gray-700 */
            margin-bottom: 0.25rem;
        }

        .form-control {
            display: block;
            width: 100%;
            padding: 0.5rem 0.75rem;
            font-size: 1rem;
            border: 1px solid var(--color-border);
            border-radius: 0.75rem; /* rounded-xl */
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 1px var(--color-primary);
        }

        textarea.form-control {
            padding: 1rem;
        }

        /* Success Message */
        .alert-success {
            background-color: #d1fae5; /* bg-green-100 */
            border: 1px solid #34d399; /* border-green-400 */
            color: #047857; /* text-green-700 */
            padding: 1rem;
            border-radius: 0.75rem; /* rounded-xl */
            margin-bottom: 1.5rem;
        }
        .alert-success .font-bold {
            font-weight: 700;
        }
        .alert-success .text-sm {
            font-size: 0.875rem;
        }
        
        /* Error Message */
        .alert-error {
            background-color: #fee2e2; /* bg-red-100 */
            border: 1px solid #f87171; /* border-red-400 */
            color: #991b1b; /* text-red-700 */
            padding: 1rem;
            border-radius: 0.75rem; /* rounded-xl */
            margin-bottom: 1.5rem;
        }
        .alert-error .font-bold {
            font-weight: 700;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2.5rem;
            background-color: #ffffff;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            border: 1px solid var(--color-border);
        }
        .empty-state p {
            font-size: 1.5rem;
            color: #6b7280;
            font-style: italic;
        }

        /* Responsive adjustments */
        @media (min-width: 640px) { /* sm breakpoint */
            .nav-content {
                padding: 0 1.5rem;
            }
            .container {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
        }
        @media (min-width: 1024px) { /* lg breakpoint */
            .nav-content {
                padding: 0 2rem;
            }
            .container {
                padding-left: 2rem;
                padding-right: 2rem;
            }
        }
    </style>
</head>
<body class="min-h-screen">
    
    <nav class="nav">
        <div class="nav-content">
            <div class="flex-shrink-0 flex items-center">
                <span class="logo">Supervisor Portal</span>
            </div>
            <div style="display: flex; align-items: center;">
                <span class="welcome-text">Welcome, <strong><?php echo esc($supervisor_name); ?></strong></span>
                <a href="auth/logout.php" class="btn btn-logout">
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        
        <h1 style="font-size: 2.25rem; font-weight: 700; color: var(--color-text); margin-bottom: 2rem;">Projects Assigned to You</h1>

        <?php if ($success_message): ?>
            <div class="alert-success" role="alert">
                <p class="font-bold">Success! ✅</p>
                <p class="text-sm"><?php echo esc($success_message); ?></p>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert-error" role="alert">
                <p class="font-bold">Error! ❌</p>
                <p class="text-sm"><?php echo esc($error_message); ?></p>
            </div>
        <?php endif; ?>

        <div style="margin-bottom: 2rem;">
            <?php foreach ($all_projects as $project): 
                $status_data = get_status_data($project['status']);
            ?>
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2><?php echo esc($project['title']); ?></h2>
                            <p class="card-meta">Submitted by: <strong><?php echo esc($project['student_name']); ?></strong></p>
                            <p class="card-id">ID: #<?php echo esc($project['id']); ?> | Submitted: <?php echo date('F j, Y', strtotime(esc($project['submitted_on']))); ?></p>
                        </div>
                        <div style="display: flex; flex-direction: column; align-items: flex-end;">
                            <span class="<?php echo $status_data['class']; ?>">
                                <?php echo esc($status_data['text']); ?>
                            </span>
                            <?php if ($project['uploaded_path']): ?>
                                <a href="<?php echo esc($project['uploaded_path']); ?>" target="_blank" class="btn-link" style="margin-top: 0.5rem;">
                                    View Document 📄
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="abstract-section">
                        <p class="font-bold">Abstract:</p>
                        <p><?php echo nl2br(esc($project['abstract'])); ?></p>
                    </div>

                    <div class="review-form-section">
                        <h3>Review Project</h3>
                        
                        <?php if (!empty($project['review_comment'])): ?>
                            <div class="last-review">
                                <p class="font-medium">
                                    Last Review by <?php echo esc($project['reviewer_name'] ?? 'Self'); ?> on 
                                    <?php echo date('F j, Y, g:i a', strtotime(esc($project['reviewed_on']))); ?>:
                                </p>
                                <p class="text-gray-700"><?php echo nl2br(esc($project['review_comment'])); ?></p>
                            </div>
                        <?php endif; ?>


                        <form action="supervisor_dashboard.php" method="POST" style="margin-top: 1rem;">
                            <input type="hidden" name="project_id" value="<?php echo esc($project['id']); ?>">
                            
                            <div class="form-group">
                                <label for="status_<?php echo esc($project['id']); ?>" class="form-label">Set Status</label>
                                <select 
                                    name="status" 
                                    id="status_<?php echo esc($project['id']); ?>" 
                                    required
                                    class="form-control"
                                >
                                    <option value="pending" <?php echo $project['status'] === 'pending' ? 'selected' : ''; ?>>Pending Review</option>
                                    <option value="approved" <?php echo $project['status'] === 'approved' ? 'selected' : ''; ?>>Approve (Accept)</option>
                                    <option value="rejected" <?php echo $project['status'] === 'rejected' ? 'selected' : ''; ?>>Reject (Revisions Needed)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="review_comment_<?php echo esc($project['id']); ?>" class="form-label">Review Comment (Required)</label>
                                <textarea 
                                    name="review_comment" 
                                    id="review_comment_<?php echo esc($project['id']); ?>" 
                                    rows="3" 
                                    required
                                    placeholder="Provide detailed feedback on the project's acceptance or required changes."
                                    class="form-control"
                                ><?php echo isset($project['review_comment']) ? esc($project['review_comment']) : ''; ?></textarea>
                            </div>

                            <button 
                                type="submit" 
                                class="btn btn-submit"
                                style="margin-top: 1rem;"
                            >
                                Submit Review
                            </button>
                        </form>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($all_projects)): ?>
            <div class="empty-state">
                <p>No projects are currently assigned to you for review.</p>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>