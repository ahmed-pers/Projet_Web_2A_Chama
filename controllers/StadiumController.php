<?php
declare(strict_types=1);

final class StadiumController
{
    private Stadium $stadiumModel;
    private View $view;
    private Auth $auth;
    private array $gouvernorats;

    public function __construct(Stadium $stadiumModel, View $view, Auth $auth, array $gouvernorats = [])
    {
        $this->stadiumModel = $stadiumModel;
        $this->view = $view;
        $this->auth = $auth;
        $this->gouvernorats = $gouvernorats !== [] ? $gouvernorats : (require __DIR__ . '/../config/gouvernorats.php');
    }

    public function frontIndex(): void
    {
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'gouvernorat' => trim((string)($_GET['gouvernorat'] ?? '')),
            'ville' => trim((string)($_GET['ville'] ?? '')),
        ];

        $stadiums = $this->stadiumModel->getAll($filters);
        $villes = $this->stadiumModel->getDistinctVilles($filters['gouvernorat']);
        $villesMap = $this->stadiumModel->getVillesByGouvernoratMap();

        $this->view->render('front/stades/index', [
            'pageTitle' => 'Smart Stadium Locator — Stades de Tunisie',
            'activeMenu' => 'stades',
            'useLeaflet' => true,
            'stadiums' => $stadiums,
            'filters' => $filters,
            'search' => $filters['q'],
            'gouvernorats' => $this->gouvernorats,
            'villes' => $villes,
            'villesMap' => $villesMap,
        ], 'front_layout');
    }

    public function backIndex(): void
    {
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'gouvernorat' => trim((string)($_GET['gouvernorat'] ?? '')),
            'ville' => trim((string)($_GET['ville'] ?? '')),
        ];

        $stadiums = $this->stadiumModel->getAll($filters);
        $villes = $this->stadiumModel->getDistinctVilles($filters['gouvernorat']);

        $this->view->render('back/stades/index', [
            'pageTitle' => 'Gestion des stades — Back Office',
            'activeMenu' => 'stades',
            'stadiums' => $stadiums,
            'filters' => $filters,
            'search' => $filters['q'],
            'gouvernorats' => $this->gouvernorats,
            'villes' => $villes,
        ], 'back_layout');
    }

    public function backCreate(): void
    {
        $this->view->render('back/stades/create', [
            'pageTitle' => 'Ajouter un stade — Back Office',
            'activeMenu' => 'stades',
            'useLeaflet' => true,
            'gouvernorats' => $this->gouvernorats,
            'errors' => [],
            'old' => [],
        ], 'back_layout');
    }

    public function backStore(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/stades/create');
            exit;
        }

        $v = $this->validateStadiumPayload($_POST);

        if ($v->hasErrors()) {
            $this->view->render('back/stades/create', [
                'pageTitle' => 'Ajouter un stade — Back Office',
                'activeMenu' => 'stades',
                'useLeaflet' => true,
                'gouvernorats' => $this->gouvernorats,
                'errors' => $v->getErrors(),
                'old' => $_POST,
            ], 'back_layout');
            return;
        }

        $this->stadiumModel->create($this->extractStadiumData($_POST));

        $this->auth->setFlash('success', 'Le stade a été ajouté avec succès.');
        header('Location: index.php?r=back/stades');
        exit;
    }

    public function backEdit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $stadium = $id > 0 ? $this->stadiumModel->findById($id) : null;

        if (!$stadium) {
            $this->auth->setFlash('error', 'Stade introuvable.');
            header('Location: index.php?r=back/stades');
            exit;
        }

        $this->view->render('back/stades/edit', [
            'pageTitle' => 'Modifier le stade #' . $id . ' — Back Office',
            'activeMenu' => 'stades',
            'useLeaflet' => true,
            'gouvernorats' => $this->gouvernorats,
            'stadium' => $stadium,
            'errors' => [],
            'old' => $stadium,
        ], 'back_layout');
    }

    public function backUpdate(): void
    {
        $id = (int)($_POST['id_stadium'] ?? 0);
        $stadium = $id > 0 ? $this->stadiumModel->findById($id) : null;

        if (!$stadium) {
            $this->auth->setFlash('error', 'Stade introuvable.');
            header('Location: index.php?r=back/stades');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/stades/edit&id=' . $id);
            exit;
        }

        $v = $this->validateStadiumPayload($_POST);

        if ($v->hasErrors()) {
            $this->view->render('back/stades/edit', [
                'pageTitle' => 'Modifier le stade #' . $id . ' — Back Office',
                'activeMenu' => 'stades',
                'useLeaflet' => true,
                'gouvernorats' => $this->gouvernorats,
                'stadium' => $stadium,
                'errors' => $v->getErrors(),
                'old' => $_POST,
            ], 'back_layout');
            return;
        }

        $this->stadiumModel->update($id, $this->extractStadiumData($_POST));

        $this->auth->setFlash('success', 'Le stade a été mis à jour.');
        header('Location: index.php?r=back/stades');
        exit;
    }

    public function backDelete(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/stades');
            exit;
        }

        $id = (int)($_POST['id_stadium'] ?? 0);
        if ($id <= 0) {
            $this->auth->setFlash('error', 'Stade invalide.');
            header('Location: index.php?r=back/stades');
            exit;
        }

        if ($this->stadiumModel->hasDependencies($id)) {
            $this->auth->setFlash(
                'error',
                'Suppression refusée : ce stade est encore lié à des matchs ou des participations.'
            );
            header('Location: index.php?r=back/stades');
            exit;
        }

        $this->stadiumModel->delete($id);
        $this->auth->setFlash('success', 'Le stade a été supprimé.');
        header('Location: index.php?r=back/stades');
        exit;
    }

    private function validateStadiumPayload(array $data): Validator
    {
        $v = new Validator($data);
        $v->required('nom_stadium', 'Nom du stade')
          ->maxLength('nom_stadium', 'Nom du stade', 120)
          ->required('gouvernorat', 'Gouvernorat / Région')
          ->inList('gouvernorat', 'Gouvernorat / Région', array_keys($this->gouvernorats))
          ->required('ville', 'Ville')
          ->maxLength('ville', 'Ville', 100)
          ->required('adresse', 'Adresse')
          ->maxLength('adresse', 'Adresse', 255)
          ->required('capacite', 'Capacité')
          ->positiveInt('capacite', 'Capacité', 2, 500)
          ->decimalRange('latitude', 'Latitude GPS', 30.0, 38.0)
          ->decimalRange('longitude', 'Longitude GPS', 7.0, 12.0);

        $latRaw = trim((string)($data['latitude'] ?? ''));
        $lngRaw = trim((string)($data['longitude'] ?? ''));
        if (($latRaw !== '' && $lngRaw === '') || ($latRaw === '' && $lngRaw !== '')) {
            $v->addError('latitude', 'Veuillez renseigner à la fois la latitude et la longitude GPS, ou laisser les deux vides.');
        }

        return $v;
    }

    private function extractStadiumData(array $data): array
    {
        $latRaw = str_replace(',', '.', trim((string)($data['latitude'] ?? '')));
        $lngRaw = str_replace(',', '.', trim((string)($data['longitude'] ?? '')));

        return [
            'nom_stadium' => trim((string)$data['nom_stadium']),
            'gouvernorat' => trim((string)$data['gouvernorat']),
            'ville' => trim((string)$data['ville']),
            'adresse' => trim((string)$data['adresse']),
            'capacite' => (int)$data['capacite'],
            'latitude' => $latRaw !== '' ? round((float)$latRaw, 6) : null,
            'longitude' => $lngRaw !== '' ? round((float)$lngRaw, 6) : null,
        ];
    }
}
