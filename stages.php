<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Stages';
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
                        INSERT INTO stage (lieu_stage, date_debut, date_fin, numel) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['lieu'], $_POST['date_debut'], $_POST['date_fin'], $_POST['etudiant']
                    ]);
                    $message = "Stage ajouté avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE stage 
                        SET lieu_stage=?, date_debut=?, date_fin=?, numel=? 
                        WHERE numstage=?
                    ");
                    $stmt->execute([
                        $_POST['lieu'], $_POST['date_debut'], $_POST['date_fin'], 
                        $_POST['etudiant'], $_POST['id']
                    ]);
                    $message = "Stage modifié avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM stage WHERE numstage = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Stage supprimé avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des stages avec informations des étudiants
try {
    $stmt = $db->query("
        SELECT s.*, 
               e.nomel, e.prenomel, 
               c.nom as classe_nom, c.promotion
        FROM stage s
        LEFT JOIN eleve e ON s.numel = e.numel
        LEFT JOIN classe c ON e.codecl = c.codecl
        ORDER BY s.date_debut DESC
    ");
    $stages = $stmt->fetchAll();
    
    // Récupération des étudiants pour les dropdowns
    $stmt = $db->query("
        SELECT e.numel, e.nomel, e.prenomel, c.nom as classe_nom, c.promotion
        FROM eleve e
        LEFT JOIN classe c ON e.codecl = c.codecl
        ORDER BY e.nomel, e.prenomel
    ");
    $etudiants = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $stages = [];
    $etudiants = [];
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
            <h2><i class="fas fa-briefcase"></i> Gestion des Stages</h2>
        </div>
        <div class="card-body">
            <div style="margin-bottom: 1.5rem;">
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Ajouter un stage
                </button>
            </div>
            
            <!-- Liste des stages -->
            <div class="stages-container">
                <?php foreach($stages as $stage): ?>
                    <?php 
                    // Calculer le statut du stage
                    $dateDebut = DateTime::createFromFormat('d/m/Y', $stage['date_debut']);
                    $dateFin = DateTime::createFromFormat('d/m/Y', $stage['date_fin']);
                    $maintenant = new DateTime();
                    
                    if ($maintenant < $dateDebut) {
                        $statut = 'À venir';
                        $statutClass = 'statut-avenir';
                    } elseif ($maintenant > $dateFin) {
                        $statut = 'Terminé';
                        $statutClass = 'statut-termine';
                    } else {
                        $statut = 'En cours';
                        $statutClass = 'statut-encours';
                    }
                    ?>
                    
                    <div class="stage-card">
                        <div class="stage-header">
                            <div class="stage-entreprise">
                                <h3><i class="fas fa-building"></i> <?php echo htmlspecialchars($stage['lieu_stage']); ?></h3>
                                <span class="stage-id">Stage #<?php echo $stage['numstage']; ?></span>
                            </div>
                            <div class="stage-statut <?php echo $statutClass; ?>">
                                <?php echo $statut; ?>
                            </div>
                        </div>
                        
                        <div class="stage-content">
                            <div class="stage-info">
                                <div class="info-section">
                                    <h4><i class="fas fa-user-graduate"></i> Étudiant</h4>
                                    <p><?php 
                                        if($stage['nomel']) {
                                            echo htmlspecialchars($stage['nomel'] . ' ' . $stage['prenomel']);
                                            if($stage['classe_nom']) {
                                                echo ' <span class="classe-badge">' . htmlspecialchars($stage['classe_nom'] . ' - ' . $stage['promotion']) . '</span>';
                                            }
                                        } else {
                                            echo '<em style="color: #999;">Étudiant non trouvé</em>';
                                        }
                                    ?></p>
                                </div>
                                
                                <div class="info-section">
                                    <h4><i class="fas fa-calendar-alt"></i> Période</h4>
                                    <p>
                                        <strong>Début :</strong> <?php echo htmlspecialchars($stage['date_debut']); ?><br>
                                        <strong>Fin :</strong> <?php echo htmlspecialchars($stage['date_fin']); ?>
                                    </p>
                                    <?php if ($dateDebut && $dateFin): ?>
                                        <p class="duree">
                                            <i class="fas fa-clock"></i> 
                                            Durée : <?php echo $dateDebut->diff($dateFin)->days + 1; ?> jours
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="stage-actions">
                                <button class="btn btn-info btn-sm" onclick="modifierStage(<?php echo htmlspecialchars(json_encode($stage)); ?>)">
                                    <i class="fas fa-edit"></i> Modifier
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="supprimerStage(<?php echo $stage['numstage']; ?>, '<?php echo htmlspecialchars($stage['lieu_stage']); ?>')">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($stages)): ?>
                <div class="empty-state">
                    <i class="fas fa-briefcase" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucun stage trouvé</h3>
                    <p>Commencez par ajouter un nouveau stage.</p>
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
            <h3>Ajouter un stage</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-group">
                <label class="form-label">Lieu de stage (Entreprise) *</label>
                <input type="text" name="lieu" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de début *</label>
                        <input type="text" name="date_debut" class="form-control" placeholder="jj/mm/aaaa" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de fin *</label>
                        <input type="text" name="date_fin" class="form-control" placeholder="jj/mm/aaaa" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Étudiant *</label>
                <select name="etudiant" class="form-control" required>
                    <option value="">Sélectionner un étudiant</option>
                    <?php foreach($etudiants as $etudiant): ?>
                        <option value="<?php echo $etudiant['numel']; ?>">
                            <?php echo htmlspecialchars($etudiant['nomel'] . ' ' . $etudiant['prenomel']); ?>
                            <?php if($etudiant['classe_nom']): ?>
                                (<?php echo htmlspecialchars($etudiant['classe_nom'] . ' - ' . $etudiant['promotion']); ?>)
                            <?php endif; ?>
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
            <h3>Modifier le stage</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-group">
                <label class="form-label">Lieu de stage (Entreprise) *</label>
                <input type="text" name="lieu" id="modifierLieu" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de début *</label>
                        <input type="text" name="date_debut" id="modifierDateDebut" class="form-control" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de fin *</label>
                        <input type="text" name="date_fin" id="modifierDateFin" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Étudiant *</label>
                <select name="etudiant" id="modifierEtudiant" class="form-control" required>
                    <?php foreach($etudiants as $etudiant): ?>
                        <option value="<?php echo $etudiant['numel']; ?>">
                            <?php echo htmlspecialchars($etudiant['nomel'] . ' ' . $etudiant['prenomel']); ?>
                            <?php if($etudiant['classe_nom']): ?>
                                (<?php echo htmlspecialchars($etudiant['classe_nom'] . ' - ' . $etudiant['promotion']); ?>)
                            <?php endif; ?>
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
            <p>Êtes-vous sûr de vouloir supprimer le stage chez <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">Cette action est irréversible.</p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.stages-container {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.stage-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.stage-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.stage-header {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    padding: 1.5rem 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stage-entreprise h3 {
    margin: 0 0 0.5rem 0;
    font-size: 1.4rem;
    font-weight: 600;
}

.stage-entreprise h3 i {
    margin-right: 0.5rem;
    opacity: 0.8;
}

.stage-id {
    font-size: 0.9rem;
    opacity: 0.8;
}

.stage-statut {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-weight: 600;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.statut-avenir {
    background: #3498db;
    color: white;
}

.statut-encours {
    background: #27ae60;
    color: white;
}

.statut-termine {
    background: #95a5a6;
    color: white;
}

.stage-content {
    padding: 2rem;
}

.stage-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.info-section h4 {
    color: #2c3e50;
    font-size: 1rem;
    font-weight: 600;
    margin-bottom: 0.8rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-section h4 i {
    color: #e74c3c;
}

.info-section p {
    margin: 0;
    color: #555;
    line-height: 1.6;
}

.classe-badge {
    display: inline-block;
    background: #3498db;
    color: white;
    padding: 0.2rem 0.6rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-left: 0.5rem;
}

.duree {
    margin-top: 0.5rem !important;
    font-style: italic;
    color: #666 !important;
}

.stage-actions {
    display: flex;
    gap: 0.8rem;
    padding-top: 1.5rem;
    border-top: 1px solid #f0f0f0;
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
    .stage-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .stage-info {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .stage-actions {
        flex-direction: column;
    }
    
    .stage-content {
        padding: 1.5rem;
    }
}
</style>

<script>
function modifierStage(stage) {
    document.getElementById('modifierId').value = stage.numstage;
    document.getElementById('modifierLieu').value = stage.lieu_stage;
    document.getElementById('modifierDateDebut').value = stage.date_debut;
    document.getElementById('modifierDateFin').value = stage.date_fin;
    document.getElementById('modifierEtudiant').value = stage.numel;
    
    showModal('modalModifier');
}

function supprimerStage(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}
</script>

<?php include 'includes/footer.php'; ?>