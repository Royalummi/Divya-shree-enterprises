<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5; padding: 20px;">
    <h2>Repair Ticket Update — {{ $ticket->ticket_number }}</h2>
    <p>Hello {{ $ticket->customer_name }},</p>
    <p>Your {{ $ticket->device_brand }} {{ $ticket->device_model }} repair status is now: <strong>{{ $ticket->status->label() }}</strong>.</p>
    @if ($ticket->diagnosis_notes)
        <p>Diagnosis Notes: {{ $ticket->diagnosis_notes }}</p>
    @endif
    @if ($ticket->final_cost !== null)
        <p>Final Repair Total: INR {{ number_format((float) $ticket->final_cost, 2) }}</p>
    @elseif ($ticket->estimated_cost !== null)
        <p>Estimated Cost: INR {{ number_format((float) $ticket->estimated_cost, 2) }}</p>
    @endif
</body>
</html>
