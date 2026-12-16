<x-app-layout>
    <div class="row">
        <div class="col-md-12">
            <div class="card ol-card">
                <div class="card-header card-header-icon card-header-theme">
                    <div class="card-icon">
                        <i class="material-icons">{{ $orderTab === 'primary' ? 'local_shipping' : 'shopping_bag' }}</i>
                    </div>
                    <h4 class="card-title ol-title">
                        <span>{{ $orderTab ? ucfirst($orderTab) . ' ' : '' }}{!! trans('panel.order.title_singular') !!} {!! trans('panel.global.list') !!}</span>
                        <div class="next-btn">
                            @if(auth()->user()->can(['order_upload']))
                            <form action="{{ URL::to('orders-upload') }}" class="form-horizontal" method="post"
                                enctype="multipart/form-data">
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
                                        <button class="btn btn-just-icon btn-theme"
                                            title="{!! trans('panel.global.upload') !!} {!! trans('panel.order.title') !!}">
                                            <i class="material-icons">cloud_upload</i>
                                            <div class="ripple-container"></div>
                                        </button>
                                    </div>
                                </div>
                            </form>
                            @endif
                            @if(auth()->user()->can(['order_template']))
                            <a href="{{ URL::to('orders-template') }}" class="btn btn-just-icon btn-theme"
                                title="{!! trans('panel.global.template') !!} {!! trans('panel.order.title_singular') !!}"><i
                                    class="material-icons">text_snippet</i></a>
                            @endif
                            @if(auth()->user()->can(['order_create']))
                            <a href="{{ route('orders.create', $orderTab ? ['order_for' => $orderTab] : []) }}" class="btn btn-theme ol-add"><i
                                    class="material-icons">add</i> {!! trans('panel.global.add') !!} {!! trans('panel.order.title_singular') !!}</a>
                            @endif
                        </div>
                    </h4>

                    {{-- Filters drive the table; the same values go to the Excel download --}}
                    <form method="GET" action="{{ URL::to('orders-download') }}" id="orderDownloadForm" class="ol-filters">
                        @if($orderTab)
                        <input type="hidden" name="order_for" value="{{ $orderTab }}">
                        @endif
                        <div class="ol-grid">
                            @if(!$orderTab)
                            <div class="ol-field">
                                <label for="order_type">Order type</label>
                                <select class="select2" name="order_type" id="order_type">
                                    <option value="">All orders</option>
                                    <option value="primary">Primary</option>
                                    <option value="secondary">Secondary</option>
                                </select>
                            </div>
                            @endif
                            @if(!isCustomerUser())
                            <div class="ol-field">
                                <label for="user_id">Employee</label>
                                <select class="select2" name="user_id" id="user_id">
                                    <option value="">All employees</option>
                                    @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="ol-field">
                                <label for="dividion_id">Division</label>
                                <select class="select2" name="dividion_id" id="dividion_id">
                                    <option value="">All divisions</option>
                                    @foreach($divisions as $division)
                                    <option value="{{ $division->id }}">{{ $division->category_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if($orderTab !== 'primary')
                            <div class="ol-field ol-secondary-only">
                                <label for="retailers_id">Customer</label>
                                <select class="select2" name="retailers_id" id="retailers_id">
                                    <option value="">All customers</option>
                                    @foreach($retailers as $user)
                                    <option value="{{ $user->id }}">{{ $user->shop_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="ol-field ol-secondary-only">
                                <label for="customer_type_id">Customer type</label>
                                <select class="select2" name="customer_type_id" id="customer_type_id">
                                    <option value="">All types</option>
                                    @foreach($customer_types as $customer_type)
                                    <option value="{{ $customer_type }}">{{ ucfirst(strtolower($customer_type)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            @if(!isCustomerUser())
                            <div class="ol-field">
                                <label for="distributor_id">Distributor</label>
                                <select class="select2" name="distributor_id" id="distributor_id">
                                    <option value="">All distributors</option>
                                    @foreach($distributors as $user)
                                    <option value="{{ $user->id }}">{{ $user->trade_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="ol-field">
                                <label for="pending_status">Status</label>
                                <select class="select2" name="pending_status" id="pending_status">
                                    <option value="">All statuses</option>
                                    <option value="0">Pending</option>
                                    <option value="2">Partially Dispatched</option>
                                    <option value="1">Dispatched</option>
                                </select>
                            </div>
                            <div class="ol-field">
                                <label for="start_date">From date</label>
                                <input type="text" class="form-control datepicker" id="start_date" name="start_date"
                                    placeholder="Any" autocomplete="off" readonly>
                            </div>
                            <div class="ol-field">
                                <label for="end_date">To date</label>
                                <input type="text" class="form-control datepicker" id="end_date" name="end_date"
                                    placeholder="Any" autocomplete="off" readonly>
                            </div>
                        </div>
                        <div class="ol-foot">
                            <button type="button" class="ol-clear" id="ol_clear" style="display:none;"><i
                                    class="material-icons">close</i> Clear filters</button>
                            @if(auth()->user()->can(['order_download']))
                            <div class="ol-export">
                                @if(!$orderTab)
                                <small class="ol-export-note" id="ol_export_note">Primary orders are exported only when Order type is Primary.</small>
                                @endif
                                <select class="form-control" name="per_page" id="od_per_page" title="Rows per download">
                                    <option value="">All rows (one file)</option>
                                    @foreach([1000, 5000, 10000, 20000] as $size)
                                    <option value="{{ $size }}">{{ number_format($size) }} rows / file</option>
                                    @endforeach
                                </select>
                                <div id="od_part_wrap" style="display:none;">
                                    <select class="form-control" name="part" id="od_part" title="Which part to download"></select>
                                    <small id="od_part_note"></small>
                                </div>
                                <button class="btn btn-theme"><i class="material-icons">cloud_download</i> Download Excel</button>
                            </div>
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
                    <div class="alert " style="display: none;">
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <i class="material-icons">close</i>
                        </button>
                        <span class="message"></span>
                    </div>
                    <table id="getorder" class="table table-hover ol-table" style="width:100%">
                        <thead>
                            <tr>
                                <th>{!! trans('panel.global.no') !!}</th>
                                <th>{!! trans('panel.global.action') !!}</th>
                                <th>Order</th>
                                <th>Buyer</th>
                                <th>Seller / Parent</th>
                                <th>Employee</th>
                                <th>{!! trans('panel.order.grand_total') !!}</th>
                                <th>{!! trans('panel.order.status_id') !!}</th>
                                <th>Created</th>
                                <th>Customer Type</th>
                                <th>{!! trans('panel.global.created_by') !!}</th>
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
        // Cell values arrive HTML-escaped from the server (config/datatables.php, columns.escape)
        function olDate(value) {
            var d = value ? moment(value, 'YYYY-MM-DD') : null;
            return d && d.isValid() ? d.format('DD MMM YYYY') : '';
        }
        function olCell(main, sub, cls) {
            return '<span class="ol-main ' + (cls || '') + '">' + (main || '-') + '</span>' +
                (sub && sub !== '-' ? '<span class="ol-sub">' + sub + '</span>' : '');
        }
        function olStatus(label, row) {
            // A cancelled order keeps its dispatch status, so it is told apart by status_id (as on the order page)
            if (String(row.status_id) === '4') label = 'Cancelled';
            var tone = { 'Dispatched': 'ok', 'Partially Dispatched': 'part', 'Cancelled': 'off' }[label] || 'wait';
            var closed = olDate(row.completed_date);
            return '<span class="ol-status ol-status-' + tone + '">' + label + '</span>' +
                (closed ? '<span class="ol-sub">Closed ' + closed + '</span>' : '');
        }
        var table = $('#getorder').DataTable({
            processing: true,
            serverSide: true,
            autoWidth: false,
            // only the table scrolls sideways, not the search box and paging
            dom: "<'row'<'col-sm-6'l><'col-sm-6'f>><'table-responsive'tr><'row'<'col-sm-5'i><'col-sm-7'p>>",
            order: [[8, 'desc']],
            language: {
                search: '',
                searchPlaceholder: @json($orderTab === 'primary' ? 'Order no or employee' : 'Order no, customer or employee'),
                emptyTable: 'No orders yet',
                zeroRecords: 'No orders match your search or filters'
            },
            ajax: {
                url: "{{ route('orders.index') }}",
                data: function(d) {
                    @if($orderTab)
                    d.order_for = @json($orderTab);
                    @endif
                    d.order_type = $('#order_type').val();
                    d.dividion_id = $('#dividion_id').val();
                    d.retailers_id = $('#retailers_id').val();
                    d.distributor_id = $('#distributor_id').val();
                    d.customer_type_id = $('#customer_type_id').val();
                    d.pending_status = $('#pending_status').val();
                    d.startdate = $('#start_date').val();
                    d.enddate = $('#end_date').val();
                    d.user_id = $('#user_id').val();
                }
            },
            columnDefs: [
                { targets: '_all', defaultContent: '', orderable: false },
                // Customer type and creator are shown inside other cells; kept as columns so search still covers them
                { targets: [9, 10], visible: false },
                @if($orderTab === 'primary')
                // Primary order: buyer and seller are always this distributor
                { targets: [3, 4], visible: false },
                @endif
            ],
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false },
                { data: 'action', name: 'action', className: 'td-actions', searchable: false },
                {
                    data: 'orderno', name: 'orderno',
                    render: function(value, type, row) {
                        var kind = '';
                        @if(!$orderTab)
                        kind = '<span class="ol-kind ol-kind-' + row.order_kind.toLowerCase() + '">' + row.order_kind + '</span>';
                        @endif
                        return olCell(value, olDate(row.order_date), 'ol-no') + kind;
                    }
                },
                {
                    data: 'buyer_name', name: 'buyer_name', className: 'ol-party',
                    render: function(value, type, row) { return olCell(value, (row.customer_type_name || '').toLowerCase()); }
                },
                {
                    data: 'seller_name', name: 'seller_name', className: 'ol-party',
                    render: function(value) { return olCell(value); }
                },
                {
                    data: 'executive_name', name: 'executive.name',
                    render: function(value, type, row) { return olCell(value, row.branch_name); }
                },
                {
                    data: 'grand_total', name: 'grand_total', className: 'ol-num', searchable: false,
                    render: function(value) {
                        return '₹' + (Number(value) || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                },
                { data: 'statusname.status_name', name: 'statusname.status_name', render: function(value, type, row) { return olStatus(value, row); } },
                {
                    data: 'created_at', name: 'created_at', orderable: true, searchable: false,
                    render: function(value, type, row) {
                        var by = row.createdbyname && row.createdbyname.name;
                        return olCell(value, by ? 'by ' + by : '', 'ol-nowrap');
                    }
                },
                { data: 'customer_type_name', name: 'customer_type' },
                { data: 'createdbyname.name', name: 'createdbyname.name' }
            ]
        });

        var olFilters = '#order_type, #user_id, #dividion_id, #retailers_id, #customer_type_id, #distributor_id, #pending_status, #start_date, #end_date';
        var olClearing = false;
        $('#start_date').on('change', function() {
            $('#end_date').datepicker('option', 'minDate', $(this).datepicker('getDate'));
        });
        // Primary orders are bought by distributors, so the customer filters do not apply to them
        $('#order_type').on('change', function() {
            var primary = this.value === 'primary', wasClearing = olClearing;
            $('.ol-secondary-only').toggle(!primary);
            if (!primary) return;
            olClearing = true; // the order type change itself redraws the table
            $('#retailers_id, #customer_type_id').val('').trigger('change');
            olClearing = wasClearing;
        });
        $(olFilters).on('change', function() {
            if (olClearing) return;
            $('#ol_clear').toggle($(olFilters).filter(function() { return this.value !== ''; }).length > 0);
            $('#ol_export_note').toggle(!$('#order_type').val() && !$('#customer_type_id').val());
            table.draw();
            odCount();
        });
        $('#ol_clear').on('click', function() {
            olClearing = true;
            $(olFilters).val('').trigger('change');
            olClearing = false;
            $('#pending_status').trigger('change'); // one redraw for all of them
        });

        // Download in parts: rows per file + which part, from the export's row (order line) count
        var odRows = null, odXhr = null, odTimer = null;
        function odNum(n) { return Number(n).toLocaleString('en-IN'); }
        function odRenderParts() {
            var size = Number($('#od_per_page').val()) || 0;
            if (!size) { $('#od_part_wrap').hide(); return; }
            $('#od_part_wrap').show();
            var $part = $('#od_part'), keep = $part.val();
            $part.empty();
            if (odRows === null) {
                $part.append(new Option('Counting rows…', 1));
                $('#od_part_note').text('');
                return;
            }
            var parts = Math.max(1, Math.ceil(odRows / size));
            for (var i = 1; i <= parts; i++) {
                var from = (i - 1) * size + 1, to = Math.min(i * size, odRows);
                $part.append(new Option(odRows ? 'Part ' + i + ': rows ' + odNum(from) + ' – ' + odNum(to) : 'Part 1: no rows', i));
            }
            if (keep && Number(keep) <= parts) $part.val(keep);
            $('#od_part_note').text(odNum(odRows) + ' rows → ' + parts + ' part' + (parts > 1 ? 's' : ''));
        }
        function odCount() {
            if (!$('#od_per_page').val()) { odRenderParts(); return; }
            clearTimeout(odTimer);
            odTimer = setTimeout(function () {
                if (odXhr) odXhr.abort();
                odRows = null;
                odRenderParts();
                var params = $('#orderDownloadForm').serializeArray()
                    .filter(function (f) { return f.name !== 'per_page' && f.name !== 'part' && f.value !== ''; });
                odXhr = $.get("{{ route('orders.download.count') }}", $.param(params))
                    .done(function (res) { odRows = Number(res.rows) || 0; odRenderParts(); })
                    .fail(function (x) { if (x.statusText !== 'abort') { odRows = 0; odRenderParts(); $('#od_part_note').text('Could not count rows'); } });
            }, 250);
        }
        $('#od_per_page').on('change', function () { $('#od_part').val(''); odCount(); });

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
                url: "{{ url('orders-active') }}",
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
                url: "{{ url('orders') }}" + '/' + id,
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
