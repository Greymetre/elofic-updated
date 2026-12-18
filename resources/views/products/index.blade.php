<x-app-layout>
  <style>
    .product-filters {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-end;
      gap: 12px 16px;
      width: 100%;
    }
    .product-filters .pf-field {
      flex: 1 1 200px;
      max-width: 300px;
      min-width: 0;
    }
    .product-filters .pf-field label {
      display: block;
      margin: 0 0 6px;
      font-size: 12px;
      font-weight: 500;
      line-height: 1.4;
      text-transform: none;
      color: #5b6b82 !important;
    }
    .product-filters .pf-actions {
      display: flex;
      gap: 8px;
    }
    .product-filters .pf-actions .btn {
      margin: 0 !important;
    }
    @media (max-width: 575px) {
      .product-filters .pf-field {
        flex-basis: 100%;
        max-width: none;
      }
    }
  </style>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title ">{!! trans('panel.product.title_singular') !!} {!! trans('panel.global.list') !!}
            <span class="">
              <div id="productSyncBar" class="d-flex flex-wrap align-items-center justify-content-between px-3 py-2 mt-2 mb-2" style="width:100%;background:#f4f7fb !important;border:1px solid #dde5f0;border-radius:6px;font-size:13px;font-weight:400;text-transform:none;line-height:1.6;letter-spacing:normal;color:#3c4858 !important;">
                <div style="color:#3c4858 !important;">
                  <div style="font-size:14px;font-weight:600;color:#3c4858 !important;">
                    <i class="material-icons align-middle" style="font-size:20px;color:#3f6fb5 !important;">sync</i>
                    <span class="align-middle" style="color:#3c4858 !important;">Product Sync (SAP Catalogue)</span>
                  </div>
                  {{-- filled by renderSyncStatus() below, on load and after "Sync Now" --}}
                  <div id="syncAutoLine" style="color:#3c4858 !important;"></div>
                  <div id="syncManualLine" style="color:#3c4858 !important;"></div>
                  <div id="syncWarnLine" style="color:#e53935 !important;display:none;"></div>
                </div>
                @if(auth()->user()->can(['product_upload']))
                <button type="button" id="productSyncBtn" class="btn btn-theme btn-sm m-0" title="Pull latest products from SAP now">
                  <i class="material-icons">sync</i> <span class="btn-label">Sync Now</span>
                </button>
                @endif
              </div>
              <div class="btn-group header-frm-btn">
                @if(auth()->user()->can(['product_download']))
                <form method="GET" action="{{ URL::to('products-download') }}">
                  <div class="product-filters">
                    <div class="pf-field">
                      <label for="active">Status</label>
                      <select class="form-control select2" name="active" id="active" data-minimum-results-for-search="Infinity" style="width:100%;">
                        <option value="">All Status</option>
                        <option value="Y">Active</option>
                        <option value="N">Inactive</option>
                      </select>
                    </div>

                    <div class="pf-field">
                      <label for="npd">Product Type</label>
                      <select class="form-control select2" name="npd" id="npd" data-minimum-results-for-search="Infinity" style="width:100%;">
                        <option value="">All Products</option>
                        <option value="NPD">NPD (launched in last 1 year)</option>
                        <option value="EXISTING">Existing</option>
                      </select>
                    </div>

                    <div class="pf-field">
                      <label for="category_id">Division</label>
                      <select class="form-control select2" name="category_id" id="category_id" style="width:100%;">
                        <option value="">All Divisions</option>
                        @if(@isset($categories ))
                        @foreach($categories as $category)
                        <option value="{!! $category['id'] !!}" {{ old( 'category_id') == $category->id ? 'selected' : '' }}>{!! $category['category_name'] !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>

                    <div class="pf-actions">
                      <button type="button" id="resetProductFilters" class="btn btn-info" title="Reset filters"><i class="material-icons">refresh</i> Reset</button>
                      <button type="submit" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.download') !!} {!! trans('panel.product.title') !!}"><i class="material-icons">cloud_download</i></button>
                    </div>
                  </div>
                </form>
                @endif
                <div class="next-btn">
                  @if(auth()->user()->can(['product_upload']))
                  <form action="{{ URL::to('products-upload') }}" class="form-horizontal" method="post" enctype="multipart/form-data">
                    {{ csrf_field() }}
                    <div class="input-group">
                      <div class="fileinput fileinput-new text-center" data-provides="fileinput">
                        <span class="btn btn-just-icon btn-theme btn-file">
                          <span class="fileinput-new"><i class="material-icons">attach_file</i></span>
                          <span class="fileinput-exists">Change</span>
                          <input type="hidden">
                          <input type="file" name="import_file" required accept=".xls,.xlsx" />
                        </span>
                      </div>
                      <div class="input-group-append">
                        <button class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.upload') !!} {!! trans('panel.product.title') !!}">
                          <i class="material-icons">cloud_upload</i>
                          <div class="ripple-container"></div>
                        </button>
                      </div>
                    </div>
                  </form>
                  @endif

                  @if(auth()->user()->can(['product_download']))
                  <!-- <a href="{{ URL::to('products-download') }}" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.download') !!} {!! trans('panel.product.title') !!}"><i class="material-icons">cloud_download</i></a> -->
                  @endif
                  @if(auth()->user()->can(['product_template']))
                  <a href="{{ URL::to('products-template') }}" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.template') !!} {!! trans('panel.product.title_singular') !!}"><i class="material-icons">text_snippet</i></a>
                  @endif
                  @if(auth()->user()->can(['product_create']))
                  <a href="{{ route('products.create') }}" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.add') !!} {!! trans('panel.product.title_singular') !!}"><i class="material-icons">add_circle</i></a>
                  @endif
                </div>
              </div>
            </span>
          </h4>
        </div>
        <div class="card-body">
          @if(count($errors) > 0)
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>
              @foreach($errors->all() as $error)
              <li>{{$error}}</li>
              @endforeach
            </span>
          </div>
          @endif
          <div class="alert " style="display: none;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span class="message"></span>
          </div>
          <div class="table-responsive">
            <table id="getproduct" class="table table-striped- table-bordered table-hover table-checkable no-wrap">
              <thead class=" text-primary">
                <th>{!! trans('panel.global.no') !!}</th>
                <th>{!! trans('panel.global.action') !!}</th>
                <th>{!! trans('panel.product.fields.product_image') !!}</th>
                <th>NPD</th>
                <!-- <th>{!! trans('panel.product.fields.category_name') !!}</th> -->
                  <th>Segment</th>
                <!-- <th>{!! trans('panel.product.fields.subcategory_name') !!}</th> -->
                <!-- <th>{!! trans('panel.product.fields.product_name') !!}</th> -->
                                <th>Material Description</th>

                <th>Material Group</th>
                <th>Old Stage </th>
                <!-- <th>{!! trans('panel.product.fields.mrp') !!}</th> -->
                <!-- <th>{!! trans('panel.product.fields.gst') !!}</th> -->
                <!-- <th>Discount %</th> -->
                <!-- <th>Expiry Interval Preiod</th> -->
                <!-- <th>{!! trans('panel.product.fields.suc-del') !!}</th> -->
                                 <th>WM Packing Standard</th>

                <th>Material</th>
                <!-- <th>{!! trans('panel.product.fields.unit_name') !!}</th> -->
                <!-- <th>{!! trans('panel.product.fields.price') !!}</th> -->
                <!-- <th>{!! trans('panel.product.fields.selling_price') !!}</th> -->
                <th>{!! trans('panel.global.created_by') !!}</th>
                <th>{!! trans('panel.global.created_at') !!}</th>
              </thead>
              <tbody>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="{{ url('/').'/'.asset('assets/js/jquery.custom.js') }}"></script>
  <script type="text/javascript">
    $(function() {
      $.ajaxSetup({
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
      });
      var token = $("meta[name='csrf-token']").attr("content");
      var table = $('#getproduct').DataTable({
        processing: true,
        serverSide: true,
        "order": [
          [0, 'desc']
        ],
        ajax: {
          type:'POST',
          url: "{{ url('products-list') }}",
          data: function (d) {
                d._token = token,
                d.category_id = $('#category_id').val()
                d.active = $('#active').val()
                d.npd = $('#npd').val()
            }
        },
        columns: [{
            data: 'DT_RowIndex',
            name: 'DT_RowIndex',
            orderable: false,
            searchable: false
          },
          {
            data: 'action',
            name: 'action',
            "defaultContent": '',
            className: 'td-actions text-center',
            orderable: false,
            searchable: false
          },
          {
            data: 'image',
            name: 'image',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          {
            data: 'npd',
            name: 'npd',
            "defaultContent": '',
            orderable: false,
            searchable: false
          },
          // {
          //   data: 'categories.category_name',
          //   name: 'categories.category_name',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          {
            data: 'subcategories.subcategory_name',
            name: 'subcategories.subcategory_name',
            orderable: false,
            "defaultContent": ''
          },
          {
            data: 'product_name',
            name: 'product_name',
            orderable: false,
            "defaultContent": ''
          },
          {
            data: 'specification',
            name: 'specification',
            orderable: false,
            "defaultContent": ''
          },
          {
            data: 'product_no',
            name: 'product_no',
            orderable: false,
            "defaultContent": ''
          },
          // {
          //   data: 'productpriceinfo.mrp',
          //   name: 'productpriceinfo.mrp',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          // {
          //   data: 'productpriceinfo.gst',
          //   name: 'productpriceinfo.gst',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          // {
          //   data: 'productpriceinfo.discount',
          //   name: 'productpriceinfo.discount',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          // {
          //   data: 'expiry_info',
          //   name: 'expiry_info',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          {
            data: 'suc_del',
            name: 'suc_del',
            orderable: false,
            "defaultContent": ''
          },
          {
            data: 'sap_code',
            name: 'sap_code',
            orderable: false,
            "defaultContent": ''
          },
          // {
          //   data: 'unitmeasures.unit_code',
          //   name: 'unitmeasures.unit_code',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          // {
          //   data: 'productpriceinfo.price',
          //   name: 'productpriceinfo.price',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          // {
          //   data: 'productpriceinfo.selling_price',
          //   name: 'productpriceinfo.selling_price',
          //   orderable: false,
          //   "defaultContent": ''
          // },
          {
            data: 'createdbyname.name',
            name: 'createdbyname.name',
            orderable: false,
            "defaultContent": ''
          },
          {
            data: 'created_at',
            name: 'created_at',
            orderable: false,
            "defaultContent": ''
          },
        ]
      });

      $('#category_id').change(function() {
        console.log($('#category_id').val());
        table.draw();
      });
      $('#active').change(function() {
        console.log($('#active').val());
        table.draw();
      });

      $('#npd').change(function() {
        table.draw();
      });

      $('#resetProductFilters').on('click', function() {
        // change.select2 only refreshes the dropdown text, so the table reloads once
        $('#active, #npd, #category_id').val('').trigger('change.select2');
        table.draw();
      });

      function showSyncAlert(ok, msg) {
        $('.message').empty().text(msg);
        $('.alert').removeClass('alert-success alert-danger').addClass(ok ? 'alert-success' : 'alert-danger').show();
      }

      function syncEsc(v) {
        return $('<div>').text(v == null ? '' : String(v)).html();
      }

      // One run as HTML: bold time, "(x ago)", then counts or the failure message.
      function syncRunHtml(run, showBy) {
        var muted = 'color:#6c757d !important;';
        var html = '<span style="font-weight:600;color:#3c4858 !important;">' + syncEsc(run.at_display) + '</span>'
          + ' <span style="' + muted + '">(' + syncEsc(run.ago) + ')</span>';
        if (run.status === 'failed') {
          return html + ' <span style="color:#e53935 !important;">· FAILED: ' + syncEsc(run.message || 'Unknown error') + '</span>';
        }
        return html + ' <span style="' + muted + '">· ' + (run.received || 0) + ' received, ' + (run.created || 0) + ' new, '
          + (run.updated || 0) + ' updated' + (showBy && run.by ? ' · by ' + syncEsc(run.by) : '') + '</span>';
      }

      function renderSyncStatus(sync) {
        sync = sync || {};
        var label = '<span style="display:inline-block;min-width:150px;color:#3c4858 !important;">';
        var auto = sync.last_scheduled, manual = sync.last_manual;

        $('#syncAutoLine').html(label + 'Auto sync (cron):</span> '
          + (auto ? syncRunHtml(auto, false) : '<span style="color:#6c757d !important;">No automatic sync yet</span>')
          + ' <span style="color:#6c757d !important;">· Next: ' + syncEsc(sync.next_scheduled_display) + '</span>');

        $('#syncManualLine').html(label + 'Manual sync:</span> '
          + (manual ? syncRunHtml(manual, true) : '<span style="color:#6c757d !important;">—</span>'));

        if (sync.scheduled_missed) {
          $('#syncWarnLine').text('Auto sync did not run at its last scheduled time. Check the cron job in hPanel.').show();
        } else {
          $('#syncWarnLine').hide();
        }
      }

      renderSyncStatus(@json($syncStatus));

      $('#productSyncBtn').on('click', function() {
        var $btn = $(this);
        if (!confirm('Sync products from SAP now? It can take 1-2 minutes.')) {
          return false;
        }
        $btn.prop('disabled', true).find('.btn-label').text('Syncing...');
        $.ajax({
          url: "{{ route('products.sync') }}",
          type: 'POST',
          data: { _token: token },
          timeout: 600000,
          success: function(data) {
            renderSyncStatus(data.sync);
            showSyncAlert(data.status == 'success', data.message);
            if (data.status == 'success') {
              table.draw(false);
            }
          },
          error: function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Sync request did not finish. The sync may still be running on the server; refresh the page in a few minutes to see the last sync time.';
            showSyncAlert(false, msg);
          },
          complete: function() {
            $btn.prop('disabled', false).find('.btn-label').text('Sync Now');
          }
        });
      });

      $('body').on('change', '.npdToggle', function() {
        var $cb = $(this);
        var makeNpd = $cb.is(':checked');
        if (!confirm(makeNpd ? 'Tag this product as NPD?' : 'Remove NPD tag? The product will show as Existing.')) {
          $cb.prop('checked', !makeNpd);
          return false;
        }
        $.ajax({
          url: "{{ route('products.npd') }}",
          type: 'POST',
          data: { _token: token, id: $cb.data('id'), npd: makeNpd ? 1 : 0 },
          success: function(data) {
            $('.message').empty().append(data.message);
            $('.alert').removeClass('alert-success alert-danger').addClass(data.status == 'success' ? 'alert-success' : 'alert-danger').show();
            table.draw(false);
          },
          error: function(xhr) {
            $cb.prop('checked', !makeNpd);
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to update NPD tag';
            $('.message').empty().append(msg);
            $('.alert').removeClass('alert-success').addClass('alert-danger').show();
          }
        });
      });

      $('body').on('click', '.activeRecord', function() {
        var id = $(this).attr("id");
        var active = $(this).attr("value");
        var status = '';
        if (active == 'Y') {
          status = 'Incative ?';
        } else {
          status = 'Ative ?';
        }
        var token = $("meta[name='csrf-token']").attr("content");
        if (!confirm("Are You sure want " + status)) {
          return false;
        }
        $.ajax({
          url: "{{ url('products-active') }}",
          type: 'POST',
          data: {
            _token: token,
            id: id,
            active: active
          },
          success: function(data) {
            $('.message').empty();
            $('.alert').show();
            if (data.status == 'success') {
              $('.alert').addClass("alert-success");
            } else {
              $('.alert').addClass("alert-danger");
            }
            $('.message').append(data.message);
            table.draw();
          },
        });
      });

      $('body').on('click', '.delete', function() {
        var id = $(this).attr("value");
        var token = $("meta[name='csrf-token']").attr("content");
        if (!confirm("Are You sure want to delete ?")) {
          return false;
        }
        $.ajax({
          url: "{{ url('products') }}" + '/' + id,
          type: 'DELETE',
          data: {
            _token: token,
            id: id
          },
          success: function(data) {
            $('.alert').show();
            if (data.status == 'success') {
              $('.alert').addClass("alert-success");
            } else {
              $('.alert').addClass("alert-danger");
            }
            $('.message').append(data.message);
            table.draw();
          },
        });
      });

    });
  </script>
</x-app-layout>