<?php
session_start();
include 'config/config.php';
include 'config/db.php';

// If already logged in, redirect to home
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Benutzername und Passwort sind erforderlich';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = $user['is_admin'];
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Ungültiger Benutzername oder Passwort';
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="auth-box">
            <h1>Anmelden</h1>
            <p class="auth-subtitle">Willkommen bei F18Zone</p>
            
            <?php if ($error): ?>
                <div class="error-message">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="username">Benutzername oder E-Mail</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="password">Passwort</label>
                    <input type="password" id="password" name="password" required>
                </div>

                <button type="submit" class="btn-primary">Anmelden</button>
            </form>

            <p class="auth-footer">Sie haben noch kein Konto? <a href="register.php">Jetzt registrieren</a></p>
        </div>
    </div>
</div>

<style>
.auth-container {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: calc(100vh - 200px);
    padding: 40px 20px;
}

.auth-box {
    background-color: #2a2a2a;
    padding: 40px;
    border-radius: 8px;
    border: 2px solid #FF6B35;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 10px 40px rgba(255, 107, 53, 0.2);
}

.auth-box h1 {
    color: #FF6B35;
    text-align: center;
    margin-bottom: 10px;
    font-size: 2rem;
}

.auth-subtitle {
    text-align: center;
    color: #AAA;
    margin-bottom: 30px;
}

.error-message {
    background-color: rgba(255, 0, 0, 0.1);
    border: 2px solid #ff0000;
    padding: 12px;
    border-radius: 6px;
    margin-bottom: 20px;
    color: #ff6666;
    text-align: center;
}

.auth-form {
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    color: #FF6B35;
    font-weight: bold;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 12px;
    background-color: #1a1a1a;
    color: #E8E8E8;
    border: 1px solid #FF6B35;
    border-radius: 6px;
    font-size: 1rem;
}

.form-group input:focus {
    outline: none;
    box-shadow: 0 0 10px rgba(255, 107, 53, 0.5);
}

.btn-primary {
    width: 100%;
    padding: 12px;
    background-color: #FF6B35;
    color: #1a1a1a;
    border: none;
    border-radius: 6px;
    font-weight: bold;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-primary:hover {
    background-color: #FF8555;
    transform: translateY(-2px);
}

.auth-footer {
    text-align: center;
    color: #AAA;
    margin-top: 20px;
}

.auth-footer a {
    color: #FF6B35;
    font-weight: bold;
}
</style>

<?php include 'includes/footer.php'; ?>