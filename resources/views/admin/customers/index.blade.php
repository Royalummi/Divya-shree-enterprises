@extends('layouts.admin', ['title' => 'Customers'])

@section('content')
    <div class="max-w-6xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Registered Customers</h1>
            <p class="text-sm text-slate-600">View customer accounts and enquiry history.</p>
        </div>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 flex gap-3">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search by name, email, or phone..."
                   class="flex-1 rounded-xl border-slate-300 text-sm focus:border-slate-900 focus:ring-0">
            <button type="submit" class="rounded-full bg-slate-900 px-5 py-2 text-xs font-semibold text-white">Search</button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-mono uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3">Customer</th>
                        <th class="px-6 py-3">Mobile</th>
                        <th class="px-6 py-3">Enquiries</th>
                        <th class="px-6 py-3">Joined</th>
                        <th class="px-6 py-3 text-right">View</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $cust)
                        <tr>
                            <td class="px-6 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $cust->name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $cust->email }}</div>
                            </td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $cust->phone ?? '—' }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs font-bold">{{ $cust->enquiries_count }}</td>
                            <td class="px-6 py-3.5 font-mono text-xs text-slate-500">{{ $cust->created_at->format('d M Y') }}</td>
                            <td class="px-6 py-3.5 text-right">
                                <a href="{{ route('admin.customers.show', $cust) }}" class="text-xs font-semibold text-[#EA580C] hover:underline">History &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No customers registered yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </div>
@endsection
