<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get all forum questions
$stmt = $conn->prepare("
    SELECT fq.*, u.fullname,
           (SELECT COUNT(*) FROM forum_answers WHERE question_id = fq.id) as answer_count
    FROM forum_questions fq
    JOIN users u ON fq.user_id = u.id
    ORDER BY fq.created_at DESC
");
$stmt->execute();
$questions = $stmt->get_result();
$stmt->close();
include 'header.php'; 
include 'sidebar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Q&A Forum - Student Forum</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

        .forum-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .forum-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Header */
        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .page-header p {
            font-size: 16px;
            color: #93b6c8;
        }

        /* Main Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
        }

        /* Ask Question Card */
        .ask-question-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 24px;
        }

        .ask-question-card h2 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group input,
        .form-group textarea,
        .form-actions input {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group textarea:focus
        .form-actions input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #3a9ed4;
        }

        .btn-secondary {
            background: #243b47;
            color: var(--bg-light);
            border: 1px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: #2d4f5f;
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .filter-bar h2 {
            font-size: 22px;
            font-weight: 700;
        }

        .sort-dropdown {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sort-dropdown label {
            font-size: 14px;
            color: #93b6c8;
        }

        .sort-dropdown select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--bg-light);
            font-size: 14px;
            cursor: pointer;
        }

        .sort-dropdown select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Question Card */
        .question-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 16px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .question-card:hover {
            background: #243b47;
        }

        .vote-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            min-width: 50px;
        }

        .vote-btn {
            background: none;
            border: none;
            color: #93b6c8;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s;
        }

        .vote-btn:hover {
            color: var(--primary-color);
        }

        .vote-count {
            font-size: 18px;
            font-weight: 700;
            color: var(--bg-light);
        }

        .question-content {
            flex: 1;
        }

        .question-content h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .question-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 8px;
        }

        .tag {
            background: rgba(71, 180, 235, 0.1);
            color: var(--primary-color);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .question-meta {
            font-size: 14px;
            color: #93b6c8;
        }

        .question-stats {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
            min-width: 100px;
        }

        .stat-item {
            font-size: 14px;
            color: #93b6c8;
        }

        /* Sidebar */
        .sidebar-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .sidebar-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .stat-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .stat-list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
        }

        .stat-list-item:last-child {
            border-bottom: none;
        }

        .stat-label {
            color: #93b6c8;
            font-size: 14px;
        }

        .stat-value {
            color: var(--primary-color);
            font-size: 18px;
            font-weight: 700;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #93b6c8;
        }

        .empty-state .material-symbols-rounded {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .main-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .forum-wrapper {
                margin-left: 0;
                padding: 20px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .question-card {
                flex-direction: column;
            }

            .question-stats {
                flex-direction: row;
                justify-content: flex-start;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="forum-wrapper">
        <div class="forum-container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Q&A Forum</h1>
                <p>Ask questions, find answers, and connect with your peers.</p>
            </div>

            <div class="main-layout">
                <!-- Main Content -->
                <div class="main-content">
                    <!-- Ask Question Card -->
                    <div class="ask-question-card">
                        <h2>Ask a New Question</h2>
                        <form id="askQuestionForm">
                            <div class="form-group">
                                <input type="text" id="questionTitle" placeholder="Question Title (e.g., How to solve for X?)" required>
                            </div>
                            <div class="form-group">
                                <textarea id="questionContent" placeholder="Describe your question in detail..." required></textarea>
                            </div>
                            <div class="form-actions">
                                <input type="text" id="questionTags" placeholder="Add tags (e.g., calculus, biology, literature)" style="flex: 1;">
                                <button type="button" class="btn btn-secondary">
                                    <span class="material-symbols-rounded">attach_file</span>
                                    Attach File
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    Submit Question
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Filter Bar -->
                    <div class="filter-bar">
                        <h2>Question Feed</h2>
                        <div class="sort-dropdown">
                            <label>Sort by:</label>
                            <select id="sortSelect">
                                <option value="newest">Newest</option>
                                <option value="most_upvoted">Most Upvoted</option>
                                <option value="most_answers">Most Answers</option>
                                <option value="unanswered">Unanswered</option>
                            </select>
                        </div>
                    </div>

                    <!-- Questions List -->
                    <div class="questions-list">
                        <?php if ($questions->num_rows > 0): ?>
                            <?php while ($question = $questions->fetch_assoc()): 
                                $tags = $question['tags'] ? explode(',', $question['tags']) : [];
                            ?>
                                <div class="question-card" onclick="location.href='question-detail.php?id=<?php echo $question['id']; ?>'">
                                    <div class="vote-section">
                                        <button class="vote-btn">
                                            <span class="material-symbols-rounded">arrow_drop_up</span>
                                        </button>
                                        <span class="vote-count"><?php echo $question['upvotes']; ?></span>
                                        <button class="vote-btn">
                                            <span class="material-symbols-rounded">arrow_drop_down</span>
                                        </button>
                                    </div>
                                    <div class="question-content">
                                        <h3><?php echo htmlspecialchars($question['title']); ?></h3>
                                        <?php if (!empty($tags)): ?>
                                            <div class="question-tags">
                                                <?php foreach ($tags as $tag): ?>
                                                    <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="question-meta">
                                            Asked by <?php echo htmlspecialchars($question['fullname']); ?> • 
                                            <?php echo date('M d, Y', strtotime($question['created_at'])); ?>
                                        </div>
                                    </div>
                                    <div class="question-stats">
                                        <div class="stat-item"><?php echo $question['answer_count']; ?> Answers</div>
                                        <div class="stat-item"><?php echo $question['views']; ?> Views</div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <span class="material-symbols-rounded">forum</span>
                                <h3>No questions yet</h3>
                                <p>Be the first to ask a question!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sidebar -->
                <aside>
                    <div class="sidebar-card">
                        <h3>Forum Statistics</h3>
                        <div class="stat-list">
                            <div class="stat-list-item">
                                <span class="stat-label">Total Questions</span>
                                <span class="stat-value"><?php echo $questions->num_rows; ?></span>
                            </div>
                            <div class="stat-list-item">
                                <span class="stat-label">Your Questions</span>
                                <span class="stat-value">
                                    <?php
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM forum_questions WHERE user_id = ?");
                                    $stmt->bind_param("i", $user_id);
                                    $stmt->execute();
                                    echo $stmt->get_result()->fetch_assoc()['count'];
                                    $stmt->close();
                                    ?>
                                </span>
                            </div>
                            <div class="stat-list-item">
                                <span class="stat-label">Your Answers</span>
                                <span class="stat-value">
                                    <?php
                                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM forum_answers WHERE user_id = ?");
                                    $stmt->bind_param("i", $user_id);
                                    $stmt->execute();
                                    echo $stmt->get_result()->fetch_assoc()['count'];
                                    $stmt->close();
                                    ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="sidebar-card">
                        <h3>Popular Tags</h3>
                        <div class="question-tags">
                            <span class="tag">calculus</span>
                            <span class="tag">biology</span>
                            <span class="tag">physics</span>
                            <span class="tag">chemistry</span>
                            <span class="tag">literature</span>
                            <span class="tag">programming</span>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <script>
        // Submit question
        document.getElementById('askQuestionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const title = document.getElementById('questionTitle').value.trim();
            const content = document.getElementById('questionContent').value.trim();
            const tags = document.getElementById('questionTags').value.trim();
            
            if (!title || !content) {
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please fill in both title and description',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8'
                });
                return;
            }

            fetch('ask-question.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `title=${encodeURIComponent(title)}&content=${encodeURIComponent(content)}&tags=${encodeURIComponent(tags)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Question Posted!',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    });
                }
            });
        });

        // Sort functionality
        document.getElementById('sortSelect').addEventListener('change', function() {
            // Add sort functionality here
            location.href = 'forum.php?sort=' + this.value;
        });
    </script>
</body>
</html>