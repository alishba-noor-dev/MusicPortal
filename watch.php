<?php
require_once 'db.php';
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$videoId = isset($_GET['v']) ? $_GET['v'] : '';
$searchQuery = isset($_GET['query']) ? $_GET['query'] : 'BTS V music';

if (empty($videoId)) {
    header("Location: index.php");
    exit();
}

$apiUrl = "https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=15&q=" . urlencode($searchQuery) . "&key=" . YOUTUBE_API_KEY;
$response = @file_get_contents($apiUrl);
$videos = [];
$currentTitle = "Playing Song";
$currentChannel = "";
$currentThumbnail = "";

if ($response) {
    $data = json_decode($response, true);
    if (isset($data['items'])) {
        $videos = $data['items'];
        foreach ($videos as $vid) {
            if ($vid['id']['videoId'] === $videoId) {
                $currentTitle = $vid['snippet']['title'];
                $currentChannel = $vid['snippet']['channelTitle'];
                $currentThumbnail = $vid['snippet']['thumbnails']['medium']['url'];
                break;
            }
        }
    }
}

if (empty($currentChannel)) {
    $singleApiUrl = "https://www.googleapis.com/youtube/v3/videos?part=snippet&id=" . $videoId . "&key=" . YOUTUBE_API_KEY;
    $singleResp = @file_get_contents($singleApiUrl);
    if ($singleResp) {
        $singleData = json_decode($singleResp, true);
        if (!empty($singleData['items'])) {
            $currentTitle = $singleData['items'][0]['snippet']['title'];
            $currentChannel = $singleData['items'][0]['snippet']['channelTitle'];
            $currentThumbnail = $singleData['items'][0]['snippet']['thumbnails']['medium']['url'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($currentTitle); ?> - MusicPortal</title>
    <link rel="stylesheet" href="style.css">
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const savedTheme = localStorage.getItem("theme") || "dark";
            document.documentElement.setAttribute("data-theme", savedTheme);
            updateThemeButtonText(savedTheme);
        });

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute("data-theme");
            const newTheme = currentTheme === "light" ? "dark" : "light";
            document.documentElement.setAttribute("data-theme", newTheme);
            localStorage.setItem("theme", newTheme);
            updateThemeButtonText(newTheme);
        }

        function updateThemeButtonText(theme) {
            const btn = document.getElementById("themeToggleBtn");
            if (btn) {
                btn.textContent = theme === "light" ? "🌙 Dark Mode" : "☀️ Light Mode";
            }
        }
    </script>
    <style>
        .watch-container {
            display: flex;
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 20px;
            gap: 24px;
        }
        .main-player-section {
            flex: 2.2;
        }
        .sidebar-section {
            flex: 1;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            height: fit-content;
            max-height: 80vh;
            overflow-y: auto;
        }
        .sidebar-section h3 {
            font-size: 16px;
            color: var(--text-color);
            margin-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 8px;
        }
        .large-video-box {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .large-video-box iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        .video-details-box {
            margin-top: 15px;
            background: var(--card-bg);
            padding: 20px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
        }
        .video-details-box h2 {
            font-size: 20px;
            color: var(--text-color);
            margin-bottom: 8px;
        }
        .video-details-box p {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 15px;
        }
        .sidebar-item {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            text-decoration: none;
            background: var(--input-bg);
            padding: 8px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            transition: opacity 0.2s;
        }
        .sidebar-item:hover {
            opacity: 0.85;
        }
        .sidebar-item img {
            width: 120px;
            height: 68px;
            object-fit: cover;
            border-radius: 4px;
        }
        .sidebar-item-info h4 {
            font-size: 13px;
            color: var(--text-color);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 4px;
        }
        .sidebar-item-info p {
            font-size: 11px;
            color: var(--text-muted);
        }
        .action-btn-row {
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
    <header class="navbar">
        <h1>🎵 MusicPortal</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="playlist.php">My Playlist</a>
            <a href="downloads.php">Downloads</a>
            <button id="themeToggleBtn" class="theme-toggle-btn" onclick="toggleTheme()">☀️ Light Mode</button>
            <a href="logout.php" class="logout-btn">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
        </nav>
    </header>

    <div class="watch-container">
        <!-- Left Big Video Section -->
        <div class="main-player-section">
            <div class="large-video-box">
                <iframe src="https://www.youtube.com/embed/<?php echo $videoId; ?>?autoplay=1" allowfullscreen></iframe>
            </div>
            <div class="video-details-box">
                <h2><?php echo htmlspecialchars($currentTitle); ?></h2>
                <p>Channel: <b><?php echo htmlspecialchars($currentChannel); ?></b></p>
                <div class="action-btn-row">
                    <form method="POST" action="add_playlist.php" style="display:inline;">
                        <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($currentTitle); ?>">
                        <input type="hidden" name="thumbnail_url" value="<?php echo $currentThumbnail; ?>">
                        <input type="hidden" name="channel_title" value="<?php echo htmlspecialchars($currentChannel); ?>">
                        <button type="submit" class="btn-playlist" style="padding: 10px 20px;">+ Add to Playlist</button>
                    </form>
                    <form method="POST" action="add_download.php" style="display:inline;">
                        <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($currentTitle); ?>">
                        <input type="hidden" name="thumbnail_url" value="<?php echo $currentThumbnail; ?>">
                        <button type="submit" class="btn-download" style="padding: 10px 20px;">💾 Save to Downloads</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side Playlist / Related Videos Sidebar -->
        <div class="sidebar-section">
            <h3>Up Next / Related Songs</h3>
            <?php if (!empty($videos)): ?>
                <?php foreach ($videos as $vid): 
                    $vId = $vid['id']['videoId'];
                    $vTitle = $vid['snippet']['title'];
                    $vThumb = $vid['snippet']['thumbnails']['medium']['url'];
                    $vChannel = $vid['snippet']['channelTitle'];
                ?>
                    <a href="watch.php?v=<?php echo $vId; ?>&query=<?php echo urlencode($searchQuery); ?>" class="sidebar-item">
                        <img src="<?php echo $vThumb; ?>" alt="Thumbnail">
                        <div class="sidebar-item-info">
                            <h4><?php echo htmlspecialchars($vTitle); ?></h4>
                            <p><?php echo htmlspecialchars($vChannel); ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:var(--text-muted); font-size:13px;">No related songs found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>