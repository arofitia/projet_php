<?php
session_start();
require_once 'config/database.php';

// Rediriger vers login si pas connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Accueil - Gestion de Scolarité';
$db = Database::getInstance()->getConnection();

// Statistiques générales
try {
    // Nombre total d'étudiants
    $stmt = $db->query("SELECT COUNT(*) as total FROM eleve");
    $totalEtudiants = $stmt->fetch()['total'];
    
    // Nombre d'enseignants
    $stmt = $db->query("SELECT COUNT(*) as total FROM prof");
    $totalEnseignants = $stmt->fetch()['total'];
    
    // Nombre de classes
    $stmt = $db->query("SELECT COUNT(*) as total FROM classe");
    $totalClasses = $stmt->fetch()['total'];
    
    // Nombre de stages en cours
    $stmt = $db->query("SELECT COUNT(*) as total FROM stage");
    $totalStages = $stmt->fetch()['total'];
    
    // Répartition par filière
    $stmt = $db->query("
        SELECT c.nom as filiere, COUNT(e.numel) as nombre
        FROM classe c
        LEFT JOIN eleve e ON c.codecl = e.codecl
        GROUP BY c.nom, c.promotion
        ORDER BY c.nom
    ");
    $repartitionFiliere = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
}

include 'includes/header.php';
?>

<div class="container">
    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-tachometer-alt"></i> Tableau de Bord</h2>
        </div>
        <div class="card-body">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalEtudiants; ?></div>
                    <div class="stat-label">Étudiants</div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #27ae60, #2c3e50);">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalEnseignants; ?></div>
                    <div class="stat-label">Enseignants</div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #f39c12, #2c3e50);">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalClasses; ?></div>
                    <div class="stat-label">Classes</div>
                </div>
                
                <div class="stat-card" style="background: linear-gradient(135deg, #e74c3c, #2c3e50);">
                    <div class="stat-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="stat-number"><?php echo $totalStages; ?></div>
                    <div class="stat-label">Stages</div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-pie"></i> Répartition par Filière et Promotion</h2>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="filiereChart" width="400" height="200"></canvas>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Filière</th>
                            <th>Nombre d'étudiants</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($repartitionFiliere as $filiere): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($filiere['filiere']); ?></td>
                            <td>
                                <span class="badge"><?php echo $filiere['nombre']; ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-bullhorn"></i> Accès rapide</h2>
        </div>
        <div class="card-body">
            <div class="stats-grid">
                <a href="etudiants.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-graduate"></i> Gérer les Étudiants
                </a>
                <a href="enseignants.php" class="btn btn-success btn-lg">
                    <i class="fas fa-chalkboard-teacher"></i> Gérer les Enseignants
                </a>
                <a href="classes.php" class="btn btn-warning btn-lg">
                    <i class="fas fa-users"></i> Gérer les Classes
                </a>
                <a href="stages.php" class="btn btn-info btn-lg">
                    <i class="fas fa-briefcase"></i> Gérer les Stages
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Graphique de répartition par filière
const ctx = document.getElementById('filiereChart').getContext('2d');
const filiereData = <?php echo json_encode($repartitionFiliere); ?>;

const labels = filiereData.map(item => item.filiere);
const data = filiereData.map(item => parseInt(item.nombre));

new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: labels,
        datasets: [{
            data: data,
            backgroundColor: [
                '#3498db',
                '#27ae60',
                '#f39c12',
                '#e74c3c',
                '#9b59b6',
                '#1abc9c'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
            },
            title: {
                display: true,
                text: 'Répartition des étudiants par filière'
            }
        }
    }
});
</script>

<style>
.badge {
    background-color: #3498db;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: bold;
}

.chart-container {
    position: relative;
    height: 300px;
    margin-bottom: 2rem;
}
</style>

<?php include 'includes/footer.php'; ?>