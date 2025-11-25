<?php
// repository.php - Public view of approved projects (Available to all users, registered or not)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include functions file from the 'config' directory
require_once 'config/functions.php';

// This function fetches data without relying on user session, ensuring public access.
// It is now a real database function that only returns projects where status = 'approved'.
$approved_projects = get_approved_projects();

// --- SEARCH LOGIC ---
$searchTerm = $_GET['search'] ?? '';
$filtered_projects = $approved_projects; // Initialize with all approved projects

if (!empty($searchTerm)) {
    $searchTermLower = strtolower(trim($searchTerm));
    
    // Filter the projects based on the search term in title, abstract, or ID
    $filtered_projects = array_filter($approved_projects, function ($project) use ($searchTermLower) {
        $title = strtolower($project['title'] ?? '');
        $abstract = strtolower($project['abstract'] ?? '');
        $student_name = strtolower($project['student_name'] ?? '');
        $supervisor_name = strtolower($project['supervisor_name'] ?? '');
        $id = $project['id'] ?? null; 

        // Check if the search term exists in the title, abstract, name, or ID (case-insensitive)
        return (
            str_contains($title, $searchTermLower) ||
            str_contains($abstract, $searchTermLower) ||
            str_contains($student_name, $searchTermLower) ||
            str_contains($supervisor_name, $searchTermLower) ||
            (string)$id === $searchTermLower // Allow searching by ID
        );
    });
}
// --------------------

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Vault</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap');

        :root {
            /* New Color Palette: Deep Teal and Aqua Accent */
            --primary-color: #1A535C; /* Deep Teal/Navy */
            --primary-hover: #0D3E45;
            --accent-color: #4ECDC4; /* Bright Aqua */
            --bg-main: #F5F7F9;
            --text-dark: #1f2937;
            --text-medium: #4b5563;
            --card-bg: #FFFFFF;
            --shadow-light: 0 4px 12px rgba(26, 83, 92, 0.08);
            --shadow-hover: 0 8px 20px rgba(26, 83, 92, 0.15);
        }

        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-main); 
            min-height: 100vh;
            margin: 0;
            line-height: 1.6;
        }

        /* --- Global Layout --- */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 1rem;
        }
        @media (min-width: 640px) {
            .container { padding: 3rem 2rem; }
        }

        /* --- Navbar --- */
        .navbar {
            background-color: var(--card-bg);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        .nav-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 5rem;
        }
        .nav-content a {
            text-decoration: none;
        }
        .logo {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--primary-color);
        }
        .nav-button {
            padding: 0.6rem 1.2rem;
            border-radius: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: white;
            background-color: var(--primary-color);
            transition: background-color 0.2s ease-in-out, transform 0.1s;
        }
        .nav-button:hover {
            background-color: var(--primary-hover);
            transform: translateY(-1px);
        }

        /* --- Header Text --- */
        .main-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        .subtitle {
            font-size: 1.15rem;
            color: var(--text-medium);
            margin-bottom: 2rem;
        }

        /* --- Search Form --- */
        .search-form {
            background-color: var(--card-bg);
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: var(--shadow-light);
            display: flex;
            gap: 0.75rem;
            flex-direction: column;
            margin-bottom: 2.5rem;
            border: 1px solid #e2e8f0;
        }
        @media (min-width: 640px) {
            .search-form {
                flex-direction: row;
            }
        }

        .search-input {
            flex-grow: 1;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 0.5rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .search-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 2px rgba(78, 205, 196, 0.5);
        }
        
        .action-button {
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s ease-in-out, transform 0.1s;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none; /* For the Clear link */
        }

        .search-button {
            background-color: var(--primary-color);
            color: white;
        }
        .search-button:hover {
            background-color: var(--primary-hover);
        }

        .clear-button {
            background-color: #e5e7eb;
            color: var(--text-dark);
        }
        .clear-button:hover {
            background-color: #d1d5db;
        }

        /* --- Results Area --- */
        .results-count {
            margin-bottom: 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-medium);
        }
        .results-count strong {
            color: var(--primary-color);
        }
        .projects-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .empty-results {
            text-align: center;
            padding: 3rem;
            background-color: var(--card-bg);
            border-radius: 0.75rem;
            box-shadow: var(--shadow-light);
            border: 1px solid #e2e8f0;
        }
        .empty-results p {
            font-size: 1.25rem;
            color: var(--text-medium);
        }

        /* --- Project Card --- */
        .project-card {
            background-color: var(--card-bg);
            box-shadow: var(--shadow-light);
            border-radius: 0.75rem;
            padding: 1.5rem;
            border-left: 6px solid var(--accent-color); 
            transition: box-shadow 0.3s ease-in-out, transform 0.1s;
        }
        .project-card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }
        .project-title {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .project-meta {
            color: var(--text-medium);
            font-size: 0.875rem;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        .project-meta p {
            margin: 0.25rem 0;
        }
        .project-meta strong {
            color: var(--text-dark);
            font-weight: 600;
        }

        .abstract-section {
            margin-top: 1rem;
            color: var(--text-medium);
        }
        .abstract-section .label {
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
            display: block;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        .abstract-section p {
            font-size: 1rem;
            margin: 0;
            color: var(--text-dark);
        }

        /* --- Card Actions --- */
        .card-actions {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        .view-button {
            /* Primary action button */
            background-color: var(--primary-color);
            color: white;
        }
        .view-button:hover {
            background-color: var(--primary-hover);
        }

        .download-button {
            /* Secondary action button */
            background-color: var(--card-bg);
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }
        .download-button:hover {
            background-color: #EEF8FA; /* Very light background on hover */
        }

    </style>
</head>
<body>
    
    <nav class="navbar">
        <div class="nav-content">
            <div class="flex-shrink-0 flex items-center">
                <span class="logo">Project Vault</span>
            </div>
            <div class="flex items-center space-x-4">
                <a href="index.php" class="nav-button">
                    Home
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        
        <h1 class="main-title">Approved Projects Archive</h1>
        <p class="subtitle">Browse the collection of successfully approved projects stored in the Project Vault.</p>

        <form action="repository.php" method="GET" class="search-form">
            <input 
                type="search" 
                name="search" 
                placeholder="Search by title, keyword, name, or ID..." 
                value="<?php echo esc($searchTerm); ?>"
                class="search-input"
            >
            <button 
                type="submit" 
                class="action-button search-button"
            >
                Search
            </button>
            <?php if (!empty($searchTerm)): ?>
                <a 
                    href="repository.php" 
                    class="action-button clear-button"
                >
                    Clear
                </a>
            <?php endif; ?>
        </form>

        <?php if (!empty($searchTerm)): ?>
            <div class="results-count">
                Displaying "<?php echo count($filtered_projects); ?>" result(s) for: 
                <strong>"<?php echo esc($searchTerm); ?>"</strong>
            </div>
        <?php endif; ?>

        <div class="projects-list">
            <?php if (empty($filtered_projects)): ?>
                <div class="empty-results">
                    <?php if (!empty($searchTerm)): ?>
                        <p style="color: #ef4444; font-style: italic;">No projects matched your search query.</p>
                    <?php else: ?>
                        <p style="font-style: italic;">No approved projects found in the repository yet.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($filtered_projects as $project): ?>
                <?php 
                    $projectId = esc($project['id'] ?? 0); 
                ?>
                <div class="project-card">
                    
                    <h2 class="project-title">
                        <?php echo esc($project['title']); ?>
                    </h2>
                    
                    <div class="project-meta">
                        <p>ID: 
                            <strong><?php echo esc($project['id'] ?? 'N/A'); ?></strong>
                        </p>
                        <p>Author: 
                            <strong><?php echo esc($project['student_name'] ?? 'N/A'); ?></strong>
                        </p>
                        <p>Supervisor: 
                            <strong><?php echo esc($project['supervisor_name'] ?? 'N/A'); ?></strong>
                        </p>
                        <p>Approved on: 
                            <strong><?php echo date('F j, Y', strtotime(esc($project['reviewed_on'] ?? $project['submitted_on']))); ?></strong>
                        </p>
                    </div>

                    <div class="abstract-section">
                        <span class="label">Abstract:</span>
                        <p><?php echo nl2br(esc($project['abstract'])); ?></p>
                    </div>

                    <div class="card-actions">
                        <a href="view_project.php?id=<?php echo $projectId; ?>" 
                            class="action-button view-button">
                            View Project
                        </a>
                        <a href="<?php echo esc($project['uploaded_path'] ?? '#'); ?>" 
                            download="<?php echo esc($project['original_filename'] ?? 'document.pdf'); ?>"
                            class="action-button download-button">
                            Download
                        </a>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>