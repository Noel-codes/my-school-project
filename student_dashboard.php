<?php
// student_dashboard.php - Student's View of Their Project Status

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include functions file from the 'config' directory
require_once 'config/functions.php';

// Ensure the user is logged in and has the 'student' role
require_role('student');

$user = current_user();
$student_id = $user['id'];
$student_name = $user['fullname'];

// --- 1. Fetch the student's project from the database ---
$my_project = get_student_project($student_id);

// Note: The variable $my_project now contains 'reviewer_name', 'review_comment', 
// and 'reviewed_on' if the supervisor has reviewed it, fetched directly from the DB.

// Helper for dynamic styling
function get_status_data($status) {
    return match($status) {
        'pending' => ['text' => 'Pending Review', 'bg' => 'status-pending-bg', 'icon' => '⏳'],
        'approved' => ['text' => 'Approved', 'bg' => 'status-approved-bg', 'icon' => '✅'],
        'rejected' => ['text' => 'Revisions Required', 'bg' => 'status-rejected-bg', 'icon' => '❌'],
        default => ['text' => 'Unknown', 'bg' => 'status-unknown-bg', 'icon' => '❓'],
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <style>
      @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap');

        /* General Setup */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6; /* Light gray background */
            margin: 0;
            padding: 0;
            line-height: 1.5;
            min-height: 100vh;
        }
        a {
            text-decoration: none;
        }
        
        /* Layout Container */
        .container {
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        @media (min-width: 640px) {
            .container { padding-left: 1.5rem; padding-right: 1.5rem; }
        }
        @media (min-width: 1024px) {
            .container { padding-left: 2rem; padding-right: 2rem; }
        }

        /* Navigation Bar */
        .header-nav {
            background-color: #ffffff;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            height: 5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-right: 40px;
        }
        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 1180px; /* Adjust width to make container centered */
        }
        .logo {
          font-size: 1.8rem;
          font-weight: 800;
            color: #1A535C; /* Dark Cyan */
        }
        .user-info {
            color: #4b5563; /* Gray-600 */
            margin-right: 1rem;
        }
        .logout-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #ffffff;
            background-color: #ef4444; /* Red-500 */
            transition: background-color 0.2s;
        }
        .logout-btn:hover {
            background-color: #dc2626; /* Red-600 */
        }

        /* Main Content Area */
        .main-content {
            padding-top: 3rem;
            padding-bottom: 3rem;
        }
        .main-heading {
            font-size: 2.25rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 2rem;
        }

        /* Project Card */
        .project-card {
            background-color: #ffffff;
            border-radius: 0.75rem;
            padding: 2rem;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            border-top: 8px solid #4ECDC4; /* Teal */
        }
        .project-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: #111827;
        }
        .project-subtitle {
            color: #6b7280;
            margin-top: 0.25rem;
            font-size: 0.875rem;
        }
        .project-header {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }

        /* Status Indicator Box */
        .status-box {
            text-align: center;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 0.5rem;
            border: 4px solid currentColor; /* Use current color for border */
        }
        .status-text {
            font-size: 1.25rem;
            font-weight: 600;
            color: inherit;
            margin-bottom: 0.5rem;
        }
        .status-badge {
            padding: 0.5rem 1.5rem;
            border-radius: 9999px;
            border: 2px solid currentColor;
            font-weight: 700;
            font-size: 1.5rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        /* Dynamic Status Colors */
        .status-pending-bg { background-color: #fef3c7; color: #92400e; } /* Yellow */
        .status-approved-bg { background-color: #d1fae5; color: #065f46; } /* Green */
        .status-rejected-bg { background-color: #fee2e2; color: #991b1b; } /* Red */
        .status-unknown-bg { background-color: #f3f4f6; color: #4b5563; } /* Gray */

        /* Section Headers */
        .section-header {
            font-size: 1.125rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.75rem;
            padding-bottom: 0.25rem;
            border-bottom: 1px solid #e5e7eb;
        }

        /* Abstract */
        .abstract-text {
            color: #4b5563;
            line-height: 1.6;
            font-size: 0.875rem;
        }
        .document-link {
            font-weight: 600;
            color: #4ECDC4;
            margin-top: 0.5rem;
            display: inline-block;
            text-decoration: underline;
        }
        .document-link:hover {
            color: #3b9e97;
        }

        /* Review Section */
        .review-container {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        .review-box {
            background-color: #eef2ff; /* Blue-50 */
            border-left: 4px solid #4ECDC4; /* Teal */
            padding: 1rem;
            border-radius: 0.5rem;
        }
        .review-meta {
            font-size: 0.875rem;
            font-weight: 500;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }
        .review-comment {
            color: #1f2937;
            font-style: italic;
            font-size: 0.95rem;
        }
        .no-review-box {
            color: #6b7280;
            font-style: italic;
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 0.5rem;
        }

        /* No Project Found */
        .no-project-box {
            text-align: center;
            padding: 2.5rem;
            background-color: #ffffff;
            border-radius: 0.75rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }
        .no-project-box p {
            font-size: 1.5rem;
            color: #6b7280;
            font-style: italic;
        }
        .no-project-id {
            color: #9ca3af;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    
    <nav class="header-nav">
        <div class="container">
            <div class="nav-content">
                <div class="flex-shrink-0 flex items-center">
                    <span class="logo">My Project Portal</span>
                </div>
                <div style="display: flex; align-items: center;">
                    <span class="user-info">Welcome, <strong><?php echo esc($student_name); ?></strong></span>
                    <a href="auth/logout.php" class="logout-btn">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container main-content">
        
        <h1 class="main-heading">My Project Submission Status</h1>

        <?php if ($my_project): 
            $status_data = get_status_data($my_project['status']);
        ?>
            <div class="project-card">
                
                <div class="project-header">
                    <h2 class="project-title"><?php echo esc($my_project['title']); ?></h2>
                    <p class="project-subtitle">
                        Submitted on: <?php echo date('F j, Y', strtotime(esc($my_project['submitted_on']))); ?> | 
                        Supervisor: <?php echo esc($my_project['supervisor_name'] ?? 'N/A'); ?>
                    </p>
                </div>

                <div class="status-box <?php echo $status_data['bg']; ?>">
                    <p class="status-text">Current Status:</p>
                    <span class="status-badge <?php echo $status_data['bg']; ?>">
                        <?php echo $status_data['icon']; ?> <?php echo esc($status_data['text']); ?>
                    </span>
                </div>
                
                <?php if (!empty($my_project['uploaded_path'])): ?>
                    <p style="text-align: center;">
                        <a href="<?php echo esc($my_project['uploaded_path']); ?>" target="_blank" class="document-link">
                            View Submitted Document (<?php echo esc($my_project['original_filename']); ?>)
                        </a>
                    </p>
                <?php endif; ?>

                <div style="margin-top: 2rem;">
                    <h3 class="section-header">Project Abstract</h3>
                    <p class="abstract-text"><?php echo nl2br(esc($my_project['abstract'])); ?></p>
                </div>

                <div class="review-container">
                    <h3 class="section-header">Supervisor Feedback</h3>
                    
                    <?php if (!empty($my_project['review_comment'])): ?>
                        <div class="review-box">
                            <p class="review-meta">
                                Review by <strong><?php echo esc($my_project['reviewer_name'] ?? $my_project['supervisor_name'] ?? 'Supervisor'); ?></strong> on 
                                <?php echo date('F j, Y, g:i a', strtotime(esc($my_project['reviewed_on']))); ?>:
                            </p>
                            <p class="review-comment"><?php echo nl2br(esc($my_project['review_comment'])); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="no-review-box">
                            No review has been submitted yet. The project is currently **<?php echo esc(strtolower($status_data['text'])); ?>**.
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        <?php else: ?>
            <div class="no-project-box">
                <p>You have not submitted a project yet.</p>
                <p class="no-project-id">Please submit your project to see its status here.</p>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>