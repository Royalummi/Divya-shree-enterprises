<?php

namespace App\Enums;

enum RepairTicketStatus: string
{
    case Received = 'received';
    case Diagnosing = 'diagnosing';
    case AwaitingApproval = 'awaiting_approval';
    case Repairing = 'repairing';
    case QcTesting = 'qc_testing';
    case ReadyForPickup = 'ready_for_pickup';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::Diagnosing => 'Diagnosing',
            self::AwaitingApproval => 'Awaiting Customer Approval',
            self::Repairing => 'In Repair',
            self::QcTesting => '32-Point QC Testing',
            self::ReadyForPickup => 'Ready for Pickup / Dispatch',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Received => 'bg-slate-100 text-slate-800 border-slate-300',
            self::Diagnosing => 'bg-sky-50 text-sky-800 border-sky-200',
            self::AwaitingApproval => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Repairing => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::QcTesting => 'bg-violet-50 text-violet-800 border-violet-200',
            self::ReadyForPickup => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Delivered => 'bg-emerald-100 text-emerald-900 border-emerald-300',
            self::Cancelled => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }
}
