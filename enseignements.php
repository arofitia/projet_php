<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Enseignements';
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
                        INSERT INTO enseignement (codecl, codemat, numprof, numsem) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['classe'], $_POST['matiere'], $_POST['professeur'], $_POST['semestre']
                    ]);
                    $message = "Enseignement ajouté avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE enseignement 
                        SET codecl=?, codemat=?, numprof=?, numsem=? 
                        WHERE id=?
                    ");
                    $stmt->execute([
                        $_POST['classe'], $_POST['matiere'], $_POST['professeur'], 
                        $_POST['semestre'], $_POST['id']
                    ]);
                    $message = "Enseignement modifié avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM enseignement WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Enseignement supprimé avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des enseignements avec toutes les informations
try {
    $stmt = $db->query("
        SELECT e.*, 
               c.nom as classe_nom, c.promotion,
               m.nommat as matiere_nom,
               p.nom as prof_nom, p.prenom as prof_prenom,
               s.date_debut as sem_debut, s.date_fin as sem_fin
        FROM enseignement e
        LEFT JOIN classe c ON e.codecl = c.codecl
        LEFT JOIN matiere m ON e.codemat = m.codemat
        LEFT JOIN prof p ON e.numprof = p.numprof
        LEFT JOIN semestre s ON e.numsem = s.numsem
        ORDER BY c.nom, e.numsem, m.nommat
    ");
    $enseignements = $stmt->fetchAll();
    
    // Récupération des données pour les dropdowns
    $stmt = $db->query("SELECT codecl, nom, promotion FROM classe ORDER BY nom, promotion");
    $classes = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT codemat, nommat FROM matiere ORDER BY nommat");
    $matieres = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT numprof, nom, prenom FROM prof ORDER BY nom, prenom");
    $professeurs = $stmt->fetchAll();
    
    $stmt = $db->query("SELECT numsem, date_debut, date_fin FROM semestre ORDER BY date_debut DESC");
    $semestres = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $enseignements = [];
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
            <h2><i class="fas fa-calendar-alt"></i> Gestion des Enseignements</h2>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Programmer un enseignement
                </button>
            </div>
            
            <!-- Planning des enseignements -->
            <div class="enseignements-container">
                <?php 
                // Grouper par classe et semestre
                $enseignementsByClasse = [];
                foreach($enseignements as $ens) {
                    $key = $ens['classe_nom'] . ' - ' . $ens['promotion'] . ' (Semestre ' . $ens['numsem'] . ')';
                    if (!isset($enseignementsByClasse[$key])) {
                        $enseignementsByClasse[$key] = [];
                    }
                    $enseignementsByClasse[$key][] = $ens;
                }
                ?>
                
                <?php foreach($enseignementsByClasse as $groupeNom => $enseignementsGroupe): ?>
                <div class="classe-section">
                    <h3 class="section-title">
                        <i class="fas fa-users"></i> <?php echo htmlspecialchars($groupeNom); ?>
                    </h3>
                    
                    <div class="enseignements-grid">
                        <?php foreach($enseignementsGroupe as $enseignement): ?>
                        <div class="enseignement-card">
                            <div class="enseignement-header">
                                <div class="matiere-info">
                                    <h4><?php echo htmlspecialchars($enseignement['matiere_nom'] ?: 'Matière inconnue'); ?></h4>
                                    <span class="enseignement-id">ID: <?php echo $enseignement['id']; ?></span>
                                </div>
                            </div>
                            
                            <div class="enseignement-content">
                                <div class="info-item">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                    <div>
                                        <strong>Professeur</strong><br>
                                        <?php 
                                        if($enseignement['prof_nom']) {
                                            echo htmlspecialchars($enseignement['prof_nom'] . ' ' . $enseignement['prof_prenom']);
                                        } else {
                                            echo '<em style="color: #999;">Non assigné</em>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="info-item">
                                    <i class="fas fa-calendar"></i>
                                    <div>
                                        <strong>Période</strong><br>
                                        <?php if($enseignement['sem_debut'] && $enseignement['sem_fin']): ?>
                                            <?php echo htmlspecialchars($enseignement['sem_debut']); ?> au 
                                            <?php echo htmlspecialchars($enseignement['sem_fin']); ?>
                                        <?php else: ?>
                                            <em style="color: #999;">Dates non définies</em>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="enseignement-actions">
                                <button class="btn btn-info btn-sm" onclick="modifierEnseignement(<?php echo htmlspecialchars(json_encode($enseignement)); ?>)">
                                    <i class="fas fa-edit"></i> Modifier
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="supprimerEnseignement(<?php echo $enseignement['id']; ?>, '<?php echo htmlspecialchars($enseignement['matiere_nom']); ?>')">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if(empty($enseignements)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-alt" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucun enseignement programmé</h3>
                    <p>Commencez par programmer un nouvel enseignement.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Résumé statistique -->
    <?php if(!empty($enseignements)): ?>
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-chart-pie"></i> Résumé des enseignements</h2>
        </div>
        <div class="card-body">
            <div class="stats-summary">
                <?php
                $totalEnseignements = count($enseignements);
                $professeurs_actifs = array_unique(array_filter(array_column($enseignements, 'numprof')));
                $classes_actives = array_unique(array_filter(array_column($enseignements, 'codecl')));
                $matieres_enseignees = array_unique(array_filter(array_column($enseignements, 'codemat')));
                ?>
                
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <div class="summary-content">
                        <div class="summary-number"><?php echo $totalEnseignements; ?></div>
                        <div class="summary-label">Enseignements total</div>
                    </div>
                </div>
                
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="summary-content">
                        <div class="summary-number"><?php echo count($professeurs_actifs); ?></div>
                        <div class="summary-label">Professeurs actifs</div>
                    </div>
                </div>
                
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="summary-content">
                        <div class="summary-number"><?php echo count($classes_actives); ?></div>
                        <div class="summary-label">Classes concernées</div>
                    </div>
                </div>
                
                <div class="summary-item">
                    <div class="summary-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="summary-content">
                        <div class="summary-number"><?php echo count($matieres_enseignees); ?></div>
                        <div class="summary-label">Matières enseignées</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Ajouter -->
<div id="modalAjouter" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Programmer un enseignement</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Classe *</label>
                        <select name="classe" class="form-control" required>
                            <option value="">Sélectionner une classe</option>
                            <?php foreach($classes as $classe): ?>
                                <option value="<?php echo $classe['codecl']; ?>">
                                    <?php echo htmlspecialchars($classe['nom'] . ' - ' . $classe['promotion']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Semestre *</label>
                        <select name="semestre" class="form-control" required>
                            <option value="">Sélectionner un semestre</option>
                            <?php foreach($semestres as $semestre): ?>
                                <option value="<?php echo $semestre['numsem']; ?>">
                                    Semestre <?php echo $semestre['numsem']; ?>
                                    <?php if($semestre['date_debut'] && $semestre['date_fin']): ?>
                                        (<?php echo htmlspecialchars($semestre['date_debut'] . ' - ' . $semestre['date_fin']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Matière *</label>
                        <select name="matiere" class="form-control" required>
                            <option value="">Sélectionner une matière</option>
                            <?php foreach($matieres as $matiere): ?>
                                <option value="<?php echo $matiere['codemat']; ?>">
                                    <?php echo htmlspecialchars($matiere['nommat']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Professeur *</label>
                        <select name="professeur" class="form-control" required>
                            <option value="">Sélectionner un professeur</option>
                            <?php foreach($professeurs as $prof): ?>
                                <option value="<?php echo $prof['numprof']; ?>">
                                    <?php echo htmlspecialchars($prof['nom'] . ' ' . $prof['prenom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalAjouter')">Annuler</button>
                <button type="submit" class="btn btn-success">Programmer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Modifier -->
<div id="modalModifier" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Modifier l'enseignement</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Classe *</label>
                        <select name="classe" id="modifierClasse" class="form-control" required>
                            <?php foreach($classes as $classe): ?>
                                <option value="<?php echo $classe['codecl']; ?>">
                                    <?php echo htmlspecialchars($classe['nom'] . ' - ' . $classe['promotion']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Semestre *</label>
                        <select name="semestre" id="modifierSemestre" class="form-control" required>
                            <?php foreach($semestres as $semestre): ?>
                                <option value="<?php echo $semestre['numsem']; ?>">
                                    Semestre <?php echo $semestre['numsem']; ?>
                                    <?php if($semestre['date_debut'] && $semestre['date_fin']): ?>
                                        (<?php echo htmlspecialchars($semestre['date_debut'] . ' - ' . $semestre['date_fin']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Matière *</label>
                        <select name="matiere" id="modifierMatiere" class="form-control" required>
                            <?php foreach($matieres as $matiere): ?>
                                <option value="<?php echo $matiere['codemat']; ?>">
                                    <?php echo htmlspecialchars($matiere['nommat']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Professeur *</label>
                        <select name="professeur" id="modifierProfesseur" class="form-control" required>
                            <?php foreach($professeurs as $prof): ?>
                                <option value="<?php echo $prof['numprof']; ?>">
                                    <?php echo htmlspecialchars($prof['nom'] . ' ' . $prof['prenom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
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
            <p>Êtes-vous sûr de vouloir supprimer l'enseignement de <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">Cette action est irréversible.</p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.enseignements-container {
    margin-bottom: 2rem;
}

.classe-section {
    margin-bottom: 3rem;
}

.section-title {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 1rem 1.5rem;
    margin: 0 0 1.5rem 0;
    border-radius: 8px;
    font-size: 1.2rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.8rem;
}

.enseignements-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.enseignement-card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.enseignement-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.enseignement-header {
    background: linear-gradient(135deg, #27ae60, #229954);
    color: white;
    padding: 1.5rem;
}

.matiere-info h4 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 600;
}

.enseignement-id {
    font-size: 0.9rem;
    opacity: 0.8;
}

.enseignement-content {
    padding: 1.5rem;
}

.info-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1.2rem;
}

.info-item:last-child {
    margin-bottom: 0;
}

.info-item i {
    color: #27ae60;
    margin-top: 0.2rem;
    width: 16px;
}

.enseignement-actions {
    padding: 1rem 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    display: flex;
    gap: 0.5rem;
}

/* Stats summary */
.stats-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.summary-item {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.summary-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.summary-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.summary-number {
    font-size: 1.8rem;
    font-weight: bold;
    color: #2c3e50;
}

.summary-label {
    color: #666;
    font-size: 0.9rem;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: #666;
}

.empty-state h3 {
    margin-bottom: 0.5rem;
    color: #333;
}

@media (max-width: 768px) {
    .enseignements-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-summary {
        grid-template-columns: 1fr;
    }
    
    .enseignement-actions {
        flex-direction: column;
    }
}
</style>

<script>
function modifierEnseignement(enseignement) {
    document.getElementById('modifierId').value = enseignement.id;
    document.getElementById('modifierClasse').value = enseignement.codecl;
    document.getElementById('modifierMatiere').value = enseignement.codemat;
    document.getElementById('modifierProfesseur').value = enseignement.numprof;
    document.getElementById('modifierSemestre').value = enseignement.numsem;
    
    showModal('modalModifier');
}

function supprimerEnseignement(id, matiere) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = matiere;
    showModal('modalSupprimer');
}
</script>

<?php include 'includes/footer.php'; ?>