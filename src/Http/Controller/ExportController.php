<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\ThemeService;
use PageCarton\Http\Request;
use PageCarton\Http\Response;

final class ExportController
{
    public function __construct(private readonly ThemeService $themes) {}

    /** @param array<string,string> $params */
    public function pagecarton(Request $request, array $params): Response
    {
        $file = $this->temporaryFile('pc-theme-');
        $this->themes->exportZip($params['id'], $file);

        return Response::download($file, $params['id'] . '.zip');
    }

    /** @param array<string,string> $params */
    public function html5(Request $request, array $params): Response
    {
        $file = $this->temporaryFile('html5-theme-');
        $this->themes->exportHtmlZip($params['id'], $file);

        return Response::download($file, $params['id'] . '-html5.zip');
    }

    private function temporaryFile(string $prefix): string
    {
        $file = tempnam(sys_get_temp_dir(), $prefix);
        if ($file === false) {
            throw new \RuntimeException('Unable to create export file.');
        }

        return $file;
    }
}
