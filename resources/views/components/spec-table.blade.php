@props(['product'])

<div class="bg-white border border-[#E4E1D8] rounded-3xl overflow-hidden shadow-xs">
    <div class="px-6 py-4 bg-[#F7F6F2] border-b border-[#E4E1D8] flex items-center justify-between">
        <h2 class="text-xs font-mono uppercase tracking-wider text-stone-700 font-semibold">
            Hardware &amp; Inspection Specifications
        </h2>
        <span class="text-xs font-mono text-stone-500">SKU: {{ $product->sku }}</span>
    </div>

    <dl class="divide-y divide-[#F1EFE9] text-sm">
        <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
            <dt class="text-stone-500 font-medium">Brand</dt>
            <dd class="col-span-2 text-[#111315] font-semibold">{{ $product->brand->name }}</dd>
        </div>
        <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
            <dt class="text-stone-500 font-medium">Category</dt>
            <dd class="col-span-2 text-[#111315]">{{ $product->category->name }}</dd>
        </div>
        <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
            <dt class="text-stone-500 font-medium">Warranty</dt>
            <dd class="col-span-2 font-mono text-emerald-800 font-semibold">{{ $product->warrantyLabel() }}</dd>
        </div>

        @if ($product->phoneSpec)
            @php $spec = $product->phoneSpec; @endphp
            <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                <dt class="text-stone-500 font-medium">Device Model</dt>
                <dd class="col-span-2 text-[#111315] font-semibold">{{ $spec->model_name }}</dd>
            </div>
            <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                <dt class="text-stone-500 font-medium">Condition Grade</dt>
                <dd class="col-span-2">
                    <x-condition-badge :grade="$spec->condition_grade" />
                    <span class="block mt-1.5 text-xs text-stone-500">{{ $spec->condition_grade->description() }}</span>
                </dd>
            </div>
            @if ($spec->storage_gb || $spec->ram_gb)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">Memory / Storage</dt>
                    <dd class="col-span-2 font-mono text-[#111315]">
                        {{ $spec->ram_gb ? $spec->ram_gb.'GB RAM · ' : '' }}{{ $spec->storage_gb ? $spec->storage_gb.'GB Storage' : '' }}
                    </dd>
                </div>
            @endif
            @if ($spec->color)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">Color</dt>
                    <dd class="col-span-2 text-[#111315]">{{ $spec->color }}</dd>
                </div>
            @endif
            @if ($spec->battery_health_percent)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4 items-center">
                    <dt class="text-stone-500 font-medium">Battery Health</dt>
                    <dd class="col-span-2">
                        <div class="flex items-center justify-between text-xs font-mono text-emerald-800 font-semibold mb-1.5">
                            <span>{{ $spec->battery_health_percent }}% Verified Capacity</span>
                            <span>Healthy</span>
                        </div>
                        <div class="h-2 rounded-full bg-[#F1EFE9] overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-600" style="width: {{ min(100, $spec->battery_health_percent) }}%"></div>
                        </div>
                    </dd>
                </div>
            @endif
            @if ($spec->network_type)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">Network</dt>
                    <dd class="col-span-2 font-mono text-[#111315]">{{ $spec->network_type }}</dd>
                </div>
            @endif
            @if ($spec->imei_last_4)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">Unit Reference</dt>
                    <dd class="col-span-2 font-mono text-stone-600">IMEI ending •••• {{ $spec->imei_last_4 }}</dd>
                </div>
            @endif
            @if ($spec->included_accessories)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">In the Box</dt>
                    <dd class="col-span-2 text-[#111315]">{{ $spec->included_accessories }}</dd>
                </div>
            @endif
        @endif

        @if ($product->componentSpec)
            @php
                $comp = $product->componentSpec;
                $compatModels = array_filter(array_map('trim', explode(',', $comp->compatible_models)));
            @endphp
            <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                <dt class="text-stone-500 font-medium">Component Type</dt>
                <dd class="col-span-2 text-[#111315] font-semibold">{{ $comp->component_type->label() }}</dd>
            </div>
            <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                <dt class="text-stone-500 font-medium">Quality Grade</dt>
                <dd class="col-span-2"><x-condition-badge :grade="$comp->quality_grade" /></dd>
            </div>
            @if ($comp->part_number)
                <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                    <dt class="text-stone-500 font-medium">Part Number</dt>
                    <dd class="col-span-2 font-mono text-[#111315]">{{ $comp->part_number }}</dd>
                </div>
            @endif
            <div class="px-6 py-3.5 grid grid-cols-3 gap-4">
                <dt class="text-stone-500 font-medium">Compatible Models</dt>
                <dd class="col-span-2 flex flex-wrap gap-1.5">
                    @foreach ($compatModels as $modelChip)
                        <span class="px-2.5 py-1 rounded-lg bg-[#F7F6F2] border border-[#E4E1D8] text-xs font-mono text-[#111315]">
                            {{ $modelChip }}
                        </span>
                    @endforeach
                </dd>
            </div>
        @endif
    </dl>
</div>
