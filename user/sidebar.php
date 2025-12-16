<?php
// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get database connection
require_once __DIR__ . '/../conn/config.php';

// Get user data from database
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT fullname, email, profile_picture FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

$user_fullname = $user_data['fullname'] ?? 'User';
$user_email = $user_data['email'] ?? '';

// Get user profile picture - use uploaded avatar or generate default
if (!empty($user_data['profile_picture']) && file_exists(__DIR__ . '/../' . $user_data['profile_picture'])) {
    $profile_pic = '../' . $user_data['profile_picture'];
} else {
    $profile_pic = 'https://ui-avatars.com/api/?name=' . urlencode($user_fullname) . '&background=47b4eb&color=fff&size=200';
}

// Determine current page for active state
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');

        :root {
            --primary-color: #47b4eb;
            --bg-light: #f6f7f8;
            --bg-dark: #111c21;
        }

        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            background-color: var(--bg-dark);
        }

        /* Sidebar Container */
        .sidebar-container {
            background-color: #1a2a32;
            padding: 30px 20px;
            border-right: 1px solid #345565;
            width: 265px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        .sidebar-header-left img {
            height: 50px;
            width: 50px;
            border-radius: 100%;
            object-fit: cover;
        }

        .sidebar-header-right {
            flex: 1;
            min-width: 0;
        }

        .sidebar-header-right h2 {
            font-size: 16px;
            font-weight: 600;
            color: #f6f7f8;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-header-right a {
            text-decoration: none;
            color: #47b4eb;
            font-size: 13px;
            font-weight: 500;
        }

        .sidebar-header-right a:hover {
            text-decoration: underline;
        }

        .sidebar-search {
            margin-bottom: 25px;
        }

        .sidebar-search input {
            width: 100%;
            padding: 10px 12px;
            padding-left: 38px;
            border-radius: 8px;
            border: 1px solid #2d3f49;
            background: #1d2d35;
            color: #9e9e9e;
            font-family: "Plus Jakarta Sans", sans-serif;
            font-weight: 400;
            font-size: 14px;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="%239e9e9e" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>');
            background-repeat: no-repeat;
            background-position: 10px center;
        }

        .sidebar-search input:focus {
            outline: none;
            border: 1px solid #47b4eb;
            color: #f6f7f8;
        }

        .sidebar-search input::placeholder {
            color: #6b7c87;
        }

        .sidebar-nav {
            flex: 1;
        }

        .sidebar-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-nav li {
            margin-bottom: 6px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #9eb3c1;
            padding: 12px 14px;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-size: 15px;
            font-weight: 500;
        }

        .sidebar-nav a:hover {
            background: #243b47;
            color: #f6f7f8;
        }

        .sidebar-nav a.active {
            background: #2d4f5f;
            color: #f6f7f8;
        }

        .sidebar-nav .icon {
            font-size: 22px;
            opacity: 0.9;
        }

        /* New Post Button */
        .new-post-btn {
            margin: 20px 0;
        }

        .new-post-btn a {
            display: block;
            background: var(--primary-color);
            color: #fff;
            text-align: center;
            padding: 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.2s ease;
        }

        .new-post-btn a:hover {
            background: #3a9ed4;
        }

        /* Notifications */
        .sidebar-footer {
            margin-top: auto;
            padding-top: 20px;
        }

        .sidebar-footer a {
            display: flex;
            align-items: center;
            gap: 12px;
            background-color: transparent;
            color: #e74c3c;
            padding: 12px 14px;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.2s ease;
            font-size: 15px;
            font-weight: 500;
            position: relative;
            border-top: 1px solid #345565;
        }

        .sidebar-footer a:hover {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }

        .sidebar-footer .icon {
            font-size: 22px;
        }

        .notification-badge {
            position: absolute;
            right: 14px;
            background: #e74c3c;
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }

        /* Scrollbar styling */
        .sidebar-container::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-container::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-container::-webkit-scrollbar-thumb {
            background: #345565;
            border-radius: 3px;
        }

        .sidebar-container::-webkit-scrollbar-thumb:hover {
            background: #47b4eb;
        }

        /* Mobile Overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar-container {
                left: -265px;
                transition: left 0.3s ease;
                z-index: 1000;
                box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
            }
            
            .sidebar-container.open {
                left: 0;
            }

            .sidebar-overlay.show {
                display: block;
            }
             .sidebar-footer {
                margin-top: -4rem;
            
        }

        }
    </style>
</head>

<body>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar Container -->
    <div class="sidebar-container" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-header-left">
                <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="user-img">
            </div>
            <div class="sidebar-header-right">
                <h2 title="<?php echo htmlspecialchars($user_fullname); ?>"><?php echo htmlspecialchars($user_fullname); ?></h2>
                <a href="profile.php">View Profile</a>
            </div>
        </div>

        <div class="sidebar-search">
            <input type="search" id="search" placeholder="Search...">
        </div>

        <nav class="sidebar-nav">
            <ul>
                <li>
                    <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">dashboard</span>
                        <span class="label">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="groups.php" class="<?php echo ($current_page == 'groups') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">groups</span>
                        <span class="label">My Groups</span>
                    </a>
                </li>
                
                <li>
                    <a href="forum.php" class="<?php echo ($current_page == 'forum') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">forum</span>
                        <span class="label">Q&A Forum</span>
                    </a>
                </li>
                <li>
                    <a href="resources.php" class="<?php echo ($current_page == 'resources') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">folder</span>
                        <span class="label">Resources</span>
                    </a>
                </li>
                 <li>
                    <a href="soon.php" class="<?php echo ($current_page == 'knowledge') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">school</span>
                        <span class="label">Knowledge Base</span>
                    </a>
                </li>
                <li>
                    <a href="soon.php" class="<?php echo ($current_page == 'post') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">masked_transitions_add</span>
                        <span class="label">Post</span>
                    </a>
                </li>
                <li>
                    <a href="soon.php" class="<?php echo ($current_page == 'news') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">news</span>
                        <span class="label">News & Update</span>
                    </a>
                </li>
                <li>
                    <a href="soon.php" class="<?php echo ($current_page == 'community') ? 'active' : ''; ?>">
                        <span class="material-symbols-rounded icon">communities</span>
                        <span class="label">Community</span>
                    </a>
                </li>


            </ul>
        </nav>

        <!-- New Post Button -->
        <!-- <div class="new-post-btn">
            <a href="new-post.php">New Post</a>
        </div> -->

        <!-- Notifications -->
        <!-- <div class="sidebar-footer">
            <a href="notifications.php">
                <span class="material-symbols-rounded icon">notifications</span>
                <span class="label">Notifications</span>
                <span class="notification-badge">3</span>
            </a>
        </div> -->
        <div class="sidebar-footer">
            <a href="../auth/logout.php">
                <span class="material-symbols-rounded icon">logout</span>
                <span class="label">Logout</span>
            </a>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        }

        // Close sidebar when clicking on a link (mobile only)
        if (window.innerWidth <= 768) {
            document.querySelectorAll('.sidebar-nav a, .new-post-btn a, .sidebar-footer a').forEach(link => {
                link.addEventListener('click', function() {
                    toggleSidebar();
                });
            });
        }
    </script>
</body>

</html>