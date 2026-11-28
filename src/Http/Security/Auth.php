<?php

declare(strict_types=1);

namespace PageCarton\Http\Security;

/**
 * Single-user access control for the studio.
 *
 * With a password configured, every API call needs a logged-in session. Without one, the studio
 * only answers requests from this machine. Either way, every state-changing request must carry
 * the session's CSRF token in the X-CSRF-Token header.
 */
final class Auth
{
    private const LOOPBACK = ['127.0.0.1', '::1'];

    public function __construct(
        private readonly SessionInterface $session,
        private readonly ?string $passwordHash,
        private readonly ?LoginThrottle $throttle = null,
    ) {}

    /** @param array<string,string|false> $env */
    public static function fromEnvironment(SessionInterface $session, ?LoginThrottle $throttle = null, ?array $env = null): self
    {
        $hash = (string) ($env['STUDIO_PASSWORD_HASH'] ?? getenv('STUDIO_PASSWORD_HASH'));
        $plain = (string) ($env['STUDIO_PASSWORD'] ?? getenv('STUDIO_PASSWORD'));
        if ($hash === '' && $plain !== '') {
            $hash = password_hash($plain, PASSWORD_DEFAULT);
        }

        return new self($session, $hash !== '' ? $hash : null, $throttle);
    }

    public function passwordRequired(): bool
    {
        return $this->passwordHash !== null;
    }

    public static function isLoopback(string $address): bool
    {
        return in_array($address, self::LOOPBACK, true);
    }

    /** Whether a request from $address may use the API. */
    public function isAllowed(string $address): bool
    {
        if ($this->passwordRequired()) {
            return $this->session->get('authenticated') === true;
        }

        return self::isLoopback($address);
    }

    public function login(string $password, string $address): bool
    {
        if (!$this->passwordRequired()) {
            return self::isLoopback($address);
        }
        if ($this->throttle?->isBlocked($address)) {
            throw new TooManyAttemptsException('Too many failed logins. Try again in 15 minutes.');
        }
        if (!password_verify($password, (string) $this->passwordHash)) {
            $this->throttle?->recordFailure($address);

            return false;
        }
        $this->throttle?->clear($address);
        $this->session->regenerate();
        $this->session->set('authenticated', true);
        $this->session->remove('csrf_token');

        return true;
    }

    public function logout(): void
    {
        $this->session->remove('authenticated');
        $this->session->remove('csrf_token');
        $this->session->regenerate();
    }

    public function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }

    public function isValidCsrfToken(?string $token): bool
    {
        $expected = $this->session->get('csrf_token');

        return is_string($expected) && is_string($token) && $token !== '' && hash_equals($expected, $token);
    }
}
