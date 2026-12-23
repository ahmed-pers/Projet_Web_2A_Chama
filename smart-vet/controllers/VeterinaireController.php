<?php

require_once __DIR__ . '/../models/VeterinaireModel.php';
require_once __DIR__ . '/../helpers/Uploader.php';
require_once __DIR__ . '/../helpers/Validator.php';

class VeterinaireController
{
    private VeterinaireModel $model;
    public string $message = '';
    public string $error = '';
    public array $errors = [];
    public array $old = [];
    public ?array $editing = null;

    public function __construct(PDO $pdo)
    {
        $this->model = new VeterinaireModel($pdo);
    }

    public function handle(): array
    {
        if (isset($_GET['delete'])) {
            $this->model->delete((int) $_GET['delete']);
            $this->message = Translator::get('msg_vet_deleted');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save();
        }

        if (isset($_GET['edit']) && $this->editing === null) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->all();
    }

    public function villes(): array
    {
        return $this->model->villes();
    }

    private function save(): void
    {
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $existing = $id !== null ? $this->model->find($id) : null;

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'specialite' => trim($_POST['specialite'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'id_ville' => trim($_POST['id_ville'] ?? ''),
        ];

        $cityIds = array_map(fn ($ville) => (string) $ville['id_ville'], $this->model->villes());

        $validator = (new Validator($data))
            ->required('nom')->name('nom')
            ->required('specialite')->in('specialite', VeterinaireModel::SPECIALITES)
            ->required('id_ville')->in('id_ville', $cityIds)
            ->phone('telephone')
            ->email('email');

        if ($validator->passes()) {
            $uploadError = null;
            $data['photo'] = Uploader::handle('photo', 'vets', $existing['photo'] ?? null, $uploadError);
            if ($uploadError !== null) {
                $validator->addError('photo', $uploadError);
            }
        }

        if (!$validator->passes()) {
            $this->errors = $validator->errors();
            $this->old = $data + ['id' => $id];
            $this->editing = $existing;
            $this->error = Translator::get('err_fix_form');
            return;
        }

        $data['id_ville'] = (int) $data['id_ville'];

        if ($existing !== null) {
            $this->model->update($id, $data);
            $this->message = Translator::get('msg_vet_updated');
        } else {
            $this->model->create($data);
            $this->message = Translator::get('msg_vet_added');
        }
    }
}
