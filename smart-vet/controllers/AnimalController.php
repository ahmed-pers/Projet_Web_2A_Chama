<?php

require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../helpers/Uploader.php';
require_once __DIR__ . '/../helpers/Validator.php';

class AnimalController
{
    private AnimalModel $model;
    public string $message = '';
    public string $error = '';
    public array $errors = [];
    public array $old = [];
    public ?array $editing = null;

    public function __construct(PDO $pdo)
    {
        $this->model = new AnimalModel($pdo);
    }

    public function handle(): array
    {
        if (isset($_GET['delete'])) {
            $this->model->delete((int) $_GET['delete']);
            $this->message = Translator::get('msg_pet_deleted');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save();
        }

        if (isset($_GET['edit']) && $this->editing === null) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->all();
    }

    private function save(): void
    {
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        $existing = $id !== null ? $this->model->find($id) : null;

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'type' => trim($_POST['type'] ?? ''),
            'race' => trim($_POST['race'] ?? ''),
            'age' => trim($_POST['age'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'nom_proprietaire' => trim($_POST['nom_proprietaire'] ?? ''),
            'email_proprietaire' => trim($_POST['email_proprietaire'] ?? ''),
            'telephone_proprietaire' => trim($_POST['telephone_proprietaire'] ?? ''),
        ];

        $validator = (new Validator($data))
            ->required('nom')->name('nom')
            ->required('type')->in('type', AnimalModel::TYPES)
            ->name('race')
            ->integerBetween('age', 0, 60)
            ->required('nom_proprietaire')->name('nom_proprietaire')
            ->email('email_proprietaire')
            ->phone('telephone_proprietaire')
            ->length('notes', 0, 500);

        if ($validator->passes()) {
            $uploadError = null;
            $data['photo'] = Uploader::handle('photo', 'animals', $existing['photo'] ?? null, $uploadError);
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

        $data['age'] = $data['age'] === '' ? null : (int) $data['age'];

        if ($existing !== null) {
            $this->model->update($id, $data);
            $this->message = Translator::get('msg_pet_updated');
        } else {
            $this->model->create($data);
            $this->message = Translator::get('msg_pet_added');
        }
    }
}
