<?php
/**
 * Contrôleur de la file d'attente côté client (front office).
 */
class QueueController extends Controller
{
    // Affiche le formulaire de prise de ticket.
    public function take()
    {
        $services = (new Service())->activeServices();
        $user = $this->currentUser();

        $this->view('queue/take', [
            'services'   => $services,
            'errors'     => [],
            'old'        => [
                'service_id'  => $_GET['service_id'] ?? '',
                'client_name' => $user['name'] ?? '',
                'phone'       => $user['phone'] ?? '',
            ],
            'linkedUser' => $user,
        ]);
    }

    // Traite le formulaire de prise de ticket.
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('queue/take');
        }

        $serviceModel = new Service();
        $ticketModel = new Ticket();
        $services = $serviceModel->activeServices();

        $user = $this->currentUser();

        $old = [
            'service_id'  => $_POST['service_id'] ?? '',
            'client_name' => trim($_POST['client_name'] ?? ''),
            'phone'       => trim($_POST['phone'] ?? ''),
        ];

        if (!isset($_POST['client_name']) && $user) {
            $old['client_name'] = $user['name'];
        }
        if (!isset($_POST['phone']) && $user) {
            $old['phone'] = $user['phone'] ?? '';
        }

        // Validation côté serveur (la validation JS est un premier filtre).
        $validator = new Validator($_POST);
        $validator
            ->required('service_id', 'Le service')
            ->required('client_name', 'Le nom')
            ->min('client_name', 3, 'Le nom')
            ->max('client_name', 100, 'Le nom')
            ->required('phone', 'Le téléphone')
            ->phone('phone', 'Le téléphone');

        // Règle métier : le service doit être disponible (ouvert).
        $activeIds = array_map('intval', array_column($services, 'id'));
        if ($old['service_id'] !== '' && !in_array((int) $old['service_id'], $activeIds, true)) {
            $validator->addError('service_id', "Ce service n'est pas disponible pour le moment.");
        }

        if (!$validator->passes()) {
            $this->view('queue/take', [
                'services'   => $services,
                'errors'     => $validator->errors(),
                'old'        => $old,
                'linkedUser' => $user,
            ]);
            return;
        }

        $result = $ticketModel->create([
            'user_id'     => $user['id'] ?? null,
            'service_id'  => (int) $old['service_id'],
            'client_name' => $old['client_name'],
            'phone'       => $old['phone'],
        ]);

        if (!$result['success']) {
            $this->view('queue/take', [
                'services'   => $services,
                'errors'     => ['global' => implode(' ', $result['errors'])],
                'old'        => $old,
                'linkedUser' => $user,
            ]);
            return;
        }

        $this->redirect('queue/success/' . $result['id']);
    }

    // Confirmation du ticket créé.
    public function success($id = 0)
    {
        $ticketModel = new Ticket();
        $ticket = $ticketModel->findDetailed($id);

        if (!$ticket) {
            $this->flash('error', 'Ticket introuvable.');
            $this->redirect('home');
        }

        $this->view('queue/success', [
            'ticket'     => $ticket,
            'position'   => $ticketModel->position($ticket),
            'linkedUser' => $this->currentUser(),
        ]);
    }

    // Suivi d'un ticket à partir de son code.
    public function status()
    {
        $ticketModel = new Ticket();
        $code = trim($_POST['code'] ?? $_GET['code'] ?? '');
        $ticket = null;
        $position = 0;
        $error = '';

        if ($code !== '') {
            $ticket = $ticketModel->findByCode($code);
            if ($ticket) {
                $position = $ticketModel->position($ticket);
            } else {
                $error = "Aucun ticket trouvé avec ce code aujourd'hui.";
            }
        }

        $this->view('queue/status', [
            'ticket'   => $ticket,
            'position' => $position,
            'error'    => $error,
            'code'     => $code,
        ]);
    }
}
