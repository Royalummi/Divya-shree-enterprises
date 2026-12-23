@extends('layouts.admin', ['title' => $customer->name])

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div>
            <a href="{{ route('admin.customers.index') }}" class="text-xs font-mono text-slate-500 hover:text-slate-900">&larr; Back to Customers</a>
            <h1 class="mt-2 text-2xl font-extrabold text-slate-900">{{ $customer->name }}</h1>
            <p class="font-mono text-xs text-slate-500">{{ $customer->email }} · {{ $customer->phone ?? 'No phone' }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h2 class="text-xs font-mono uppercase tracking-wider font-semibold text-slate-600">Customer Enquiries ({{ $customer->enquiries->count() }})</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($customer->enquiries as $enq)
                    <div class="px-6 py-4 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $enq->reference_number }}</span>
                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-mono border {{ $enq->status->badgeClasses() }}">
                                {{ $enq->status->label() }}
                            </span>
                            <p class="text-xs font-mono text-slate-500 mt-1">{{ $enq->items_count }} items · {{ $enq->created_at->format('d M Y') }}</p>
                        </div>
                        <a href="{{ route('admin.enquiries.show', $enq) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">Manage &rarr;</a>
                    </div>
                @empty
                    <p class="px-6 py-8 text-center text-sm text-slate-500">This customer has no submitted enquiries.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
