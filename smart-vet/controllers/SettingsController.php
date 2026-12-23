<?php

require_once __DIR__ . '/../models/SettingsModel.php';
require_once __DIR__ . '/../helpers/Uploader.php';
require_once __DIR__ . '/../helpers/Validator.php';

class SettingsController
{
    private SettingsModel $model;
    public string $message = '';
    public string $error = '';
    public array $errors = [];

    public function __construct(PDO $pdo)
    {
        $this->model = new SettingsModel($pdo);
    }

    public function handle(): array
    {
        $current = $this->model->get();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $current;
        }

        $data = [
            'site_tagline' => trim($_POST['site_tagline'] ?? ''),
            'support_email' => trim($_POST['support_email'] ?? ''),
            'support_phone' => trim($_POST['support_phone'] ?? ''),
            'color_primary' => trim($_POST['color_primary'] ?? ''),
            'color_accent' => trim($_POST['color_accent'] ?? ''),
            'color_gold' => trim($_POST['color_gold'] ?? ''),
            'font_heading' => trim($_POST['font_heading'] ?? ''),
            'font_body' => trim($_POST['font_body'] ?? ''),
        ];

        $validator = (new Validator($data))
            ->length('site_tagline', 0, 255)
            ->required('support_email')->email('support_email')
            ->required('support_phone')->phone('support_phone')
            ->hexColor('color_primary')
            ->hexColor('color_accent')
            ->hexColor('color_gold')
            ->required('font_heading')->in('font_heading', SettingsModel::FONT_CHOICES)
            ->required('font_body')->in('font_body', SettingsModel::FONT_CHOICES);

        if ($validator->passes()) {
            $uploadError = null;
            $data['site_logo'] = Uploader::handle('site_logo', 'brand', $current['site_logo'], $uploadError);
            if ($uploadError !== null) {
                $validator->addError('site_logo', $uploadError);
            }
        }

        if ($validator->passes()) {
            $uploadError = null;
            $data['hero_photo'] = Uploader::handle('hero_photo', 'brand', $current['hero_photo'], $uploadError);
            if ($uploadError !== null) {
                $validator->addError('hero_photo', $uploadError);
            }
        }

        if (!$validator->passes()) {
            $this->errors = $validator->errors();
            $this->error = Translator::get('err_fix_form');
            return array_merge($current, $data);
        }

        $this->model->update($data);
        $this->message = Translator::get('msg_settings_saved');

        return $this->model->get();
    }
}
