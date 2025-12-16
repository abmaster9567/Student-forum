<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$question_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($question_id <= 0) {
    header("Location: forum.php");
    exit;
}

// Update view count
$conn->query("UPDATE forum_questions SET views = views + 1 WHERE id = $question_id");

// Get question details
$stmt = $conn->prepare("
    SELECT fq.*, u.fullname, u.profile_picture
    FROM forum_questions fq
    JOIN users u ON fq.user_id = u.id
    WHERE fq.id = ?
");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$question = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$question) {
    header("Location: forum.php");
    exit;
}

// Get answers
$stmt = $conn->prepare("
    SELECT fa.*, u.fullname, u.profile_picture
    FROM forum_answers fa
    JOIN users u ON fa.user_id = u.id
    WHERE fa.question_id = ?
    ORDER BY fa.is_accepted DESC, fa.upvotes DESC, fa.created_at ASC
");
$stmt->bind_param("i", $question_id);
$stmt->execute();
$answers = $stmt->get_result();
$stmt->close();

$tags = $question['tags'] ? explode(',', $question['tags']) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($question['title']); ?> - Student Forum</title>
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

        .question-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .question-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 24px;
            transition: all 0.2s;
        }

        .back-btn:hover {
            gap: 12px;
        }

        /* Question Card */
        .question-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 32px;
        }

        .question-header {
            display: flex;
            gap: 20px;
            margin-bottom: 24px;
        }

        .vote-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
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

        .vote-btn.upvoted {
            color: var(--primary-color);
        }

        .vote-btn.downvoted {
            color: #e74c3c;
        }

        .vote-count {
            font-size: 24px;
            font-weight: 700;
            color: var(--bg-light);
        }

        .question-main {
            flex: 1;
        }

        .question-main h1 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .question-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            font-size: 14px;
            color: #93b6c8;
        }

        .author-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .author-avatar {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .question-content {
            line-height: 1.8;
            margin-bottom: 20px;
            font-size: 16px;
        }

        .question-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 20px;
        }

        .tag {
            background: rgba(71, 180, 235, 0.1);
            color: var(--primary-color);
            padding: 6px 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
        }

        .question-stats {
            display: flex;
            gap: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
            font-size: 14px;
            color: #93b6c8;
        }

        /* Answers Section */
        .answers-section h2 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .answer-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 16px;
        }

        .answer-card.accepted {
            border-color: #10b981;
            background: rgba(16, 185, 129, 0.05);
        }

        .accepted-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #10b981;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .answer-header {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
        }

        .answer-author {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }

        .answer-author-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .answer-author-info h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .answer-date {
            font-size: 13px;
            color: #93b6c8;
        }

        .answer-content {
            line-height: 1.8;
            margin-bottom: 16px;
        }

        .answer-actions {
            display: flex;
            gap: 16px;
            padding-top: 12px;
            border-top: 1px solid var(--border-color);
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            background: none;
            border: none;
            color: #93b6c8;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .action-btn:hover {
            color: var(--primary-color);
        }

        /* Add Answer */
        .add-answer-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 32px;
        }

        .add-answer-card h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 16px;
        }

        .add-answer-card textarea {
            width: 100%;
            min-height: 150px;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
            resize: vertical;
            margin-bottom: 12px;
        }

        .add-answer-card textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #3a9ed4;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #93b6c8;
        }

        .empty-state .material-symbols-rounded {
            font-size: 48px;
            margin-bottom: 12px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .question-wrapper {
                margin-left: 0;
                padding: 20px;
            }

            .question-card,
            .answer-card,
            .add-answer-card {
                padding: 20px;
            }

            .question-main h1 {
                font-size: 22px;
            }

            .question-header,
            .answer-header {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="question-wrapper">
        <div class="question-container">
            <!-- Back Button -->
            <a href="forum.php" class="back-btn">
                <span class="material-symbols-rounded">arrow_back</span>
                Back to Forum
            </a>

            <!-- Question Card -->
            <div class="question-card">
                <div class="question-header">
                    <div class="vote-section">
                        <button class="vote-btn" onclick="vote('question', <?php echo $question_id; ?>, 'upvote')">
                            <span class="material-symbols-rounded">arrow_drop_up</span>
                        </button>
                        <span class="vote-count" id="question-votes"><?php echo $question['upvotes'] - $question['downvotes']; ?></span>
                        <button class="vote-btn" onclick="vote('question', <?php echo $question_id; ?>, 'downvote')">
                            <span class="material-symbols-rounded">arrow_drop_down</span>
                        </button>
                    </div>
                    <div class="question-main">
                        <h1><?php echo htmlspecialchars($question['title']); ?></h1>
                        <div class="question-meta">
                            <div class="author-info">
                                <div class="author-avatar" style="background-image: url('<?php echo $question['profile_picture'] ? htmlspecialchars($question['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($question['fullname']) . '&background=47b4eb&color=fff'; ?>');"></div>
                                <span>Asked by <strong><?php echo htmlspecialchars($question['fullname']); ?></strong></span>
                            </div>
                            <span>•</span>
                            <span><?php echo date('M d, Y \a\t g:i A', strtotime($question['created_at'])); ?></span>
                        </div>
                        <div class="question-content">
                            <?php echo nl2br(htmlspecialchars($question['content'])); ?>
                        </div>
                        <?php if (!empty($tags)): ?>
                            <div class="question-tags">
                                <?php foreach ($tags as $tag): ?>
                                    <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="question-stats">
                            <span><?php echo $question['views']; ?> views</span>
                            <span><?php echo $answers->num_rows; ?> answers</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Answer -->
            <div class="add-answer-card">
                <h3>Your Answer</h3>
                <textarea id="answerContent" placeholder="Write your answer here..."></textarea>
                <button class="btn btn-primary" onclick="submitAnswer()">Post Answer</button>
            </div>

            <!-- Answers Section -->
            <div class="answers-section">
                <h2><?php echo $answers->num_rows; ?> Answer<?php echo $answers->num_rows != 1 ? 's' : ''; ?></h2>
                
                <?php if ($answers->num_rows > 0): ?>
                    <?php while ($answer = $answers->fetch_assoc()): ?>
                        <div class="answer-card <?php echo $answer['is_accepted'] ? 'accepted' : ''; ?>">
                            <?php if ($answer['is_accepted']): ?>
                                <div class="accepted-badge">
                                    <span class="material-symbols-rounded" style="font-size: 16px;">check_circle</span>
                                    Accepted Answer
                                </div>
                            <?php endif; ?>
                            
                            <div class="answer-header">
                                <div class="vote-section">
                                    <button class="vote-btn" onclick="vote('answer', <?php echo $answer['id']; ?>, 'upvote')">
                                        <span class="material-symbols-rounded">arrow_drop_up</span>
                                    </button>
                                    <span class="vote-count" id="answer-votes-<?php echo $answer['id']; ?>">
                                        <?php echo $answer['upvotes'] - $answer['downvotes']; ?>
                                    </span>
                                    <button class="vote-btn" onclick="vote('answer', <?php echo $answer['id']; ?>, 'downvote')">
                                        <span class="material-symbols-rounded">arrow_drop_down</span>
                                    </button>
                                </div>
                                <div style="flex: 1;">
                                    <div class="answer-author">
                                        <div class="answer-author-avatar" style="background-image: url('<?php echo $answer['profile_picture'] ? htmlspecialchars($answer['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($answer['fullname']) . '&background=47b4eb&color=fff'; ?>');"></div>
                                        <div class="answer-author-info">
                                            <h4><?php echo htmlspecialchars($answer['fullname']); ?></h4>
                                            <div class="answer-date">
                                                <?php echo date('M d, Y \a\t g:i A', strtotime($answer['created_at'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="answer-content">
                                        <?php echo nl2br(htmlspecialchars($answer['content'])); ?>
                                    </div>
                                    <div class="answer-actions">
                                        <?php if ($question['user_id'] == $user_id && !$answer['is_accepted']): ?>
                                            <button class="action-btn" onclick="acceptAnswer(<?php echo $answer['id']; ?>)">
                                                <span class="material-symbols-rounded">check_circle</span>
                                                Accept Answer
                                            </button>
                                        <?php endif; ?>
                                        <button class="action-btn">
                                            <span class="material-symbols-rounded">share</span>
                                            Share
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="material-symbols-rounded">forum</span>
                        <h3>No answers yet</h3>
                        <p>Be the first to answer this question!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function submitAnswer() {
            const content = document.getElementById('answerContent').value.trim();
            
            if (!content) {
                Swal.fire({
                    icon: 'error',
                    title: 'Empty Answer',
                    text: 'Please write your answer',
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8'
                });
                return;
            }

            fetch('submit-answer.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `question_id=<?php echo $question_id; ?>&content=${encodeURIComponent(content)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Answer Posted!',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    }).then(() => location.reload());
                }
            });
        }

        function vote(type, id, voteType) {
            fetch('vote.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `type=${type}&id=${id}&vote_type=${voteType}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function acceptAnswer(answerId) {
            Swal.fire({
                title: 'Accept This Answer?',
                text: 'This will mark this answer as the accepted solution',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#243b47',
                confirmButtonText: 'Yes, accept it',
                background: '#1a2a32',
                color: '#f6f7f8'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('accept-answer.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: `answer_id=${answerId}&question_id=<?php echo $question_id; ?>`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>