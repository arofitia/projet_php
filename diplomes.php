<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Diplômes';
$db = Database::getInstance()->getConnection();

$message = '';
$error = '';

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                try {
                    $stmt = $db->prepare("INSERT INTO diplome (titre_dip) VALUES (?)");
                    $stmt->execute([$_POST['titre']]);
                    $message = "Diplôme ajouté avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("UPDATE diplome SET titre_dip=? WHERE numdip=?");
                    $stmt->execute([$_POST['titre'], $_POST['id']]);
                    $message = "Diplôme modifié avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM diplome WHERE numdip = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Diplôme supprimé avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des diplômes avec statistiques
try {
    $stmt = $db->query("
        SELECT d.*, 
               COUNT(ed.id) as nb_etudiants,
               AVG(ed.note) as note_moyenne
        FROM diplome d
        LEFT JOIN eleve_diplome ed ON d.numdip = ed.numdip
        GROUP BY d.numdip
        ORDER BY d.titre_dip
    ");
    $diplomes = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $diplomes = [];
}

include 'includes/header.php';
?>

<div class="container">
    <?php if($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-certificate"></i> Gestion des Diplômes</h2>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Ajouter un diplôme
                </button>
            </div>
            
            <!-- Grille des diplômes -->
            <div class="diplomes-grid">
                <?php foreach($diplomes as $index => $diplome): ?>
                    <?php 
                    // Couleurs alternées pour les diplômes
                    $colors = [
                        ['#3498db', '#2980b9'], // Bleu
                        ['#27ae60', '#229954'], // Vert
                        ['#f39c12', '#d68910'], // Orange
                        ['#e74c3c', '#c0392b'], // Rouge
                        ['#9b59b6', '#8e44ad'], // Violet
                        ['#1abc9c', '#16a085']  // Turquoise
                    ];
                    $colorScheme = $colors[$index % count($colors)];
                    ?>
                    
                    <div class="diplome-card">
                        <div class="diplome-header" style="background: linear-gradient(135deg, <?php echo $colorScheme[0]; ?>, <?php echo $colorScheme[1]; ?>);">
                            <div class="diplome-icon">
                                <i class="fas fa-medal"></i>
                            </div>
                            <div class="diplome-info">
                                <h3><?php echo htmlspecialchars($diplome['titre_dip']); ?></h3>
                                <p class="diplome-id">ID: <?php echo $diplome['numdip']; ?></p>
                            </div>
                        </div>
                        
                        <div class="diplome-stats">
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-number"><?php echo $diplome['nb_etudiants']; ?></div>
                                    <div class="stat-label">Diplômés</div>
                                </div>
                            </div>
                            
                            <div class="stat-item">
                                <div class="stat-icon">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <div class="stat-content">
                                    <div class="stat-number">
                                        <?php 
                                        if($diplome['note_moyenne']) {
                                            echo number_format($diplome['note_moyenne'], 2);
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </div>
                                    <div class="stat-label">Note moyenne</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="diplome-actions">
                            <button class="btn btn-info btn-sm" onclick="modifierDiplome(<?php echo htmlspecialchars(json_encode($diplome)); ?>)">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-primary btn-sm" onclick="voirDiplomes(<?php echo $diplome['numdip']; ?>)">
                                <i class="fas fa-eye"></i> Voir détails
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="supprimerDiplome(<?php echo $diplome['numdip']; ?>, '<?php echo htmlspecialchars($diplome['titre_dip']); ?>')">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($diplomes)): ?>
                <div class="empty-state">
                    <i class="fas fa-certificate" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucun diplôme trouvé</h3>
                    <p>Commencez par ajouter un nouveau diplôme.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Section des diplômes les plus populaires -->
    <?php if(!empty($diplomes)): ?>
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-trophy"></i> Statistiques des diplômes</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Diplôme</th>
                            <th>Nombre de diplômés</th>
                            <th>Note moyenne</th>
                            <th>Popularité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Trier par nombre d'étudiants décroissant
                        usort($diplomes, function($a, $b) {
                            return $b['nb_etudiants'] - $a['nb_etudiants'];
                        });
                        
                        $maxEtudiants = max(array_column($diplomes, 'nb_etudiants'));
                        $maxEtudiants = $maxEtudiants > 0 ? $maxEtudiants : 1;
                        
                        foreach($diplomes as $diplome): 
                            $popularite = $maxEtudiants > 0 ? ($diplome['nb_etudiants'] / $maxEtudiants * 100) : 0;
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($diplome['titre_dip']); ?></strong>
                            </td>
                            <td>
                                <span class="badge badge-primary"><?php echo $diplome['nb_etudiants']; ?></span>
                            </td>
                            <td>
                                <?php if($diplome['note_moyenne']): ?>
                                    <span class="note-badge <?php echo $diplome['note_moyenne'] >= 14 ? 'excellent' : ($diplome['note_moyenne'] >= 12 ? 'bien' : 'moyen'); ?>">
                                        <?php echo number_format($diplome['note_moyenne'], 2); ?>/20
                                    </span>
                                <?php else: ?>
                                    <em style="color: #999;">Aucune note</em>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $popularite; ?>%"></div>
                                </div>
                                <small><?php echo number_format($popularite, 1); ?>%</small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Ajouter -->
<div id="modalAjouter" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Ajouter un diplôme</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-group">
                <label class="form-label">Titre du diplôme *</label>
                <input type="text" name="titre" class="form-control" required placeholder="Ex: DUT_GI, Licence Pro, Master...">
                <small style="color: #666; font-size: 0.9rem;">
                    Utilisez des abréviations claires (ex: DUT_GI, LP_DEV, MASTER_INFO)
                </small>
            </div>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalAjouter')">Annuler</button>
                <button type="submit" class="btn btn-success">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier -->
<div id="modalModifier" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Modifier le diplôme</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-group">
                <label class="form-label">Titre du diplôme *</label>
                <input type="text" name="titre" id="modifierTitre" class="form-control" required>
            </div>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalModifier')">Annuler</button>
                <button type="submit" class="btn btn-info">Modifier</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Supprimer -->
<div id="modalSupprimer" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirmer la suppression</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id" id="supprimerId">
            <p>Êtes-vous sûr de vouloir supprimer le diplôme <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">
                <i class="fas fa-exclamation-triangle"></i> 
                Cette action supprimera également tous les diplômes obtenus par les étudiants.
            </p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.diplomes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.diplome-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.diplome-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.diplome-header {
    color: white;
    padding: 2rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
    overflow: hidden;
}

.diplome-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -20px;
    width: 100px;
    height: 200%;
    background: rgba(255,255,255,0.1);
    transform: rotate(15deg);
}

.diplome-icon {
    width: 60px;
    height: 60px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    z-index: 1;
}

.diplome-info h3 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    z-index: 1;
}

.diplome-id {
    margin: 0.3rem 0 0 0;
    opacity: 0.8;
    font-size: 0.9rem;
    z-index: 1;
}

.diplome-stats {
    padding: 1.5rem;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    background: #f8f9fa;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}

.stat-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
    line-height: 1;
}

.stat-label {
    font-size: 0.85rem;
    color: #666;
}

.diplome-actions {
    padding: 1rem 1.5rem;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

/* Badges et barres de progression */
.badge {
    padding: 0.4rem 0.8rem;
    border-radius: 15px;
    font-weight: 600;
    font-size: 0.85rem;
}

.badge-primary {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
}

.note-badge {
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-weight: 600;
    font-size: 0.85rem;
    color: white;
}

.note-badge.excellent {
    background: linear-gradient(135deg, #27ae60, #229954);
}

.note-badge.bien {
    background: linear-gradient(135deg, #f39c12, #d68910);
}

.note-badge.moyen {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
}

.progress {
    background: #e9ecef;
    border-radius: 10px;
    height: 8px;
    overflow: hidden;
    margin-bottom: 0.3rem;
}

.progress-bar {
    background: linear-gradient(135deg, #3498db, #2980b9);
    height: 100%;
    transition: width 0.3s ease;
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 4rem 2rem;
    color: #666;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #333;
}

@media (max-width: 768px) {
    .diplomes-grid {
        grid-template-columns: 1fr;
    }
    
    .diplome-actions {
        flex-direction: column;
    }
    
    .diplome-stats {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function modifierDiplome(diplome) {
    document.getElementById('modifierId').value = diplome.numdip;
    document.getElementById('modifierTitre').value = diplome.titre_dip;
    showModal('modalModifier');
}

function supprimerDiplome(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}

function voirDiplomes(diplomeId) {
    // Ici vous pourriez rediriger vers une page de détails
    alert('Fonctionnalité à implémenter : voir les détails du diplôme #' + diplomeId);
}
</script>

<?php include 'includes/footer.php'; ?>