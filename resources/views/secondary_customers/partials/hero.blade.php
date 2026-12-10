{{--
    Profile header + KPI tiles for a secondary customer's view page
    (retailers / workshops / mechanics / garages). Styled by view-premium.css.

    Expects: $customer, $totalOrderValue, $totalOrderQty, $lastOrderDate
    Params:  $typeLabel      e.g. 'Retailer'
             $routePrefix    e.g. 'retailers'  (uses .index and .edit)
             $editPermission e.g. 'retailers_customer_edit'
--}}
@php
    $scName = $customer->shop_name ?: ($customer->owner_name ?: $typeLabel);
    $scWords = preg_split('/\s+/', trim($scName), -1, PREG_SPLIT_NO_EMPTY);
    $scInitials = mb_strtoupper(mb_substr($scWords[0] ?? $typeLabel, 0, 1) . (count($scWords) > 1 ? mb_substr(end($scWords), 0, 1) : ''));
    $scActive = $customer->active === 'Y';
    $scPlace = collect([$customer->city?->city_name, $customer->state?->state_name])->filter()->implode(', ');
    $scOpportunity = strtoupper((string) $customer->opportunity_status);
    $scOpportunityClass = ['HOT' => 'is-hot', 'WARM' => 'is-warm', 'COLD' => 'is-cold'][$scOpportunity] ?? '';
    $scWhatsapp = preg_replace('/\D/', '', (string) ($customer->whatsapp_number ?: $customer->mobile_number));
@endphp

<div class="vp-hero">
    <div class="vp-hero-main">
        <div class="vp-avatar">
            @if($customer->owner_photo)
                <img src="{{ asset('storage/' . $customer->owner_photo) }}" alt="{{ $scName }}">
            @else
                {{ $scInitials }}
            @endif
        </div>

        <div style="min-width:0;">
            <div class="vp-eyebrow">
                {{ $typeLabel }}
                @if($customer->sub_type)
                    <span class="vp-code">{{ $customer->sub_type }}</span>
                @endif
            </div>

            <h3 class="vp-title">{{ $scName }}</h3>

            @if($customer->shop_name && $customer->owner_name)
                <div class="vp-subtitle">Owner: {{ $customer->owner_name }}</div>
            @endif

            <div class="vp-meta">
                <span class="vp-status {{ $scActive ? 'is-on' : 'is-off' }}">{{ $scActive ? 'Active' : 'Inactive' }}</span>

                @if($scOpportunity)
                    <span class="vp-status vp-opportunity {{ $scOpportunityClass }}">{{ $scOpportunity }}</span>
                @endif

                @if($customer->mobile_number)
                    <a href="tel:{{ $customer->mobile_number }}"><i class="material-icons">call</i>{{ $customer->mobile_number }}</a>
                @endif

                @if($scWhatsapp)
                    <a href="https://wa.me/{{ $scWhatsapp }}" target="_blank">
                        <i class="fab fa-whatsapp"></i>{{ $customer->whatsapp_number ?: 'WhatsApp' }}
                    </a>
                @endif

                @if($scPlace)
                    <span><i class="material-icons">place</i>{{ $scPlace }}</span>
                @endif
            </div>

            <div class="vp-assigned">
                Assigned to
                {!! nameChips($customer->employee_names, 6) !!}
            </div>
        </div>
    </div>

    <div class="vp-hero-actions">
        <a href="{{ route($routePrefix . '.index') }}" class="btn vp-btn-ghost">
            <i class="material-icons">arrow_back</i> Back
        </a>
        @if(auth()->user()->can([$editPermission]))
            <a href="{{ route($routePrefix . '.edit', encrypt($customer->id)) }}" class="btn btn-theme">
                <i class="material-icons">edit</i> Edit
            </a>
        @endif
    </div>
</div>

<div class="vp-kpis">
    <div class="vp-kpi">
        <span class="vp-kpi-icon"><i class="material-icons">payments</i></span>
        <div>
            <div class="vp-kpi-label">Total Order Value</div>
            <div class="vp-kpi-value">₹{{ number_format($totalOrderValue, 2) }}</div>
        </div>
    </div>
    <div class="vp-kpi">
        <span class="vp-kpi-icon is-green"><i class="material-icons">inventory_2</i></span>
        <div>
            <div class="vp-kpi-label">Total Quantity</div>
            <div class="vp-kpi-value">{{ number_format($totalOrderQty) }}</div>
        </div>
    </div>
    <div class="vp-kpi">
        <span class="vp-kpi-icon is-violet"><i class="material-icons">receipt_long</i></span>
        <div>
            <div class="vp-kpi-label">Total Orders</div>
            <div class="vp-kpi-value">{{ number_format($customer->orders->count()) }}</div>
        </div>
    </div>
    <div class="vp-kpi">
        <span class="vp-kpi-icon is-amber"><i class="material-icons">event</i></span>
        <div>
            <div class="vp-kpi-label">Last Order Date</div>
            <div class="vp-kpi-value">{{ $lastOrderDate ? \Carbon\Carbon::parse($lastOrderDate)->format('d M Y') : '-' }}</div>
        </div>
    </div>
</div>
