<?php
class AssociationModel
{
    private int $idAssociation = 0;
    private string $nom = '';
    private string $description = '';
    private string $adresse = '';
    private string $email = '';
    private string $telephone = '';
    private string $dateCreation = '';
    private string $domaine = '';
    private string $image = '';
    private int $nbDons = 0; 

    public function __construct() {}

    public function getIdAssociation(): int { return $this->idAssociation; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getAdresse(): string { return $this->adresse; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getDateCreation(): string { return $this->dateCreation; }
    public function getDomaine(): string { return $this->domaine; }
    public function getImage(): string { return $this->image; }
    public function getNbDons(): int { return $this->nbDons; }

    public function setIdAssociation(int $id): void { $this->idAssociation = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setAdresse(string $adresse): void { $this->adresse = $adresse; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }
    public function setDateCreation(string $date): void { $this->dateCreation = $date; }
    public function setDomaine(string $domaine): void { $this->domaine = $domaine; }
    public function setImage(string $image): void { $this->image = $image; }
    public function setNbDons(int $nb): void { $this->nbDons = $nb; }

    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setIdAssociation((int) ($row['id_association'] ?? 0));
        $a->setNom((string) ($row['nom'] ?? ''));
        $a->setDescription((string) ($row['description'] ?? ''));
        $a->setAdresse((string) ($row['adresse'] ?? ''));
        $a->setEmail((string) ($row['email'] ?? ''));
        $a->setTelephone((string) ($row['telephone'] ?? ''));
        $a->setDateCreation((string) ($row['date_creation'] ?? ''));
        $a->setDomaine((string) ($row['domaine'] ?? ''));
        $a->setImage((string) ($row['image'] ?? ''));
        $a->setNbDons((int) ($row['nb_dons'] ?? 0));
        return $a;
    }
}
