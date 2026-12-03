<?php
require "config.php";
header("Content-Type: application/json");

$FRAIS_LIVRAISON = 3.000;
$SEUIL_GRATUIT   = 45.000; 

$data = json_decode(file_get_contents("php://input"), true);

$prenom    = trim($data["prenom"] ?? "");
$nom       = trim($data["nom"] ?? "");
$telephone = trim($data["telephone"] ?? "");
$email     = trim($data["email"] ?? "");
$adresse   = trim($data["adresse"] ?? "");
$note      = trim($data["note"] ?? "");
$paiement  = ($data["paiement"] ?? "especes") === "carte" ? "carte" : "especes";
$panier    = $data["panier"] ?? [];

if ($prenom === "" || $nom === "" || $telephone === "" || $email === "" || count($panier) === 0) {
    echo json_encode(["succes" => false, "message" => "Veuillez remplir tous les champs obligatoires."]);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["succes" => false, "message" => "Adresse email invalide."]);
    exit;
}
if ($adresse === "") {
    echo json_encode(["succes" => false, "message" => "Veuillez indiquer votre adresse de livraison."]);
    exit;
}

try {
    $pdo->beginTransaction();
    $sousTotal = 0;
    $lignes = [];

    foreach ($panier as $item) {
        $stmt = $pdo->prepare("SELECT * FROM produit WHERE id = ? FOR UPDATE");
        $stmt->execute([$item["id"]]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);

        
        $qte = round(((float)$item["quantite"]) / 1000, 3);

        if (!$produit || $qte < 0.05 || (float)$produit["quantite_stock"] < $qte) {
            $pdo->rollBack();
            $nomProduit = $produit ? $produit["nom"] : "inconnu";
            echo json_encode(["succes" => false, "message" => "Stock insuffisant pour : " . $nomProduit]);
            exit;
        }

        $sousTotal += $produit["prix"] * $qte;
        $lignes[] = [$produit["id"], $qte, $produit["prix"]];
    }

    
    $sousTotal = round($sousTotal, 3);
    $frais = $sousTotal >= $SEUIL_GRATUIT ? 0 : $FRAIS_LIVRAISON;
    $total = round($sousTotal + $frais, 3);

    $stmt = $pdo->prepare("INSERT INTO commande (prenom, nom_client, telephone, email, adresse, mode, frais, note, total, paiement)
                           VALUES (?, ?, ?, ?, ?, 'livraison', ?, ?, ?, ?)");
    $stmt->execute([$prenom, $nom, $telephone, $email, $adresse, $frais, $note, $total, $paiement]);
    $idCommande = $pdo->lastInsertId();

    foreach ($lignes as $l) {
        $pdo->prepare("INSERT INTO ligne_commande (id_commande, id_produit, quantite, prix) VALUES (?, ?, ?, ?)")
            ->execute([$idCommande, $l[0], $l[1], $l[2]]);
        $pdo->prepare("UPDATE produit SET quantite_stock = quantite_stock - ? WHERE id = ?")
            ->execute([$l[1], $l[0]]);
    }

    $pdo->commit();
    echo json_encode(["succes" => true, "id_commande" => $idCommande, "total" => $total, "frais" => $frais]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["succes" => false, "message" => "Erreur serveur"]);
}