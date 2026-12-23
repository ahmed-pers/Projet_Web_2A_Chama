<?php
/**
 * Contrôleur du CRUD des services (back office).
 */
class AdminServicesController extends Controller
{
    private $serviceModel;
    private $ticketModel;

    public function __construct()
    {
        $this->requireAdmin();
        $this->serviceModel = new Service();
        $this->ticketModel = new Ticket();
    }

    // Liste des services.
    public function index()
    {
        $services = $this->serviceModel->all('name ASC');

        foreach ($services as &$service) {
            $service['ticket_count'] = $this->ticketModel->countForService($service['id']);
            $service['waiting_count'] = $this->ticketModel->countWaiting($service['id']);
        }
        unset($service);

        $this->view('admin/services/index', ['services' => $services]);
    }

    // Formulaire d'ajout.
    public function create()
    {
        $this->renderForm([
            'name'        => '',
            'prefix'      => '',
            'description' => '',
            'avg_minutes' => 10,
            'is_active'   => 1,
        ], [], false);
    }

    // Enregistrement d'un nouveau service.
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/services');
        }

        $validator = new Validator($_POST);
        $validator
            ->required('name', t('field.name'))
            ->min('name', 3, t('field.name'))
            ->max('name', 100, t('field.name'))
            ->required('prefix', t('field.prefix'))
            ->prefix('prefix', t('field.prefix'))
            ->required('avg_minutes', t('field.avg'))
            ->integer('avg_minutes', 1, 120, t('field.avg'))
            ->max('description', 255, t('field.description'));

        $data = $this->formData();

        if (!$validator->passes()) {
            $this->renderForm($data, $validator->errors(), false);
            return;
        }

        $result = $this->serviceModel->create($data);

        if (!$result['success']) {
            $this->renderForm($data, ['global' => implode(' ', $result['errors'])], false);
            return;
        }

        $this->flash('success', t('flash.serviceCreated'));
        $this->redirect('admin/services');
    }

    // Formulaire de modification.
    public function edit($id = 0)
    {
        $service = $this->serviceModel->find($id);

        if (!$service) {
            $this->flash('error', t('error.serviceNotFound'));
            $this->redirect('admin/services');
        }

        $this->renderForm($service, [], true);
    }

    // Mise à jour d'un service.
    public function update($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/services');
        }

        $service = $this->serviceModel->find($id);

        if (!$service) {
            $this->flash('error', t('error.serviceNotFound'));
            $this->redirect('admin/services');
        }

        $validator = new Validator($_POST);
        $validator
            ->required('name', t('field.name'))
            ->min('name', 3, t('field.name'))
            ->max('name', 100, t('field.name'))
            ->required('prefix', t('field.prefix'))
            ->prefix('prefix', t('field.prefix'))
            ->required('avg_minutes', t('field.avg'))
            ->integer('avg_minutes', 1, 120, t('field.avg'))
            ->max('description', 255, t('field.description'));

        $data = $this->formData();

        if (!$validator->passes()) {
            $this->renderForm($data, $validator->errors(), true);
            return;
        }

        $result = $this->serviceModel->update($id, $data);

        if (!$result['success']) {
            $this->renderForm($data, ['global' => implode(' ', $result['errors'])], true);
            return;
        }

        $this->flash('success', t('flash.serviceUpdated'));
        $this->redirect('admin/services');
    }

    // Suppression d'un service (avec règle métier).
    public function delete($id = 0)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('admin/services');
        }

        $result = $this->serviceModel->deleteService($id);

        if ($result['success']) {
            $this->flash('success', t('flash.serviceDeleted'));
        } else {
            $this->flash('error', implode(' ', $result['errors']));
        }

        $this->redirect('admin/services');
    }

    // Prépare les données du formulaire.
    private function formData()
    {
        return [
            'name'        => trim($_POST['name'] ?? ''),
            'prefix'      => strtoupper(trim($_POST['prefix'] ?? '')),
            'description' => trim($_POST['description'] ?? ''),
            'avg_minutes' => (int) ($_POST['avg_minutes'] ?? 0),
            'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        ];
    }

    // Affiche le formulaire (ajout ou modification).
    private function renderForm($service, $errors, $isEdit)
    {
        $this->view('admin/services/form', [
            'service' => $service,
            'errors'  => $errors,
            'isEdit'  => $isEdit,
        ]);
    }
}
