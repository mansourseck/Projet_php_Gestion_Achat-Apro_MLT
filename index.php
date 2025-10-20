<?php
require_once 'config.php';
require_once 'auth_config.php';
$auth->requireLogin();
$database = new Database();
$db = $database->getConnection();

// Fonction pour échapper les valeurs NULL
function escapeNull($value)
{
    return $value === null ? '' : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter':
                $query = "INSERT INTO depenses_temp (num_ordre, date_depense, materiel_id, type_equipement_id, designation, quantite, prix_unitaire, montant_total, fournisseur_id)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $montant_total = ($_POST['quantite'] ?? 0) * ($_POST['prix_unitaire'] ?? 0);
                $stmt->execute([
                    $_POST['numero_ordre'] ?? null,
                    $_POST['date_depense'] ?? null,
                    $_POST['materiel_id'] ?? null,
                    $_POST['type_equipement_id'] ?: null,
                    $_POST['designation'] ?? null,
                    $_POST['quantite'] ?? 0,
                    $_POST['prix_unitaire'] ?? 0,
                    $montant_total,
                    $_POST['fournisseur_id'] ?: null,
                ]);
                break;

            case 'modifier':
                $query = "UPDATE pieces_depenses SET
                          num_ordre = ?,
                          date_depense = ?,
                          camion_materiel = ?,
                          type_equipement = ?,
                          designation = ?,
                          quantite = ?,
                          prix_unitaire = ?,
                          montant_total = ?,
                          fournisseur_nom = ?
                          WHERE id = ?";

                $montant_total = ($_POST['quantite'] ?? 0) * ($_POST['prix_unitaire'] ?? 0);

                $stmt = $db->prepare($query);
                $stmt->execute([
                    $_POST['num_ordre'] ?? null,
                    $_POST['date_depense'] ?? null,
                    $_POST['camion_materiel'] ?? null,
                    $_POST['type_equipement'] ?? null,
                    $_POST['designation'] ?? null,
                    $_POST['quantite'] ?? 0,
                    $_POST['prix_unitaire'] ?? 0,
                    $montant_total,
                    $_POST['fournisseur_nom'] ?? null,
                    $_POST['id']
                ]);
                break;

            case 'supprimer':
                $query = "DELETE FROM pieces_depenses WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$_POST['id']]);
                break;

            case 'ajouter_fournisseur':
                $query = "INSERT INTO fournisseurs (nom, telephone, email) VALUES (?, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $_POST['nom_fournisseur'] ?? null,
                    $_POST['telephone_fournisseur'] ?? null,
                    $_POST['email_fournisseur'] ?? null
                ]);
                break;

            case 'ajouter_type':
                $query = "INSERT INTO types_equipement (nom) VALUES (?)";
                $stmt = $db->prepare($query);
                $stmt->execute([$_POST['nom_type'] ?? null]);
                break;

            case 'ajouter_categorie':
                $query = "INSERT INTO materiel (nom) VALUES (?)";
                $stmt = $db->prepare($query);
                $stmt->execute([
                    $_POST['nom_categorie'] ?? null,

                ]);
                break;
        }
    }
    // Après POST, rediriger pour éviter resoumission
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// Pagination
$results_per_page = 200;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $results_per_page;

// Récupérer les données avec pagination
$query = "SELECT * FROM pieces_depenses ORDER BY date_depense DESC, id DESC LIMIT :offset, :results_per_page";
$stmt = $db->prepare($query);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->bindValue(':results_per_page', $results_per_page, PDO::PARAM_INT);
$stmt->execute();
$depenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer le nombre total de résultats pour la pagination
$total_query = "SELECT COUNT(*) as total FROM pieces_depenses";
$total_stmt = $db->prepare($total_query);
$total_stmt->execute();
$total_results = $total_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_results / $results_per_page);

// Récupérer les données pour les modals (fournisseurs, types, etc.)
$types_equipement = $db->query("SELECT * FROM types_equipement ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$fournisseurs = $db->query("SELECT * FROM fournisseurs ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$categories = $db->query("SELECT * FROM materiel ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Calcul des statistiques
$total_achats = count($depenses);
$somme_totale = array_sum(array_column($depenses, 'montant_total'));
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des achats</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="dashboard.css" rel="stylesheet">
    <style>
        /* Header personnalisé */
        .welcome-header {
            background: linear-gradient(135deg, #2465c4 0%, #1a5fb4 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin-bottom: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            border: 2px solid rgba(255, 255, 255, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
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
            margin: 0 auto;
        }

        .function-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
        }

        .welcome-message i {
            font-size: 1.6rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .function-buttons {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
        }

        .function-buttons .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.2rem;
            font-size: 0.95rem;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .function-buttons .btn:hover {
            background-color: rgba(255, 255, 255, 0.3);
        }

        .btn-export {
            background-color: #2465c4;
            color: white;
            margin-bottom: 1rem;
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            flex-direction: column;
            align-items: center;
        }

        .pagination {
            display: flex;
            list-style: none;
            padding: 0;
            margin: 0;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            background-color: var(--white);
        }

        .pagination li {
            display: inline-block;
        }

        .pagination li a,
        .pagination li span {
            position: relative;
            float: left;
            padding: 8px 16px;
            line-height: 1.5;
            text-decoration: none;
            color: var(--main-blue);
            background-color: var(--pagination-bg);
            border: 1px solid var(--border-color);
            margin-left: -1px;
        }

        .pagination li:first-child a,
        .pagination li:first-child span {
            margin-left: 0;
            border-top-left-radius: 4px;
            border-bottom-left-radius: 4px;
        }

        .pagination li:last-child a,
        .pagination li:last-child span {
            border-top-right-radius: 4px;
            border-bottom-right-radius: 4px;
        }

        .pagination li a:hover:not(.active) {
            background-color: var(--pagination-hover-bg);
        }

        .pagination li.active a,
        .pagination li.active span {
            z-index: 1;
            color: var(--white);
            background-color: var(--pagination-active-bg);
            border-color: var(--pagination-active-border);
        }

        .pagination li.disabled a,
        .pagination li.disabled span {
            color: var(--text-muted);
            pointer-events: none;
            background-color: var(--white);
            border-color: var(--border-color);
            cursor: not-allowed;
        }

        .pagination-info {
            margin-top: 10px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        /* Style pour les boutons d'action dans le tableau */
        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 0.3rem;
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

        .btn-warning {
            background-color: #ffc107;
            color: #212529;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }

        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            padding: 0.4rem 0.8rem;
            font-size: 0.85rem;
        }

        /* Style pour les selects */
        .form-control.select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='black'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1em;
            padding-right: 2.5rem;
        }

        /* Style pour le bouton d'export */
        /* Style général pour les boutons */
        .btn-custom {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            background-color: #1a73e8;
            /* Bleu similaire à l'image */
            color: white;
            border: none;
            border-radius: 10px;
            /* Coins arrondis */
            font-size: 0.9rem;
            text-decoration: none;
            margin-right: 0.5rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: background-color 0.3s ease;
        }

        /* Style pour l'icône */
        .btn-custom i {
            margin-right: 0.5rem;
        }

        /* Effet au survol */
        .btn-custom:hover {
            background-color: #0d5bba;
        }

        /* Conteneur pour aligner le bouton à droite */
        .export-container {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1rem;
        }

        .btn-close {
            background: transparent;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
            padding: 0;
            margin: 0;
            line-height: 1;
        }
    </style>
</head>

<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>
    <div class="container-fluid">
        <!-- Header personnalisé avec message de bienvenue et boutons -->
        <div class="welcome-header">
            <div class="welcome-message">
                <i class="fas fa-hand-spock"></i>
                <span>Bienvenu, <?= htmlspecialchars($auth->getCurrentUser()['nom'] ?? 'Utilisateur') ?> !</span>
            </div>
            <div class="function-buttons">
                <!-- Bouton Nouvel Achat -->
                <button class="btn btn-add-purchase" onclick="openModal('ajouterModal')">
                    <i class="fas fa-receipt"></i> Nouvel Achat
                </button>
                <!-- Bouton Nouveau Fournisseur -->
                <button class="btn btn-add-supplier" onclick="openModal('ajouterFournisseurModal')">
                    <i class="fas fa-truck"></i> Nouveau Fournisseur
                </button>
                <!-- Bouton Nouveau Type d'Équipement -->
                <button class="btn btn-add-type" onclick="openModal('ajouterTypeModal')">
                    <i class="fas fa-tools"></i> Nouveau Type d'Équipement
                </button>
                <!-- Bouton Nouvelle Matricule Camion -->
                <button class="btn btn-add-truck" onclick="openModal('ajouterCategorieModal')">
                    <i class="fas fa-tags"></i> Nouvelle Matricule Camion
                </button>
                <!-- Bouton Filtres et Recherche -->
                <a href="recherche.php" class="btn btn-filter" style="text-decoration: none;">
                    <i class="fas fa-filter"></i> Filtres et Recherche
                </a>
            </div>
        </div>

        <!-- Bouton d'export après le header -->
        <div class="export-container">
            <a href="export_excel.php" class="btn btn-custom">
                <i class="fas fa-file-excel"></i> Exporter en Excel
            </a>
        </div>


        <!-- Tableau des achats -->
        <div class="card">
            <div class="card-header">
                <h2>Liste des achats</h2>
            </div>
            <div class="stats-container">
                <div class="stat-box">
                    <div class="stat-label">
                        <i class="fas fa-shopping-cart me-2"></i> Total des achats
                    </div>
                    <div class="stat-value"><?= $total_achats ?></div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">
                        <i class="fas fa-coins me-2"></i> Somme totale dépensée
                    </div>
                    <div class="stat-value"><?= number_format($somme_totale, 0, ',', ' ') ?> F</div>
                </div>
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
                                        <p class="text-muted">Aucun achat trouvé</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($depenses as $depense): ?>
                                    <tr>
                                        <td><?= escapeNull($depense['num_ordre'] ?? '') ?></td>
                                        <td><?= !empty($depense['date_depense']) ? (new DateTime($depense['date_depense']))->format('d/m/Y') : '' ?></td>
                                        <td><?= escapeNull($depense['camion_materiel'] ?? '') ?></td>
                                        <td><?= escapeNull($depense['type_equipement'] ?? '') ?></td>
                                        <td><?= escapeNull($depense['designation'] ?? '') ?></td>
                                        <td><?= $depense['quantite'] ?? '0' ?></td>
                                        <td><?= !empty($depense['prix_unitaire']) ? number_format($depense['prix_unitaire'], 0, ',', ' ') . ' F' : '0 F' ?></td>
                                        <td><strong><?= !empty($depense['montant_total']) ? number_format($depense['montant_total'], 0, ',', ' ') . ' F' : '0 F' ?></strong></td>
                                        <td><?= escapeNull($depense['fournisseur_nom'] ?? '') ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn btn-warning btn-sm" onclick='modifierDepense(<?= htmlspecialchars(json_encode($depense)) ?>)'>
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
                <!-- Pagination -->
                <div class="pagination-container">
                    <ul class="pagination">
                        <!-- Lien vers la première page -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=1" aria-label="First">
                                <span aria-hidden="true">&laquo;&laquo;</span>
                            </a>
                        </li>
                        <!-- Lien vers la page précédente -->
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        <!-- Afficher les pages autour de la page actuelle -->
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        if ($start_page > 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor;
                        if ($end_page < $total_pages) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        ?>
                        <!-- Lien vers la page suivante -->
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        <!-- Lien vers la dernière page -->
                        <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $total_pages ?>" aria-label="Last">
                                <span aria-hidden="true">&raquo;&raquo;</span>
                            </a>
                        </li>
                    </ul>
                    <div class="pagination-info">
                        <p>Page <?= $page ?> sur <?= $total_pages ?> | Total: <?= $total_results ?> résultats</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour modifier une dépense -->
    <div id="modifierModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier l'achat</h5>
                    <button type="button" class="btn-close" onclick="closeModal('modifierModal')"></button>
                </div>

                <div class="modal-body">
                    <form id="formModifierDepense" method="POST" action="">
                        <input type="hidden" name="action" value="modifier">
                        <input type="hidden" name="id" id="depenseId">
                        <div class="form-group">
                            <label for="num_ordre" class="form-label">N° Ordre</label>
                            <input type="text" class="form-control" id="num_ordre" name="num_ordre" required>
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
                            <select class="form-control select" id="type_equipement" name="type_equipement" required>
                                <option value="">-- Sélectionner un type --</option>
                                <?php foreach ($types_equipement as $type): ?>
                                    <option value="<?= escapeNull($type['nom']) ?>"><?= escapeNull($type['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="designation" class="form-label">Désignation</label>
                            <input type="text" class="form-control" id="designation" name="designation" required>
                        </div>
                        <div class="form-group">
                            <label for="quantite" class="form-label">Quantité</label>
                            <input type="number" class="form-control" id="quantite" name="quantite" required oninput="calculerMontantModifier()">
                        </div>
                        <div class="form-group">
                            <label for="prix_unitaire" class="form-label">Prix Unitaire</label>
                            <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" required oninput="calculerMontantModifier()">
                        </div>
                        <div class="form-group">
                            <label for="montant_affiche" class="form-label">Montant Total</label>
                            <input type="text" class="form-control" id="montant_affiche" name="montant_total" readonly>
                        </div>
                        <div class="form-group">
                            <label for="fournisseur_nom" class="form-label">Fournisseur</label>
                            <select class="form-control select" id="fournisseur_nom" name="fournisseur_nom" required>
                                <option value="">-- Sélectionner un fournisseur --</option>
                                <?php foreach ($fournisseurs as $fournisseur): ?>
                                    <option value="<?= escapeNull($fournisseur['nom']) ?>"><?= escapeNull($fournisseur['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('modifierModal')">Fermer</button>
                    <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modals existants -->
    <!-- Modal pour ajouter un achat -->
    <div id="ajouterModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un achat</h5>
                    <button type="button" class="btn-close" onclick="closeModal('ajouterModal')"></button>
                </div>
                <div class="modal-body">
                    <form id="formDepense" method="POST" action="index.php">
                        <input type="hidden" name="action" value="ajouter">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="numero_ordre" class="form-label">N° Ordre</label>
                                <input type="text" class="form-control" id="numero_ordre" name="numero_ordre" required>
                            </div>
                            <div class="form-group">
                                <label for="date_depense" class="form-label">Date</label>
                                <input type="date" class="form-control" id="date_depense" name="date_depense" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="materiel_id" class="form-label">Camion/Matériel <span class="text-danger">*</span></label>
                                <select class="form-control select" id="materiel_id" name="materiel_id" required>
                                    <option value="">-- Sélectionner un camion/matricule --</option>
                                    <?php foreach ($categories as $categorie): ?>
                                        <option value="<?= $categorie['id'] ?>"><?= escapeNull($categorie['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="type_equipement_id" class="form-label">Type d'équipement</label>
                                <select class="form-control select" id="type_equipement_id" name="type_equipement_id" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($types_equipement as $type): ?>
                                        <option value="<?= $type['id'] ?>"><?= escapeNull($type['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="designation" class="form-label">Désignation</label>
                                <input type="text" class="form-control" id="designation" name="designation" required>
                            </div>
                            <div class="form-group">
                                <label for="quantite" class="form-label">Quantité</label>
                                <input type="number" class="form-control" id="quantite" name="quantite" required oninput="calculerMontant()">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prix_unitaire" class="form-label">Prix Unitaire</label>
                                <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" required oninput="calculerMontant()">
                            </div>
                            <div class="form-group">
                                <label for="montant_affiche" class="form-label">Montant Total</label>
                                <input type="text" class="form-control" id="montant_affiche" name="montant_total" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="fournisseur_id" class="form-label">Fournisseur</label>
                                <select class="form-control select" id="fournisseur_id" name="fournisseur_id" required>
                                    <option value="">-- Sélectionner --</option>
                                    <?php foreach ($fournisseurs as $fournisseur): ?>
                                        <option value="<?= $fournisseur['id'] ?>"><?= escapeNull($fournisseur['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('ajouterModal')">Fermer</button>
                    <button type="submit" form="formDepense" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal pour ajouter un fournisseur -->
    <div id="ajouterFournisseurModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un fournisseur</h5>
                    <button type="button" class="btn-close" onclick="closeModal('ajouterFournisseurModal')"></button>
                </div>
                <div class="modal-body">
                    <form id="formFournisseur" method="POST" action="index.php">
                        <input type="hidden" name="action" value="ajouter_fournisseur">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom_fournisseur" class="form-label">Nom du fournisseur <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nom_fournisseur" name="nom_fournisseur" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email_fournisseur" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email_fournisseur" name="email_fournisseur">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="telephone_fournisseur" class="form-label">Téléphone <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="telephone_fournisseur" name="telephone_fournisseur" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('ajouterFournisseurModal')">Fermer</button>
                    <button type="submit" form="formFournisseur" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal pour ajouter un type d'équipement -->
    <div id="ajouterTypeModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un type d'équipement</h5>
                    <button type="button" class="btn-close" onclick="closeModal('ajouterTypeModal')"></button>
                </div>
                <div class="modal-body">
                    <form id="formType" method="POST" action="index.php">
                        <input type="hidden" name="action" value="ajouter_type">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom_type" class="form-label">Nom du type</label>
                                <input type="text" class="form-control" id="nom_type" name="nom_type" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('ajouterTypeModal')">Fermer</button>
                    <button type="submit" form="formType" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal pour ajouter une matricule camion -->
    <div id="ajouterCategorieModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une matricule camion</h5>
                    <button type="button" class="btn-close" onclick="closeModal('ajouterCategorieModal')"></button>
                </div>
                <div class="modal-body">
                    <form id="formCategorie" method="POST" action="index.php">
                        <input type="hidden" name="action" value="ajouter_categorie">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nom_categorie" class="form-label">Matricule</label>
                                <input type="text" class="form-control" id="nom_categorie" name="nom_categorie" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('ajouterCategorieModal')">Fermer</button>
                    <button type="submit" form="formCategorie" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gestion des modals
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.body.style.overflow = 'auto';
            if (modalId === 'ajouterModal') {
                document.getElementById('formDepense').reset();
                document.getElementById('montant_affiche').value = '';
            }
        }

        // Calcul automatique du montant
        function calculerMontant() {
            const quantite = parseFloat(document.getElementById('quantite').value) || 0;
            const prixUnitaire = parseFloat(document.getElementById('prix_unitaire').value) || 0;
            const montant = quantite * prixUnitaire;
            document.getElementById('montant_affiche').value = montant.toLocaleString('fr-FR') + ' F';
        }

        function calculerMontantModifier() {
            const quantite = parseFloat(document.getElementById('quantite').value) || 0;
            const prixUnitaire = parseFloat(document.getElementById('prix_unitaire').value) || 0;
            const montant = quantite * prixUnitaire;
            document.getElementById('montant_affiche').value = montant.toLocaleString('fr-FR') + ' F';
        }

        function modifierDepense(depense) {
            // Remplir les champs du modal avec les données de la dépense
            document.getElementById('depenseId').value = depense.id;
            document.getElementById('num_ordre').value = depense.num_ordre;
            document.getElementById('date_depense').value = depense.date_depense;
            document.getElementById('camion_materiel').value = depense.camion_materiel;
            document.getElementById('designation').value = depense.designation;
            document.getElementById('quantite').value = depense.quantite;
            document.getElementById('prix_unitaire').value = depense.prix_unitaire;

            // Sélectionner le type d'équipement
            const typeSelect = document.getElementById('type_equipement');
            for (let i = 0; i < typeSelect.options.length; i++) {
                if (typeSelect.options[i].value === depense.type_equipement) {
                    typeSelect.selectedIndex = i;
                    break;
                }
            }

            // Sélectionner le fournisseur
            const fournisseurSelect = document.getElementById('fournisseur_nom');
            for (let i = 0; i < fournisseurSelect.options.length; i++) {
                if (fournisseurSelect.options[i].value === depense.fournisseur_nom) {
                    fournisseurSelect.selectedIndex = i;
                    break;
                }
            }

            // Calculer le montant total
            const quantite = parseFloat(depense.quantite) || 0;
            const prixUnitaire = parseFloat(depense.prix_unitaire) || 0;
            const montant = quantite * prixUnitaire;
            document.getElementById('montant_affiche').value = montant.toLocaleString('fr-FR') + ' F';

            // Afficher le modal
            document.getElementById('modifierModal').style.display = 'block';
        }

        // Fonction pour supprimer une dépense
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

        // Fermer modal en cliquant en dehors
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    closeModal(modal.id);
                }
            });
        }
    </script>
    <?php
    // Gestion des requêtes AJAX pour récupérer les IDs
    if (isset($_GET['get_type_id'])) {
        $nom = $_GET['get_type_id'];
        $id = getTypeId($db, $nom);
        header('Content-Type: application/json');
        echo json_encode(['id' => $id]);
        exit();
    }
    if (isset($_GET['get_fournisseur_id'])) {
        $nom = $_GET['get_fournisseur_id'];
        $id = getFournisseurId($db, $nom);
        header('Content-Type: application/json');
        echo json_encode(['id' => $id]);
        exit();
    }
    ?>
</body>

</html>