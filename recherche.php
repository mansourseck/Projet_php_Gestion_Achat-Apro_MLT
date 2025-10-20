<?php
require_once 'config.php';
require_once 'auth_config.php';
$auth->requireLogin();
$database = new Database();
$db = $database->getConnection();

// Récupérer les données pour les selects
$types_equipement = $db->query("SELECT * FROM types_equipement ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$fournisseurs = $db->query("SELECT * FROM fournisseurs ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour échapper les valeurs NULL
function safeEscape($value) {
    if ($value === null) {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'modifier') {
        $query = "UPDATE pieces_depenses SET
                    num_ordre = ?,
                    date_depense = ?,
                    camion_materiel = ?,
                    type_equipement = ?,
                    designation = ?,
                    quantite = ?,
                    prix_unitaire = ?,
                    montant_total = ?
                  WHERE id = ?";

        $montant_total = ($_POST['quantite'] ?? 0) * ($_POST['prix_unitaire'] ?? 0);

        $stmt = $db->prepare($query);
        $stmt->execute([
            $_POST['numero_ordre'] ?? null,
            $_POST['date_depense'] ?? null,
            $_POST['camion_materiel'] ?? null,
            $_POST['type_equipement'] ?? null,
            $_POST['designation'] ?? null,
            $_POST['quantite'] ?? 0,
            $_POST['prix_unitaire'] ?? 0,
            $montant_total,
            $_POST['id']
        ]);

        // Redirection pour éviter la resoumission du formulaire
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
        exit;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'supprimer') {
        $query = "DELETE FROM pieces_depenses WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$_POST['id']]);

        // Redirection pour éviter la resoumission du formulaire
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
        exit;
    }
}

// Vérifier si une recherche est en cours
$recherche_effectuee = false;
$where_conditions = [];
$params = [];

// Construire les conditions de recherche
if (isset($_GET['search_camion']) && !empty(trim($_GET['search_camion']))) {
    $where_conditions[] = "camion_materiel LIKE ?";
    $params[] = '%' . trim($_GET['search_camion']) . '%';
    $recherche_effectuee = true;
}
if (isset($_GET['search_designation']) && !empty(trim($_GET['search_designation']))) {
    $where_conditions[] = "designation LIKE ?";
    $params[] = '%' . trim($_GET['search_designation']) . '%';
    $recherche_effectuee = true;
}
if (isset($_GET['search_fournisseur']) && !empty(trim($_GET['search_fournisseur']))) {
    $where_conditions[] = "fournisseur_nom LIKE ?";
    $params[] = '%' . $_GET['search_fournisseur'] . '%';
    $recherche_effectuee = true;
}
if (isset($_GET['search_type']) && !empty(trim($_GET['search_type']))) {
    $where_conditions[] = "type_equipement LIKE ?";
    $params[] = '%' . $_GET['search_type'] . '%';
    $recherche_effectuee = true;
}
if (isset($_GET['date_debut']) && !empty($_GET['date_debut'])) {
    $where_conditions[] = "date_depense >= ?";
    $params[] = $_GET['date_debut'];
    $recherche_effectuee = true;
}
if (isset($_GET['date_fin']) && !empty($_GET['date_fin'])) {
    $where_conditions[] = "date_depense <= ?";
    $params[] = $_GET['date_fin'];
    $recherche_effectuee = true;
}

// Initialiser les résultats
$depenses = [];
$somme_totale = 0;

// Exécuter la recherche uniquement si des critères sont saisis
if ($recherche_effectuee) {
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    $query = "SELECT * FROM pieces_depenses $where_clause ORDER BY date_depense DESC, id DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $depenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $somme_totale = array_sum(array_column($depenses, 'montant_total'));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recherche et Filtres</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="dashboard.css" rel="stylesheet">
    <style>
        .welcome-header {
            background: linear-gradient(135deg, #2465c4 0%, #1a5fb4 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin-bottom: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .welcome-message {
            font-size: 1.3rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background-color: rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            border-left: 4px solid rgba(255, 255, 255, 0.5);
        }
        .function-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .btn-filter {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 0.7rem 1.2rem;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-filter:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }
        /* Style pour le conteneur de la carte */
        .card {
            background-color: var(--white);
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            width: 100%;
            margin: 0 auto 2rem auto;
        }
        /* Style pour l'en-tête de la carte */
        .card-header {
            background: linear-gradient(135deg, var(--main-blue) 0%, var(--main-blue) 100%);
            color: var(--white);
            padding: 1rem;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }
        .card-header h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }
        /* Style pour le corps de la carte */
        .card-body {
            padding: 1.5rem;
        }
        /* Style pour le conteneur du tableau */
        .table-container {
            width: 100%;
            overflow-x: auto;
        }
        /* Style pour le tableau */
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            margin-bottom: 0;
        }
        /* Style pour l'en-tête du tableau */
        .table thead {
            background-color: #212529;
        }
        .table thead th {
            color: var(--white);
            padding: 0.25rem;
            text-align: center;
            font-weight: 500;
            border: 1px solid #343a40;
        }
        /* Style pour les cellules du tableau */
        .table tbody td {
            padding: 0.30rem;
            border-bottom: 1px solid var(--border-color);
            text-align: center;
            vertical-align: middle;
        }
        /* Style pour les lignes du tableau */
        .table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .table tbody tr:hover {
            background-color: var(--light-gray);
        }
        /* Style pour les badges */
        .badge {
            padding: 0.35rem 0.65rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        .badge-info {
            background-color: var(--info);
            color: var(--white);
        }
        /* Style pour les boutons d'action */
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
            margin: 0 0.2rem;
        }
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        /* Style pour le message "Aucun achat trouvé" */
        .text-center.py-4 i {
            font-size: 3rem;
            color: var(--text-muted);
        }
        .text-center.py-4 p {
            color: var(--text-muted);
        }
        /* Style pour les icônes dans les boutons */
        .btn i {
            margin-right: 0.25rem;
        }
        /* Style pour les boutons d'action dans le tableau */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 0.3rem;
        }
        /* Style pour le modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 50%;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        .modal-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }
        .close {
            font-size: 1.5rem;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
        }
        .modal-body {
            margin-bottom: 1rem;
        }
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-control {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <div class="container-fluid">
        <!-- Section d'en-tête -->
        <div class="welcome-header">
            <div class="welcome-message">
                <i class="fas fa-search"></i>
                <span>Filtre et Recherche</span>
            </div>
            <div class="function-buttons">
                <a href="index.php" class="btn btn-filter">
                    <i class="fas fa-list"></i> Voir Liste Achat
                </a>
            </div>
        </div>
        <!-- Section de recherche -->
        <div class="search-section">
            <form method="GET" id="searchForm">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Matricule Camion</label>
                        <input type="text" class="form-control search-input" name="search_camion" value="<?= isset($_GET['search_camion']) ? safeEscape($_GET['search_camion']) : '' ?>" placeholder="Ex: AA-980-JG">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Désignation</label>
                        <input type="text" class="form-control search-input" name="search_designation" value="<?= isset($_GET['search_designation']) ? safeEscape($_GET['search_designation']) : '' ?>" placeholder="Rechercher par désignation">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fournisseur</label>
                        <input type="text" class="form-control search-input" name="search_fournisseur" value="<?= isset($_GET['search_fournisseur']) ? safeEscape($_GET['search_fournisseur']) : '' ?>" placeholder="Nom du fournisseur">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type d'équipement</label>
                        <input type="text" class="form-control search-input" name="search_type" value="<?= isset($_GET['search_type']) ? safeEscape($_GET['search_type']) : '' ?>" placeholder="Type d'équipement">
                    </div>
                </div>
                <!-- Deuxième ligne : Date début, Date fin -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Date début</label>
                        <input type="date" class="form-control search-input" name="date_debut" value="<?= isset($_GET['date_debut']) ? safeEscape($_GET['date_debut']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date fin</label>
                        <input type="date" class="form-control search-input" name="date_fin" value="<?= isset($_GET['date_fin']) ? safeEscape($_GET['date_fin']) : '' ?>">
                    </div>
                </div>
                <!-- Troisième ligne : Résultats, Rechercher, Reset -->
                <div class="form-row align-items-end">
                    <div class="form-group results-group">
                        <?php if ($recherche_effectuee): ?>
                            <label class="search-results-label">Résultats de la recherche</label>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong><?= count($depenses) ?></strong> achat(s) trouvé(s) | Somme totale: <strong><?= number_format($somme_totale, 0, ',', ' ') ?> F</strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group actions-group">
                        <div class="btn-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-1"></i> Rechercher
                            </button>
                            <a href="?" class="btn btn-secondary">
                                <i class="fas fa-times me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        <!-- Tableau des résultats (uniquement si recherche effectuée) -->
        <?php if ($recherche_effectuee): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Résultats de la recherche</h2>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>N° Ordre</th>
                                    <th>Date</th>
                                    <th>Camion/Matériel</th>
                                    <th>Type</th>
                                    <th>Désignation</th>
                                    <th>Quantité</th>
                                    <th>Prix Unitaire</th>
                                    <th>Montant</th>
                                    <th>Fournisseur</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($depenses)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-4">
                                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                            <p class="text-muted">Aucun achat trouvé avec ces critères de recherche</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($depenses as $depense): ?>
                                        <tr>
                                            <td><?= safeEscape($depense['num_ordre'] ?? '') ?></td>
                                            <td>
                                                <?= !empty($depense['date_depense']) ? safeEscape((new DateTime($depense['date_depense']))->format('d/m/Y')) : '' ?>
                                            </td>
                                            <td><?= safeEscape($depense['camion_materiel'] ?? '') ?></td>
                                            <td><?= safeEscape($depense['type_equipement'] ?? '') ?></td>
                                            <td><?= safeEscape($depense['designation'] ?? '') ?></td>
                                            <td><?= safeEscape($depense['quantite'] ?? '0') ?></td>
                                            <td>
                                                <?= !empty($depense['prix_unitaire']) ? safeEscape(number_format($depense['prix_unitaire'], 0, ',', ' ') . ' F') : '0 F' ?>
                                            </td>
                                            <td>
                                                <strong>
                                                    <?= !empty($depense['montant_total']) ? safeEscape(number_format($depense['montant_total'], 0, ',', ' ') . ' F') : '0 F' ?>
                                                </strong>
                                            </td>
                                            <td><?= safeEscape($depense['fournisseur_nom'] ?? '') ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn btn-warning btn-sm" onclick="modifierDepense(<?= htmlspecialchars(json_encode($depense)) ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="supprimerDepense(<?= $depense['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal pour modifier une dépense -->
    <div id="modifierModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Modifier l'achat</h5>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="formModifierDepense" method="POST" action="">
                    <input type="hidden" name="action" value="modifier">
                    <input type="hidden" name="id" id="depenseId">
                    <div class="form-group">
                        <label for="numero_ordre" class="form-label">N° Ordre</label>
                        <input type="text" class="form-control" id="numero_ordre" name="numero_ordre" required>
                    </div>
                    <div class="form-group">
                        <label for="date_depense" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date_depense" name="date_depense" required>
                    </div>
                    <div class="form-group">
                        <label for="camion_materiel" class="form-label">Camion/Matériel</label>
                        <input type="text" class="form-control" id="camion_materiel" name="camion_materiel" required>
                    </div>
                    <div class="form-group">
                        <label for="type_equipement" class="form-label">Type d'équipement</label>
                        <input type="text" class="form-control" id="type_equipement" name="type_equipement" required>
                    </div>
                    <div class="form-group">
                        <label for="designation" class="form-label">Désignation</label>
                        <input type="text" class="form-control" id="designation" name="designation" required>
                    </div>
                    <div class="form-group">
                        <label for="quantite" class="form-label">Quantité</label>
                        <input type="number" class="form-control" id="quantite" name="quantite" required>
                    </div>
                    <div class="form-group">
                        <label for="prix_unitaire" class="form-label">Prix Unitaire</label>
                        <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" required>
                    </div>
                    <div class="form-group">
                        <label for="fournisseur_nom" class="form-label">Fournisseur</label>
                        <input type="text" class="form-control" id="fournisseur_nom" name="fournisseur_nom" required>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Fermer</button>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
                </form>
        </div>
    </div>

   <script>
         function supprimerDepense(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cet achat ?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                form.innerHTML = `
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function modifierDepense(depense) {
            // Remplir les champs du modal avec les données de la dépense
            document.getElementById('depenseId').value = depense.id;
            document.getElementById('numero_ordre').value = depense.num_ordre;
            document.getElementById('date_depense').value = depense.date_depense;
            document.getElementById('camion_materiel').value = depense.camion_materiel;
            document.getElementById('type_equipement').value = depense.type_equipement;
            document.getElementById('designation').value = depense.designation;
            document.getElementById('quantite').value = depense.quantite;
            document.getElementById('prix_unitaire').value = depense.prix_unitaire;
            document.getElementById('fournisseur_nom').value = depense.fournisseur_nom;

            // Afficher le modal
            document.getElementById('modifierModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('modifierModal').style.display = 'none';
        }

        // Recherche instantanée
        document.addEventListener('DOMContentLoaded', function() {
            const searchInputs = document.querySelectorAll('.search-input');

            searchInputs.forEach(input => {
                input.addEventListener('input', function() {
                    clearTimeout(input.delayTimer);
                    input.delayTimer = setTimeout(function() {
                        document.getElementById('searchForm').submit();
                    }, 500);
                });
            });
        });

        // Fermer le modal en cliquant en dehors
        window.onclick = function(event) {
            const modal = document.getElementById('modifierModal');
            if (event.target === modal) {
                closeModal();
            }
        }
   </script>
</body>
</html>
