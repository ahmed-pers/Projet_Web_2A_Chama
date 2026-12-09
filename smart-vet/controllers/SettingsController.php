<?php

require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../helpers/Uploader.php';

/**
 * Backs backoffice/settings.php: the one page where the admin can change
 * the whole front office's colors, fonts, support contact info and photos.
 */
class SettingsController
{
    private SettingsModel $model;
    public string $message = '';
    public string $error = '';

    public function __construct(PDO $pdo)
    {
        $this->model = new SettingsModel($pdo);
    }

    public function handle(): array
    {
        $current = $this->model->get();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $d = [
                'site_tagline' => trim($_POST['site_tagline'] ?? ''),
                'support_email' => trim($_POST['support_email'] ?? ''),
                'support_phone' => trim($_POST['support_phone'] ?? ''),
                'color_primary' => trim($_POST['color_primary'] ?? ''),
                'color_accent' => trim($_POST['color_accent'] ?? ''),
                'color_gold' => trim($_POST['color_gold'] ?? ''),
                'font_heading' => trim($_POST['font_heading'] ?? ''),
                'font_body' => trim($_POST['font_body'] ?? ''),
            ];

            if ($d['support_email'] !== '' && !filter_var($d['support_email'], FILTER_VALIDATE_EMAIL)) {
                $this->error = 'Please enter a valid support email address.';
            } elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $d['color_primary'])
                || !preg_match('/^#[0-9a-fA-F]{6}$/', $d['color_accent'])
                || !preg_match('/^#[0-9a-fA-F]{6}$/', $d['color_gold'])) {
                $this->error = 'Colors must be a hex code like #1a7fb4.';
            } elseif (!in_array($d['font_heading'], SettingsModel::FONT_CHOICES, true)
                || !in_array($d['font_body'], SettingsModel::FONT_CHOICES, true)) {
                $this->error = 'Please choose a font from the list.';
            } else {
                $uploadError = null;
                $d['site_logo'] = Uploader::handle('site_logo', 'brand', $current['site_logo'], $uploadError);
                $d['hero_photo'] = Uploader::handle('hero_photo', 'brand', $current['hero_photo'], $uploadError);

                if ($uploadError !== null) {
                    $this->error = $uploadError;
                } else {
                    $this->model->update($d);
                    $this->message = 'Settings saved. Reload the front office to see the changes.';
                    // the model may have rejected an empty value and filled in a default
                    $current = $this->model->get();
                }
            }
        }

        return $current;
    }
}
