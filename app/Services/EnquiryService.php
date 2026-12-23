<?php

namespace App\Services;

use App\Enums\EnquirySource;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnquiryService
{
    public function __construct(
        private readonly EnquiryCartService $cartService,
    ) {}

    /**
     * Create an enquiry for a single product directly from a product detail page.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createSingleProductEnquiry(
        Product $product,
        array $payload,
        ?User $user,
        ?string $ipAddress = null,
    ): Enquiry {
        abort_unless($product->is_active, 404);

        $quantity = max(1, min(99, (int) ($payload['quantity'] ?? 1)));
        $itemNote = isset($payload['item_note']) && trim((string) $payload['item_note']) !== ''
            ? mb_substr(trim((string) $payload['item_note']), 0, 300)
            : null;

        return DB::transaction(function () use ($product, $quantity, $itemNote, $payload, $user, $ipAddress): Enquiry {
            $enquiry = $this->createEnquiryRecord($payload, EnquirySource::SingleProduct, $user, $ipAddress);

            $enquiry->items()->create([
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'product_sku_snapshot' => $product->sku,
                'product_type_snapshot' => $product->product_type->value,
                'unit_price_snapshot' => $product->price,
                'quantity' => $quantity,
                'item_note' => $itemNote,
            ]);

            $this->recordInitialStatus($enquiry, $user);

            return $enquiry->load('items');
        });
    }

    /**
     * Convert the current customer's or guest's Enquiry Cart into a submitted enquiry.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createFromCart(
        array $payload,
        ?User $user,
        string $sessionId,
        ?string $ipAddress = null,
    ): Enquiry {
        return DB::transaction(function () use ($payload, $user, $sessionId, $ipAddress): Enquiry {
            $cartItems = $this->cartService->getItems($user, $sessionId);

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Your enquiry cart is empty. Add at least one item before submitting.',
                ]);
            }

            $enquiry = $this->createEnquiryRecord($payload, EnquirySource::EnquiryCart, $user, $ipAddress);

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product;
                if (! $product || ! $product->is_active) {
                    continue;
                }

                $enquiry->items()->create([
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'product_sku_snapshot' => $product->sku,
                    'product_type_snapshot' => $product->product_type->value,
                    'unit_price_snapshot' => $product->price,
                    'quantity' => $cartItem->quantity,
                    'item_note' => $cartItem->notes,
                ]);
            }

            if ($enquiry->items()->count() === 0) {
                throw ValidationException::withMessages([
                    'cart' => 'No active items were found in your enquiry cart.',
                ]);
            }

            $this->recordInitialStatus($enquiry, $user);
            $this->cartService->clear($user, $sessionId);

            return $enquiry->load('items');
        });
    }

    /**
     * Update enquiry status, quote total, and notes from Admin Panel with audit logging.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateByAdmin(Enquiry $enquiry, array $data, User $admin): Enquiry
    {
        return DB::transaction(function () use ($enquiry, $data, $admin): Enquiry {
            $oldStatus = $enquiry->status;
            $newStatus = EnquiryStatus::from((string) $data['status']);

            $enquiry->status = $newStatus;
            $enquiry->quoted_total = $data['quoted_total'] ?? null;
            $enquiry->customer_visible_note = isset($data['customer_visible_note']) && trim((string) $data['customer_visible_note']) !== ''
                ? trim((string) $data['customer_visible_note'])
                : null;
            $enquiry->internal_admin_note = isset($data['internal_admin_note']) && trim((string) $data['internal_admin_note']) !== ''
                ? trim((string) $data['internal_admin_note'])
                : null;
            $enquiry->save();

            $statusNote = isset($data['status_note']) && trim((string) $data['status_note']) !== ''
                ? trim((string) $data['status_note'])
                : null;

            if ($oldStatus !== $newStatus || $statusNote !== null) {
                $enquiry->statusLogs()->create([
                    'changed_by_user_id' => $admin->id,
                    'old_status' => $oldStatus->value,
                    'new_status' => $newStatus->value,
                    'note' => $statusNote ?? "Status updated from {$oldStatus->label()} to {$newStatus->label()}.",
                ]);
            }

            return $enquiry->fresh(['items', 'statusLogs.changedBy', 'user']);
        });
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createEnquiryRecord(
        array $payload,
        EnquirySource $source,
        ?User $user,
        ?string $ipAddress,
    ): Enquiry {
        $enquiry = new Enquiry([
            'user_id' => $user?->id,
            'customer_name' => trim((string) $payload['customer_name']),
            'customer_phone' => self::normalizePhone((string) $payload['customer_phone']),
            'customer_email' => isset($payload['customer_email']) && trim((string) $payload['customer_email']) !== ''
                ? strtolower(trim((string) $payload['customer_email']))
                : null,
            'city' => isset($payload['city']) && trim((string) $payload['city']) !== ''
                ? trim((string) $payload['city'])
                : null,
            'preferred_contact' => $payload['preferred_contact'],
            'customer_message' => isset($payload['customer_message']) && trim((string) $payload['customer_message']) !== ''
                ? trim((string) $payload['customer_message'])
                : null,
            'source' => $source->value,
        ]);

        $enquiry->reference_number = $this->generateReferenceNumber();
        $enquiry->status = EnquiryStatus::New;
        $enquiry->ip_address = $ipAddress;
        $enquiry->save();

        return $enquiry;
    }

    private function recordInitialStatus(Enquiry $enquiry, ?User $user): void
    {
        $enquiry->statusLogs()->create([
            'changed_by_user_id' => $user?->id,
            'old_status' => null,
            'new_status' => EnquiryStatus::New->value,
            'note' => 'Enquiry submitted via '.$enquiry->source->label().'.',
        ]);
    }

    private function generateReferenceNumber(): string
    {
        $prefix = 'DSE-'.now()->format('Ym').'-';

        $latest = Enquiry::query()
            ->where('reference_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('reference_number');

        $nextNumber = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = Enquiry::query()->where('reference_number', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }
}
