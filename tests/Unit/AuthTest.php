<?php

declare(strict_types=1);

namespace PageCarton\Tests\Unit;

use PageCarton\Http\Security\ArraySession;
use PageCarton\Http\Security\Auth;
use PageCarton\Http\Security\LoginThrottle;
use PageCarton\Http\Security\TooManyAttemptsException;
use PageCarton\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = Fixtures::tempDir('pagecarton-auth');
    }

    protected function tearDown(): void
    {
        Fixtures::removeDir($this->dir);
    }

    private function auth(?string $password, ?ArraySession $session = null): Auth
    {
        return new Auth($session ?? new ArraySession(), $password === null ? null : password_hash($password, PASSWORD_DEFAULT), new LoginThrottle($this->dir, maxFailures: 3));
    }

    public function testWithoutAPasswordOnlyThisMachineIsAllowed(): void
    {
        $auth = $this->auth(null);

        self::assertFalse($auth->passwordRequired());
        self::assertTrue($auth->isAllowed('127.0.0.1'));
        self::assertTrue($auth->isAllowed('::1'));
        self::assertFalse($auth->isAllowed('192.168.1.20'));
        self::assertFalse($auth->isAllowed(''));
    }

    public function testWithAPasswordEveryoneMustLogIn(): void
    {
        $session = new ArraySession();
        $auth = $this->auth('correct horse', $session);

        self::assertFalse($auth->isAllowed('127.0.0.1'));
        self::assertFalse($auth->login('wrong', '10.0.0.5'));
        self::assertTrue($auth->login('correct horse', '10.0.0.5'));
        self::assertTrue($auth->isAllowed('10.0.0.5'));
        self::assertSame(1, $session->regenerations, 'login issues a new session id');

        $auth->logout();
        self::assertFalse($auth->isAllowed('10.0.0.5'));
    }

    public function testBlocksAnAddressAfterRepeatedFailures(): void
    {
        $auth = $this->auth('secret');
        for ($i = 0; $i < 3; $i++) {
            self::assertFalse($auth->login('nope', '10.0.0.9'));
        }

        $this->expectException(TooManyAttemptsException::class);
        $auth->login('secret', '10.0.0.9');
    }

    public function testOtherAddressesAreNotBlocked(): void
    {
        $auth = $this->auth('secret');
        for ($i = 0; $i < 3; $i++) {
            $auth->login('nope', '10.0.0.9');
        }

        self::assertTrue($auth->login('secret', '10.0.0.10'));
    }

    public function testCsrfTokensMatchOnlyTheirOwnSession(): void
    {
        $auth = $this->auth(null);
        $token = $auth->csrfToken();

        self::assertSame(64, strlen($token));
        self::assertSame($token, $auth->csrfToken());
        self::assertTrue($auth->isValidCsrfToken($token));
        self::assertFalse($auth->isValidCsrfToken(null));
        self::assertFalse($auth->isValidCsrfToken(''));
        self::assertFalse($this->auth(null)->isValidCsrfToken($token));
    }

    public function testLoginRotatesTheCsrfToken(): void
    {
        $auth = $this->auth('secret');
        $before = $auth->csrfToken();
        $auth->login('secret', '127.0.0.1');

        self::assertNotSame($before, $auth->csrfToken());
    }

    public function testReadsThePasswordFromTheEnvironment(): void
    {
        $auth = Auth::fromEnvironment(new ArraySession(), env: ['STUDIO_PASSWORD' => 'from-env', 'STUDIO_PASSWORD_HASH' => '']);

        self::assertTrue($auth->passwordRequired());
        self::assertTrue($auth->login('from-env', '127.0.0.1'));
    }
}
