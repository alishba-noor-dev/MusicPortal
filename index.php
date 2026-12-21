<?php
require_once 'db.php';
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$searchQuery = "";
$videos = [];

// Check if user searched something
if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $searchQuery = trim($_GET['query']);
    $apiUrl = "https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=12&q=" . urlencode($searchQuery) . "&key=" . YOUTUBE_API_KEY;
} else {
    // Default Home / Trending feed featuring BTS, V, and popular hit songs
    $apiUrl = "https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=12&q=BTS+V+Kim+Taehyung+Pagal+Nahin+hit+songs+trending&key=" . YOUTUBE_API_KEY;
}

$response = @file_get_contents($apiUrl);
if ($response) {
    $data = json_decode($response, true);
    if (isset($data['items'])) {
        $videos = $data['items'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MusicPortal - Live YouTube Music</title>
    <link rel="stylesheet" href="style.css">
    <script>
        // Check saved theme on load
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
</head>
<body>
    <header class="navbar">
        <h1>🎵 MusicPortal</h1>
        <nav>
            <a href="index.php" class="active">Home</a>
            <a href="playlist.php">My Playlist</a>
            <a href="downloads.php">Downloads</a>
            <button id="themeToggleBtn" class="theme-toggle-btn" onclick="toggleTheme()">☀️ Light Mode</button>
            <a href="logout.php" class="logout-btn">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
        </nav>
    </header>

    <div class="main-container">
        <div class="search-section">
            <form method="GET" action="index.php">
                <input type="text" name="query" placeholder="Search BTS, V, or your favorite songs..." value="<?php echo htmlspecialchars($searchQuery); ?>" required>
                <button type="submit">Search</button>
            </form>
        </div>

        <h2 class="section-title">
            <?php echo !empty($searchQuery) ? "Search Results for: " . htmlspecialchars($searchQuery) : "🔥 Trending: BTS, V & Popular Hits"; ?>
        </h2>

        <div class="content-grid">
            <?php if (!empty($videos)): ?>
                <?php foreach ($videos as $video): 
                    $videoId = $video['id']['videoId'];
                    $title = $video['snippet']['title'];
                    $thumbnail = $video['snippet']['thumbnails']['medium']['url'];
                    $channelTitle = $video['snippet']['channelTitle'];
                ?>
                    <div class="card">
                        <a href="watch.php?v=<?php echo $videoId; ?>&query=<?php echo urlencode(!empty($searchQuery) ? $searchQuery : 'BTS V music'); ?>" class="card-thumb-link">
                            <img src="<?php echo $thumbnail; ?>" alt="<?php echo htmlspecialchars($title); ?>">
                            <div class="play-icon-overlay">▶ Play</div>
                        </a>
                        <div class="card-body">
                            <h3><?php echo htmlspecialchars($title); ?></h3>
                            <p><?php echo htmlspecialchars($channelTitle); ?></p>
                            <div class="action-buttons">
                                <form method="POST" action="add_playlist.php" style="display:inline;">
                                    <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                                    <input type="hidden" name="title" value="<?php echo htmlspecialchars($title); ?>">
                                    <input type="hidden" name="thumbnail_url" value="<?php echo $thumbnail; ?>">
                                    <input type="hidden" name="channel_title" value="<?php echo htmlspecialchars($channelTitle); ?>">
                                    <button type="submit" class="btn-playlist">+ Add to Playlist</button>
                                </form>
                                <form method="POST" action="add_download.php" style="display:inline;">
                                    <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                                    <input type="hidden" name="title" value="<?php echo htmlspecialchars($title); ?>">
                                    <input type="hidden" name="thumbnail_url" value="<?php echo $thumbnail; ?>">
                                    <button type="submit" name="download" class="btn-download">💾 Download</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-results">No videos found or check your API Key configuration.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>