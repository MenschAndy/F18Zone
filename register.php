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
$success = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Alle Felder sind erforderlich';
    } elseif (strlen($username) < 3) {
        $error = 'Benutzername muss mindestens 3 Zeichen lang sein';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ungültige E-Mail-Adresse';
    } elseif (strlen($password) < 6) {
        $error = 'Passwort muss mindestens 6 Zeichen lang sein';
    } elseif ($password !== $password_confirm) {
        $error = 'Passwörter stimmen nicht überein';
    } else {
        // Check if username/email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error = 'Benutzername oder E-Mail existiert bereits';
        } else {
            // Create user
            $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_COST]);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$username, $email, $hashed_password])) {
                $success = true;
            } else {
                $error = 'Fehler bei der Registrierung. Bitte versuchen Sie es später erneut.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="auth-container">
        <div class="auth-box">
            <h1>Registrierung</h1>
            <p class="auth-subtitle">Werden Sie Mitglied der F18Zone Community</p>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <h3>✓ Registrierung erfolgreich!</h3>
                    <p>Ihr Konto wurde erstellt. <a href="login.php">Jetzt anmelden</a></p>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="error-message">❌ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="username">Benutzername</label>
                        <input type="text" id="username" name="username" required 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">E-Mail</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Passwort</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <div class="form-group">
                        <label for="password_confirm">Passwort wiederholen</label>
                        <input type="password" id="password_confirm" name="password_confirm" required>
                    </div>

                    <button type="submit" class="btn-primary">Registrieren</button>
                </form>

                <p class="auth-footer">Sie haben bereits ein Konto? <a href="login.php">Jetzt anmelden</a></p>
            <?php endif; ?>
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

.success-message {
    background-color: rgba(0, 255, 0, 0.1);
    border: 2px solid #00ff00;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}

.success-message h3 {
    color: #00ff00;
    margin: 0 0 10px;
}

.success-message a {
    color: #FF6B35;
    font-weight: bold;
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