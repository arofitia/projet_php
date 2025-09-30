<?php
session_start();
require_once 'config/database.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pseudo = trim($_POST['pseudo']);
    $password = trim($_POST['password']);
    
    if (empty($pseudo) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT * FROM login WHERE pseudo = ? AND passe = ?");
            $stmt->execute([$pseudo, $password]);
            $user = $stmt->fetch();
            
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['pseudo'];
                $_SESSION['user_type'] = $user['type'];
                $_SESSION['user_num'] = $user['Num'];
                
                header('Location: index.php');
                exit();
            } else {
                $error = 'Pseudo ou mot de passe incorrect.';
            }
        } catch(PDOException $e) {
            $error = 'Erreur de connexion à la base de données.';
        }
    }
}

$pageTitle = 'Connexion - Gestion de Scolarité';
include 'includes/header.php';
?>

<div class="container">
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-graduation-cap"></i> Gestion de Scolarité</h1>
            <p>Veuillez vous connecter pour accéder au système</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="pseudo" class="form-label">
                    <i class="fas fa-user"></i> Pseudo
                </label>
                <input type="text" id="pseudo" name="pseudo" class="form-control" 
                       value="<?php echo isset($_POST['pseudo']) ? htmlspecialchars($_POST['pseudo']) : ''; ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i> Mot de passe
                </label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </button>
        </form>
        
        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e9ecef;">
            <h3>Comptes de test :</h3>
            <ul style="color: #666; font-size: 0.9rem;">
                <li><strong>Pseudo :</strong> admin</li>
                <li><strong>Mot de passe :</strong> admin</li>
                <!--
                    <li><strong>Professeur :</strong> SNOUNI / leila</li>
                    <li><strong>Étudiant :</strong> LAGMAR / Ayoub</li>
                -->
            </ul>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>