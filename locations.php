<?php
session_start();
include 'config/config.php';
include 'config/db.php';
include 'includes/header.php';

// Get filter parameters
$category = isset($_GET['category']) ? $_GET['category'] : '';
$difficulty = isset($_GET['difficulty']) ? $_GET['difficulty'] : '';
$region = isset($_GET['region']) ? $_GET['region'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'created_at';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * ITEMS_PER_PAGE;

// Build query
$where = array('1=1');
$params = array();

if (!empty($category)) {
    $where[] = 'category = ?';
    $params[] = $category;
}

if (!empty($difficulty)) {
    $where[] = 'difficulty = ?';
    $params[] = $difficulty;
}

if (!empty($search)) {
    $where[] = '(name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$whereClause = implode(' AND ', $where);

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM locations WHERE $whereClause");
$countStmt->execute($params);
$total = $countStmt->fetch()[0];
$pages = ceil($total / ITEMS_PER_PAGE);

// Get locations
$orderBy = 'created_at DESC';
if ($sort == 'rating') $orderBy = 'rating DESC';
if ($sort == 'visits') $orderBy = 'visits DESC';
if ($sort == 'name') $orderBy = 'name ASC';

$stmt = $pdo->prepare("SELECT * FROM locations WHERE $whereClause ORDER BY $orderBy LIMIT ? OFFSET ?");
$params[] = ITEMS_PER_PAGE;
$params[] = $offset;
$stmt->execute($params);
$locations = $stmt->fetchAll();
?>

<div class="container">
    <div class="three-column-layout">
        <!-- LEFT SIDEBAR -->
        <div class="left-sidebar">
            <?php include 'includes/left-sidebar.php'; ?>
            
            <div class="sidebar-box">
                <h3>🔍 Erweiterte Suche</h3>
                <form method="GET" class="search-form">
                    <div class="form-group">
                        <input type="text" name="search" placeholder="Location suchen..." 
                               value="<?php echo htmlspecialchars($search); ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <select name="category" class="form-input">
                            <option value="">Alle Kategorien</option>
                            <option value="fabrik" <?php echo $category == 'fabrik' ? 'selected' : ''; ?>>Fabriken</option>
                            <option value="hospital" <?php echo $category == 'hospital' ? 'selected' : ''; ?>>Krankenhäuser</option>
                            <option value="military" <?php echo $category == 'military' ? 'selected' : ''; ?>>Militär</option>
                            <option value="mansion" <?php echo $category == 'mansion' ? 'selected' : ''; ?>>Villen</option>
                            <option value="amusement" <?php echo $category == 'amusement' ? 'selected' : ''; ?>>Freizeitparks</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <select name="difficulty" class="form-input">
                            <option value="">Alle Schwierigkeitsgrade</option>
                            <option value="easy" <?php echo $difficulty == 'easy' ? 'selected' : ''; ?>>Einfach</option>
                            <option value="medium" <?php echo $difficulty == 'medium' ? 'selected' : ''; ?>>Mittel</option>
                            <option value="hard" <?php echo $difficulty == 'hard' ? 'selected' : ''; ?>>Schwer</option>
                            <option value="extreme" <?php echo $difficulty == 'extreme' ? 'selected' : ''; ?>>Extrem</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <select name="sort" class="form-input">
                            <option value="created_at" <?php echo $sort == 'created_at' ? 'selected' : ''; ?>>Neueste</option>
                            <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                            <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Bewertung</option>
                            <option value="visits" <?php echo $sort == 'visits' ? 'selected' : ''; ?>>Beliebteste</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">🔍 Suchen</button>
                </form>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <h1>📍 Lost Place Locations</h1>
            <p class="results-info"><?php echo $total; ?> Location(en) gefunden</p>
            
            <?php if (!empty($locations)): ?>
                <div class="locations-grid">
                    <?php foreach($locations as $loc): ?>
                        <div class="location-card">
                            <img src="<?php echo htmlspecialchars($loc['image'] ?? 'assets/placeholder.png'); ?>" 
                                 alt="<?php echo htmlspecialchars($loc['name']); ?>">
                            <h3><?php echo htmlspecialchars($loc['name']); ?></h3>
                            <p class="difficulty">Schwierigkeit: <span class="level-<?php echo $loc['difficulty']; ?>"><?php echo ucfirst($loc['difficulty']); ?></span></p>
                            <p class="category">📂 <?php echo htmlspecialchars($loc['category']); ?></p>
                            <p class="stats">⭐ <?php echo number_format($loc['rating'], 1); ?> | 👁️ <?php echo $loc['visits']; ?> Besuche</p>
                            <p class="description"><?php echo htmlspecialchars(substr($loc['description'], 0, 80)); ?>...</p>
                            <a href="location-detail.php?id=<?php echo $loc['id']; ?>" class="btn-details">Details anzeigen</a>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- PAGINATION -->
                <?php if ($pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="locations.php?page=1<?php echo $category ? '&category=' . $category : ''; ?><?php echo $difficulty ? '&difficulty=' . $difficulty : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="page-link">« Erste</a>
                            <a href="locations.php?page=<?php echo $page - 1; ?><?php echo $category ? '&category=' . $category : ''; ?><?php echo $difficulty ? '&difficulty=' . $difficulty : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="page-link">‹ Zurück</a>
                        <?php endif; ?>
                        
                        <span class="page-info">Seite <?php echo $page; ?> von <?php echo $pages; ?></span>
                        
                        <?php if ($page < $pages): ?>
                            <a href="locations.php?page=<?php echo $page + 1; ?><?php echo $category ? '&category=' . $category : ''; ?><?php echo $difficulty ? '&difficulty=' . $difficulty : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="page-link">Weiter ›</a>
                            <a href="locations.php?page=<?php echo $pages; ?><?php echo $category ? '&category=' . $category : ''; ?><?php echo $difficulty ? '&difficulty=' . $difficulty : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" class="page-link">Letzte »</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-results">
                    <p>❌ Keine Locations gefunden</p>
                    <a href="locations.php" class="btn-primary">Alle Locations anzeigen</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT SIDEBAR -->
        <div class="right-sidebar">
            <?php include 'includes/right-sidebar.php'; ?>
        </div>
    </div>
</div>

<style>
.results-info {
    color: #FF6B35;
    font-weight: bold;
    margin-bottom: 20px;
}

.search-form .form-group {
    margin-bottom: 15px;
}

.form-input {
    width: 100%;
    padding: 10px;
    background-color: #1a1a1a;
    color: #E8E8E8;
    border: 1px solid #FF6B35;
    border-radius: 4px;
    font-size: 0.95rem;
}

.form-input:focus {
    outline: none;
    box-shadow: 0 0 10px rgba(255, 107, 53, 0.5);
}

.category {
    color: #FFB366;
    font-size: 0.9rem;
    margin: 5px 0;
}

.stats {
    color: #AAA;
    font-size: 0.85rem;
    margin: 8px 0;
}

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 40px;
    padding: 20px;
    background-color: #2a2a2a;
    border-radius: 8px;
}

.page-link {
    padding: 8px 12px;
    background-color: #FF6B35;
    color: #1a1a1a;
    border-radius: 4px;
    font-weight: bold;
    transition: all 0.3s;
}

.page-link:hover {
    background-color: #FF8555;
    transform: scale(1.05);
}

.page-info {
    color: #FF6B35;
    font-weight: bold;
}

.no-results {
    text-align: center;
    padding: 40px;
    background-color: #2a2a2a;
    border-radius: 8px;
    border-left: 4px solid #FF6B35;
}

.no-results p {
    color: #E8E8E8;
    font-size: 1.2rem;
    margin-bottom: 20px;
}
</style>

<?php include 'includes/footer.php'; ?>