<?php

declare(strict_types=1);

namespace PageCarton\Tests\Http;

use PageCarton\AI\AIClientFactory;
use PageCarton\Http\Kernel;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\Http\Security\ArraySession;
use PageCarton\Http\Studio;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

/** End-to-end API behaviour through the real router, kernel, controllers and SQLite store. */
final class ApiTest extends TestCase
{
    private string $root;

    private ArraySession $session;

    private Kernel $kernel;

    private string $csrf = '';

    /** @var list<string> AI responses handed out in order */
    private array $aiOutputs = [];

    protected function setUp(): void
    {
        $this->root = Fixtures::tempDir('pagecarton-api');
        $this->session = new ArraySession();
        $this->kernel = $this->kernel([]);
        $this->csrf = (string) $this->get('/api/session')->data()['csrf_token'];
        $this->post('/api/themes/acme', Fixtures::theme()->toArray());
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->root);
    }

    /** @param array<string,string> $env */
    private function kernel(array $env): Kernel
    {
        $transport = function (array $payload): array {
            $text = array_shift($this->aiOutputs) ?? Fixtures::operationsJson([]);

            return ['status' => 'completed', 'output' => [['content' => [['type' => 'output_text', 'text' => $text]]]]];
        };
        $ai = AIClientFactory::fixed(new \PageCarton\AI\OpenAIResponsesClient('test-key', 'test-model', $transport), 'test', 'test-model');

        return Studio::kernel($this->root, $env + ['STUDIO_STORAGE' => 'sqlite'], $this->session, $ai, editorDocument: __DIR__ . '/../../public/app/index.html');
    }

    private function get(string $path, string $ip = '127.0.0.1'): Response
    {
        [$path, $query] = array_pad(explode('?', $path, 2), 2, '');
        parse_str($query, $params);

        return $this->kernel->handle(new Request('GET', $path, array_map('strval', $params), [], '', $ip));
    }

    /** @param array<string,mixed> $body */
    private function post(string $path, array $body = [], ?string $csrf = null, string $method = 'POST'): Response
    {
        return $this->kernel->handle(new Request($method, $path, [], ['x-csrf-token' => $csrf ?? $this->csrf], json_encode($body, JSON_THROW_ON_ERROR), '127.0.0.1'));
    }

    /** @param list<array<string,mixed>> $operations */
    private function aiWillReturn(array $operations): void
    {
        $this->aiOutputs[] = Fixtures::operationsJson(array_map(fn($op) => ['op' => $op['op'], 'target' => $op['target'], 'value_json' => json_encode($op['value'] ?? null), 'after' => null], $operations));
    }

    public function testServesTheEditorAndSecurityHeaders(): void
    {
        $response = $this->get('/');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('<html', $response->body);
        self::assertSame('nosniff', $response->headers['X-Content-Type-Options']);
        self::assertSame('SAMEORIGIN', $response->headers['X-Frame-Options']);
    }

    public function testListsAndLoadsThemes(): void
    {
        self::assertSame('acme', $this->get('/api/themes')->data()['themes'][0]['id']);
        self::assertSame('Changed', $this->get('/api/themes/acme')->data()['pages'][0]['sections'][1]['props']['heading'] ?? $this->get('/api/themes/acme')->data()['pages'][0]['sections'][0]['props']['heading']);
    }

    public function testRejectsWritesWithoutTheCsrfToken(): void
    {
        $response = $this->post('/api/themes/acme/undo', [], csrf: '');

        self::assertSame(403, $response->status);
        self::assertSame('CSRF_TOKEN_INVALID', $response->data()['error']['code']);
    }

    public function testRejectsRemoteClientsWhenNoPasswordIsSet(): void
    {
        $response = $this->get('/api/themes', ip: '203.0.113.9');

        self::assertSame(401, $response->status);
        self::assertSame('AUTH_REQUIRED', $response->data()['error']['code']);
    }

    public function testRequiresLoginWhenAPasswordIsSet(): void
    {
        $this->kernel = $this->kernel(['STUDIO_PASSWORD' => 'open sesame']);

        self::assertSame(401, $this->get('/api/themes')->status);
        self::assertSame(401, $this->post('/api/login', ['password' => 'wrong'])->status);
        $login = $this->post('/api/login', ['password' => 'open sesame']);
        self::assertSame(200, $login->status);
        $this->csrf = (string) $login->data()['csrf_token'];
        self::assertSame(200, $this->get('/api/themes', ip: '203.0.113.9')->status);
    }

    public function testMapsErrorsToStatusCodes(): void
    {
        self::assertSame(404, $this->get('/api/themes/missing')->status);
        self::assertSame(404, $this->get('/api/nothing-here')->status);
        self::assertSame(405, $this->post('/api/themes', [])->status);
        self::assertSame(422, $this->post('/api/themes/acme/operations', ['operations' => [['op' => 'remove', 'target' => 'home.missing']]])->status);
        $bad = $this->kernel->handle(new Request('POST', '/api/themes/acme/operations', [], ['x-csrf-token' => $this->csrf], '{not json', '127.0.0.1'));
        self::assertSame(400, $bad->status);
        self::assertSame('INVALID_JSON', $bad->data()['error']['code']);
    }

    public function testReturnsAConflictForStaleWrites(): void
    {
        $op = ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Two'];
        self::assertSame(200, $this->post('/api/themes/acme/operations', ['operations' => [$op], 'expected_version' => 1])->status);
        $stale = $this->post('/api/themes/acme/operations', ['operations' => [$op], 'expected_version' => 1]);

        self::assertSame(409, $stale->status);
        self::assertSame(2, $stale->data()['error']['current_version']);
    }

    public function testHistoryRestoreAndVersions(): void
    {
        $this->post('/api/themes/acme/operations', ['operations' => [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Two']], 'summary' => 'Renamed']);
        $history = $this->get('/api/themes/acme/history')->data()['history'];
        self::assertCount(2, $history);
        self::assertSame('Renamed', $history[1]['meta']['summary']);
        self::assertSame(1, $this->get('/api/themes/acme/versions/1')->data()['theme']['version']);

        $restored = $this->post('/api/themes/acme/versions/1/restore');
        self::assertSame(3, $restored->data()['theme']['version']);
    }

    public function testRendersPreviewsAndExports(): void
    {
        self::assertStringContainsString('data-pc-id="hero_01"', $this->get('/api/themes/acme/preview/home')->body);
        self::assertStringContainsString('<html', $this->get('/api/themes/acme/html-preview/services')->body);
        $zip = $this->get('/api/themes/acme/export');
        self::assertSame('application/zip', $zip->headers['Content-Type']);
        self::assertStringContainsString('acme.zip', $zip->headers['Content-Disposition']);
        self::assertNotNull($zip->file);
        unlink((string) $zip->file);
    }

    public function testUploadsAssetsAndServesThemFromTheStore(): void
    {
        $png = base64_encode((string) file_get_contents(Fixtures::pixelPng($this->root . '/pixel.png')));
        $upload = $this->post('/api/themes/acme/assets', ['id' => 'logo', 'data_url' => 'data:image/png;base64,' . $png]);
        self::assertSame(201, $upload->status);
        $file = $upload->data()['asset']['file'];

        $media = $this->get('/media/' . $file);
        self::assertSame('image/png', $media->headers['Content-Type']);
        self::assertStringContainsString('sandbox', $media->headers['Content-Security-Policy']);
        self::assertSame(404, $this->get('/media/..%2Fstudio.sqlite')->status);
    }

    public function testCreatesThemesFromTemplates(): void
    {
        $response = $this->post('/api/themes/shop/from-template', ['template_id' => 'commerce-modern', 'site_name' => 'Shop']);

        self::assertSame(201, $response->status);
        self::assertSame('template', $this->get('/api/themes/shop/history')->data()['history'][0]['meta']['source']);
    }

    public function testListsTemplateCategoriesDemoPicturesAndNavigationStyles(): void
    {
        $templates = $this->get('/api/templates')->data();
        self::assertSame([true, true, true, true, true], array_column($templates['categories'], 'available'));
        self::assertStringStartsWith('/assets/demo/', $templates['templates'][0]['image']);

        $images = $this->get('/api/demo-images')->data()['images'];
        self::assertContains('office.jpg', array_column($images, 'file'));

        $navigation = $this->get('/api/navigation-styles')->data();
        self::assertContains('split', array_column($navigation['presets'], 'id'));
        self::assertContains('centered', array_column($navigation['layouts'], 'value'));
    }

    public function testStyleSuggestionsKeepOnlyStyleChanges(): void
    {
        $this->aiWillReturn([
            ['op' => 'update', 'target' => 'design.colors.primary', 'value' => '#ff0000'],
            ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Sneaky copy edit'],
        ]);
        $response = $this->post('/api/themes/acme/ai-suggest', ['instruction' => 'Make it bolder']);

        self::assertSame(200, $response->status);
        self::assertCount(1, $response->data()['operations']);
        self::assertSame('design.colors.primary', $response->data()['operations'][0]['target']);
        self::assertCount(1, $response->data()['rejected']);
    }

    public function testProposalsPreviewThenApplyOnlyWhenAccepted(): void
    {
        $this->aiWillReturn([
            ['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Shop the sale'],
            ['op' => 'remove', 'target' => 'home.missing'],
            ['op' => 'update', 'target' => 'design.colors.primary', 'value' => '#222222'],
        ]);
        $proposal = $this->post('/api/themes/acme/proposals', ['instruction' => 'Sale banner'])->data();

        self::assertSame(1, $proposal['base_version']);
        self::assertSame([true, false, true], array_column($proposal['changes'], 'valid'));
        self::assertStringContainsString('“Changed” → “Shop the sale”', $proposal['changes'][0]['summary']);
        self::assertSame('Changed', $this->get('/api/themes/acme')->data()['pages'][0]['sections'][1]['props']['heading'] ?? null, 'nothing saved before accepting');

        $preview = $this->get('/api/themes/acme/proposals/' . $proposal['id'] . '/preview/home?selected=0');
        self::assertStringContainsString('Shop the sale', $preview->body);
        self::assertStringNotContainsString('#222222', $preview->body);

        $accepted = $this->post('/api/themes/acme/proposals/' . $proposal['id'] . '/accept', ['selected' => [0]])->data();
        self::assertSame(2, $accepted['theme']['theme']['version']);
        self::assertSame('accepted', $accepted['proposal']['status']);
        $history = $this->get('/api/themes/acme/history')->data()['history'];
        self::assertSame('ai', $history[1]['meta']['source']);
        self::assertSame($proposal['id'], $history[1]['meta']['proposal_id']);
        self::assertSame(422, $this->post('/api/themes/acme/proposals/' . $proposal['id'] . '/accept')->status, 'cannot accept twice');
    }

    public function testAcceptingAProposalAfterTheThemeChangedIsAConflict(): void
    {
        $this->aiWillReturn([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'AI']]);
        $proposal = $this->post('/api/themes/acme/proposals', ['instruction' => 'x'])->data();
        $this->post('/api/themes/acme/operations', ['operations' => [['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Human']]]);

        self::assertSame(409, $this->post('/api/themes/acme/proposals/' . $proposal['id'] . '/accept')->status);
    }

    public function testRefiningCreatesALinkedProposal(): void
    {
        $this->aiWillReturn([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'First']]);
        $this->aiWillReturn([['op' => 'replace', 'target' => 'home.hero_01.props.heading', 'value' => 'Second']]);
        $first = $this->post('/api/themes/acme/proposals', ['instruction' => 'Headline'])->data();
        $second = $this->post('/api/themes/acme/proposals/' . $first['id'] . '/refine', ['message' => 'shorter'])->data();

        self::assertSame($first['id'], $second['parent_id']);
        self::assertStringContainsString('Revise it as follows: shorter', $second['instruction']);
        self::assertSame('superseded', $this->get('/api/themes/acme/proposals/' . $first['id'])->data()['status']);
    }

    public function testExplainsWhenNoAiProviderIsConfigured(): void
    {
        $kernel = Studio::kernel($this->root, ['STUDIO_STORAGE' => 'sqlite'], $this->session, new AIClientFactory([]), editorDocument: __DIR__ . '/../../public/app/index.html');
        $response = $kernel->handle(new Request('POST', '/api/themes/acme/proposals', [], ['x-csrf-token' => $this->csrf], '{"instruction":"x"}', '127.0.0.1'));

        self::assertSame(503, $response->status);
        self::assertSame('NOT_CONFIGURED', $response->data()['error']['code']);
    }
}
