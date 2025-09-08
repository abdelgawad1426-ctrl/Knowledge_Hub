<?php
/**
 * Knowledge Hub - Main Entry Point
 * Phase 1: Foundation & Database Design
 * 
 * This is the main landing page for the Knowledge Hub project.
 * It serves as the entry point and will redirect users appropriately.
 */

// Include configuration (which will handle session start)
try {
    require_once 'config.php';
    require_once 'includes/functions.php';
    $configLoaded = true;
} catch (Exception $e) {
    $configLoaded = false;
    $errorMessage = $e->getMessage();
}

// Define helper functions for this page if config failed to load
if (!$configLoaded) {
    function isLoggedIn() { return false; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Knowledge Hub - Academic Resource Sharing Platform</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="nav-container">
                <h1 class="nav-brand">Knowledge Hub</h1>
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="user/browse.php">Browse Resources</a></li>
                    <li><a href="user/forum.php">Forum</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="user/dashboard.php">Dashboard</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </nav>
    </header>

    <main>
        <?php if (!$configLoaded): ?>
        <section class="hero">
            <div class="hero-content">
                <h2>⚠️ Configuration Error</h2>
                <p>There was an issue loading the application configuration.</p>
                <div class="alert alert-danger">
                    <strong>Error:</strong> <?php echo htmlspecialchars($errorMessage); ?>
                </div>
                <div class="hero-buttons">
                    <a href="diagnostic.php" class="btn btn-primary">Run Diagnostics</a>
                    <a href="database/schema.sql" class="btn btn-secondary">View Database Schema</a>
                </div>
                <div style="text-align: left; max-width: 600px; margin: 2rem auto; background: #f8f9fa; padding: 1.5rem; border-radius: 0.5rem;">
                    <h3>Quick Setup:</h3>
                    <ol>
                        <li>Make sure XAMPP MySQL is running</li>
                        <li>Create database: <code>CREATE DATABASE knowledge_hub;</code></li>
                        <li>Import: <code>mysql -u root -p knowledge_hub &lt; database/schema.sql</code></li>
                        <li>Refresh this page</li>
                    </ol>
                </div>
            </div>
        </section>
        <?php else: ?>
        <section class="hero">
            <div class="hero-content">
                <h2>Welcome to Knowledge Hub</h2>
                <p>Your academic resource sharing platform for collaborative learning</p>
                <div class="hero-buttons">
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-primary">Get Started</a>
                        <a href="login.php" class="btn btn-secondary">Login</a>
                    <?php else: ?>
                        <a href="user/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                        <a href="user/upload.php" class="btn btn-secondary">Upload Resource</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="features">
            <div class="container">
                <h3>Platform Features</h3>
                <div class="feature-grid">
                    <div class="feature-card">
                        <h4>Resource Sharing</h4>
                        <p>Upload and share academic resources with your peers</p>
                    </div>
                    <div class="feature-card">
                        <h4>Advanced Search</h4>
                        <p>Find resources quickly with our powerful search system</p>
                    </div>
                    <div class="feature-card">
                        <h4>Rating System</h4>
                        <p>Rate and review resources to help others find quality content</p>
                    </div>
                    <div class="feature-card">
                        <h4>Discussion Forum</h4>
                        <p>Engage in academic discussions and get help from the community</p>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </main>

    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Knowledge Hub. Built for academic collaboration.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>