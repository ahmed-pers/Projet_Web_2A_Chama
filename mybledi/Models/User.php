<?php
// MODÈLE : représente un utilisateur (aucun HTML, aucun accès BD).
class User
{
    private $id;
    private $nom;
    private $email;
    private $password;
    private $role;

    public function __construct($nom, $email, $password, $role = 'user')
    {
        $this->nom      = $nom;
        $this->email    = $email;
        $this->password = $password;
        $this->role     = $role;
    }

    public function getNom()      { return $this->nom; }
    public function getEmail()    { return $this->email; }
    public function getPassword() { return $this->password; }
    public function getRole()     { return $this->role; }
}
