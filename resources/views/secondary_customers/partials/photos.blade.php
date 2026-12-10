{{--
    Shop / owner photo tiles for a secondary customer's view page.
    Params: $popupClass  the class the page's zoom script binds to,
                         e.g. 'retailer-image-popup'
--}}
@php
    $scPhotos = [
        ['label' => 'Shop Photo', 'path' => $customer->shop_photo, 'icon' => 'storefront'],
        ['label' => 'ID / Owner Photo', 'path' => $customer->owner_photo, 'icon' => 'badge'],
    ];
@endphp

<div class="ctmr-box">
    <h6>Photos</h6>
    <div class="vp-photos">
        @foreach($scPhotos as $photo)
            <figure class="vp-photo">
                <div class="vp-photo-frame">
                    @if($photo['path'])
                        <img src="{{ asset('storage/' . $photo['path']) }}"
                             class="{{ $popupClass }}"
                             alt="{{ $photo['label'] }}">
                    @else
                        <span class="vp-photo-empty">
                            <i class="material-icons">{{ $photo['icon'] }}</i>
                            No photo uploaded
                        </span>
                    @endif
                </div>
                <figcaption>{{ $photo['label'] }}</figcaption>
            </figure>
        @endforeach
    </div>
</div>
