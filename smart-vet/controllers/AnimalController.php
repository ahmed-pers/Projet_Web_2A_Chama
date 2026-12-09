<?php

require_once __DIR__ . '/../models/AnimalModel.php';
require_once __DIR__ . '/../helpers/Uploader.php';

/**
 * Controller = decides what to do with the request (add/edit/delete/list),
 * checks the data is correct, then hands everything to the view (the HTML file).
 * The SAME controller is used by both the frontoffice and backoffice pets page,
 * only the "$office" text changes a few labels/links.
 */
class AnimalController
{
    private AnimalModel $model;
    private string $office; // 'front' or 'back'
    public string $message = '';
    public string $error = '';
    public ?array $editing = null; // animal being edited, or null

    public function __construct(PDO $pdo, string $office)
    {
        $this->model = new AnimalModel($pdo);
        $this->office = $office;
    }

    /** reads the form, checks it, does the action, then returns the list to display */
    public function handle(): array
    {
        // ----- delete -----
        if (isset($_GET['delete'])) {
            $this->model->delete((int) $_GET['delete']);
            $this->message = 'Pet deleted.';
        }

        // ----- add or edit (same form, both send a POST) -----
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $this->readAndValidate();

            if ($this->error === '') {
                $existingId = !empty($_POST['id']) ? (int) $_POST['id'] : null;
                $existingPhoto = $existingId !== null ? ($this->model->find($existingId)['photo'] ?? null) : null;

                $uploadError = null;
                $data['photo'] = Uploader::handle('photo', 'animals', $existingPhoto, $uploadError);

                if ($uploadError) {
                    $this->error = $uploadError;
                } elseif ($existingId !== null) {
                    $this->model->update($existingId, $data);
                    $this->message = 'Pet updated.';
                } else {
                    $this->model->create($data);
                    $this->message = 'Pet added.';
                }
            }
        }

        // ----- open the edit form -----
        if (isset($_GET['edit'])) {
            $this->editing = $this->model->find((int) $_GET['edit']);
        }

        return $this->model->all();
    }

    /** simple business rules (required fields, allowed values, number range, email format) */
    private function readAndValidate(): array
    {
        $d = [
            'nom' => trim($_POST['nom'] ?? ''),
            'type' => trim($_POST['type'] ?? ''),
            'race' => trim($_POST['race'] ?? ''),
            'age' => trim($_POST['age'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'nom_proprietaire' => trim($_POST['nom_proprietaire'] ?? ''),
            'email_proprietaire' => trim($_POST['email_proprietaire'] ?? ''),
            'telephone_proprietaire' => trim($_POST['telephone_proprietaire'] ?? ''),
        ];

        if ($d['nom'] === '' || $d['nom_proprietaire'] === '') {
            $this->error = 'The pet name and the owner name are required.';
        } elseif (!in_array($d['type'], AnimalModel::TYPES, true)) {
            $this->error = 'Please choose a valid pet type.';
        } elseif ($d['age'] !== '' && (!is_numeric($d['age']) || $d['age'] < 0 || $d['age'] > 60)) {
            $this->error = 'Age must be a number between 0 and 60.';
        } elseif ($d['email_proprietaire'] !== '' && !filter_var($d['email_proprietaire'], FILTER_VALIDATE_EMAIL)) {
            $this->error = 'Please enter a valid email address.';
        }

        $d['age'] = $d['age'] === '' ? null : (int) $d['age'];

        return $d;
    }
}
