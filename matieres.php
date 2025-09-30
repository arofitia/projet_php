<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Matières';
$db = Database::getInstance()->getConnection();

$message = '';
$error = '';

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                try {
                    $stmt = $db->prepare("
                        INSERT INTO matiere (nommat, codecl) 
                        VALUES (?, ?)
                    ");
                    $stmt->execute([$_POST['nom'], $_POST['classe']]);
                    $message = "Matière ajoutée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE matiere 
                        SET nommat=?, codecl=? 
                        WHERE codemat=?
                    ");
                    $stmt->execute([$_POST['nom'], $_POST['classe'], $_POST['id']]);
                    $message = "Matière modifiée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM matiere WHERE codemat = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Matière supprimée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des matières avec informations des classes
try {
    $stmt = $db->query("
        SELECT m.*, 
               c.nom as classe_nom, c.promotion,
               COUNT(DISTINCT e.numprof) as nb_profs
        FROM matiere m
        LEFT JOIN classe c ON m.codecl = c.codecl
        LEFT JOIN enseignement e ON m.codemat = e.codemat
        GROUP BY m.codemat
        ORDER BY c.nom, m.nommat
    ");
    $matieres = $stmt->fetchAll();
    
    // Récupération des classes pour les dropdowns
    $stmt = $db->query("SELECT codecl, nom, promotion FROM classe ORDER BY nom, promotion");
    $classes = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $matieres = [];
    $classes = [];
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
            <h2><i class="fas fa-book"></i> Gestion des Matières</h2>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Ajouter une matière
                </button>
            </div>
            
            <!-- Grille des matières -->
            <div class="matieres-grid">
                <?php 
                $colors = [
                    'GI' => ['#3498db', '#2980b9'],
                    'TM' => ['#27ae60', '#229954'], 
                    'GRH' => ['#f39c12', '#d68910']
                ];
                
                $currentFiliere = '';
                foreach($matieres as $matiere): 
                    $colorScheme = $colors[$matiere['classe_nom']] ?? ['#9b59b6', '#8e44ad'];
                ?>
                
                <div class="matiere-card">
                    <div class="matiere-header" style="background: linear-gradient(135deg, <?php echo $colorScheme[0]; ?>, <?php echo $colorScheme[1]; ?>);">
                        <div class="matiere-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="matiere-info">
                            <h3><?php echo htmlspecialchars($matiere['nommat']); ?></h3>
                            <p class="matiere-id">Code: <?php echo $matiere['codemat']; ?></p>
                        </div>
                    </div>
                    
                    <div class="matiere-details">
                        <div class="detail-item">
                            <i class="fas fa-graduation-cap"></i>
                            <div>
                                <strong>Filière</strong><br>
                                <?php echo htmlspecialchars($matiere['classe_nom']); ?>
                                <?php if($matiere['promotion']): ?>
                                    - <?php echo $matiere['promotion']; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="detail-item">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <div>
                                <strong>Enseignants</strong><br>
                                <span class="badge-count">
                                    <?php echo $matiere['nb_profs']; ?> enseignant<?php echo $matiere['nb_profs'] > 1 ? 's' : ''; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="matiere-actions">
                        <button class="btn btn-info btn-sm" onclick="modifierMatiere(<?php echo htmlspecialchars(json_encode($matiere)); ?>)">
                            <i class="fas fa-edit"></i> Modifier
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="supprimerMatiere(<?php echo $matiere['codemat']; ?>, '<?php echo htmlspecialchars($matiere['nommat']); ?>')">
                            <i class="fas fa-trash"></i> Supprimer
                        </button>
                    </div>
                </div>
                
                <?php endforeach; ?>
                
                <?php if(empty($matieres)): ?>
                <div class="empty-state">
                    <i class="fas fa-book" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucune matière trouvée</h3>
                    <p>Commencez par ajouter une nouvelle matière.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Section récapitulatif par filière -->
    <?php if(!empty($matieres)): ?>
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-bar"></i> Récapitulatif par filière</h2>
        </div>
        <div class="card-body">
            <?php 
            // Grouper les matières par filière
            $matieresByFiliere = [];
            foreach($matieres as $matiere) {
                $filiere = $matiere['classe_nom'] ?: 'Non assignée';
                if (!isset($matieresByFiliere[$filiere])) {
                    $matieresByFiliere[$filiere] = [];
                }
                $matieresByFiliere[$filiere][] = $matiere;
            }
            ?>
            
            <div class="recap-grid">
                <?php foreach($matieresByFiliere as $filiere => $matieresFiliere): ?>
                <div class="recap-card">
                    <div class="recap-header">
                        <h3><?php echo htmlspecialchars($filiere); ?></h3>
                        <span class="recap-count"><?php echo count($matieresFiliere); ?> matières</span>
                    </div>
                    <div class="recap-list">
                        <?php foreach($matieresFiliere as $mat): ?>
                        <div class="recap-item">
                            <i class="fas fa-circle"></i>
                            <?php echo htmlspecialchars($mat['nommat']); ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Ajouter -->
<div id="modalAjouter" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Ajouter une matière</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-group">
                <label class="form-label">Nom de la matière *</label>
                <input type="text" name="nom" class="form-control" required placeholder="Ex: Mathématiques, Programmation...">
            </div>
            <div class="form-group">
                <label class="form-label">Classe/Filière *</label>
                <select name="classe" class="form-control" required>
                    <option value="">Sélectionner une classe</option>
                    <?php foreach($classes as $classe): ?>
                        <option value="<?php echo $classe['codecl']; ?>">
                            <?php echo htmlspecialchars($classe['nom'] . ' - ' . $classe['promotion']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
            <h3>Modifier la matière</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-group">
                <label class="form-label">Nom de la matière *</label>
                <input type="text" name="nom" id="modifierNom" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Classe/Filière *</label>
                <select name="classe" id="modifierClasse" class="form-control" required>
                    <?php foreach($classes as $classe): ?>
                        <option value="<?php echo $classe['codecl']; ?>">
                            <?php echo htmlspecialchars($classe['nom'] . ' - ' . $classe['promotion']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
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
            <p>Êtes-vous sûr de vouloir supprimer la matière <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">
                <i class="fas fa-exclamation-triangle"></i> 
                Cette action supprimera également tous les enseignements et évaluations associés.
            </p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.matieres-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.matiere-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.matiere-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.matiere-header {
    color: white;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.matiere-icon {
    width: 50px;
    height: 50px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
}

.matiere-info h3 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
}

.matiere-id {
    margin: 0.3rem 0 0 0;
    opacity: 0.8;
    font-size: 0.9rem;
}

.matiere-details {
    padding: 1.5rem;
}

.detail-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #f0f0f0;
}

.detail-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.detail-item i {
    color: #3498db;
    margin-top: 0.2rem;
    width: 16px;
}

.badge-count {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.85rem;
    font-weight: 600;
}

.matiere-actions {
    padding: 1rem 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 0.5rem;
}

/* Récapitulatif */
.recap-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.recap-card {
    background: white;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    overflow: hidden;
}

.recap-header {
    background: #f8f9fa;
    padding: 1rem 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e9ecef;
}

.recap-header h3 {
    margin: 0;
    font-size: 1.1rem;
    color: #2c3e50;
}

.recap-count {
    background: #3498db;
    color: white;
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}

.recap-list {
    padding: 1rem 1.5rem;
}

.recap-item {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    margin-bottom: 0.8rem;
    color: #555;
}

.recap-item:last-child {
    margin-bottom: 0;
}

.recap-item i {
    color: #3498db;
    font-size: 0.6rem;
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
    .matieres-grid {
        grid-template-columns: 1fr;
    }
    
    .recap-grid {
        grid-template-columns: 1fr;
    }
    
    .matiere-actions {
        flex-direction: column;
    }
}
</style>

<script>
function modifierMatiere(matiere) {
    document.getElementById('modifierId').value = matiere.codemat;
    document.getElementById('modifierNom').value = matiere.nommat;
    document.getElementById('modifierClasse').value = matiere.codecl;
    
    showModal('modalModifier');
}

function supprimerMatiere(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}
</script>

<?php include 'includes/footer.php'; ?>