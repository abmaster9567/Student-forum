<?php
require_once '../conn/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get all resources
$stmt = $conn->prepare("
    SELECT r.*, u.fullname,
           (SELECT COUNT(*) FROM bookmarks WHERE resource_id = r.id) as bookmark_count
    FROM resources r
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
");
$stmt->execute();
$resources = $stmt->get_result();
$stmt->close();

// Get user's bookmarked resources
$stmt = $conn->prepare("
    SELECT r.*, u.fullname
    FROM resources r
    JOIN users u ON r.user_id = u.id
    INNER JOIN bookmarks b ON r.id = b.resource_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookmarked = $stmt->get_result();
$stmt->close();
include 'header.php'; 
include 'sidebar.php'; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resources - Student Forum</title>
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

        .resources-wrapper {
            margin-left: 265px;
            padding: 40px;
        }

        .resources-container {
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

        /* Actions Bar */
        .actions-bar {
            display: flex;
            gap: 16px;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
        }

        .upload-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .upload-btn:hover {
            background: #3a9ed4;
        }

        .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 300px;
        }

        .search-wrapper .material-symbols-rounded {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #93b6c8;
            font-size: 20px;
        }

        .search-wrapper input {
            width: 100%;
            padding: 12px 16px 12px 44px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .search-wrapper input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .sort-select {
            padding: 12px 16px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--card-bg);
            color: var(--bg-light);
            font-size: 14px;
            cursor: pointer;
        }

        .sort-select:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        /* Main Layout */
        .main-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
        }

        /* Resource Card */
        .resource-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            display: flex;
            gap: 20px;
        }

        .resource-icon {
            width: 80px;
            height: 80px;
            background: #243b47;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .resource-icon .material-symbols-rounded {
            font-size: 40px;
            color: #93b6c8;
        }

        .resource-content {
            flex: 1;
        }

        .resource-content h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--bg-light);
        }

        .resource-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
            font-size: 14px;
            color: #93b6c8;
        }

        .resource-avatar {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background-size: cover;
            background-position: center;
        }

        .resource-description {
            font-size: 14px;
            color: #93b6c8;
            line-height: 1.6;
            margin-bottom: 12px;
        }

        .resource-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .tag {
            background: rgba(71, 180, 235, 0.1);
            color: var(--primary-color);
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .resource-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .btn {
            padding: 10px 16px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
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
        }

        .btn-secondary:hover {
            background: #2d4f5f;
        }

        .action-icons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .icon-btn {
            background: none;
            border: none;
            color: #93b6c8;
            cursor: pointer;
            padding: 6px;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .icon-btn:hover {
            background: #243b47;
            color: var(--primary-color);
        }

        .icon-btn.bookmarked {
            color: var(--primary-color);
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

        .upload-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #243b47;
            color: var(--bg-light);
            font-family: "Plus Jakarta Sans", sans-serif;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }

        .file-upload-area {
            border: 2px dashed var(--border-color);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .file-upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(71, 180, 235, 0.05);
        }

        .file-upload-area .material-symbols-rounded {
            font-size: 36px;
            color: #93b6c8;
            margin-bottom: 8px;
        }

        .file-upload-area p {
            font-size: 13px;
            color: #93b6c8;
        }

        .file-upload-area input {
            display: none;
        }

        .bookmarked-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .bookmarked-item {
            display: flex;
            gap: 12px;
            padding: 8px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .bookmarked-item:hover {
            background: #243b47;
        }

        .bookmarked-icon {
            width: 40px;
            height: 40px;
            background: #243b47;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .bookmarked-info {
            flex: 1;
        }

        .bookmarked-info h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .bookmarked-info p {
            font-size: 12px;
            color: #93b6c8;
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
            .resources-wrapper {
                margin-left: 0;
                padding: 20px;
            }

            .page-header h1 {
                font-size: 28px;
            }

            .resource-card {
                flex-direction: column;
            }

            .actions-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .search-wrapper {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="resources-wrapper">
        <div class="resources-container">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Resources & Past Questions</h1>
                <p>Find, share, and organize study materials from your courses.</p>
            </div>

            <!-- Actions Bar -->
            <div class="actions-bar">
                <button class="upload-btn" onclick="showUploadForm()">
                    <span class="material-symbols-rounded">upload_file</span>
                    Upload Resource
                </button>
                <div class="search-wrapper">
                    <span class="material-symbols-rounded">search</span>
                    <input type="text" id="searchInput" placeholder="Search by course, subject, year...">
                </div>
                <select class="sort-select">
                    <option value="popularity">Sort by: Popularity</option>
                    <option value="newest">Sort by: Newest</option>
                    <option value="oldest">Sort by: Oldest</option>
                </select>
            </div>

            <div class="main-layout">
                <!-- Resources List -->
                <div class="resources-list">
                    <?php if ($resources->num_rows > 0): ?>
                        <?php while ($resource = $resources->fetch_assoc()): 
                            $tags = $resource['tags'] ? explode(',', $resource['tags']) : [];
                            $file_ext = strtolower(pathinfo($resource['file_path'], PATHINFO_EXTENSION));
                            $icon = 'description';
                            if (in_array($file_ext, ['pdf'])) $icon = 'picture_as_pdf';
                            elseif (in_array($file_ext, ['doc', 'docx'])) $icon = 'description';
                            elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) $icon = 'image';
                            elseif (in_array($file_ext, ['zip', 'rar'])) $icon = 'folder_zip';
                        ?>
                            <div class="resource-card">
                                <div class="resource-icon">
                                    <span class="material-symbols-rounded"><?php echo $icon; ?></span>
                                </div>
                                <div class="resource-content">
                                    <h3><?php echo htmlspecialchars($resource['title']); ?></h3>
                                    <div class="resource-meta">
                                        <div class="resource-avatar" style="background-image: url('https://ui-avatars.com/api/?name=<?php echo urlencode($resource['fullname']); ?>&background=47b4eb&color=fff');"></div>
                                        <span>Uploaded by <?php echo htmlspecialchars($resource['fullname']); ?></span>
                                        <span>•</span>
                                        <span><?php echo date('M d, Y', strtotime($resource['created_at'])); ?></span>
                                    </div>
                                    <?php if ($resource['description']): ?>
                                        <p class="resource-description"><?php echo htmlspecialchars($resource['description']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($tags)): ?>
                                        <div class="resource-tags">
                                            <?php foreach ($tags as $tag): ?>
                                                <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="resource-actions">
                                    <button class="btn btn-primary" onclick="downloadResource(<?php echo $resource['id']; ?>)">
                                        <span class="material-symbols-rounded">download</span>
                                        Download
                                    </button>
                                    <div class="action-icons">
                                        <button class="icon-btn" onclick="likeResource(<?php echo $resource['id']; ?>)">
                                            <span class="material-symbols-rounded">thumb_up</span>
                                            <span style="font-size: 12px;"><?php echo $resource['upvotes']; ?></span>
                                        </button>
                                        <button class="icon-btn" onclick="bookmarkResource(<?php echo $resource['id']; ?>)">
                                            <span class="material-symbols-rounded">bookmark</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <span class="material-symbols-rounded">folder_open</span>
                            <h3>No resources yet</h3>
                            <p>Be the first to upload a resource!</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <aside>
                    <!-- Upload Form -->
                    <div class="sidebar-card" id="uploadCard" style="display: none;">
                        <h3>Upload a New Resource</h3>
                        <form class="upload-form" id="uploadForm" enctype="multipart/form-data">
                            <div class="form-group">
                                <input type="text" id="resTitle" placeholder="Title (e.g., Biology 101 Midterm Study Guide)" required>
                            </div>
                            <div class="form-group">
                                <textarea id="resDesc" placeholder="Add a brief description..."></textarea>
                            </div>
                            <div class="form-group">
                                <input type="text" id="resTags" placeholder="Tags (e.g., Biology, Midterm, Study Guide)">
                            </div>
                            <div class="file-upload-area" onclick="document.getElementById('resFile').click()">
                                <span class="material-symbols-rounded">cloud_upload</span>
                                <p><strong>Click to upload</strong> or drag and drop</p>
                                <p>PDF, DOCX, PNG, JPG (MAX. 10MB)</p>
                                <input type="file" id="resFile" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.zip,.rar" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Resource</button>
                        </form>
                    </div>

                    <!-- My Bookmarks -->
                    <div class="sidebar-card">
                        <h3>My Bookmarks</h3>
                        <?php if ($bookmarked->num_rows > 0): ?>
                            <div class="bookmarked-list">
                                <?php while ($bookmark = $bookmarked->fetch_assoc()): 
                                    $file_ext = strtolower(pathinfo($bookmark['file_path'], PATHINFO_EXTENSION));
                                    $icon = in_array($file_ext, ['pdf']) ? 'picture_as_pdf' : 'description';
                                ?>
                                    <div class="bookmarked-item" onclick="location.href='download-resource.php?id=<?php echo $bookmark['id']; ?>'">
                                        <div class="bookmarked-icon">
                                            <span class="material-symbols-rounded" style="font-size: 20px;"><?php echo $icon; ?></span>
                                        </div>
                                        <div class="bookmarked-info">
                                            <h4><?php echo htmlspecialchars($bookmark['title']); ?></h4>
                                            <p>Uploaded by <?php echo htmlspecialchars($bookmark['fullname']); ?></p>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: #93b6c8; font-size: 14px;">No bookmarks yet.</p>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <script>
        function showUploadForm() {
            const card = document.getElementById('uploadCard');
            card.style.display = card.style.display === 'none' ? 'block' : 'none';
        }

        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('title', document.getElementById('resTitle').value);
            formData.append('description', document.getElementById('resDesc').value);
            formData.append('tags', document.getElementById('resTags').value);
            formData.append('file', document.getElementById('resFile').files[0]);

            fetch('upload-resource.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Resource Uploaded!',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    }).then(() => location.reload());
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Upload Failed',
                        text: data.message,
                        confirmButtonColor: '#47b4eb',
                        background: '#1a2a32',
                        color: '#f6f7f8'
                    });
                }
            });
        });

        function downloadResource(id) {
            window.open('download-resource.php?id=' + id, '_blank');
        }

        function likeResource(id) {
            fetch('like-resource.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'resource_id=' + id
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function bookmarkResource(id) {
            fetch('bookmark-resource.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'resource_id=' + id
            })
            .then(response => response.json())
            .then(data => {
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.message,
                    confirmButtonColor: '#47b4eb',
                    background: '#1a2a32',
                    color: '#f6f7f8',
                    timer: 2000
                }).then(() => {
                    if (data.success) location.reload();
                });
            });
        }

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.resource-card');
            
            cards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const desc = card.querySelector('.resource-description')?.textContent.toLowerCase() || '';
                
                if (title.includes(searchTerm) || desc.includes(searchTerm)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>