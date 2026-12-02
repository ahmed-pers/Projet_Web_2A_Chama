<?php
/**
 * Contrôleur du suivi des tickets (back office).
 */
class AdminTicketsController extends Controller
{
    private $ticketModel;
    private $serviceModel;

    public function __construct()
    {
        $this->requireAdmin();
        $this->ticketModel = new Ticket();
        $this->serviceModel = new Service();
    }

    // Liste des tickets du jour + filtres.
    public function index()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $status = $_POST['status'] ?? $_GET['status'] ?? '';

        $this->view('admin/tickets/index', [
            'tickets'         => $this->ticketModel->filtered($serviceId ?: null, $status ?: null),
            'services'        => $this->serviceModel->all('name ASC'),
            'selectedService' => $serviceId,
            'selectedStatus'  => $status,
        ]);
    }

    // Appeler un ticket précis.
    public function call($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/tickets');
        }

        $this->handleResult($this->ticketModel->call($id), 'Ticket appelé.');
    }

    // Appeler le ticket suivant d'un service.
    public function next($serviceId = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/dashboard');
        }

        $this->handleResult($this->ticketModel->callNext($serviceId), 'Ticket suivant appelé.');
    }

    // Marquer un ticket comme servi.
    public function serve($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/tickets');
        }

        $this->handleResult($this->ticketModel->serve($id), 'Ticket marqué comme servi.');
    }

    // Marquer un ticket comme absent.
    public function absent($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/tickets');
        }

        $this->handleResult($this->ticketModel->markAbsent($id), 'Ticket marqué comme absent.');
    }

    // Supprimer un ticket terminé.
    public function delete($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/tickets');
        }

        $this->handleResult($this->ticketModel->deleteTicket($id), 'Ticket supprimé.');
    }

    // Affiche le message de succès ou d'erreur puis redirige.
    private function handleResult($result, $successMessage)
    {
        if ($result['success']) {
            $code = isset($result['ticket']['code']) ? ' (' . $result['ticket']['code'] . ')' : '';
            $this->flash('success', $successMessage . $code);
        } else {
            $this->flash('error', implode(' ', $result['errors']));
        }

        $this->redirect('admin/tickets');
    }
}
