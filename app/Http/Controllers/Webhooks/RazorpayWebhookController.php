<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Services\RazorpayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class RazorpayWebhookController extends Controller
{
    public function __construct(
        private readonly RazorpayService $razorpayService,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $this->razorpayService->verifyWebhookSignature($rawBody, $signature)) {
            return response()->json(['error' => 'Invalid webhook signature.'], 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['error' => 'Malformed JSON payload.'], 400);
        }

        $eventType = (string) ($payload['event'] ?? 'unknown');
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $rawBody));

        $webhookEvent = PaymentWebhookEvent::firstOrCreate(
            ['event_id' => $eventId],
            [
                'gateway' => 'razorpay',
                'event_type' => $eventType,
                'signature_valid' => true,
                'payload' => $payload,
            ]
        );

        if ($webhookEvent->processed_at !== null) {
            return response()->json(['status' => 'already_processed']);
        }

        try {
            $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
            $refundEntity = $payload['payload']['refund']['entity'] ?? [];
            $gatewayOrderId = (string) ($paymentEntity['order_id'] ?? '');
            $gatewayPaymentId = (string) ($paymentEntity['id'] ?? ($refundEntity['payment_id'] ?? ''));
            $method = isset($paymentEntity['method']) ? (string) $paymentEntity['method'] : null;

            if ($eventType === 'refund.processed' && $gatewayPaymentId !== '') {
                $payment = Payment::query()
                    ->where('gateway', 'razorpay')
                    ->where('gateway_payment_id', $gatewayPaymentId)
                    ->with('order')
                    ->first();

                if ($payment && $payment->order) {
                    $this->razorpayService->markPaymentRefunded(
                        $payment->order,
                        $gatewayPaymentId,
                        'Refund processed via Razorpay webhook.'
                    );
                }
            } elseif ($gatewayOrderId !== '') {
                $payment = Payment::query()
                    ->where('gateway', 'razorpay')
                    ->where('gateway_order_id', $gatewayOrderId)
                    ->with('order')
                    ->first();

                if ($payment && $payment->order) {
                    if ($eventType === 'payment.captured' && $gatewayPaymentId !== '') {
                        $this->razorpayService->markOrderPaid(
                            order: $payment->order,
                            gatewayOrderId: $gatewayOrderId,
                            gatewayPaymentId: $gatewayPaymentId,
                            signature: $signature,
                            method: $method,
                        );
                    } elseif ($eventType === 'payment.failed') {
                        $reason = (string) ($paymentEntity['error_description'] ?? 'Payment failed via webhook.');
                        $this->razorpayService->markPaymentFailed($payment->order, $gatewayOrderId, $reason);
                    }
                }
            }

            $webhookEvent->update(['processed_at' => now()]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['error' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['status' => 'processed']);
    }
}
