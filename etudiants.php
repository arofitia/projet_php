<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pageTitle = 'Gestion des Étudiants';
$db = Database::getInstance()->getConnection();

$message = '';
$error = '';
$filiere_filter = $_GET['filiere'] ?? '';
$search = $_GET['search'] ?? '';

// Traitement des actions CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                try {
                    $stmt = $db->prepare("
                        INSERT INTO eleve (nomel, prenomel, date_naissance, adresse, telephone, codecl) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['prenom'], $_POST['date_naissance'],
                        $_POST['adresse'], $_POST['telephone'], $_POST['classe']
                    ]);
                    $message = "Étudiant ajouté avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de l'ajout : " . $e->getMessage();
                }
                break;
                
            case 'modifier':
                try {
                    $stmt = $db->prepare("
                        UPDATE eleve 
                        SET nomel=?, prenomel=?, date_naissance=?, adresse=?, telephone=?, codecl=? 
                        WHERE numel=?
                    ");
                    $stmt->execute([
                        $_POST['nom'], $_POST['prenom'], $_POST['date_naissance'],
                        $_POST['adresse'], $_POST['telephone'], $_POST['classe'], $_POST['id']
                    ]);
                    $message = "Étudiant modifié avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la modification : " . $e->getMessage();
                }
                break;
                
            case 'supprimer':
                try {
                    $stmt = $db->prepare("DELETE FROM eleve WHERE numel = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = "Étudiant supprimé avec succès.";
                } catch(PDOException $e) {
                    $error = "Erreur lors de la suppression : " . $e->getMessage();
                }
                break;
        }
    }
}

// Récupération des classes pour le dropdown
$stmt = $db->query("SELECT codecl, nom, promotion FROM classe ORDER BY nom, promotion");
$classes = $stmt->fetchAll();

// Construction de la requête de recherche
$whereConditions = [];
$params = [];

if ($filiere_filter) {
    $whereConditions[] = "c.nom = ?";
    $params[] = $filiere_filter;
}

if ($search) {
    $whereConditions[] = "(e.nomel LIKE ? OR e.prenomel LIKE ? OR e.adresse LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = empty($whereConditions) ? "" : "WHERE " . implode(" AND ", $whereConditions);

try {
    $stmt = $db->prepare("
        SELECT e.*, c.nom as classe_nom, c.promotion 
        FROM eleve e 
        LEFT JOIN classe c ON e.codecl = c.codecl 
        $whereClause
        ORDER BY e.nomel, e.prenomel
    ");
    $stmt->execute($params);
    $etudiants = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Erreur lors du chargement des données : " . $e->getMessage();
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
            <h2><i class="fas fa-user-graduate"></i> 
                Gestion des Étudiants
                <?php if($filiere_filter): ?>
                    - Filière <?php echo htmlspecialchars($filiere_filter); ?>
                <?php endif; ?>
            </h2>
        </div>
        <div class="card-body">
            <!-- Barre de recherche et filtres -->
            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <div class="search-box" style="flex: 1; min-width: 300px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Rechercher un étudiant..." 
                           value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                </div>
                
                <div style="display: flex; gap: 0.5rem;">
                    <select id="filiereFilter" class="form-control" style="width: auto;">
                        <option value="">Toutes les filières</option>
                        <option value="GI" <?php echo $filiere_filter === 'GI' ? 'selected' : ''; ?>>GI</option>
                        <option value="TM" <?php echo $filiere_filter === 'TM' ? 'selected' : ''; ?>>TM</option>
                        <option value="GRH" <?php echo $filiere_filter === 'GRH' ? 'selected' : ''; ?>>GRH</option>
                    </select>
                    
                    <button class="btn btn-success" data-modal="modalAjouter">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </div>
            
            <!-- Tableau des étudiants -->
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Date de naissance</th>
                            <th>Adresse</th>
                            <th>Téléphone</th>
                            <th>Classe</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="etudiantsTableBody">
                        <?php foreach($etudiants as $etudiant): ?>
                        <tr>
                            <td><?php echo $etudiant['numel']; ?></td>
                            <td><?php echo htmlspecialchars($etudiant['nomel']); ?></td>
                            <td><?php echo htmlspecialchars($etudiant['prenomel']); ?></td>
                            <td><?php echo htmlspecialchars($etudiant['date_naissance']); ?></td>
                            <td><?php echo htmlspecialchars($etudiant['adresse']); ?></td>
                            <td><?php echo htmlspecialchars($etudiant['telephone']); ?></td>
                            <td>
                                <span class="badge"><?php echo htmlspecialchars($etudiant['classe_nom']); ?> 
                                (<?php echo $etudiant['promotion']; ?>)</span>
                            </td>
                            <td>
                                <button class="btn btn-info btn-sm" onclick="modifierEtudiant(<?php echo htmlspecialchars(json_encode($etudiant)); ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="supprimerEtudiant(<?php echo $etudiant['numel']; ?>, '<?php echo htmlspecialchars($etudiant['nomel'] . ' ' . $etudiant['prenomel']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if(empty($etudiants)): ?>
                <div style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-user-graduate" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                    <p>Aucun étudiant trouvé.</p>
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
            <h3>Ajouter un étudiant</h3>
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
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de naissance *</label>
                        <input type="text" name="date_naissance" class="form-control" placeholder="jj/mm/aaaa" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="telephone" class="form-control">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Adresse</label>
                <textarea name="adresse" class="form-control" rows="3"></textarea>
            </div>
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
            <h3>Modifier l'étudiant</h3>
            <button class="close">&times;</button>
        </div>
        <form method="POST" id="formModifier">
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
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Date de naissance *</label>
                        <input type="text" name="date_naissance" id="modifierDateNaissance" class="form-control" required>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">Téléphone</label>
                        <input type="text" name="telephone" id="modifierTelephone" class="form-control">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Adresse</label>
                <textarea name="adresse" id="modifierAdresse" class="form-control" rows="3"></textarea>
            </div>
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
        <form method="POST" id="formSupprimer">
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id" id="supprimerId">
            <p>Êtes-vous sûr de vouloir supprimer l'étudiant <strong id="supprimerNom"></strong> ?</p>
            <p style="color: #e74c3c; font-size: 0.9rem;">Cette action est irréversible.</p>
            <div style="text-align: right; margin-top: 1.5rem;">
                <button type="button" class="btn btn-secondary" onclick="hideModal('modalSupprimer')">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<script>
// Recherche en temps réel
document.getElementById('searchInput').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#etudiantsTableBody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
});

// Filtre par filière
document.getElementById('filiereFilter').addEventListener('change', function() {
    const filiere = this.value;
    const search = document.getElementById('searchInput').value;
    const url = new URL(window.location);
    
    if (filiere) {
        url.searchParams.set('filiere', filiere);
    } else {
        url.searchParams.delete('filiere');
    }
    
    if (search) {
        url.searchParams.set('search', search);
    }
    
    window.location = url;
});

function modifierEtudiant(etudiant) {
    document.getElementById('modifierId').value = etudiant.numel;
    document.getElementById('modifierNom').value = etudiant.nomel;
    document.getElementById('modifierPrenom').value = etudiant.prenomel;
    document.getElementById('modifierDateNaissance').value = etudiant.date_naissance;
    document.getElementById('modifierAdresse').value = etudiant.adresse;
    document.getElementById('modifierTelephone').value = etudiant.telephone;
    document.getElementById('modifierClasse').value = etudiant.codecl;
    
    showModal('modalModifier');
}

function supprimerEtudiant(id, nom) {
    document.getElementById('supprimerId').value = id;
    document.getElementById('supprimerNom').textContent = nom;
    showModal('modalSupprimer');
}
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
</style>

<?php include 'includes/footer.php'; ?>