<?php
/**
 * Contrôleur du front office : accueil, prise de ticket, suivi.
 */
class HomeController extends Controller
{
    public function index()
    {
        $serviceModel = new Service();
        $ticketModel = new Ticket();
        $services = $serviceModel->activeServices();

        foreach ($services as &$service) {
            $service['waiting_count'] = $ticketModel->countWaiting($service['id']);
            $service['estimate'] = $service['waiting_count'] * (int) $service['avg_minutes'];
            $service['current'] = $ticketModel->currentCalled($service['id']);
        }
        unset($service);

        $this->view('home', ['services' => $services]);
    }
}
