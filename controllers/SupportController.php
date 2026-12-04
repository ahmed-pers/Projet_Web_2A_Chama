<?php

require_once __DIR__ . '/../models/SupportModel.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/../helpers/SmsSender.php';

/**
 * Backs frontoffice/support.php (sending a message) AND
 * backoffice/messages.php (reading and answering them).
 */
class SupportController
{
    private SupportModel $model;
    public string $message = '';
    public string $error = '';

    public function __construct(PDO $pdo)
    {
        $this->model = new SupportModel($pdo);
    }

    /** frontoffice: reads the contact form and stores a new message */
    public function submit(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return false;
        }

        $d = [
            'nom' => trim($_POST['nom'] ?? ''),
            'contact_method' => ($_POST['contact_method'] ?? '') === 'phone' ? 'phone' : 'email',
            'email' => trim($_POST['email'] ?? ''),
            'telephone' => trim($_POST['telephone'] ?? ''),
            'sujet' => trim($_POST['sujet'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
        ];

        if ($d['nom'] === '' || $d['message'] === '') {
            $this->error = 'Please enter your name and your message.';
            return false;
        }

        if ($d['contact_method'] === 'email') {
            $d['telephone'] = null;
            if ($d['email'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $this->error = 'Please enter a valid email address.';
                return false;
            }
        } else {
            $d['email'] = null;
            if ($d['telephone'] === '') {
                $this->error = 'Please enter a phone number.';
                return false;
            }
        }

        $this->model->create($d);
        $this->message = 'Thanks, your message has been sent. We will answer by '
            . ($d['contact_method'] === 'email' ? 'email' : 'SMS') . ' as soon as possible.';
        return true;
    }

    /** backoffice: list every message */
    public function all(): array
    {
        return $this->model->all();
    }

    /** alias used by backoffice/messages.php */
    public function list(): array
    {
        return $this->all();
    }

    /**
     * backoffice: reads the reply form ($_POST['reply_to'] / $_POST['reponse']),
     * applies it if present, and returns a status to show next to the card
     * (or null if no reply was submitted on this request).
     */
    public function handleReply(): ?array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['reply_to'])) {
            return null;
        }

        $id = (int) $_POST['reply_to'];
        $reponse = trim($_POST['reponse'] ?? '');

        if ($reponse === '') {
            return ['ok' => false, 'note' => 'Please write a reply before sending.'];
        }

        $note = $this->reply($id, $reponse);

        if ($note === '') {
            return ['ok' => false, 'note' => 'That message could not be found.'];
        }

        $ok = strpos($note, 'Reply saved and') === 0;
        return ['ok' => $ok, 'note' => $note];
    }

    public function countOpen(): int
    {
        return $this->model->countOpen();
    }

    /**
     * backoffice: answer one message.
     * Returns a short status string shown next to that message's card.
     */
    public function reply(int $id, string $reponse): string
    {
        $ticket = $this->model->find($id);
        if ($ticket === null || trim($reponse) === '') {
            return '';
        }

        $this->model->reply($id, $reponse);

        if ($ticket['contact_method'] === 'email') {
            $sent = Mailer::send($ticket['email'], 'Smart Vet support - reply to your message', $reponse);
            return $sent
                ? 'Reply saved and emailed to ' . $ticket['email'] . '.'
                : 'Reply saved, but the email could not be sent automatically (see README: "Make the support email really send"). You can copy it and send it yourself for now.';
        }

        // contact_method === 'phone'
        $sent = SmsSender::send($ticket['telephone'], $reponse);
        return $sent
            ? 'Reply saved and texted to ' . $ticket['telephone'] . '.'
            : 'Reply saved. No SMS gateway is connected yet, so it was not texted automatically - copy it and send it from your phone to ' . $ticket['telephone'] . ', or plug in a provider in helpers/SmsSender.php (see README).';
    }
}
