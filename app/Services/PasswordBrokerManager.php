<?php

namespace App\Services;

use Illuminate\Auth\Passwords\PasswordBrokerManager as LaravelPasswordBrokerManager;
use Illuminate\Auth\Passwords\TokenRepositoryInterface;

class PasswordBrokerManager extends LaravelPasswordBrokerManager
{
    /** @param array<string, mixed> $config */
    protected function createTokenRepository(array $config): TokenRepositoryInterface
    {
        return new PasswordTokenRepository((int) ($config['expire'] ?? 60), (int) ($config['throttle'] ?? 60));
    }
}
