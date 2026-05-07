<?php
session_start();
include 'config/config.php';
include 'config/db.php';
include 'includes/header.php';

// Get tab
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'explorers';

?>

<div class="container">
    <div class="three-column-layout">
        <!-- LEFT SIDEBAR -->
        <div class="left-sidebar">
            <?php include 'includes/left-sidebar.php'; ?>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <h1>🏆 Leaderboard</h1>
            <p class="subtitle">Ranking der besten Explorer und beliebtesten Locations</p>

            <!-- TAB NAVIGATION -->
            <div class="tab-navigation">
                <a href="?tab=explorers" class="tab-link <?php echo $tab == 'explorers' ? 'active' : ''; ?>">👥 Top Explorer</a>
                <a href="?tab=locations" class="tab-link <?php echo $tab == 'locations' ? 'active' : ''; ?>">📍 Top Locations</a>
            </div>

            <!-- TOP EXPLORERS -->
            <?php if ($tab == 'explorers'): ?>
                <div class="leaderboard-section">
                    <table class="leaderboard-table">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Explorer</th>
                                <th>Level</th>
                                <th>Locations</th>
                                <th>Fotos</th>
                                <th>Besuche</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("
                                SELECT 
                                    u.id, 
                                    u.username, 
                                    u.level,
                                    u.avatar,
                                    u.total_visits,
                                    COUNT(DISTINCT p.id) as photos,
                                    COUNT(DISTINCT l.id) as locations
                                FROM users u
                                LEFT JOIN photos p ON u.id = p.user_id
                                LEFT JOIN locations l ON p.location_id = l.id
                                GROUP BY u.id
                                ORDER BY u.level DESC, photos DESC
                                LIMIT 50
                            ");
                            $stmt->execute();
                            $explorers = $stmt->fetchAll();
                            
                            $rank = 1;
                            foreach($explorers as $explorer):
                            ?>
                                <tr class="rank-<?php echo $rank <= 3 ? 'top' : 'regular'; ?>">
                                    <td class="rank-badge">
                                        <?php if ($rank == 1): ?>
                                            🥇
                                        <?php elseif ($rank == 2): ?>
                                            🥈
                                        <?php elseif ($rank == 3): ?>
                                            🥉
                                        <?php else: ?>
                                            #<?php echo $rank; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="profile.php?id=<?php echo $explorer['id']; ?>" class="explorer-link">
                                            <?php echo htmlspecialchars($explorer['username']); ?>
                                        </a>
                                    </td>
                                    <td><span class="level-badge">Level <?php echo $explorer['level']; ?></span></td>
                                    <td><?php echo $explorer['locations']; ?></td>
                                    <td><?php echo $explorer['photos']; ?></td>
                                    <td><?php echo $explorer['total_visits']; ?></td>
                                </tr>
                            <?php $rank++; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- TOP LOCATIONS -->
            <?php if ($tab == 'locations'): ?>
                <div class="leaderboard-section">
                    <table class="leaderboard-table">
                        <thead>
                            <tr>
                                <th>Rang</th>
                                <th>Location</th>
                                <th>Kategorie</th>
                                <th>Bewertung</th>
                                <th>Besuche</th>
                                <th>Fotos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare("
                                SELECT 
                                    l.id,
                                    l.name,
                                    l.category,
                                    l.rating,
                                    l.visits,
                                    COUNT(p.id) as photos
                                FROM locations l
                                LEFT JOIN photos p ON l.id = p.location_id
                                GROUP BY l.id
                                ORDER BY l.visits DESC, l.rating DESC
                                LIMIT 50
                            ");
                            $stmt->execute();
                            $top_locations = $stmt->fetchAll();
                            
                            $rank = 1;
                            foreach($top_locations as $loc):
                            ?>
                                <tr class="rank-<?php echo $rank <= 3 ? 'top' : 'regular'; ?>">
                                    <td class="rank-badge">
                                        <?php if ($rank == 1): ?>
                                            🥇
                                        <?php elseif ($rank == 2): ?>
                                            🥈
                                        <?php elseif ($rank == 3): ?>
                                            🥉
                                        <?php else: ?>
                                            #<?php echo $rank; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="location-detail.php?id=<?php echo $loc['id']; ?>" class="location-link">
                                            <?php echo htmlspecialchars($loc['name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($loc['category']); ?></td>
                                    <td><span class="rating-badge">⭐ <?php echo number_format($loc['rating'], 1); ?></span></td>
                                    <td><?php echo $loc['visits']; ?></td>
                                    <td><?php echo $loc['photos']; ?></td>
                                </tr>
                            <?php $rank++; endforeach; ?>
                        </tbody>
                    </table>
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
.subtitle {
    color: #FF6B35;
    font-size: 1.1rem;
    margin-bottom: 20px;
}

.tab-navigation {
    display: flex;
    gap: 10px;
    margin-bottom: 30px;
    border-bottom: 2px solid #333;
}

.tab-link {
    padding: 12px 20px;
    color: #E8E8E8;
    border-bottom: 3px solid transparent;
    transition: all 0.3s;
    cursor: pointer;
}

.tab-link:hover {
    color: #FF6B35;
}

.tab-link.active {
    color: #FF6B35;
    border-bottom-color: #FF6B35;
}

.leaderboard-section {
    margin-top: 20px;
}

.leaderboard-table {
    width: 100%;
    border-collapse: collapse;
    background-color: #1a1a1a;
}

.leaderboard-table thead {
    background-color: #FF6B35;
    color: #1a1a1a;
}

.leaderboard-table th,
.leaderboard-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #333;
}

.leaderboard-table tr:hover {
    background-color: #2a2a2a;
}

.leaderboard-table tr.rank-top {
    background-color: rgba(255, 107, 53, 0.1);
}

.rank-badge {
    font-size: 1.2rem;
    font-weight: bold;
    text-align: center;
    color: #FF6B35;
}

.explorer-link,
.location-link {
    color: #FF6B35;
    font-weight: bold;
    transition: all 0.3s;
}

.explorer-link:hover,
.location-link:hover {
    color: #FF8555;
    text-decoration: underline;
}

.level-badge {
    background-color: #FF6B35;
    color: #1a1a1a;
    padding: 4px 8px;
    border-radius: 4px;
    font-weight: bold;
    font-size: 0.85rem;
}

.rating-badge {
    color: #FFB366;
    font-weight: bold;
}

@media (max-width: 768px) {
    .leaderboard-table th,
    .leaderboard-table td {
        padding: 10px 5px;
        font-size: 0.9rem;
    }
}
</style>

<?php include 'includes/footer.php'; ?>