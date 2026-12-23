<?php

namespace App\Providers;

use App\Enums\EnquiryStatus;
use App\Listeners\MergeEnquiryCartOnLogin;
use App\Models\Address;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\RepairTicket;
use App\Models\Wishlist;
use App\Policies\AddressPolicy;
use App\Policies\EnquiryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\RepairTicketPolicy;
use App\Policies\WishlistPolicy;
use App\Services\EnquiryCartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Enquiry::class, EnquiryPolicy::class);
        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(RepairTicket::class, RepairTicketPolicy::class);
        Gate::policy(Wishlist::class, WishlistPolicy::class);

        Event::listen(Login::class, MergeEnquiryCartOnLogin::class);

        View::composer('layouts.app', function ($view): void {
            $items = collect();
            $count = 0;
            $estimate = 0;
            if (app()->bound('request')) {
                $request = request();
                $cartService = app(EnquiryCartService::class);
                $guestToken = $request->hasSession()
                    ? $cartService->resolveGuestToken($request->session(), createIfMissing: false)
                    : '';
                $items = $cartService->getItems($request->user(), $guestToken);
                $count = (int) $items->sum('quantity');
                $estimate = (float) $items->sum(fn ($item) => $item->lineEstimate());
            }
            $view->with([
                'enquiryCartItems' => $items,
                'enquiryCartCount' => $count,
                'enquiryCartEstimate' => $estimate,
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            $view->with('pendingEnquiriesCount', Enquiry::where('status', EnquiryStatus::New->value)->count());
        });
    }
}
