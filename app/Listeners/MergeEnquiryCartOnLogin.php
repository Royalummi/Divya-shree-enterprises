<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\EnquiryCartService;
use Illuminate\Auth\Events\Login;

class MergeEnquiryCartOnLogin
{
    public function __construct(
        private readonly EnquiryCartService $cartService,
    ) {}

    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || ! app()->bound('request')) {
            return;
        }

        $request = request();
        if (! $request->hasSession()) {
            return;
        }

        $guestToken = $this->cartService->resolveGuestToken($request->session(), createIfMissing: false);
        if ($guestToken === '') {
            return;
        }

        $this->cartService->mergeGuestSessionToUser($guestToken, $event->user);
        $request->session()->forget(EnquiryCartService::SESSION_TOKEN_KEY);
    }
}
