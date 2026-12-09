<?php

require_once __DIR__ . '/../models/SupportModel.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/../helpers/SmsSender.php';
require_once __DIR__ . '/../helpers/Validator.php';

class SupportController
{
    private SupportModel $model;
    public string $message = '';
    public string $error = '';
    public array $errors = [];
    public array $old = [];

    public function __construct(PDO $pdo)
    {
        $this->model = new SupportModel($pdo);
    }

    public function all(): array
    {
        return $this->model->all();
    }

    public function submit(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return false;
        }

        $data = [
            'nom' => trim($_POST['nom'] ?? ''),
            'contact_method' => trim($_POST['contact_method'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'sujet' => trim($_POST['sujet'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
        ];

        $validator = (new Validator($data))
            ->required('nom')->name('nom')
            ->length('sujet', 0, 100)
            ->required('contact_method')->in('contact_method', ['email', 'phone'])
            ->required('message')->length('message', 10, 2000);

        if ($data['contact_method'] === 'phone') {
            $validator->required('telephone')->phone('telephone');
        } else {
            $validator->required('email')->email('email');
        }

        if (!$validator->passes()) {
            $this->errors = $validator->errors();
            $this->old = $data;
            $this->error = Translator::get('err_fix_form');
            return false;
        }

        if ($data['contact_method'] === 'phone') {
            $data['email'] = null;
        } else {
            $data['telephone'] = null;
        }

        $this->model->create($data);
        $this->message = Translator::get($data['contact_method'] === 'phone' ? 'msg_support_sent_sms' : 'msg_support_sent_email');
        return true;
    }

    public function handleReply(): ?array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['reply_to'])) {
            return null;
        }

        $id = (int) $_POST['reply_to'];
        $reponse = trim($_POST['reponse'] ?? '');

        $validator = (new Validator(['reponse' => $reponse]))
            ->required('reponse')->length('reponse', 2, 2000);

        if (!$validator->passes()) {
            return ['ok' => false, 'id' => $id, 'note' => $validator->errors()['reponse']];
        }

        $ticket = $this->model->find($id);
        if ($ticket === null) {
            return ['ok' => false, 'id' => $id, 'note' => Translator::get('err_ticket_missing')];
        }

        $this->model->reply($id, $reponse);

        if ($ticket['contact_method'] === 'email') {
            $sent = Mailer::send($ticket['email'], 'Smart Vet support - reply to your message', $reponse);
            $note = $sent
                ? sprintf(Translator::get('msg_reply_emailed'), $ticket['email'])
                : Translator::get('msg_reply_email_failed');
        } else {
            $sent = SmsSender::send($ticket['telephone'], $reponse);
            $note = $sent
                ? sprintf(Translator::get('msg_reply_texted'), $ticket['telephone'])
                : sprintf(Translator::get('msg_reply_sms_manual'), $ticket['telephone']);
        }

        return ['ok' => $sent, 'id' => $id, 'note' => $note];
    }
}
