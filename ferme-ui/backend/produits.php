<?php
require "config.php";
header("Content-Type: application/json");
$produits = $pdo->query("SELECT * FROM produit ORDER BY categorie, nom")->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($produits);