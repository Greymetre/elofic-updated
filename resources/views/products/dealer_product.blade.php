{{-- Product categories for customer logins (distributor). Styled by the "Product catalogue" block in listing-premium.css. --}}
<x-app-layout>
   <div class="row">
      <div class="col-md-12">
         <div class="card">
            <div class="card-header card-header-icon card-header-theme">
               <div class="card-icon">
                  <i class="material-icons">category</i>
               </div>
               <h4 class="card-title">{{ trans('panel.category.title_singular') }} {{ trans('panel.global.list') }}</h4>
            </div>
            <div class="card-body">
               @if($categories->isEmpty())
               <div class="pc-empty">
                  <i class="material-icons">inventory_2</i>
                  <b>No categories available</b>
                  <span>Active product categories will appear here.</span>
               </div>
               @else
               <ul class="pc-grid">
                  @foreach($categories as $category)
                  @php
                     $image = uploadedImageUrl($category->category_image);
                     $count = (int) ($productCounts[$category->id] ?? 0);
                     $segments = $subCategories->where('category_id', $category->id)->pluck('subcategory_name')
                        ->map(fn ($name) => trim((string) $name))
                        ->reject(fn ($name) => $name === '' || strcasecmp($name, 'All') === 0)
                        ->unique()->values();
                  @endphp
                  <li>
                     <a class="pc-card" href="{{ route('category.products', $category->id) }}">
                        <span class="pc-media">
                           <i class="material-icons" aria-hidden="true">inventory_2</i>
                           @if($image !== '')
                           <img src="{{ $image }}" alt="" loading="lazy" onerror="this.remove()">
                           @endif
                        </span>
                        <span class="pc-body">
                           <span class="pc-name">{{ $category->category_name }}</span>
                           <span class="pc-count">{{ number_format($count) }} {{ $count === 1 ? 'product' : 'products' }}</span>
                           @if($segments->isNotEmpty())
                           <span class="pc-segments">
                              @foreach($segments->take(5) as $segment)
                              <span>{{ $segment }}</span>
                              @endforeach
                              @if($segments->count() > 5)
                              <span class="pc-more" title="{{ $segments->slice(5)->implode(', ') }}">+{{ $segments->count() - 5 }} more</span>
                              @endif
                           </span>
                           @endif
                        </span>
                        <span class="pc-cta">View products <i class="material-icons" aria-hidden="true">arrow_forward</i></span>
                     </a>
                  </li>
                  @endforeach
               </ul>
               @endif
            </div>
         </div>
      </div>
   </div>
   <script src="{{ url('/').'/'.asset('assets/js/jquery.custom.js') }}"></script>
</x-app-layout>
