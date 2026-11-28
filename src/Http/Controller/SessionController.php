<?php

declare(strict_types=1);

namespace PageCarton\Http\Controller;

use PageCarton\Application\AIEditService;
use PageCarton\Http\Request;
use PageCarton\Http\Response;
use PageCarton\Http\Security\Auth;

final class SessionController
{
    public function __construct(private readonly Auth $auth, private readonly AIEditService $ai) {}

    public function show(Request $request): Response
    {
        return Response::json([
            'authenticated' => $this->auth->isAllowed($request->clientIp),
            'password_required' => $this->auth->passwordRequired(),
            'csrf_token' => $this->auth->csrfToken(),
            'ai' => $this->ai->describe() + ['configured' => $this->ai->isConfigured()],
        ]);
    }

    public function login(Request $request): Response
    {
        if (!$this->auth->login((string) $request->input('password', ''), $request->clientIp)) {
            return Response::error(401, 'LOGIN_FAILED', 'Wrong password.');
        }

        return Response::json(['authenticated' => true, 'csrf_token' => $this->auth->csrfToken()]);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return Response::json(['authenticated' => false, 'csrf_token' => $this->auth->csrfToken()]);
    }
}
