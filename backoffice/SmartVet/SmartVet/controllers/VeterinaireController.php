<?php

require_once __DIR__ . '/../models/VeterinaireModel.php';

/**
 * Same idea as AnimalController, but for veterinarians.
 * Used only in the back office (admin manages the list of vets).
 */
class VeterinaireController
{
    private VeterinaireModel $model;
    public string $message = '';
    public string $error = '';
    public ?array $editing = null;

    public function __construct(PDO $pdo)
    {
        $this->model = new VeterinaireModel($pdo);
    }

    public function handle(): array
    {
        if (isset($_GET['delete'])) {
            $this->model->delete((int) $_GET['delete']);
            $this->message = 'Veterinarian deleted.';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $d = [
                'nom' => trim($_POST['nom'] ?? ''),
                'specialite' => trim($_POST['specialite'] ?? ''),
                'telephone' => trim($_POST['telephone'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'id_ville' => $_POST['id_ville'] ?? '',
            ];

            if ($d['nom'] === '' || $d['id_ville'] === '') {
                $this->error = 'Name and city are required.';
            } elseif (!in_array($d['specialite'], VeterinaireModel::SPECIALITES, true)) {
                $this->error = 'Please choose a valid specialty.';
            } elseif ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $this->error = 'Please enter a valid email address.';
            }

            if ($this->error === '') {
                $d['id_ville'] = (int) $d['id_ville'];
                if (!empty($_POST['id'])) {
                    $this->model->update((int) $_POST['id'], $d);
                    $this->message = 'Veterinarian updated.';
                } else {
                    $this->model->create($d);
                    $this->message = 'Veterinarian added.';
                }
            }
        }

        if (isset($_GET['edit'])) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->all();
    }

    public function villes(): array
    {
        return $this->model->villes();
    }
}
