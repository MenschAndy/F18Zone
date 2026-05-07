<?php
session_start();
include 'config/config.php';
include 'config/db.php';
include 'includes/header.php';

// Get location ID
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header('Location: locations.php');
    exit;
}

// Get location
$stmt = $pdo->prepare("SELECT * FROM locations WHERE id = ?");
$stmt->execute([$id]);
$location = $stmt->fetch();

if (!$location) {
    header('Location: locations.php');
    exit;
}

// Increment visits
$pdo->prepare("UPDATE locations SET visits = visits + 1 WHERE id = ?")->execute([$id]);

// Get photos
$stmt = $pdo->prepare("SELECT p.*, u.username FROM photos p LEFT JOIN users u ON p.user_id = u.id WHERE p.location_id = ? ORDER BY p.created_at DESC");
$stmt->execute([$id]);
$photos = $stmt->fetchAll();

// Get ratings
$stmt = $pdo->prepare("SELECT r.*, u.username FROM ratings r LEFT JOIN users u ON r.user_id = u.id WHERE r.location_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$id]);
$ratings = $stmt->fetchAll();

// Calculate average rating
$avgRating = 0;
if (!empty($ratings)) {
    $sum = 0;
    foreach ($ratings as $rating) {
        $sum += $rating['rating'];
    }
    $avgRating = round($sum / count($ratings), 1);
}

// Handle new rating submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $rating = intval($_POST['rating']);
    $comment = $_POST['comment'] ?? '';
    
    if ($rating >= 1 && $rating <= 5) {
        $stmt = $pdo->prepare("INSERT INTO ratings (location_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $rating, $comment]);
        header('Location: location-detail.php?id=' . $id);
        exit;
    }
}
?>

<div class="container">
    <div class="location-detail">
        <!-- HERO SECTION -->
        <div class="detail-hero">
            <img src="<?php echo htmlspecialchars($location['image'] ?? 'assets/placeholder.png'); ?>" 
                 alt="<?php echo htmlspecialchars($location['name']); ?>" class="hero-image">
            <div class="hero-overlay">
                <h1><?php echo htmlspecialchars($location['name']); ?></h1>
                <p class="subtitle"><?php echo htmlspecialchars($location['category']); ?></p>
            </div>
        </div>

        <!-- CONTENT GRID -->
        <div class="detail-grid">
            <!-- LEFT: INFO -->
            <div class="detail-left">
                <div class="info-box">
                    <h2>📋 Informationen</h2>
                    <p><strong>Schwierigkeit:</strong> <span class="level-<?php echo $location['difficulty']; ?>"><?php echo ucfirst($location['difficulty']); ?></span></p>
                    <p><strong>Gefährlichkeitsgrad:</strong> <span class="danger-<?php echo $location['danger_level']; ?>"><?php echo ucfirst($location['danger_level']); ?></span></p>
                    <p><strong>Besuche:</strong> <?php echo $location['visits']; ?> Explorer</p>
                    <p><strong>Bewertung:</strong> ⭐ <?php echo number_format($avgRating, 1); ?>/5 (<?php echo count($ratings); ?> Bewertungen)</p>
                </div>

                <div class="info-box">
                    <h2>📍 Standort</h2>
                    <div id="map" style="height: 300px; border-radius: 8px; margin-bottom: 10px;"></div>
                    <?php if ($location['latitude'] && $location['longitude']): ?>
                        <p><strong>Koordinaten:</strong> <?php echo number_format($location['latitude'], 6); ?>, <?php echo number_format($location['longitude'], 6); ?></p>
                    <?php endif; ?>
                </div>

                <div class="info-box">
                    <h2>📝 Beschreibung</h2>
                    <p><?php echo nl2br(htmlspecialchars($location['description'])); ?></p>
                </div>
            </div>

            <!-- RIGHT: GALLERY & COMMENTS -->
            <div class="detail-right">
                <!-- PHOTO GALLERY -->
                <?php if (!empty($photos)): ?>
                    <div class="info-box">
                        <h2>📸 Fotogalerie (<?php echo count($photos); ?>)</h2>
                        <div class="photo-gallery">
                            <?php foreach($photos as $photo): ?>
                                <div class="photo-item">
                                    <img src="<?php echo htmlspecialchars('uploads/' . $photo['filename']); ?>" 
                                         alt="<?php echo htmlspecialchars($photo['title']); ?>">
                                    <p class="photo-title"><?php echo htmlspecialchars($photo['title']); ?></p>
                                    <p class="photo-by">von <?php echo htmlspecialchars($photo['username']); ?></p>
                                    <p class="photo-date"><?php echo date('d.m.Y', strtotime($photo['created_at'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- RATING FORM -->
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="info-box">
                        <h2>⭐ Deine Bewertung</h2>
                        <form method="POST" class="rating-form">
                            <div class="form-group">
                                <label>Sterne:</label>
                                <div class="star-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <input type="radio" name="rating" value="<?php echo $i; ?>" id="star<?php echo $i; ?>">
                                        <label for="star<?php echo $i; ?>">★</label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Kommentar:</label>
                                <textarea name="comment" placeholder="Deine Erfahrung teilen..." rows="4" class="form-textarea"></textarea>
                            </div>
                            <button type="submit" class="btn-primary">✓ Bewertung abgeben</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="info-box">
                        <p><a href="login.php">Melde dich an</a> um diese Location zu bewerten!</p>
                    </div>
                <?php endif; ?>

                <!-- COMMENTS -->
                <div class="info-box">
                    <h2>💬 Bewertungen (<?php echo count($ratings); ?>)</h2>
                    <?php if (!empty($ratings)): ?>
                        <div class="comments-list">
                            <?php foreach($ratings as $rating): ?>
                                <div class="comment-item">
                                    <div class="comment-header">
                                        <strong><?php echo htmlspecialchars($rating['username']); ?></strong>
                                        <span class="comment-stars">★★★★★</span>
                                        <span class="comment-rating">«<?php echo $rating['rating']; ?>/5»</span>
                                    </div>
                                    <p class="comment-text"><?php echo htmlspecialchars($rating['comment']); ?></p>
                                    <p class="comment-date"><?php echo date('d.m.Y H:i', strtotime($rating['created_at'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #AAA;">Noch keine Bewertungen. Sei der erste!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<script>
<?php if ($location['latitude'] && $location['longitude']): ?>
    var map = L.map('map').setView([<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);
    
    L.marker([<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>])
        .bindPopup('<strong><?php echo htmlspecialchars($location['name']); ?></strong>')
        .addTo(map)
        .openPopup();
<?php endif; ?>

// Star rating interaction
const starInputs = document.querySelectorAll('.star-rating input[type="radio"]');
starInputs.forEach(input => {
    input.addEventListener('change', function() {
        const labels = document.querySelectorAll('.star-rating label');
        labels.forEach((label, index) => {
            if (index < this.value) {
                label.style.color = '#FF6B35';
            } else {
                label.style.color = '#AAA';
            }
        });
    });
});
</script>

<style>
.location-detail {
    margin: 30px 0;
}

.detail-hero {
    position: relative;
    height: 400px;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 30px;
}

.hero-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
    padding: 30px;
    color: white;
}

.hero-overlay h1 {
    font-size: 2.5rem;
    color: #FF6B35;
    text-shadow: 0 2px 10px rgba(0,0,0,0.7);
    margin: 0;
}

.subtitle {
    color: #FFB366;
    font-size: 1.1rem;
    margin: 5px 0 0;
}

.detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.info-box {
    background-color: #2a2a2a;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #FF6B35;
    margin-bottom: 20px;
}

.info-box h2 {
    color: #FF6B35;
    margin-bottom: 15px;
    font-size: 1.3rem;
}

.info-box p {
    margin: 10px 0;
    color: #E8E8E8;
    line-height: 1.6;
}

.danger-extreme { color: #ff0000; font-weight: bold; }
.danger-high { color: #ff3300; font-weight: bold; }
.danger-medium { color: #ffaa00; font-weight: bold; }
.danger-low { color: #00ff00; font-weight: bold; }

.photo-gallery {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.photo-item {
    background-color: #1a1a1a;
    border-radius: 6px;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.3s;
}

.photo-item:hover {
    transform: scale(1.05);
}

.photo-item img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.photo-title {
    padding: 8px;
    font-weight: bold;
    color: #FF6B35;
    font-size: 0.9rem;
    margin: 0;
}

.photo-by {
    padding: 0 8px;
    color: #AAA;
    font-size: 0.85rem;
    margin: 0;
}

.photo-date {
    padding: 0 8px 8px;
    color: #666;
    font-size: 0.8rem;
    margin: 0;
}

.rating-form .form-group {
    margin-bottom: 15px;
}

.rating-form label {
    color: #FF6B35;
    font-weight: bold;
    display: block;
    margin-bottom: 8px;
}

.star-rating {
    display: flex;
    gap: 5px;
    font-size: 2rem;
}

.star-rating input[type="radio"] {
    display: none;
}

.star-rating label {
    cursor: pointer;
    color: #AAA;
    transition: color 0.2s;
    margin: 0;
    padding: 0;
}

.star-rating label:hover {
    color: #FF6B35;
}

.form-textarea {
    width: 100%;
    padding: 10px;
    background-color: #1a1a1a;
    color: #E8E8E8;
    border: 1px solid #FF6B35;
    border-radius: 4px;
    font-family: inherit;
    resize: vertical;
}

.comments-list {
    max-height: 500px;
    overflow-y: auto;
}

.comment-item {
    background-color: #1a1a1a;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 10px;
    border-left: 3px solid #FF6B35;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.comment-header strong {
    color: #FF6B35;
}

.comment-stars {
    color: #FFB366;
    font-size: 0.9rem;
}

.comment-rating {
    color: #AAA;
    font-size: 0.85rem;
    font-weight: bold;
}

.comment-text {
    color: #E8E8E8;
    margin: 8px 0;
    font-size: 0.95rem;
}

.comment-date {
    color: #666;
    font-size: 0.8rem;
    margin: 0;
}

@media (max-width: 1024px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>