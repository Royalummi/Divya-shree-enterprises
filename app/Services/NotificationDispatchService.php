<?php

namespace App\Services;

use App\Mail\OrderConfirmedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\RepairStatusUpdatedMail;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\RepairTicket;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDispatchService
{
    public function sendOrderConfirmed(Order $order): void
    {
        $order->loadMissing('items');

        if (! empty($order->customer_email)) {
            $this->dispatchEmail(
                recipient: $order->customer_email,
                eventType: 'order_confirmed',
                subject: "Order Confirmed: {$order->order_number}",
                mailable: new OrderConfirmedMail($order),
                payload: ['order_number' => $order->order_number, 'grand_total' => (float) $order->grand_total],
            );
        }

        $this->dispatchWhatsApp(
            phone: $order->customer_phone,
            eventType: 'order_confirmed',
            text: "Divya Shree Enterprises: Payment received for order {$order->order_number} (INR {$order->grand_total}). Your GST invoice is ready.",
            payload: ['order_number' => $order->order_number],
        );
    }

    public function sendOrderStatusUpdated(Order $order): void
    {
        if (! empty($order->customer_email)) {
            $this->dispatchEmail(
                recipient: $order->customer_email,
                eventType: 'order_status_updated',
                subject: "Order Update ({$order->order_status->label()}): {$order->order_number}",
                mailable: new OrderStatusUpdatedMail($order),
                payload: [
                    'order_number' => $order->order_number,
                    'status' => $order->order_status->value,
                    'tracking_number' => $order->tracking_number,
                ],
            );
        }

        $tracking = $order->tracking_number ? " ({$order->courier_name}: {$order->tracking_number})" : '';
        $this->dispatchWhatsApp(
            phone: $order->customer_phone,
            eventType: 'order_status_updated',
            text: "Divya Shree Enterprises: Order {$order->order_number} is now {$order->order_status->label()}{$tracking}.",
            payload: ['order_number' => $order->order_number, 'status' => $order->order_status->value],
        );
    }

    public function sendRepairStatusUpdated(RepairTicket $ticket): void
    {
        if (! empty($ticket->customer_email)) {
            $this->dispatchEmail(
                recipient: $ticket->customer_email,
                eventType: 'repair_status_updated',
                subject: "Repair Update ({$ticket->status->label()}): {$ticket->ticket_number}",
                mailable: new RepairStatusUpdatedMail($ticket),
                payload: ['ticket_number' => $ticket->ticket_number, 'status' => $ticket->status->value],
            );
        }

        $this->dispatchWhatsApp(
            phone: $ticket->customer_phone,
            eventType: 'repair_status_updated',
            text: "Divya Shree Enterprises: Repair {$ticket->ticket_number} ({$ticket->device_model}) is now {$ticket->status->label()}.",
            payload: ['ticket_number' => $ticket->ticket_number, 'status' => $ticket->status->value],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function dispatchEmail(string $recipient, string $eventType, string $subject, Mailable $mailable, array $payload): void
    {
        $log = NotificationLog::create([
            'channel' => 'email',
            'recipient' => $recipient,
            'event_type' => $eventType,
            'subject' => $subject,
            'payload' => $payload,
            'status' => 'queued',
        ]);

        try {
            Mail::to($recipient)->send($mailable);
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (Throwable $e) {
            report($e);
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 290),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function dispatchWhatsApp(string $phone, string $eventType, string $text, array $payload): void
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $e164 = strlen($digits) === 10 ? '91'.$digits : $digits;

        $token = (string) config('services.whatsapp.token', '');
        $phoneId = (string) config('services.whatsapp.phone_number_id', '');
        $version = (string) config('services.whatsapp.version', 'v20.0');

        $log = NotificationLog::create([
            'channel' => 'whatsapp',
            'recipient' => $e164,
            'event_type' => $eventType,
            'subject' => $text,
            'payload' => $payload,
            'status' => 'queued',
        ]);

        if ($token === '' || $phoneId === '') {
            $log->update([
                'status' => 'skipped',
                'error_message' => 'WHATSAPP_API_TOKEN or WHATSAPP_PHONE_NUMBER_ID not configured.',
            ]);

            return;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $e164,
                    'type' => 'text',
                    'text' => ['body' => $text],
                ]);

            if ($response->successful()) {
                $log->update(['status' => 'sent', 'sent_at' => now()]);
            } else {
                $log->update([
                    'status' => 'failed',
                    'error_message' => mb_substr($response->body(), 0, 290),
                ]);
            }
        } catch (Throwable $e) {
            report($e);
            $log->update([
                'status' => 'failed',
                'error_message' => mb_substr($e->getMessage(), 0, 290),
            ]);
        }
    }
}
