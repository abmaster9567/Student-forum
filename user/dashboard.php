<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get user details
$user_id = $_SESSION['user_id'];

// Get user's groups
$stmt = $conn->prepare("
    SELECT g.*, COUNT(gm.id) as member_count 
    FROM groups g
    LEFT JOIN group_members gm ON g.id = gm.group_id
    WHERE g.id IN (SELECT group_id FROM group_members WHERE user_id = ?)
    GROUP BY g.id
    LIMIT 4
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_groups = $stmt->get_result();
$stmt->close();

// Get recent questions
$stmt = $conn->prepare("
    SELECT fq.*, u.fullname, u.profile_picture, 
           (SELECT COUNT(*) FROM forum_answers WHERE question_id = fq.id) as answer_count
    FROM forum_questions fq
    JOIN users u ON fq.user_id = u.id
    ORDER BY fq.created_at DESC
    LIMIT 3
");
$stmt->execute();
$recent_questions = $stmt->get_result();
$stmt->close();

// Get user stats
$stmt = $conn->prepare("
    SELECT 
        (SELECT COUNT(*) FROM group_members WHERE user_id = ?) as groups_count,
        (SELECT COUNT(*) FROM forum_questions WHERE user_id = ?) as posts_count,
        (SELECT COUNT(*) FROM resources WHERE user_id = ?) as resources_count,
        (SELECT COUNT(*) FROM forum_answers WHERE user_id = ?) as answers_count
");
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$user_fullname = $_SESSION['fullname'];
$first_name = explode(' ', $user_fullname)[0];
?>
<?php include 'sidebar.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap"
        rel="stylesheet" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');

        :root {
            --primary-color: #47b4eb;
            --bg-light: #f6f7f8;
            --bg-dark: #111c21;
            --card-bg: #1a2a32;
            --border-color: #345565;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            background-color: var(--bg-dark);
            color: var(--bg-light);
           
        }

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

        .dashboard-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Welcome Section */
        .welcome-section {
            margin-bottom: 40px;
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

        /* Main Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
        }

        .main-content {
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 24px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }

        .stat-card h3 {
            font-size: 14px;
            color: #93b6c8;
            margin-bottom: 12px;
            font-weight: 500;
        }

        .stat-card .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-color);
        }

        /* Section Title */
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 16px;
            color: var(--bg-light);
        }

        /* Groups Section */
        .groups-scroll {
            display: flex;
            gap: 16px;
            overflow-x: auto;
            padding-bottom: 16px;
        }

        .groups-scroll::-webkit-scrollbar {
            height: 6px;
        }

        .groups-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .groups-scroll::-webkit-scrollbar-thumb {
            background: #345565;
            border-radius: 3px;
        }

        .group-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 16px;
            min-width: 200px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .group-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
        }

        .group-image {
            width: 100%;
            aspect-ratio: 1;
            background-size: cover;
            background-position: center;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .group-card h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--bg-light);
        }

        .group-card p {
            font-size: 14px;
            color: #93b6c8;
        }

        /* Questions Section */
        .questions-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
           
        }

        .question-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .question-card:hover {
            background: #243b47;
        }

        .question-content h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .question-meta {
            font-size: 14px;
            color: #93b6c8;
        }

        .question-stats {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #93b6c8;
        }

        .question-stats .material-symbols-rounded {
            font-size: 20px;
        }

        /* Chat Panel */
        .chat-panel {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            height: fit-content;
            max-height: calc(100vh - 120px);
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
        }

        .chat-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--bg-light);
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .chat-message {
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .chat-message.own {
            flex-direction: row-reverse;
        }

        .chat-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
        }

        .message-content {
            flex: 1;
        }

        .message-content .sender {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--bg-light);
        }

        .message-bubble {
            background: #243b47;
            padding: 12px;
            border-radius: 8px;
            font-size: 14px;
            color: var(--bg-light);
        }

        .chat-message.own .message-bubble {
            background: rgba(71, 180, 235, 0.8);
            color: white;
        }

        .chat-message.own .message-content {
            text-align: right;
        }

        .chat-input {
            padding: 20px;
            border-top: 1px solid var(--border-color);
        }

        .chat-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .chat-input input {
            width: 100%;
            padding: 12px 50px 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .chat-input input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .chat-send-btn {
            position: absolute;
            right: 4px;
            background: var(--primary-color);
            border: none;
            border-radius: 6px;
            padding: 8px 12px;
            cursor: pointer;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-send-btn:hover {
            background: #3a9ed4;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-layout {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .dashboard-wrapper {
                margin: 0;
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                margin-top: 5rem;
            }

            .welcome-section {
                background-color: var(--bg-dark);
                box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                margin-bottom: 20rem;
                padding: 15px;
                border-bottom: 1px solid var(--primary-color);
            }

            .welcome-section h1 {
                font-size: 15px;
                margin-left: 5rem;

            }

            .welcome-section p {
                font-size: 10px;
                margin-left: 5rem;
                margin-top: -5px;
            }
            .questions-list {
                flex-wrap: wrap;
                
            }
            .question-card {
                max-width: 350px;
            }
            .question-content h3 {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>


    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn" onclick="toggleSidebar()">
        <span class="material-symbols-rounded icon">menu</span>
    </button>

    <div class="dashboard-wrapper">
        <div class="dashboard-container">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h1>Welcome back, <?php echo htmlspecialchars($first_name); ?>! 👋</h1>
                <p>Here's what's happening with your student community today.</p>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>My Groups</h3>
                    <div class="stat-value"><?php echo $stats['groups_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Forum Posts</h3>
                    <div class="stat-value"><?php echo $stats['posts_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Resources Shared</h3>
                    <div class="stat-value"><?php echo $stats['resources_count']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Answers Given</h3>
                    <div class="stat-value"><?php echo $stats['answers_count']; ?></div>
                </div>
            </div>

            <!-- Main Layout -->
            <div class="main-layout">
                <div class="main-content">
                    <!-- My Community Groups -->
                    <section>
                        <h2 class="section-title">My Community Groups</h2>
                        <div class="groups-scroll">
                            <?php if ($user_groups->num_rows > 0): ?>
                                <?php while ($group = $user_groups->fetch_assoc()): ?>
                                    <div class="group-card"
                                        onclick="location.href='group-detail.php?id=<?php echo $group['id']; ?>'">
                                        <div class="group-image"
                                            style="background-image: url('<?php echo $group['cover_image'] ? htmlspecialchars($group['cover_image']) : 'https://via.placeholder.com/200'; ?>');">
                                        </div>
                                        <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                                        <p><?php echo $group['member_count']; ?> Members</p>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: #93b6c8;">You haven't joined any groups yet.</p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- Recent Questions -->
                    <section>
                        <h2 class="section-title">Recent Questions</h2>
                        <div class="questions-list">
                            <?php if ($recent_questions->num_rows > 0): ?>
                                <?php while ($question = $recent_questions->fetch_assoc()): ?>
                                    <div class="question-card"
                                        onclick="location.href='question-detail.php?id=<?php echo $question['id']; ?>'">
                                        <div class="question-content">
                                            <h3><?php echo htmlspecialchars($question['title']); ?></h3>
                                            <p class="question-meta">
                                                Asked by <?php echo htmlspecialchars($question['fullname']); ?>
                                            </p>
                                        </div>
                                        <div class="question-stats">
                                            <span><?php echo $question['answer_count']; ?> Answers</span>
                                            <span class="material-symbols-rounded">chevron_right</span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: #93b6c8;">No recent questions.</p>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>


                <!-- <aside class="chat-panel">
                <div class="chat-header">
                    <h3>Live Chat: General</h3>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <!-- Chat messages will be loaded here -->
                <!-- <div class="chat-message">
                        <div class="chat-avatar" style="background-image: url('https://ui-avatars.com/api/?name=John+Doe&background=47b4eb&color=fff');"></div>
                        <div class="message-content">
                            <div class="sender">John Doe</div>
                            <div class="message-bubble">Hey everyone! How's the project going?</div>
                        </div>
                    </div>
                    <div class="chat-message own">
                        <div class="chat-avatar" style="background-image: url('<?php echo $_SESSION['profile_pic'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user_fullname) . '&background=47b4eb&color=fff'; ?>');"></div>
                        <div class="message-content">
                            <div class="sender">You</div>
                            <div class="message-bubble">Going well! Just finished the research part.</div>
                        </div>
                    </div> -->
                <!-- </div>
                <div class="chat-input">
                    <div class="chat-input-wrapper">
                        <input type="text" placeholder="Type a message..." id="chatInput">
                        <button class="chat-send-btn">
                            <span class="material-symbols-rounded">send</span>
                        </button>
                    </div>
                </div>
            </aside> -->
            </div>
        </div>
    </div>

   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');

            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        }

        // Add SweetAlert for login success
        <?php if (isset($_SESSION['login_success'])): ?>
            <?php
            $success_msg = $_SESSION['login_success'];
            unset($_SESSION['login_success']);
            ?>

            Swal.fire({
                icon: 'success',
                title: 'Login Successful!',
                text: '<?php echo htmlspecialchars($success_msg); ?>',
                confirmButtonColor: '#47b4eb',
                background: '#1a2a32',
                color: '#f6f7f8',
                confirmButtonText: 'Okay'
            });
        <?php endif; ?>
</script>
</body>

</html>