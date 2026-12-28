<?php
declare(strict_types=1);

final class MatchController
{
    private MatchModel $matchModel;
    private Participation $participationModel;
    private Stadium $stadiumModel;
    private View $view;
    private Auth $auth;
    private array $config;

    public function __construct(
        MatchModel $matchModel,
        Participation $participationModel,
        Stadium $stadiumModel,
        View $view,
        Auth $auth,
        array $config
    ) {
        $this->matchModel = $matchModel;
        $this->participationModel = $participationModel;
        $this->stadiumModel = $stadiumModel;
        $this->view = $view;
        $this->auth = $auth;
        $this->config = $config;
    }

    public function frontDashboard(): void
    {
        $upcomingMatchs = $this->matchModel->getAll([], true);
        $matchStats = $this->matchModel->getStats();
        $participationStats = $this->participationModel->getStats();
        $stadiumCount = $this->stadiumModel->countAll();

        $this->view->render('front/dashboard', [
            'pageTitle' => 'Accueil — Smart Sport',
            'activeMenu' => 'dashboard',
            'upcomingMatchs' => array_slice($upcomingMatchs, 0, 6),
            'matchStats' => $matchStats,
            'participationStats' => $participationStats,
            'stadiumCount' => $stadiumCount,
        ], 'front_layout');
    }

    public function frontIndex(): void
    {
        $filters = [
            'sport' => trim((string)($_GET['sport'] ?? '')),
            'statut' => trim((string)($_GET['statut'] ?? '')),
            'id_stadium' => trim((string)($_GET['id_stadium'] ?? '')),
            'date_match' => trim((string)($_GET['date_match'] ?? '')),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];

        $onlyUpcoming = ($_GET['historique'] ?? '') !== '1';
        $matchs = $this->matchModel->getAll($filters, $onlyUpcoming);
        $stadiums = $this->stadiumModel->getAll();

        $this->view->render('front/matchs/index', [
            'pageTitle' => 'Matchs disponibles — Smart Sport',
            'activeMenu' => 'matchs',
            'matchs' => $matchs,
            'stadiums' => $stadiums,
            'filters' => $filters,
            'onlyUpcoming' => $onlyUpcoming,
        ], 'front_layout');
    }

    public function frontShow(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $match = $id > 0 ? $this->matchModel->findById($id) : null;

        if (!$match) {
            $this->auth->setFlash('error', 'Le match demandé est introuvable.');
            header('Location: index.php?r=front/matchs');
            exit;
        }

        $participants = $this->participationModel->getByMatchId($id, 'acceptee');
        $balancer = new TeamBalancer($this->config['niveau_poids'] ?? []);
        $balancedTeams = count($participants) >= 2 ? $balancer->balance($participants) : null;

        $this->view->render('front/matchs/show', [
            'pageTitle' => 'Détails du match #' . $id . ' — Smart Sport',
            'activeMenu' => 'matchs',
            'match' => $match,
            'participants' => $participants,
            'balancedTeams' => $balancedTeams,
            'isPast' => $this->matchModel->isPast($match),
        ], 'front_layout');
    }

    public function backDashboard(): void
    {
        $matchStats = $this->matchModel->getStats();
        $participationStats = $this->participationModel->getStats();
        $stadiumCount = $this->stadiumModel->countAll();
        $recentMatchs = array_slice($this->matchModel->getAll(), 0, 5);
        $recentParticipations = array_slice($this->participationModel->getAll(), 0, 6);

        $this->view->render('back/dashboard', [
            'pageTitle' => 'Tableau de bord Admin — Smart Sport',
            'activeMenu' => 'dashboard',
            'matchStats' => $matchStats,
            'participationStats' => $participationStats,
            'stadiumCount' => $stadiumCount,
            'recentMatchs' => $recentMatchs,
            'recentParticipations' => $recentParticipations,
        ], 'back_layout');
    }

    public function backIndex(): void
    {
        $filters = [
            'sport' => trim((string)($_GET['sport'] ?? '')),
            'statut' => trim((string)($_GET['statut'] ?? '')),
            'id_stadium' => trim((string)($_GET['id_stadium'] ?? '')),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];

        $matchs = $this->matchModel->getAll($filters, false);
        $stadiums = $this->stadiumModel->getAll();

        $this->view->render('back/matchs/index', [
            'pageTitle' => 'Gestion des matchs — Back Office',
            'activeMenu' => 'matchs',
            'matchs' => $matchs,
            'stadiums' => $stadiums,
            'filters' => $filters,
        ], 'back_layout');
    }

    public function backCreate(): void
    {
        $stadiums = $this->stadiumModel->getAll();
        $this->view->render('back/matchs/create', [
            'pageTitle' => 'Créer un match — Back Office',
            'activeMenu' => 'matchs',
            'stadiums' => $stadiums,
            'errors' => [],
            'old' => [],
        ], 'back_layout');
    }

    public function backStore(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide. Veuillez réessayer.');
            header('Location: index.php?r=back/matchs/create');
            exit;
        }

        $validator = $this->validateMatchPayload($_POST, true);

        if ($validator->hasErrors()) {
            $this->view->render('back/matchs/create', [
                'pageTitle' => 'Créer un match — Back Office',
                'activeMenu' => 'matchs',
                'stadiums' => $this->stadiumModel->getAll(),
                'errors' => $validator->getErrors(),
                'old' => $_POST,
            ], 'back_layout');
            return;
        }

        $this->matchModel->create([
            'id_stadium' => (int)$_POST['id_stadium'],
            'sport' => trim((string)$_POST['sport']),
            'date_match' => trim((string)$_POST['date_match']),
            'heure_debut' => trim((string)$_POST['heure_debut']),
            'heure_fin' => trim((string)$_POST['heure_fin']),
            'nombre_joueurs' => (int)$_POST['nombre_joueurs'],
        ]);

        $this->auth->setFlash('success', 'Le match a été créé avec succès.');
        header('Location: index.php?r=back/matchs');
        exit;
    }

    public function backEdit(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $match = $id > 0 ? $this->matchModel->findById($id) : null;

        if (!$match) {
            $this->auth->setFlash('error', 'Match introuvable.');
            header('Location: index.php?r=back/matchs');
            exit;
        }

        $this->view->render('back/matchs/edit', [
            'pageTitle' => 'Modifier le match #' . $id . ' — Back Office',
            'activeMenu' => 'matchs',
            'match' => $match,
            'stadiums' => $this->stadiumModel->getAll(),
            'errors' => [],
            'old' => $match,
        ], 'back_layout');
    }

    public function backUpdate(): void
    {
        $id = (int)($_POST['id_match'] ?? 0);
        $match = $id > 0 ? $this->matchModel->findById($id) : null;

        if (!$match) {
            $this->auth->setFlash('error', 'Match introuvable.');
            header('Location: index.php?r=back/matchs');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/matchs/edit&id=' . $id);
            exit;
        }

        $validator = $this->validateMatchPayload($_POST, false);

        $acceptedCount = (int)$match['inscrits_acceptes'];
        $requestedPlayers = (int)($_POST['nombre_joueurs'] ?? 0);
        if ($requestedPlayers > 0 && $requestedPlayers < $acceptedCount) {
            $validator->addError(
                'nombre_joueurs',
                "Impossible de fixer {$requestedPlayers} joueurs : {$acceptedCount} participant(s) sont déjà acceptés."
            );
        }

        if ($validator->hasErrors()) {
            $this->view->render('back/matchs/edit', [
                'pageTitle' => 'Modifier le match #' . $id . ' — Back Office',
                'activeMenu' => 'matchs',
                'match' => $match,
                'stadiums' => $this->stadiumModel->getAll(),
                'errors' => $validator->getErrors(),
                'old' => $_POST,
            ], 'back_layout');
            return;
        }

        $this->matchModel->update($id, [
            'id_stadium' => (int)$_POST['id_stadium'],
            'sport' => trim((string)$_POST['sport']),
            'date_match' => trim((string)$_POST['date_match']),
            'heure_debut' => trim((string)$_POST['heure_debut']),
            'heure_fin' => trim((string)$_POST['heure_fin']),
            'nombre_joueurs' => $requestedPlayers,
        ]);

        $this->auth->setFlash('success', 'Le match #' . $id . ' a été mis à jour.');
        header('Location: index.php?r=back/matchs');
        exit;
    }

    public function backDelete(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/matchs');
            exit;
        }

        $id = (int)($_POST['id_match'] ?? 0);
        if ($id > 0 && $this->matchModel->delete($id)) {
            $this->auth->setFlash('success', 'Le match et ses participations associées ont été supprimés.');
        } else {
            $this->auth->setFlash('error', 'Suppression impossible.');
        }

        header('Location: index.php?r=back/matchs');
        exit;
    }

    private function validateMatchPayload(array $post, bool $checkNotPast): Validator
    {
        $v = new Validator($post);
        $v->required('sport', 'Sport')
          ->maxLength('sport', 'Sport', 60)
          ->required('id_stadium', 'Stade')
          ->positiveInt('id_stadium', 'Stade', 1)
          ->required('date_match', 'Date du match')
          ->date('date_match', 'Date du match');

        if ($checkNotPast) {
            $v->notPastDate('date_match', 'Date du match');
        }

        $v->required('heure_debut', 'Heure de début')
          ->time('heure_debut', 'Heure de début')
          ->required('heure_fin', 'Heure de fin')
          ->time('heure_fin', 'Heure de fin')
          ->endTimeAfterStartTime('heure_debut', 'heure_fin')
          ->required('nombre_joueurs', 'Nombre de joueurs')
          ->positiveInt('nombre_joueurs', 'Nombre de joueurs', 2, 100);

        $stadiumId = (int)($post['id_stadium'] ?? 0);
        $players = (int)($post['nombre_joueurs'] ?? 0);
        if ($stadiumId > 0) {
            $stadium = $this->stadiumModel->findById($stadiumId);
            if (!$stadium) {
                $v->addError('id_stadium', 'Le stade sélectionné n\'existe pas.');
            } elseif ($players > (int)$stadium['capacite']) {
                $v->addError(
                    'nombre_joueurs',
                    "Le nombre de joueurs ({$players}) dépasse la capacité maximale du stade ({$stadium['capacite']} places)."
                );
            }
        }

        return $v;
    }
}
