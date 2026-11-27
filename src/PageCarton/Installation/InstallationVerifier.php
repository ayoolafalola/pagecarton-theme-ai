<?php

declare(strict_types=1);

namespace PageCarton\PageCarton\Installation;

use PageCarton\PageCarton\TemplateRules;
use PageCarton\PageCarton\WidgetRegistry;

final class InstallationVerifier
{
    /** @param null|callable(string):array{status:int,body:string} $transport */
    public function __construct(
        private readonly WidgetRegistry $widgets = new WidgetRegistry(),
        private readonly mixed $transport = null,
    ) {}

    public function verifyArchive(string $filename): CompatibilityReport
    {
        $r = new CompatibilityReport();
        $zip = new \ZipArchive();
        $opened = $zip->open($filename) === true;
        $r->add('ZIP_READABLE', $opened, $opened ? 'ZIP archive is readable.' : 'ZIP archive cannot be opened.');
        if (!$opened) {
            return $r;
        }
        $names = [];
        $unsafe = false;
        for ($i = 0;$i < $zip->numFiles;$i++) {
            $name = (string) $zip->getNameIndex($i);
            $names[] = $name;
            if ($name === '' || str_starts_with($name, '/') || str_contains($name, '..') || str_contains($name, "\0")) {
                $unsafe = true;
            }
        }
        $r->add('SAFE_ARCHIVE_PATHS', !$unsafe, $unsafe ? 'Archive contains unsafe paths.' : 'All archive paths are relative and safe.');
        foreach (['template.html','pagesettings','default-layout.html','assets/css/style.css','assets/js/script.js'] as $required) {
            $r->add('REQUIRED_FILE_' . strtoupper(str_replace(['.','/','-'], '_', $required)), in_array($required, $names, true), "Required file: {$required}");
        }
        $template = $zip->getFromName('template.html');
        $r->add('TEMPLATE_ANCHOR', is_string($template) && (new TemplateRules())->hasContentAnchor($template), 'template.html contains exactly one content anchor.');
        $settings = $zip->getFromName('pagesettings');
        $validSettings = is_string($settings) && is_array(json_decode($settings, true));
        $r->add('PAGESETTINGS_JSON', $validSettings, 'pagesettings contains valid JSON.');
        $zip->close();
        return $r;
    }

    public function verifyInstallation(string $baseUrl): CompatibilityReport
    {
        $r = new CompatibilityReport();
        $base = rtrim($baseUrl, '/');
        if (!preg_match('#^https?://#i', $base)) {
            $r->add('VALID_BASE_URL', false, 'Base URL must use HTTP or HTTPS.');
            return $r;
        }
        try {
            $home = $this->get($base . '/');
            $reachable = $home['status'] >= 200 && $home['status'] < 500;
            $r->add('INSTALLATION_REACHABLE', $reachable, "Installation returned HTTP {$home['status']}.");
            $catalog = $this->get($base . '/widgets?list_all_widgets=1');
            $available = $catalog['status'] >= 200 && $catalog['status'] < 300;
            $r->add('WIDGET_CATALOG_REACHABLE', $available, "Widget catalog returned HTTP {$catalog['status']}.");
            if ($available) {
                foreach (array_keys($this->widgets->all()) as $widget) {
                    $r->add('WIDGET_' . strtoupper($widget), str_contains($catalog['body'], $widget), "Registered widget available: {$widget}");
                }
            }
        } catch (\Throwable $error) {
            $r->add('INSTALLATION_REQUEST', false, $error->getMessage());
        }
        return $r;
    }

    private function get(string $url): array
    {
        if ($this->transport !== null) {
            return ($this->transport)($url);
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('The cURL extension is required.');
        }
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true,CURLOPT_FOLLOWLOCATION => true,CURLOPT_TIMEOUT => 20,CURLOPT_HTTPHEADER => ['Accept: text/html,application/json']]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false || $error !== '') {
            throw new \RuntimeException('PageCarton request failed: ' . $error);
        }
        return ['status' => $status,'body' => (string) $body];
    }
}
