<?php
declare(strict_types=1);

final class ParticipationController
{
    private Participation $participationModel;
    private MatchModel $matchModel;
    private Stadium $stadiumModel;
    private View $view;
    private Auth $auth;
    private array $config;

    public function __construct(
        Participation $participationModel,
        MatchModel $matchModel,
        Stadium $stadiumModel,
        View $view,
        Auth $auth,
        array $config
    ) {
        $this->participationModel = $participationModel;
        $this->matchModel = $matchModel;
        $this->stadiumModel = $stadiumModel;
        $this->view = $view;
        $this->auth = $auth;
        $this->config = $config;
    }

    public function frontCreate(): void
    {
        $selectedMatchId = (int)($_GET['id_match'] ?? 0);
        $upcomingMatchs = $this->matchModel->getAll([], true);
        $stadiums = $this->stadiumModel->getAll();

        $this->view->render('front/participations/create', [
            'pageTitle' => 'S\'inscrire à un match — Smart Sport',
            'activeMenu' => 'inscription',
            'matchs' => $upcomingMatchs,
            'stadiums' => $stadiums,
            'selectedMatchId' => $selectedMatchId,
            'errors' => [],
            'old' => ['id_match' => $selectedMatchId],
        ], 'front_layout');
    }

    public function frontStore(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide. Veuillez soumettre à nouveau.');
            header('Location: index.php?r=front/participations/create');
            exit;
        }

        $niveauxAllowed = array_keys($this->config['niveaux'] ?? []);
        $v = new Validator($_POST);
        $v->required('id_match', 'Match')
          ->positiveInt('id_match', 'Match', 1)
          ->required('nom', 'Nom')
          ->maxLength('nom', 'Nom', 80)
          ->required('prenom', 'Prénom')
          ->maxLength('prenom', 'Prénom', 80)
          ->required('email', 'Email')
          ->maxLength('email', 'Email', 150)
          ->email('email', 'Adresse email')
          ->required('telephone', 'Téléphone')
          ->phone('telephone', 'Téléphone')
          ->required('niveau', 'Niveau sportif')
          ->inList('niveau', 'Niveau sportif', $niveauxAllowed);

        $matchId = (int)($_POST['id_match'] ?? 0);
        $email = trim((string)($_POST['email'] ?? ''));
        $match = $matchId > 0 ? $this->matchModel->findById($matchId) : null;

        if ($matchId > 0 && !$match) {
            $v->addError('id_match', 'Le match sélectionné est introuvable.');
        }

        $resolvedStadiumId = 0;
        if ($match) {
            // Règle métier 1 : refuser inscription à un match passé
            if ($this->matchModel->isPast($match) || $match['statut'] === 'termine') {
                $v->addError('id_match', 'Inscription impossible : ce match est déjà passé ou terminé.');
            }

            // Règle métier 2 : refuser si match complet
            $placesRestantes = (int)$match['places_restantes'];
            if ($placesRestantes <= 0 || $match['statut'] === 'complet') {
                $v->addError('id_match', 'Inscription impossible : ce match est déjà complet.');
            }

            // Règle métier 3 : empêcher double inscription même match + même email
            if ($email !== '' && $this->participationModel->existsForMatchAndEmail($matchId, $email)) {
                $v->addError('email', 'Cette adresse email est déjà inscrite à ce match.');
            }

            // Cohérence stade : utilise le stade du match, ou celui choisi si le match n'en a pas
            $resolvedStadiumId = (int)($match['id_stadium'] ?? 0);
            if ($resolvedStadiumId <= 0) {
                $resolvedStadiumId = (int)($_POST['id_stadium'] ?? 0);
                if ($resolvedStadiumId <= 0 || !$this->stadiumModel->findById($resolvedStadiumId)) {
                    $v->addError('id_stadium', 'Veuillez sélectionner un stade valide pour ce match.');
                }
            }

            // Règle métier 4 : vérifier capacité du stade
            if ($resolvedStadiumId > 0) {
                $stadium = $this->stadiumModel->findById($resolvedStadiumId);
                if ($stadium && (int)$match['inscrits_acceptes'] >= (int)$stadium['capacite']) {
                    $v->addError('id_match', 'La capacité maximale du stade est atteinte.');
                }
            }
        }

        if ($v->hasErrors()) {
            $this->view->render('front/participations/create', [
                'pageTitle' => 'S\'inscrire à un match — Smart Sport',
                'activeMenu' => 'inscription',
                'matchs' => $this->matchModel->getAll([], true),
                'stadiums' => $this->stadiumModel->getAll(),
                'selectedMatchId' => $matchId,
                'errors' => $v->getErrors(),
                'old' => $_POST,
            ], 'front_layout');
            return;
        }

        $newId = $this->participationModel->create([
            'nom' => trim((string)$_POST['nom']),
            'prenom' => trim((string)$_POST['prenom']),
            'email' => $email,
            'telephone' => trim((string)$_POST['telephone']),
            // Cohérence stricte : le sport de la participation correspond au sport du match
            'sport' => (string)$match['sport'],
            'niveau' => trim((string)$_POST['niveau']),
            'statut' => 'en_attente',
            'id_match' => $matchId,
            'id_stadium' => $resolvedStadiumId,
            'id_user' => $this->auth->currentUserId(),
        ]);

        $this->matchModel->syncStatuses();
        $this->auth->setFlash(
            'success',
            "Votre demande de participation (#{$newId}) a bien été enregistrée avec le statut « En attente »."
        );
        header('Location: index.php?r=front/participations/status&email=' . urlencode($email));
        exit;
    }

    public function frontStatus(): void
    {
        $email = trim((string)($_GET['email'] ?? ''));
        $participations = $email !== '' ? $this->participationModel->getAll(['email' => $email]) : [];

        $this->view->render('front/participations/status', [
            'pageTitle' => 'Suivi de mes inscriptions — Smart Sport',
            'activeMenu' => 'statut',
            'email' => $email,
            'participations' => $participations,
        ], 'front_layout');
    }

    public function backIndex(): void
    {
        $filters = [
            'id_match' => trim((string)($_GET['id_match'] ?? '')),
            'statut' => trim((string)($_GET['statut'] ?? '')),
            'niveau' => trim((string)($_GET['niveau'] ?? '')),
            'q' => trim((string)($_GET['q'] ?? '')),
        ];

        $participations = $this->participationModel->getAll($filters);
        $matchs = $this->matchModel->getAll([], false);

        $this->view->render('back/participations/index', [
            'pageTitle' => 'Gestion des participations — Back Office',
            'activeMenu' => 'participations',
            'participations' => $participations,
            'matchs' => $matchs,
            'filters' => $filters,
        ], 'back_layout');
    }

    public function backUpdateStatus(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/participations');
            exit;
        }

        $id = (int)($_POST['id_participation'] ?? 0);
        $newStatut = trim((string)($_POST['statut'] ?? ''));
        $allowed = array_keys($this->config['statuts_participation'] ?? []);

        $participation = $id > 0 ? $this->participationModel->findById($id) : null;
        if (!$participation || !in_array($newStatut, $allowed, true)) {
            $this->auth->setFlash('error', 'Participation ou statut invalide.');
            header('Location: index.php?r=back/participations');
            exit;
        }

        if ($newStatut === 'acceptee' && $participation['statut'] !== 'acceptee') {
            $match = $this->matchModel->findById((int)$participation['id_match']);
            if ($match) {
                $acceptedCount = $this->participationModel->countAcceptedForMatch((int)$match['id_match']);
                $maxPlayers = (int)$match['nombre_joueurs'];
                $stadiumCap = (int)($match['capacite_stadium'] ?? $maxPlayers);

                if ($acceptedCount >= $maxPlayers || $acceptedCount >= $stadiumCap) {
                    $this->auth->setFlash(
                        'error',
                        'Impossible d\'accepter ce joueur : le quota du match ou la capacité du stade est déjà atteint.'
                    );
                    header('Location: index.php?r=back/participations');
                    exit;
                }
            }
        }

        $this->participationModel->updateStatus($id, $newStatut);
        $this->matchModel->syncStatuses();

        $this->auth->setFlash('success', "Le statut de la participation #{$id} a été mis à jour.");
        $redirectMatch = (int)($_POST['redirect_match'] ?? 0);
        if ($redirectMatch > 0) {
            header('Location: index.php?r=back/participations&id_match=' . $redirectMatch);
        } else {
            header('Location: index.php?r=back/participations');
        }
        exit;
    }

    public function backDelete(): void
    {
        if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
            $this->auth->setFlash('error', 'Jeton de sécurité CSRF invalide.');
            header('Location: index.php?r=back/participations');
            exit;
        }

        $id = (int)($_POST['id_participation'] ?? 0);
        if ($id > 0 && $this->participationModel->delete($id)) {
            $this->matchModel->syncStatuses();
            $this->auth->setFlash('success', 'La participation a été supprimée.');
        } else {
            $this->auth->setFlash('error', 'Suppression impossible.');
        }

        header('Location: index.php?r=back/participations');
        exit;
    }

    public function backTeams(): void
    {
        $matchs = $this->matchModel->getAll([], false);
        $selectedMatchId = (int)($_GET['id_match'] ?? ($matchs[0]['id_match'] ?? 0));
        $selectedMatch = $selectedMatchId > 0 ? $this->matchModel->findById($selectedMatchId) : null;

        $includePending = ($_GET['include_pending'] ?? '') === '1';
        $participants = [];
        if ($selectedMatch) {
            $participants = $includePending
                ? array_filter(
                    $this->participationModel->getByMatchId($selectedMatchId),
                    static fn(array $p): bool => $p['statut'] !== 'refusee'
                )
                : $this->participationModel->getByMatchId($selectedMatchId, 'acceptee');
            $participants = array_values($participants);
        }

        $balancer = new TeamBalancer($this->config['niveau_poids'] ?? []);
        $teamsResult = count($participants) >= 2 ? $balancer->balance($participants) : null;

        $this->view->render('back/participations/teams', [
            'pageTitle' => 'Équilibrage des équipes — Back Office',
            'activeMenu' => 'teams',
            'matchs' => $matchs,
            'selectedMatch' => $selectedMatch,
            'participants' => $participants,
            'teamsResult' => $teamsResult,
            'includePending' => $includePending,
        ], 'back_layout');
    }
}
