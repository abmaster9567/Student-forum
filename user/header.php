<?php
// Get user fullname from session
$user_fullname = $_SESSION['fullname'] ?? 'User';
$first_name = explode(' ', $user_fullname)[0];

// Get page title and description (can be customized per page)
$page_title = $page_title ?? "Welcome back, $first_name! 👋";
$page_description = $page_description ?? "Here's what's happening with your student community today.";
?>

<style>
    /* Mobile Menu Button */
    .mobile-menu-btn {
        display: none;
        position: fixed;
        top: 10px;
        left: 20px;
        z-index: 998;
        border: none;
        padding: 12px;
        border-radius: 8px;
        cursor: pointer;
        color: white;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
    }

    .mobile-menu-btn .icon {
        font-size: 20px;
    }

    /* Welcome Section */
    .welcome-section {
        margin-bottom: 40px;
        display: none;
    }

    .welcome-section h1 {
        font-size: 36px;
        font-weight: 800;
        margin-bottom: 8px;
        color: var(--bg-light);
    }

    .welcome-section p {
        font-size: 16px;
        color: #93b6c8;
    }

    @media (max-width: 768px) {
        .mobile-menu-btn {
            display: block;
        }

        .welcome-section {
            background-color: var(--bg-dark);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            margin-bottom: 20rem;
            padding: 10px;
            border-bottom: 1px solid var(--primary-color);
            z-index: 997;
            display: block;
        }
        
        .welcome-section h1 {
            font-size: 15px;
            margin-left: 5rem;
        }

        .welcome-section p {
            font-size: 10px;
            margin-left: 5rem;
        }
    }
</style>

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn" onclick="toggleSidebar()">
    <span class="material-symbols-rounded icon">menu</span>
</button>

<!-- Welcome Section -->
<div class="welcome-section">
    <h1><?php echo htmlspecialchars($page_title); ?></h1>
    <p><?php echo htmlspecialchars($page_description); ?></p>
</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        
        sidebar.classList.toggle('open');
        overlay.classList.toggle('show');
    }
</script>