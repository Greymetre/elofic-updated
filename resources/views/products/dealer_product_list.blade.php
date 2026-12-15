{{-- Read-only product list of one category for customer logins (distributor). Rows: ProductController@dealer_product_list. --}}
<x-app-layout>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">inventory_2</i>
          </div>
          <h4 class="card-title">
            <span>{{ $category->category_name }} {{ trans('panel.product.title') }}</span>
            <div class="pull-right pc-tools">
              @if($segments->isNotEmpty())
              <select id="segment" class="form-control" aria-label="Filter by segment">
                <option value="">All segments</option>
                @foreach($segments as $segment)
                <option value="{{ $segment->id }}">{{ $segment->subcategory_name }}</option>
                @endforeach
              </select>
              @endif
              @can('product_download')
              <a href="{{ route('products.download', ['category_id' => $category->id]) }}" class="btn btn-just-icon btn-theme" title="{{ trans('panel.global.download') }} {{ trans('panel.product.title') }}"><i class="material-icons">cloud_download</i></a>
              @endcan
              <a href="{{ route('products.index') }}" class="btn btn-just-icon btn-info" title="Back to categories"><i class="material-icons">arrow_back</i></a>
            </div>
          </h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="dealerproducts" class="table table-hover" style="width:100%">
              <thead>
                <tr>
                  <th>{{ trans('panel.global.no') }}</th>
                  <th>Image</th>
                  <th>Material No</th>
                  <th>Description</th>
                  <th>Segment</th>
                  <th>Pack Size</th>
                  <th>MRP</th>
                  @can('product_show')
                  <th>{{ trans('panel.global.action') }}</th>
                  @endcan
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script type="text/javascript">
    $(function() {
      var table = $('#dealerproducts').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        pageLength: 25,
        order: [[3, 'asc']],
        language: {
          searchPlaceholder: 'Material no or description',
          emptyTable: 'No products in this category yet',
          zeroRecords: 'No products match your search or segment'
        },
        ajax: {
          type: 'POST',
          url: "{{ route('category.products', $category->id) }}",
          data: function(d) {
            d._token = $('meta[name="csrf-token"]').attr('content');
            d.subcategory_id = $('#segment').val() || '';
          }
        },
        columns: [
          { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
          { data: 'image', name: 'image', orderable: false, searchable: false },
          { data: 'product_code', name: 'product_code', className: 'pc-code', defaultContent: '' },
          { data: 'product_name', name: 'product_name', className: 'pc-desc', width: '45%', defaultContent: '' },
          { data: 'segment', name: 'segment', className: 'pc-segment', defaultContent: '', orderable: false, searchable: false },
          { data: 'pack_size', name: 'pack_size', className: 'pc-num', orderable: false, searchable: false },
          { data: 'mrp', name: 'mrp', className: 'pc-num', orderable: false, searchable: false },
          @can('product_show')
          { data: 'action', name: 'action', className: 'td-actions text-center', orderable: false, searchable: false }
          @endcan
        ]
      });

      $('#segment').on('change', function() {
        table.draw();
      });
    });
  </script>
</x-app-layout>
