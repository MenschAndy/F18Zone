<?php
// Database Connection using PDO

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        )
    );
} catch (PDOException $e) {
    die('Database Connection Error: ' . $e->getMessage());
}

// Initialize tables on first run (checks if tables exist first)
function initializeTables() {
    global $pdo;
    
    try {
        // Check if users table exists
        $stmt = $pdo->query("SELECT 1 FROM users LIMIT 1");
    } catch (PDOException $e) {
        // Tables don't exist, create them
        $sql = file_get_contents(__DIR__ . '/database.sql');
        $pdo->exec($sql);
    }
}

initializeTables();
?>
