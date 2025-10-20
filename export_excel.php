<?php
ini_set('memory_limit', '512M');
set_time_limit(0);
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';
require_once 'auth_config.php';
require 'vendor/autoload.php';

use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Common\Entity\Style\Style;
use Box\Spout\Common\Entity\Style\Color;

$auth->requireLogin();
$database = new Database();
$db = $database->getConnection();
$db->exec("SET NAMES utf8mb4"); // Assurez-vous que la connexion utilise UTF-8

function escapeNull($value) {
    return $value === null ? '' : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$query = "SELECT num_ordre, date_depense, camion_materiel, type_equipement, designation,
                 quantite, prix_unitaire, montant_total, fournisseur_nom
          FROM pieces_depenses ORDER BY date_depense DESC, id DESC";
$stmt = $db->prepare($query);
$stmt->execute();

// Créer un writer pour générer un fichier XLSX
$writer = WriterEntityFactory::createXLSXWriter();

// Ouvrir le fichier pour le téléchargement
$writer->openToBrowser('achats_' . date('Y-m-d') . '.xlsx');

// Créer une feuille
$writer->getCurrentSheet()->setName('Liste des achats');

// Créer un style pour les en-têtes
$headerStyle = (new Style())
    ->setFontBold()
    ->setFontSize(12)
    ->setShouldWrapText(false)
    ->setBackgroundColor(Color::RGB(200, 200, 200));

// Écrire les en-têtes
$headerRow = WriterEntityFactory::createRowFromArray(
    ['N° Ordre', 'Date', 'Camion/Matériel', 'Type', 'Désignation', 'Quantité', 'Prix Unitaire', 'Montant', 'Fournisseur'],
    $headerStyle
);
$writer->addRow($headerRow);

// Écrire les données
while ($depense = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $rowData = [
        escapeNull($depense['num_ordre'] ?? ''),
        !empty($depense['date_depense']) ? (new DateTime($depense['date_depense']))->format('d/m/Y') : '',
        escapeNull($depense['camion_materiel'] ?? ''),
        escapeNull($depense['type_equipement'] ?? ''),
        escapeNull($depense['designation'] ?? ''),
        $depense['quantite'] ?? '0',
        !empty($depense['prix_unitaire']) ? number_format($depense['prix_unitaire'], 0, ',', ' ') . ' F' : '0 F',
        !empty($depense['montant_total']) ? number_format($depense['montant_total'], 0, ',', ' ') . ' F' : '0 F',
        escapeNull($depense['fournisseur_nom'] ?? ''),
    ];
    $writer->addRow(WriterEntityFactory::createRowFromArray($rowData));
}

// Fermer le writer
$writer->close();
?>
