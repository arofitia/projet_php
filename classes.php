<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Classes';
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
                        INSERT INTO classe (nom, numprofcoord, promotion) 
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['professeur'], $_POST['promotion']
                    ]);
                    $message = "Classe ajoutée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE classe 
                        SET nom=?, numprofcoord=?, promotion=? 
                        WHERE codecl=?
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['professeur'], $_POST['promotion'], $_POST['id']
                    ]);
                    $message = "Classe modifiée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM classe WHERE codecl = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Classe supprimée avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des classes avec informations détaillées
try {
    $stmt = $db->query("
        SELECT c.*, 
               p.nom as prof_nom, p.prenom as prof_prenom,
               COUNT(e.numel) as nb_etudiants
        FROM classe c
        LEFT JOIN prof p ON c.numprofcoord = p.numprof
        LEFT JOIN eleve e ON c.codecl = e.codecl
        GROUP BY c.codecl
        ORDER BY c.nom, c.promotion DESC
    ");
    $classes = $stmt->fetchAll();
    
    // Récupération des professeurs pour les dropdowns
    $stmt = $db->query("SELECT numprof, nom, prenom FROM prof ORDER BY nom, prenom");
    $professeurs = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $classes = [];
    $professeurs = [];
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
            <h2><i class="fas fa-users"></i> Gestion des Classes</h2>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Ajouter une classe
                </button>
            </div>
            
            <!-- Grille des classes -->
            <div class="classes-grid">
                <?php 
                $colors = [
                    'GI' => ['#3498db', '#2c3e50'],
                    'TM' => ['#27ae60', '#2c3e50'], 
                    'GRH' => ['#f39c12', '#2c3e50']
                ];
                ?>
                
                <?php foreach($classes as $classe): ?>
                    <?php 
                    $colorScheme = $colors[$classe['nom']] ?? ['#9b59b6', '#2c3e50'];
                    ?>
                    <div class="classe-card">
                        <div class="classe-header" style="background: linear-gradient(135deg, <?php echo $colorScheme[0]; ?>, <?php echo $colorScheme[1]; ?>);">
                            <div class="classe-icon">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="classe-info">
                                <h3><?php echo htmlspecialchars($classe['nom']); ?></h3>
                                <p class="classe-promotion">Promotion <?php echo $classe['promotion']; ?></p>
                                <p class="classe-id">ID: <?php echo $classe['codecl']; ?></p>
                            </div>
                        </div>
                        
                        <div class="classe-details">
                            <div class="detail-section">
                                <h4><i class="fas fa-chalkboard-teacher"></i> Professeur Coordinateur</h4>
                                <p><?php 
                                    if($classe['prof_nom']) {
                                        echo htmlspecialchars($classe['prof_nom'] . ' ' . $classe['prof_prenom']);
                                    } else {
                                        echo '<em style="color: #999;">Non assigné</em>';
                                    }
                                ?></p>
                            </div>
                            
                            <div class="detail-section">
                                <h4><i class="fas fa-user-graduate"></i> Effectifs</h4>
                                <div class="effectif-badge">
                                    <?php echo $classe['nb_etudiants']; ?> étudiant<?php echo $classe['nb_etudiants'] > 1 ? 's' : ''; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="classe-actions">
                            <button class="btn btn-info btn-sm" onclick="modifierClasse(<?php echo htmlspecialchars(json_encode($classe)); ?>)">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <a href="etudiants.php?filiere=<?php echo urlencode($classe['nom']); ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-users"></i> Voir étudiants
                            </a>
                            <button class="btn btn-danger btn-sm" onclick="supprimerClasse(<?php echo $classe['codecl']; ?>, '<?php echo htmlspecialchars($classe['nom'] . ' - ' . $classe['promotion']); ?>')">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($classes)): ?>
                <div class="empty-state">
                    <i class="fas fa-users" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucune classe trouvée</h3>
                    <p>Commencez par ajouter une nouvelle classe.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajouter -->
<div id="modalAjouter" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Ajouter une classe</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Nom de la filière *</label>
                        <select name="nom" class="form-control" required>
                            <option value="">Sélectionner une filière</option>
                            <option value="GI">GI - Génie Informatique</option>
                            <option value="TM">TM - Techniques de Management</option>
                            <option value="GRH">GRH - Gestion Ressources Humaines</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Promotion *</label>
                        <input type="number" name="promotion" class="form-control" 
                               min="2000" max="2030" value="<?php echo date('Y'); ?>" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Professeur Coordinateur</label>
                <select name="professeur" class="form-control">
                    <option value="">Aucun coordinateur</option>
                    <?php foreach($professeurs as $prof): ?>
                        <option value="<?php echo $prof['numprof']; ?>">
                            <?php echo htmlspecialchars($prof['nom'] . ' ' . $prof['prenom']); ?>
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
            <h3>Modifier la classe</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Nom de la filière *</label>
                        <select name="nom" id="modifierNom" class="form-control" required>
                            <option value="GI">GI - Génie Informatique</option>
                            <option value="TM">TM - Techniques de Management</option>
                            <option value="GRH">GRH - Gestion Ressources Humaines</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Promotion *</label>
                        <input type="number" name="promotion" id="modifierPromotion" class="form-control" 
                               min="2000" max="2030" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Professeur Coordinateur</label>
                <select name="professeur" id="modifierProfesseur" class="form-control">
                    <option value="">Aucun coordinateur</option>
                    <?php foreach($professeurs as $prof): ?>
                        <option value="<?php echo $prof['numprof']; ?>">
                            <?php echo htmlspecialchars($prof['nom'] . ' ' . $prof['prenom']); ?>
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
            <p>Êtes-vous sûr de vouloir supprimer la classe <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">
                <i class="fas fa-exclamation-triangle"></i> 
                Attention : Cette action supprimera également tous les étudiants associés à cette classe.
            </p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.classes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 2rem;
}

.classe-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.classe-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.classe-header {
    color: white;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
    position: relative;
    overflow: hidden;
}

.classe-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: -50px;
    width: 100px;
    height: 100%;
    background: rgba(255,255,255,0.1);
    transform: skewX(-15deg);
}

.classe-icon {
    width: 70px;
    height: 70px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    backdrop-filter: blur(10px);
}

.classe-info h3 {
    margin: 0;
    font-size: 1.8rem;
    font-weight: 700;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.classe-promotion {
    margin: 0.3rem 0;
    opacity: 0.9;
    font-size: 1.1rem;
    font-weight: 500;
}

.classe-id {
    margin: 0;
    opacity: 0.7;
    font-size: 0.9rem;
}

.classe-details {
    padding: 2rem;
}

.detail-section {
    margin-bottom: 1.5rem;
}

.detail-section:last-child {
    margin-bottom: 0;
}

.detail-section h4 {
    color: #2c3e50;
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.8rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.detail-section h4 i {
    color: #3498db;
}

.detail-section p {
    margin: 0;
    color: #555;
    font-size: 1rem;
}

.effectif-badge {
    display: inline-block;
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.9rem;
}

.classe-actions {
    padding: 1.5rem 2rem;
    border-top: 1px solid #f0f0f0;
    background: #fafafa;
    display: flex;
    gap: 0.8rem;
    flex-wrap: wrap;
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
    .classes-grid {
        grid-template-columns: 1fr;
    }
    
    .classe-actions {
        flex-direction: column;
    }
    
    .classe-header {
        padding: 1.5rem;
    }
    
    .classe-details {
        padding: 1.5rem;
    }
}
</style>

<script>
function modifierClasse(classe) {
    document.getElementById('modifierId').value = classe.codecl;
    document.getElementById('modifierNom').value = classe.nom;
    document.getElementById('modifierPromotion').value = classe.promotion;
    document.getElementById('modifierProfesseur').value = classe.numprofcoord || '';
    
    showModal('modalModifier');
}

function supprimerClasse(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}
</script>

<?php include 'includes/footer.php'; ?>