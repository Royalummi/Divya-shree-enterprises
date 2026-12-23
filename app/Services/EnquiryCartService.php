<?php

namespace App\Services;

use App\Models\EnquiryCartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnquiryCartService
{
    public const SESSION_TOKEN_KEY = 'enquiry_cart_token';

    public function resolveGuestToken(Session $session, bool $createIfMissing = true): string
    {
        $token = $session->get(self::SESSION_TOKEN_KEY);

        if (is_string($token) && $token !== '') {
            return $token;
        }

        if (! $createIfMissing) {
            return '';
        }

        $token = (string) Str::uuid();
        $session->put(self::SESSION_TOKEN_KEY, $token);

        return $token;
    }

    /**
     * Fetch active cart items with eager-loaded product details.
     *
     * @return Collection<int, EnquiryCartItem>
     */
    public function getItems(?User $user, string $guestToken): Collection
    {
        if (! $user && $guestToken === '') {
            return new Collection();
        }

        return $this->ownerQuery($user, $guestToken)
            ->whereHas('product', fn (Builder $q) => $q->active())
            ->with(['product.brand', 'product.primaryImage', 'product.phoneSpec', 'product.componentSpec', 'product.bulkPricingTiers'])
            ->orderBy('id')
            ->get();
    }

    public function count(?User $user, string $guestToken): int
    {
        if (! $user && $guestToken === '') {
            return 0;
        }

        return (int) $this->ownerQuery($user, $guestToken)
            ->whereHas('product', fn (Builder $q) => $q->active())
            ->sum('quantity');
    }

    public function addProduct(Product $product, int $quantity, ?string $notes, ?User $user, string $guestToken): EnquiryCartItem
    {
        abort_unless($product->is_active, 404);

        $quantity = max(1, min(99, $quantity));
        $cleanNotes = $notes !== null ? mb_substr(trim($notes), 0, 300) : null;

        return DB::transaction(function () use ($product, $quantity, $cleanNotes, $user, $guestToken): EnquiryCartItem {
            $existing = $this->ownerQuery($user, $guestToken)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->quantity = min(99, $existing->quantity + $quantity);
                if ($cleanNotes !== null && $cleanNotes !== '') {
                    $existing->notes = $cleanNotes;
                }
                $existing->save();

                return $existing;
            }

            return EnquiryCartItem::create([
                'user_id' => $user?->id,
                'session_id' => $user ? null : $guestToken,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'notes' => $cleanNotes !== '' ? $cleanNotes : null,
            ]);
        });
    }

    public function updateItem(EnquiryCartItem $item, int $quantity, ?string $notes, ?User $user, string $guestToken): void
    {
        abort_unless($this->ownsItem($item, $user, $guestToken), 403);

        $item->quantity = max(1, min(99, $quantity));
        $item->notes = $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 300) : null;
        $item->save();
    }

    public function removeItem(EnquiryCartItem $item, ?User $user, string $guestToken): void
    {
        abort_unless($this->ownsItem($item, $user, $guestToken), 403);

        $item->delete();
    }

    public function clear(?User $user, string $guestToken): void
    {
        if (! $user && $guestToken === '') {
            return;
        }

        $this->ownerQuery($user, $guestToken)->delete();
    }

    /**
     * Merge guest enquiry cart items into the authenticated customer's cart.
     */
    public function mergeGuestSessionToUser(string $guestToken, User $user): void
    {
        if ($guestToken === '') {
            return;
        }

        DB::transaction(function () use ($guestToken, $user): void {
            $guestItems = EnquiryCartItem::query()
                ->whereNull('user_id')
                ->where('session_id', $guestToken)
                ->lockForUpdate()
                ->get();

            foreach ($guestItems as $guestItem) {
                $userItem = EnquiryCartItem::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $guestItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($userItem) {
                    $userItem->quantity = min(99, $userItem->quantity + $guestItem->quantity);
                    if (blank($userItem->notes) && filled($guestItem->notes)) {
                        $userItem->notes = $guestItem->notes;
                    }
                    $userItem->save();
                    $guestItem->delete();
                } else {
                    $guestItem->user_id = $user->id;
                    $guestItem->session_id = null;
                    $guestItem->save();
                }
            }
        });
    }

    public function ownsItem(EnquiryCartItem $item, ?User $user, string $guestToken): bool
    {
        if ($user) {
            return $item->user_id === $user->id;
        }

        return $guestToken !== '' && $item->user_id === null && $item->session_id === $guestToken;
    }

    private function ownerQuery(?User $user, string $guestToken): Builder
    {
        if ($user) {
            return EnquiryCartItem::query()->where('user_id', $user->id);
        }

        return EnquiryCartItem::query()
            ->whereNull('user_id')
            ->where('session_id', $guestToken);
    }
}
