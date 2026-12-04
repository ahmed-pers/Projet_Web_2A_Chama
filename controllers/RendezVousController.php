<?php

require_once __DIR__ . '/../models/RendezVousModel.php';
require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../models/VeterinaireModel.php';

/**
 * Controller for appointments. This is the entity linked to Animal AND
 * Veterinaire by a JOIN (see RendezVousModel::allWithDetails()), and it's
 * also where the two "business rules avancees" are enforced:
 *  - a vet can't have 2 appointments at the same date+time
 *  - the same animal can't be booked twice the same day
 */
class RendezVousController
{
    private RendezVousModel $model;
    private AnimalModel $animalModel;
    private VeterinaireModel $vetModel;
    public string $message = '';
    public string $error = '';
    public ?array $editing = null;

    public function __construct(PDO $pdo)
    {
        $this->model = new RendezVousModel($pdo);
        $this->animalModel = new AnimalModel($pdo);
        $this->vetModel = new VeterinaireModel($pdo);
    }

    public function handle(): array
    {
        if (isset($_GET['delete'])) {
            $this->model->delete((int) $_GET['delete']);
            $this->message = 'Appointment deleted.';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save();
        }

        if (isset($_GET['edit'])) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->allWithDetails();
    }

    private function save(): void
    {
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;

        $d = [
            'id_animal' => $_POST['id_animal'] ?? '',
            'id_veterinaire' => $_POST['id_veterinaire'] ?? '',
            'date_rdv' => trim($_POST['date_rdv'] ?? ''),
            'heure' => trim($_POST['heure'] ?? ''),
            'motif' => trim($_POST['motif'] ?? ''),
            'statut' => $_POST['statut'] ?? 'pending',
        ];

        // ----- simple business rules -----
        if ($d['id_animal'] === '' || $d['id_veterinaire'] === '' || $d['date_rdv'] === '' || $d['heure'] === '' || $d['motif'] === '') {
            $this->error = 'All fields are required.';
        } elseif ($d['date_rdv'] < date('Y-m-d')) {
            $this->error = 'The appointment date cannot be in the past.';
        } elseif (!in_array($d['statut'], RendezVousModel::STATUTS, true)) {
            $this->error = 'Invalid status.';
        }

        $d['id_animal'] = (int) $d['id_animal'];
        $d['id_veterinaire'] = (int) $d['id_veterinaire'];

        // ----- advanced business rules -----
        if ($this->error === '' && $this->model->hasConflict($d['id_veterinaire'], $d['date_rdv'], $d['heure'], $id)) {
            $this->error = 'This veterinarian already has an appointment at that date and time.';
        }
        if ($this->error === '' && $this->model->animalAlreadyBookedThatDay($d['id_animal'], $d['date_rdv'], $id)) {
            $this->error = 'This animal already has an appointment that day.';
        }

        if ($this->error === '') {
            if ($id !== null) {
                $this->model->update($id, $d);
                $this->message = 'Appointment updated.';
            } else {
                $this->model->create($d);
                $this->message = 'Appointment booked.';
            }
        }
    }

    public function animals(): array
    {
        return $this->animalModel->all();
    }

    public function veterinaires(): array
    {
        return $this->vetModel->all();
    }
}
