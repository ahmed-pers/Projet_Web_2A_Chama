<?php
/**
 * Liste des comptes utilisateurs (back office).
 */
class AdminUsersController extends Controller
{
    private $userModel;
    private $ticketModel;

    public function __construct()
    {
        $this->requireAdmin();
        $this->userModel = new User();
        $this->ticketModel = new Ticket();
    }

    public function index()
    {
        $users = $this->userModel->all('id DESC');

        foreach ($users as &$user) {
            $user['ticket_count'] = $this->ticketModel->countByUser((int) $user['id']);
        }
        unset($user);

        $this->view('admin/users/index', ['users' => $users]);
    }
}
