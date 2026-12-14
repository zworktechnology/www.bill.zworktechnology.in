<?php

namespace App\Services\Auth;

use App\Models\AuthLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AuthLogger
{
    public function __construct(private readonly Request $request) {}

    public function record(string $event, ?User $user = null, array $context = []): void
    {
        try {
            AuthLog::create([
                'user_id' => $user?->getKey(),
                'event' => $event,
                'ip_address' => $this->request->ip(),
                'user_agent' => Str::limit((string) $this->request->userAgent(), 250, ''),
                'context' => $context ?: null,
            ]);
        } catch (Throwable $e) {
            // Auditing must never break sign-in.
            Log::warning('Auth log write failed', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }
}
