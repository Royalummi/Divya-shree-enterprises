<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->get();

        return view('account.addresses.index', compact('addresses'));
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated): void {
            if (! empty($validated['is_default']) || ! $user->addresses()->exists()) {
                $user->addresses()->update(['is_default' => false]);
                $validated['is_default'] = true;
            }

            $user->addresses()->create($validated);
        });

        return back()->with('cart_status', 'Delivery address saved.');
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $address, $validated): void {
            if (! empty($validated['is_default'])) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update($validated);
        });

        return back()->with('cart_status', 'Delivery address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        $address->delete();

        return back()->with('cart_status', 'Delivery address deleted.');
    }
}
