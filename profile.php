<?php
session_start();
include 'config/config.php';
include 'config/db.php';
include 'includes/header.php';

// Get user ID from URL or use current user
$user_id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0);

if ($user_id == 0) {
    header('Location: login.php');
    exit;
}

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: index.php');
    exit;
}

// Get user photos
$stmt = $pdo->prepare("SELECT p.*, l.name as location_name FROM photos p JOIN locations l ON p.location_id = l.id WHERE p.user_id = ? ORDER BY p.created_at DESC");
$stmt->execute([$user_id]);
$photos = $stmt->fetchAll();

// Get user ratings
$stmt = $pdo->prepare("SELECT r.*, l.name as location_name FROM ratings r JOIN locations l ON r.location_id = l.id WHERE r.user_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$user_id]);
$ratings = $stmt->fetchAll();

// Check if this is the user's own profile
$is_own_profile = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_id;

?>

<div class="container">
    <div class="profile-container">
        <!-- PROFILE HEADER -->
        <div class="profile-header">
            <div class="profile-avatar">
                <?php if ($user['avatar']): ?>
                    <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="<?php echo htmlspecialchars($user['username']); ?>">
                <?php else: ?>
                    <div class="avatar-placeholder">👤</div>
                <?php endif; ?>
            </div>
            
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($user['username']); ?></h1>
                <p class="level-badge">Level <?php echo $user['level']; ?></p>
                <p class="bio"><?php echo htmlspecialchars($user['bio'] ?? 'Kein Bio gesetzt'); ?></p>
                <p class="join-date">Mitglied seit <?php echo date('d.m.Y', strtotime($user['created_at'])); ?></p>
            </div>
            
            <?php if ($is_own_profile): ?>
                <a href="profile-edit.php" class="btn-edit">✎ Profil bearbeiten</a>
            <?php endif; ?>
        </div>

        <!-- PROFILE STATS -->
        <div class="profile-stats">
            <div class="stat-box">
                <h3><?php echo count($photos); ?></h3>
                <p>Fotos hochgeladen</p>
            </div>
            <div class="stat-box">
                <h3><?php echo count($ratings); ?></h3>
                <p>Bewertungen abgegeben</p>
            </div>
            <div class="stat-box">
                <h3><?php echo $user['total_visits']; ?></h3>
                <p>Orte besucht</p>
            </div>
            <div class="stat-box">
                <h3><?php echo count(json_decode($user['badges'] ?? '[]')); ?></h3>
                <p>Badges erhalten</p>
            </div>
        </div>

        <!-- PROFILE CONTENT -->
        <div class="profile-grid">
            <!-- LEFT: PHOTOS -->
            <div class="profile-section">
                <h2>📸 Uploaded Fotos (<?php echo count($photos); ?>)</h2>
                <?php if (!empty($photos)): ?>
                    <div class="photo-grid">
                        <?php foreach($photos as $photo): ?>
                            <div class="photo-card">
                                <img src="<?php echo htmlspecialchars('uploads/' . $photo['filename']); ?>" 
                                     alt="<?php echo htmlspecialchars($photo['title']); ?>">
                                <div class="photo-overlay">
                                    <p class="photo-location"><?php echo htmlspecialchars($photo['location_name']); ?></p>
                                    <p class="photo-date"><?php echo date('d.m.Y', strtotime($photo['created_at'])); ?></p>
                                    <p class="photo-likes">❤️ <?php echo $photo['likes']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #AAA;">Keine Fotos hochgeladen</p>
                <?php endif; ?>
            </div>

            <!-- RIGHT: RATINGS -->
            <div class="profile-section">
                <h2>⭐ Bewertungen (<?php echo count($ratings); ?>)</h2>
                <?php if (!empty($ratings)): ?>
                    <div class="ratings-list">
                        <?php foreach($ratings as $rating): ?>
                            <div class="rating-card">
                                <div class="rating-header">
                                    <a href="location-detail.php?id=<?php echo $rating['location_id']; ?>" class="location-link">
                                        <?php echo htmlspecialchars($rating['location_name']); ?>
                                    </a>
                                    <span class="rating-stars">★ <?php echo $rating['rating']; ?>/5</span>
                                </div>
                                <p class="rating-comment"><?php echo htmlspecialchars($rating['comment']); ?></p>
                                <p class="rating-date"><?php echo date('d.m.Y H:i', strtotime($rating['created_at'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #AAA;">Keine Bewertungen abgegeben</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.profile-container {
    margin: 30px 0;
}

.profile-header {
    background-color: #2a2a2a;
    padding: 40px;
    border-radius: 8px;
    display: flex;
    gap: 30px;
    align-items: flex-start;
    margin-bottom: 30px;
    border-left: 4px solid #FF6B35;
}

.profile-avatar {
    flex-shrink: 0;
}

.profile-avatar img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 3px solid #FF6B35;
}

.avatar-placeholder {
    width: 120px;
    height: 120px;
    background-color: #FF6B35;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
}

.profile-info {
    flex: 1;
}

.profile-info h1 {
    color: #FF6B35;
    margin-bottom: 10px;
    font-size: 2rem;
}

.profile-info .level-badge {
    display: inline-block;
    background-color: #FF6B35;
    color: #1a1a1a;
    padding: 6px 12px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 0.9rem;
    margin-bottom: 15px;
}

.bio {
    color: #E8E8E8;
    font-style: italic;
    margin: 10px 0;
}

.join-date {
    color: #AAA;
    font-size: 0.9rem;
}

.btn-edit {
    background-color: #FF6B35;
    color: #1a1a1a;
    padding: 10px 20px;
    border-radius: 6px;
    font-weight: bold;
    transition: all 0.3s;
    white-space: nowrap;
}

.btn-edit:hover {
    background-color: #FF8555;
    transform: translateY(-2px);
}

.profile-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.stat-box {
    background-color: #1a1a1a;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    border-left: 3px solid #FF6B35;
}

.stat-box h3 {
    color: #FF6B35;
    font-size: 2rem;
    margin-bottom: 5px;
}

.stat-box p {
    color: #AAA;
    font-size: 0.9rem;
}

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.profile-section {
    background-color: #2a2a2a;
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid #FF6B35;
}

.profile-section h2 {
    color: #FF6B35;
    margin-bottom: 20px;
    font-size: 1.3rem;
}

.photo-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.photo-card {
    position: relative;
    border-radius: 6px;
    overflow: hidden;
    cursor: pointer;
    height: 200px;
}

.photo-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}

.photo-card:hover img {
    transform: scale(1.1);
}

.photo-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
    padding: 10px;
    color: white;
}

.photo-location {
    font-weight: bold;
    color: #FF6B35;
    margin: 0;
}

.photo-date {
    color: #AAA;
    font-size: 0.85rem;
    margin: 2px 0;
}

.photo-likes {
    color: #FFB366;
    margin: 2px 0;
    font-size: 0.9rem;
}

.ratings-list {
    max-height: 600px;
    overflow-y: auto;
}

.rating-card {
    background-color: #1a1a1a;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 10px;
    border-left: 3px solid #FF6B35;
}

.rating-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.location-link {
    color: #FF6B35;
    font-weight: bold;
}

.rating-stars {
    color: #FFB366;
    font-weight: bold;
}

.rating-comment {
    color: #E8E8E8;
    margin: 8px 0;
    font-size: 0.95rem;
}

.rating-date {
    color: #666;
    font-size: 0.8rem;
    margin: 0;
}

@media (max-width: 1024px) {
    .profile-header {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .profile-stats {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .profile-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .profile-stats {
        grid-template-columns: 1fr;
    }
    
    .photo-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>