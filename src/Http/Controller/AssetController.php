<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\ThemeService;
use PageCarton\Assets\AssetManager;
use PageCarton\Http\Request;
use PageCarton\Http\Response;

final class AssetController
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    public function __construct(private readonly ThemeService $themes, private readonly AssetManager $assets) {}

    /** @param array<string,string> $params */
    public function upload(Request $request, array $params): Response
    {
        $assetId = (string) $request->input('id', '');
        if (!preg_match('#^data:([a-z0-9.+-]+/[a-z0-9.+-]+);base64,(.+)$#is', (string) $request->input('data_url', ''), $match)) {
            throw new \InvalidArgumentException('Asset must be a base64 data URL.');
        }
        $binary = base64_decode($match[2], true);
        if ($binary === false || strlen($binary) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Asset is invalid or larger than 10 MB.');
        }
        $temporary = tempnam(sys_get_temp_dir(), 'pc-upload-');
        if ($temporary === false) {
            throw new \RuntimeException('Unable to create upload file.');
        }
        try {
            file_put_contents($temporary, $binary);
            $asset = $this->assets->import($assetId, $temporary, (string) $request->input('alt', ''));
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
        $theme = $this->themes->apply($params['id'], [['op' => 'update', 'target' => 'assets.' . $assetId, 'value' => $asset]], $request->expectedVersion(), ['source' => 'user', 'summary' => 'Uploaded ' . $assetId]);

        return Response::json(['asset' => $theme->assets[$assetId], 'theme' => $theme->toArray()], 201);
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params): Response
    {
        $path = $this->assets->pathOf($params['file']);
        if ($path === null) {
            return Response::error(404, 'NOT_FOUND', 'Asset not found.');
        }

        return Response::file($path, $this->assets->mimeOf($params['file']) ?? 'application/octet-stream', [
            // SVGs can carry scripts; this keeps any stored file inert even when opened directly.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
