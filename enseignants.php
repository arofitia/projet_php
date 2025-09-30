<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Enseignants';
$db = Database::getInstance()->getConnection();

$message = '';
$error = '';
$search = $_GET['search'] ?? '';

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                try {
                    $stmt = $db->prepare("
                        INSERT INTO prof (nom, prenom, adresse, telephone) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['prenom'], $_POST['adresse'], $_POST['telephone']
                    ]);
                    $message = "Enseignant ajouté avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE prof 
                        SET nom=?, prenom=?, adresse=?, telephone=? 
                        WHERE numprof=?
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['prenom'], $_POST['adresse'], 
                        $_POST['telephone'], $_POST['id']
                    ]);
                    $message = "Enseignant modifié avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM prof WHERE numprof = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Enseignant supprimé avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des enseignants
$whereClause = "";
$params = [];

if ($search) {
    $whereClause = "WHERE (nom LIKE ? OR prenom LIKE ? OR adresse LIKE ?)";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam];
}

try {
    $stmt = $db->prepare("SELECT * FROM prof $whereClause ORDER BY nom, prenom");
    $stmt->execute($params);
    $enseignants = $stmt->fetchAll();
    
    // Récupérer les statistiques d'enseignement pour chaque prof
    $stmt = $db->prepare("
        SELECT p.numprof, 
               COUNT(DISTINCT e.codecl) as nb_classes,
               COUNT(DISTINCT e.codemat) as nb_matieres
        FROM prof p
        LEFT JOIN enseignement e ON p.numprof = e.numprof
        GROUP BY p.numprof
    ");
    $stmt->execute();
    $stats = [];
    while ($row = $stmt->fetch()) {
        $stats[$row['numprof']] = $row;
    }
    
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
    $enseignants = [];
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
            <h2><i class="fas fa-chalkboard-teacher"></i> Gestion des Enseignants</h2>
        </div>
        <div class="card-body">
            <!-- Barre de recherche -->
            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <div class="search-box" style="flex: 1; min-width: 300px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Rechercher un enseignant..." 
                           value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                </div>
                
                <button class="btn btn-success" data-modal="modalAjouter">
                    <i class="fas fa-plus"></i> Ajouter un enseignant
                </button>
            </div>
            
            <!-- Grille des enseignants -->
            <div class="enseignants-grid" id="enseignantsGrid">
                <?php foreach($enseignants as $enseignant): ?>
                    <?php 
                    $stat = $stats[$enseignant['numprof']] ?? ['nb_classes' => 0, 'nb_matieres' => 0];
                    ?>
                    <div class="enseignant-card">
                        <div class="enseignant-header">
                            <div class="enseignant-avatar">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div class="enseignant-info">
                                <h3><?php echo htmlspecialchars($enseignant['nom'] . ' ' . $enseignant['prenom']); ?></h3>
                                <p class="enseignant-id">ID: <?php echo $enseignant['numprof']; ?></p>
                            </div>
                        </div>
                        
                        <div class="enseignant-details">
                            <div class="detail-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($enseignant['adresse']); ?></span>
                            </div>
                            <div class="detail-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($enseignant['telephone']); ?></span>
                            </div>
                        </div>
                        
                        <div class="enseignant-stats">
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $stat['nb_classes']; ?></span>
                                <span class="stat-label">Classes</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number"><?php echo $stat['nb_matieres']; ?></span>
                                <span class="stat-label">Matières</span>
                            </div>
                        </div>
                        
                        <div class="enseignant-actions">
                            <button class="btn btn-info btn-sm" onclick="modifierEnseignant(<?php echo htmlspecialchars(json_encode($enseignant)); ?>)">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="supprimerEnseignant(<?php echo $enseignant['numprof']; ?>, '<?php echo htmlspecialchars($enseignant['nom'] . ' ' . $enseignant['prenom']); ?>')">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if(empty($enseignants)): ?>
                <div class="empty-state">
                    <i class="fas fa-chalkboard-teacher" style="font-size: 4rem; color: #ddd; margin-bottom: 1rem;"></i>
                    <h3>Aucun enseignant trouvé</h3>
                    <p>Commencez par ajouter un nouvel enseignant.</p>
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
            <h3>Ajouter un enseignant</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="ajouter">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Adresse</label>
                <textarea name="adresse" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" class="form-control">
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
            <h3>Modifier l'enseignant</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="id" id="modifierId">
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" id="modifierNom" class="form-control" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Prénom *</label>
                        <input type="text" name="prenom" id="modifierPrenom" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Adresse</label>
                <textarea name="adresse" id="modifierAdresse" class="form-control" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Téléphone</label>
                <input type="text" name="telephone" id="modifierTelephone" class="form-control">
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
            <p>Êtes-vous sûr de vouloir supprimer l'enseignant <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">Cette action est irréversible.</p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<style>
.enseignants-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.enseignant-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    overflow: hidden;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.enseignant-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.enseignant-header {
    background: linear-gradient(135deg, #27ae60, #2c3e50);
    color: white;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.enseignant-avatar {
    width: 60px;
    height: 60px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.enseignant-info h3 {
    margin: 0;
    font-size: 1.3rem;
    font-weight: 600;
}

.enseignant-id {
    margin: 0.2rem 0 0 0;
    opacity: 0.8;
    font-size: 0.9rem;
}

.enseignant-details {
    padding: 1.5rem;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    margin-bottom: 0.8rem;
    color: #555;
}

.detail-item:last-child {
    margin-bottom: 0;
}

.detail-item i {
    width: 16px;
    color: #27ae60;
}

.enseignant-stats {
    display: flex;
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}

.stat-item {
    flex: 1;
    text-align: center;
    padding: 1rem;
    border-right: 1px solid #e9ecef;
}

.stat-item:last-child {
    border-right: none;
}

.stat-number {
    display: block;
    font-size: 1.5rem;
    font-weight: bold;
    color: #2c3e50;
}

.stat-label {
    font-size: 0.85rem;
    color: #666;
}

.enseignant-actions {
    padding: 1rem 1.5rem;
    display: flex;
    gap: 0.5rem;
    border-top: 1px solid #e9ecef;
    background: #fafafa;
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
    .enseignants-grid {
        grid-template-columns: 1fr;
    }
    
    .enseignant-actions {
        flex-direction: column;
    }
}
</style>

<script>
// Recherche en temps réel
document.getElementById('searchInput').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const cards = document.querySelectorAll('.enseignant-card');
    
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        card.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

function modifierEnseignant(enseignant) {
    document.getElementById('modifierId').value = enseignant.numprof;
    document.getElementById('modifierNom').value = enseignant.nom;
    document.getElementById('modifierPrenom').value = enseignant.prenom;
    document.getElementById('modifierAdresse').value = enseignant.adresse;
    document.getElementById('modifierTelephone').value = enseignant.telephone;
    
    showModal('modalModifier');
}

function supprimerEnseignant(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}

// Actualiser la recherche via URL
document.getElementById('searchInput').addEventListener('keyup', function(e) {
    if (e.key === 'Enter') {
        const search = this.value;
        const url = new URL(window.location);
        
        if (search) {
            url.searchParams.set('search', search);
        } else {
            url.searchParams.delete('search');
        }
        
        window.location = url;
    }
});
</script>

<?php include 'includes/footer.php'; ?>