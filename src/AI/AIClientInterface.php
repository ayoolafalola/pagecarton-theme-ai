<?php

declare(strict_types=1);

namespace PageCarton\AI;

interface AIClientInterface
{
    public function complete(AIRequest $request): AIResponse;
}
