<?php
declare(strict_types=1);

final class View
{
    private string $viewsPath;
    private array $sharedData;

    public function __construct(string $viewsPath, array $sharedData = [])
    {
        $this->viewsPath = rtrim($viewsPath, '/\\');
        $this->sharedData = $sharedData;
    }

    public function render(string $template, array $data = [], ?string $layout = 'front_layout'): void
    {
        $templateFile = $this->viewsPath . '/' . ltrim($template, '/\\') . '.php';
        if (!is_file($templateFile)) {
            throw new RuntimeException("Vue introuvable : {$template}");
        }

        $vars = array_merge($this->sharedData, $data);
        $vars['pageTitle'] = $vars['pageTitle'] ?? ($vars['config']['app_name'] ?? 'Smart Sport');
        extract($vars, EXTR_SKIP);

        ob_start();
        require $templateFile;
        $content = (string)ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = $this->viewsPath . '/layouts/' . ltrim($layout, '/\\') . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException("Layout introuvable : {$layout}");
        }

        require $layoutFile;
    }
}
