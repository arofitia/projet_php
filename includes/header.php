<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Gestion de Scolarité'; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><i class="fas fa-graduation-cap"></i> Gestion de Scolarité</h1>
                </div>
                <?php if(isset($_SESSION['user_id'])): ?>
                <div class="user-info">
                    <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="btn btn-danger btn-sm"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if(isset($_SESSION['user_id'])): ?>
    <nav class="navbar">
        <div class="container">
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-home"></i> Accueil
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a href="#" class="nav-link dropdown-toggle">
                        <i class="fas fa-user-graduate"></i> Étudiants <i class="fas fa-chevron-down"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="etudiants.php?filiere=GI">GI - Génie Informatique</a></li>
                        <li><a href="etudiants.php?filiere=TM">TM - Techniques de Management</a></li>
                        <li><a href="etudiants.php?filiere=GRH">GRH - Gestion Ressources Humaines</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a href="etudiants.php">Tous les étudiants</a></li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a href="enseignants.php" class="nav-link">
                        <i class="fas fa-chalkboard-teacher"></i> Enseignants
                    </a>
                </li>
                <li class="nav-item">
                    <a href="classes.php" class="nav-link">
                        <i class="fas fa-users"></i> Classes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="stages.php" class="nav-link">
                        <i class="fas fa-briefcase"></i> Stages
                    </a>
                </li>
                <li class="nav-item">
                    <a href="matieres.php" class="nav-link">
                        <i class="fas fa-book"></i> Matières
                    </a>
                </li>
                <li class="nav-item">
                    <a href="diplomes.php" class="nav-link">
                        <i class="fas fa-certificate"></i> Diplômes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="enseignements.php" class="nav-link">
                        <i class="fas fa-calendar-alt"></i> Enseignements
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    <?php endif; ?>

    <main class="main-content">