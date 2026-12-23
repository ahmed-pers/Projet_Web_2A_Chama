<?php
/**
 * Contrôleur du tableau de bord du back office.
 */
class AdminDashboardController extends Controller
{
    private $ticketModel;
    private $serviceModel;

    public function __construct()
    {
        $this->requireAdmin();
        $this->ticketModel = new Ticket();
        $this->serviceModel = new Service();
    }

    public function index()
    {
        $services = $this->serviceModel->all('name ASC');

        foreach ($services as &$service) {
            $service['waiting_count'] = $this->ticketModel->countWaiting($service['id']);
            $service['current'] = $this->ticketModel->currentCalled($service['id']);
        }
        unset($service);

        $this->view('admin/dashboard', [
            'stats'    => $this->ticketModel->todayStats(),
            'avgTime'  => $this->ticketModel->averageServiceMinutesToday(),
            'services' => $services,
        ]);
    }
}
