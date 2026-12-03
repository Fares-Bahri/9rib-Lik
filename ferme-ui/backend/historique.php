<?php
require "config.php";
header("Content-Type: application/json");

$tel = trim($_GET["telephone"] ?? "");
if ($tel === "") {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT *, TIMESTAMPDIFF(MINUTE, date_commande, NOW()) AS minutes
                       FROM commande WHERE telephone = ? ORDER BY date_commande DESC");
$stmt->execute([$tel]);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($commandes as &$c) {
    $l = $pdo->prepare("SELECT p.id, p.nom, l.quantite, l.prix
                        FROM ligne_commande l
                        JOIN produit p ON p.id = l.id_produit
                        WHERE l.id_commande = ?");
    $l->execute([$c["id"]]);
    $c["articles"] = $l->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($commandes);