<?php
class DonModel
{
    private int $idDon = 0;
    private string $typeDon = 'financier';
    private ?float $montant = null;
    private string $description = '';
    private string $dateDon = '';
    private string $nomDonneur = '';
    private string $emailDonneur = '';
    private string $statut = 'en_attente';
    private int $idAssociation = 0;
    private ?int $idUtilisateur = null;
    private string $associationNom = ''; 

    public function __construct() {}

    public function getIdDon(): int { return $this->idDon; }
    public function getTypeDon(): string { return $this->typeDon; }
    public function getMontant(): ?float { return $this->montant; }
    public function getDescription(): string { return $this->description; }
    public function getDateDon(): string { return $this->dateDon; }
    public function getNomDonneur(): string { return $this->nomDonneur; }
    public function getEmailDonneur(): string { return $this->emailDonneur; }
    public function getStatut(): string { return $this->statut; }
    public function getIdAssociation(): int { return $this->idAssociation; }
    public function getIdUtilisateur(): ?int { return $this->idUtilisateur; }
    public function getAssociationNom(): string { return $this->associationNom; }

    public function setIdDon(int $id): void { $this->idDon = $id; }
    public function setTypeDon(string $type): void { $this->typeDon = $type; }
    public function setMontant(?float $montant): void { $this->montant = $montant; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setDateDon(string $date): void { $this->dateDon = $date; }
    public function setNomDonneur(string $nom): void { $this->nomDonneur = $nom; }
    public function setEmailDonneur(string $email): void { $this->emailDonneur = $email; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setIdAssociation(int $id): void { $this->idAssociation = $id; }
    public function setIdUtilisateur(?int $id): void { $this->idUtilisateur = $id; }
    public function setAssociationNom(string $nom): void { $this->associationNom = $nom; }

    public static function fromArray(array $row): self
    {
        $d = new self();
        $d->setIdDon((int) ($row['id_don'] ?? 0));
        $d->setTypeDon((string) ($row['type_don'] ?? 'financier'));
        $d->setMontant(isset($row['montant']) && $row['montant'] !== null && $row['montant'] !== '' ? (float) $row['montant'] : null);
        $d->setDescription((string) ($row['description'] ?? ''));
        $d->setDateDon((string) ($row['date_don'] ?? ''));
        $d->setNomDonneur((string) ($row['nom_donneur'] ?? ''));
        $d->setEmailDonneur((string) ($row['email_donneur'] ?? ''));
        $d->setStatut((string) ($row['statut'] ?? 'en_attente'));
        $d->setIdAssociation((int) ($row['id_association'] ?? 0));
        $d->setIdUtilisateur(isset($row['id_utilisateur']) && $row['id_utilisateur'] !== null ? (int) $row['id_utilisateur'] : null);
        $d->setAssociationNom((string) ($row['association_nom'] ?? ''));
        return $d;
    }
}
