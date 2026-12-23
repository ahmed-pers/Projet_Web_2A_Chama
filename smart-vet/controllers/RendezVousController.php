<?php

require_once __DIR__ . '/../models/RendezVousModel.php';
require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../models/VeterinaireModel.php';
require_once __DIR__ . '/../helpers/Validator.php';

class RendezVousController
{
    private RendezVousModel $model;
    private AnimalModel $animalModel;
    private VeterinaireModel $vetModel;
    public string $message = '';
    public string $error = '';
    public array $errors = [];
    public array $old = [];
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
            $this->message = Translator::get('msg_appt_deleted');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save();
        }

        if (isset($_GET['edit']) && $this->editing === null) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->allWithDetails();
    }

    public function animals(): array
    {
        return $this->animalModel->all();
    }

    public function veterinaires(): array
    {
        return $this->vetModel->all();
    }

    private function save(): void
    {
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $existing = $id !== null ? $this->model->find($id) : null;

        $data = [
            'id_animal' => trim($_POST['id_animal'] ?? ''),
            'id_veterinaire' => trim($_POST['id_veterinaire'] ?? ''),
            'date_rdv' => trim($_POST['date_rdv'] ?? ''),
            'heure' => trim($_POST['heure'] ?? ''),
            'motif' => trim($_POST['motif'] ?? ''),
            'statut' => trim($_POST['statut'] ?? 'pending'),
        ];

        $animalIds = array_map(fn ($animal) => (string) $animal['id_animal'], $this->animalModel->all());
        $vetIds = array_map(fn ($vet) => (string) $vet['id_veterinaire'], $this->vetModel->all());

        $validator = (new Validator($data))
            ->required('id_animal')->in('id_animal', $animalIds)
            ->required('id_veterinaire')->in('id_veterinaire', $vetIds)
            ->required('date_rdv')->date('date_rdv')
            ->required('heure')->time('heure')
            ->required('motif')->length('motif', 3, 255)
            ->in('statut', RendezVousModel::STATUTS);

        if ($validator->passes()) {
            $data['id_animal'] = (int) $data['id_animal'];
            $data['id_veterinaire'] = (int) $data['id_veterinaire'];
            $data['heure'] = substr($data['heure'], 0, 5);

            if ($this->model->hasConflict($data['id_veterinaire'], $data['date_rdv'], $data['heure'], $id)) {
                $validator->addError('heure', 'err_vet_busy');
            }
            if ($this->model->animalAlreadyBookedThatDay($data['id_animal'], $data['date_rdv'], $id)) {
                $validator->addError('date_rdv', 'err_animal_booked');
            }
        }

        if (!$validator->passes()) {
            $this->errors = $validator->errors();
            $this->old = $data + ['id' => $id];
            $this->editing = $existing;
            $this->error = Translator::get('err_fix_form');
            return;
        }

        if ($existing !== null) {
            $this->model->update($id, $data);
            $this->message = Translator::get('msg_appt_updated');
        } else {
            $this->model->create($data);
            $this->message = Translator::get('msg_appt_booked');
        }
    }
}
