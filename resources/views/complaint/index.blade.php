<x-app-layout>
  <div class="row">
    <div class="col-md-12">
      <div class="card ol-card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">report_problem</i>
          </div>
          <h4 class="card-title ol-title">
            <span>{!! trans('panel.complaint.title_singular') !!} {!! trans('panel.global.list') !!}</span>
            <div class="next-btn">
              @if(auth()->user()->can(['complaint_create']))
              <a href="{{ route('complaints.create') }}" class="btn btn-theme ol-add"><i class="material-icons">add</i> {!! trans('panel.global.add') !!} {!! trans('panel.complaint.title_singular') !!}</a>
              @endif
            </div>
          </h4>

          {{-- One set of filters for the table, the counts and the Excel download --}}
          <form method="POST" action="{{ URL::to('complaint_download') }}" id="complaintFilters" class="ol-filters">
            @csrf
            <div class="ol-grid">
              <div class="ol-field">
                <label for="complaint_number">Complaint number</label>
                <input type="text" class="form-control cl-filter" name="complaint_number" id="complaint_number" placeholder="Any" autocomplete="off">
              </div>
              <div class="ol-field">
                <label for="customer_name">Customer name</label>
                <input type="text" class="form-control cl-filter" name="customer_name" id="customer_name" placeholder="Any" autocomplete="off">
              </div>
              <div class="ol-field">
                <label for="customer_number">Contact number</label>
                <input type="text" class="form-control cl-filter" name="customer_number" id="customer_number" placeholder="Any" autocomplete="off">
              </div>
              <div class="ol-field">
                <label for="status">Status</label>
                <select class="select2 cl-filter" name="status" id="status">
                  <option value="">All statuses</option>
                  <option value="0">Open</option>
                  <option value="1">Pending</option>
                  <option value="2">Work Done</option>
                  <option value="3">Completed</option>
                  <option value="4">Closed</option>
                  <option value="5">Rejected</option>
                </select>
              </div>
              <div class="ol-field">
                <label for="customer_complaint_type">Complaint type</label>
                <select class="select2 cl-filter" name="customer_complaint_type" id="customer_complaint_type">
                  <option value="">All types</option>
                  @foreach($complaint_types as $complaint_type)
                  <option value="{{ $complaint_type->name }}">{{ $complaint_type->name }}</option>
                  @endforeach
                </select>
              </div>
              @if(!isDistributorUser())
              <div class="ol-field">
                <label for="distributor_id">Distributor</label>
                <select class="select2 cl-filter" name="distributor_id" id="distributor_id">
                  <option value="">All distributors</option>
                  @foreach($distributors as $distributor)
                  <option value="{{ $distributor->id }}">{{ $distributor->trade_name }}</option>
                  @endforeach
                </select>
              </div>
              @endif
              <div class="ol-field">
                <label for="start_date">From date</label>
                <input type="text" class="form-control datepicker cl-filter" id="start_date" name="start_date" placeholder="Any" autocomplete="off" readonly>
              </div>
              <div class="ol-field">
                <label for="end_date">To date</label>
                <input type="text" class="form-control datepicker cl-filter" id="end_date" name="end_date" placeholder="Any" autocomplete="off" readonly>
              </div>
              <div class="cl-more" id="cl_more" hidden>
                <div class="ol-field">
                  <label for="part_number">Part number</label>
                  <input type="text" class="form-control cl-filter" name="part_number" id="part_number" placeholder="Any" autocomplete="off">
                </div>
                <div class="ol-field">
                  <label for="batch_code">Batch code</label>
                  <input type="text" class="form-control cl-filter" name="batch_code" id="batch_code" placeholder="Any" autocomplete="off">
                </div>
                <div class="ol-field">
                  <label for="customer_city">City</label>
                  <input type="text" class="form-control cl-filter" name="customer_city" id="customer_city" placeholder="Any" autocomplete="off">
                </div>
                <div class="ol-field">
                  <label for="description">Description</label>
                  <input type="text" class="form-control cl-filter" name="description" id="description" placeholder="Any" autocomplete="off">
                </div>
                <div class="ol-field">
                  <label for="createdbyname_name">Created by</label>
                  <input type="text" class="form-control cl-filter" name="createdbyname_name" id="createdbyname_name" placeholder="Any" autocomplete="off">
                </div>
              </div>
            </div>
            <div class="ol-foot cl-foot">
              <div class="cl-links">
                <button type="button" class="ol-clear" id="cl_more_toggle" aria-expanded="false" aria-controls="cl_more"><i class="material-icons">tune</i> <span>More filters</span></button>
                <button type="button" class="ol-clear" id="cl_clear" style="display:none;"><i class="material-icons">close</i> Clear filters</button>
              </div>
              @if(auth()->user()->can(['complaint_download']))
              <button type="button" class="btn btn-theme" id="button_download"><i class="material-icons">cloud_download</i> Download Excel</button>
              @endif
            </div>
          </form>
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
          @if(session()->has('message_success'))
          <div class="alert alert-success">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span>
              {!!session()->get('message_success') !!}
            </span>
          </div>
          @endif

          <div class="cl-tiles">
            <button type="button" class="cl-tile" data-status="" aria-pressed="true">
              <span>All</span><b id="all_complaints">–</b>
            </button>
            <button type="button" class="cl-tile cl-tile-pending" data-status="1" aria-pressed="false">
              <span>Pending</span><b id="complaints_pending">–</b>
            </button>
            <button type="button" class="cl-tile cl-tile-closed" data-status="4" aria-pressed="false">
              <span>Closed</span><b id="complaints_closed">–</b>
            </button>
          </div>

          <table id="getComplaints" class="table table-hover ol-table cl-table" style="width:100%">
            <thead>
              <tr>
                <th>{!! trans('panel.global.no') !!}</th>
                <th>{!! trans('panel.global.action') !!}</th>
                <th>Complaint</th>
                <th>Status</th>
                <th>Part / Batch</th>
                <th>Customer</th>
                <th>Distributor</th>
                <th>Type / Description</th>
                <th>Created</th>
                <th>Batch Code</th>
                <th>Contact No</th>
                <th>City</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script type="text/javascript">
    $(function() {
      $.ajaxSetup({
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
      });

      function filterValues() {
        var values = {};
        $('.cl-filter').each(function() { values[this.name] = this.value.trim(); });
        return values;
      }
      // Cell values arrive HTML-escaped from the server (config/datatables.php, columns.escape)
      function clCell(main, sub, cls) {
        return '<span class="ol-main ' + (cls || '') + '">' + (main || '-') + '</span>' +
          (sub ? '<span class="ol-sub">' + sub + '</span>' : '');
      }
      function clDate(value, from, to) {
        var d = value ? moment(value, from) : null;
        return d && d.isValid() ? d.format(to) : '';
      }
      function notify(type, title) {
        Swal({ toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, type: type, title: title });
      }

      var table = $('#getComplaints').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        searchDelay: 400,
        // only the table scrolls sideways, not the search box and paging
        dom: "<'row'<'col-sm-6'l><'col-sm-6'f>><'table-responsive'tr><'row'<'col-sm-5'i><'col-sm-7'p>>",
        order: [],
        language: {
          search: '',
          searchPlaceholder: 'Complaint no, part or customer',
          emptyTable: 'No complaints yet',
          zeroRecords: 'No complaints match your search or filters'
        },
        ajax: {
          url: "{{ route('getComplaints') }}",
          type: "POST",
          data: function(d) { $.extend(d, filterValues()); }
        },
        columnDefs: [
          { targets: '_all', defaultContent: '', orderable: false },
          // Shown inside other cells; kept as columns so the search box still covers them
          { targets: [9, 10, 11], visible: false },
          @if(isDistributorUser())
          // Distributor login: always this distributor
          { targets: [6], visible: false },
          @endif
        ],
        columns: [
          { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false },
          { data: 'action', name: 'action', className: 'td-actions', searchable: false },
          {
            data: 'complaint_number', name: 'complaint_number',
            render: function(value, type, row) { return clCell(value, clDate(row.complaint_date, 'DD-MM-YYYY', 'DD MMM YYYY'), 'ol-no'); }
          },
          { data: 'status', name: 'status', searchable: false },
          {
            data: 'part_number', name: 'part_number',
            render: function(value, type, row) { return clCell(value, row.batch_code ? 'Batch ' + row.batch_code : '', 'ol-nowrap'); }
          },
          {
            data: 'customer.customer_name', name: 'customer.customer_name', className: 'ol-party',
            render: function(value, type, row) {
              var customer = row.customer || {};
              return clCell(value, [customer.customer_number, customer.customer_city].filter(Boolean).join(' · '));
            }
          },
          { data: 'distributor_name', name: 'distributor.trade_name', className: 'ol-party', render: function(value) { return value || '-'; } },
          {
            data: 'complaint_type_details.name', name: 'complaint_type_details.name', searchable: false,
            render: function(value, type, row) {
              return clCell(value) + (row.description ? '<span class="cl-desc" title="' + row.description + '">' + row.description + '</span>' : '');
            }
          },
          {
            data: 'created_at', name: 'created_at', className: 'cl-created', searchable: false,
            render: function(value, type, row) {
              var by = row.createdbyname && row.createdbyname.name;
              return clCell(clDate(value, 'DD-MM-YYYY hh:mm A', 'DD MMM YYYY'),
                clDate(value, 'DD-MM-YYYY hh:mm A', 'h:mm A') + (by ? ' by ' + by : ''), 'ol-nowrap');
            }
          },
          { data: 'batch_code', name: 'batch_code' },
          { data: 'customer.customer_number', name: 'customer.customer_number' },
          { data: 'customer.customer_city', name: 'customer.customer_city' }
        ]
      });

      // The counts follow every filter except the status, which the tiles themselves choose
      var countXhr = null;
      function loadCounts() {
        if (countXhr) countXhr.abort();
        var data = filterValues();
        delete data.status;
        countXhr = $.post("{{ url('getCountsOfComplaints') }}", data, function(res) {
          $('#all_complaints').text(res.all_complaints);
          $('#complaints_pending').text(res.complaints_pending);
          $('#complaints_closed').text(res.complaints_closed);
        }, 'json');
      }

      var applied = JSON.stringify(filterValues()), typing = null, clearing = false;
      function applyFilters() {
        clearTimeout(typing);
        var values = filterValues(), now = JSON.stringify(values);
        if (clearing || now === applied) return;
        applied = now;
        $('#cl_clear').toggle(Object.keys(values).some(function(name) { return values[name] !== ''; }));
        $('.cl-tile').each(function() {
          $(this).attr('aria-pressed', String($(this).data('status')) === values.status ? 'true' : 'false');
        });
        table.draw();
        loadCounts();
      }
      $('.cl-filter').on('change', applyFilters).on('input', function() {
        clearTimeout(typing);
        typing = setTimeout(applyFilters, 400);
      });
      $('#start_date').on('change', function() {
        $('#end_date').datepicker('option', 'minDate', $(this).datepicker('getDate'));
        applyFilters();
      });
      $('.cl-tile').on('click', function() {
        $('#status').val(String($(this).data('status'))).trigger('change');
      });
      $('#cl_clear').on('click', function() {
        clearing = true; // one redraw for all of them
        $('.cl-filter').val('').trigger('change');
        clearing = false;
        applyFilters();
      });
      $('#cl_more_toggle').on('click', function() {
        var open = $('#cl_more').prop('hidden');
        $('#cl_more').prop('hidden', !open);
        $(this).attr('aria-expanded', String(open)).find('span').text(open ? 'Fewer filters' : 'More filters');
      });
      // Enter in a filter must not start the download
      $('#complaintFilters').on('submit', function(e) { e.preventDefault(); applyFilters(); });
      $('#button_download').on('click', function() { $('#complaintFilters')[0].submit(); });
      loadCounts();

      $('#getComplaints').on('change', '.change-status', function() {
        var $select = $(this).prop('disabled', true);
        $.post("{{ route('complaints.changeStatus') }}", { id: $select.data('id'), status: $select.val() })
          .done(function() { notify('success', 'Complaint status updated'); })
          .fail(function() { notify('error', 'Status could not be updated'); })
          // redraw either way, so the row shows what is saved
          .always(function() { table.draw(false); loadCounts(); });
      });

      $('#copyText').on('click', function() {
        var number = $(this).text(), $input = $('<input>').appendTo('body').val(number);
        $input[0].select();
        document.execCommand('copy');
        $input.remove();
        notify('success', 'Complaint number copied: ' + number);
      });
    });
  </script>
</x-app-layout>
