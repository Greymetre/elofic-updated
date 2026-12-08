<x-app-layout>
  <!-- Total target & achievement summary (above the filters) -->
  <style>
    .tsum { background: #fff; border-radius: 14px; box-shadow: 0 2px 12px rgba(30, 41, 59, .08); padding: 20px 22px; margin: 10px 0 34px; font-family: inherit; }
    .tsum-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .tsum-title { display: flex; align-items: center; gap: 12px; }
    .tsum-title .tsum-ico { width: 42px; height: 42px; border-radius: 10px; background: linear-gradient(135deg, #3b5ba9, #4a90d9); display: flex; align-items: center; justify-content: center; }
    .tsum-title .tsum-ico i { color: #fff !important; font-size: 22px; }
    .tsum-title .tsum-h { font-size: 17px !important; font-weight: 600 !important; color: #1e293b !important; margin: 0; line-height: 1.2; }
    .tsum-title .tsum-sub { font-size: 12.5px !important; color: #64748b !important; margin-top: 3px; }
    .tsum-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 4px; gap: 2px; }
    .tsum-seg .tsum-opt { border: 0 !important; background: transparent !important; color: #475569 !important; font-size: 13px !important; font-weight: 500 !important; padding: 7px 16px !important; border-radius: 7px !important; cursor: pointer; text-transform: none !important; box-shadow: none !important; line-height: 1.2; margin: 0 !important; }
    .tsum-seg .tsum-opt:hover { color: #1e293b !important; }
    .tsum-seg .tsum-opt:focus { outline: none !important; }
    .tsum-seg .tsum-opt.active { background: #fff !important; color: #3b5ba9 !important; font-weight: 600 !important; box-shadow: 0 1px 4px rgba(30, 41, 59, .15) !important; }
    .tsum-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
    @media (max-width: 991px) { .tsum-grid { grid-template-columns: 1fr; } }
    .tsum-kpi { position: relative; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; background: #fff; overflow: hidden; }
    .tsum-kpi::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--tone); }
    .tsum-kpi-top { display: flex; align-items: center; justify-content: space-between; }
    .tsum-lbl { font-size: 12px !important; font-weight: 600 !important; letter-spacing: .05em; text-transform: uppercase; color: #64748b !important; }
    .tsum-kpi-ico { width: 34px; height: 34px; border-radius: 9px; background: var(--tone-bg); display: flex; align-items: center; justify-content: center; }
    .tsum-kpi-ico i { color: var(--tone) !important; font-size: 19px; }
    .tsum-val { font-size: 26px !important; font-weight: 700 !important; color: #0f172a !important; margin-top: 8px; line-height: 1.2; min-height: 31px; }
    .tsum-note { font-size: 12px !important; color: #94a3b8 !important; margin-top: 4px; min-height: 16px; }
    .tsum-bar { height: 7px; background: #e2e8f0; border-radius: 4px; margin-top: 10px; overflow: hidden; }
    .tsum-bar span { display: block; height: 100%; width: 0; border-radius: 4px; background: #16a34a; transition: width .5s ease; }
    .tsum.loading .tsum-val { color: #cbd5e1 !important; }
  </style>
  <div class="tsum" id="utSummary">
    <div class="tsum-head">
      <div class="tsum-title">
        <div class="tsum-ico"><i class="material-icons">insights</i></div>
        <div>
          <div class="tsum-h">Total (TGT &amp; Ach)</div>
          <div class="tsum-sub" id="utSumLabel">&nbsp;</div>
        </div>
      </div>
      <div class="tsum-seg" role="group" aria-label="Summary period">
        <button type="button" class="tsum-opt active" data-period="today">Today</button>
        <button type="button" class="tsum-opt" data-period="mtd">MTD</button>
        <button type="button" class="tsum-opt" data-period="ytd">YTD</button>
      </div>
    </div>
    <div class="tsum-grid">
      <div class="tsum-kpi" style="--tone:#3b5ba9;--tone-bg:#eef2fb;">
        <div class="tsum-kpi-top"><span class="tsum-lbl">Total Target</span><span class="tsum-kpi-ico"><i class="material-icons">flag</i></span></div>
        <div class="tsum-val" id="utSumTarget">-</div>
        <div class="tsum-note" id="utSumRows">&nbsp;</div>
      </div>
      <div class="tsum-kpi" style="--tone:#0891b2;--tone-bg:#ecfeff;">
        <div class="tsum-kpi-top"><span class="tsum-lbl">Total Achievement</span><span class="tsum-kpi-ico"><i class="material-icons">trending_up</i></span></div>
        <div class="tsum-val" id="utSumAch">-</div>
        <div class="tsum-note" id="utSumGap">&nbsp;</div>
      </div>
      <div class="tsum-kpi" id="utSumPctCard" style="--tone:#16a34a;--tone-bg:#f0fdf4;">
        <div class="tsum-kpi-top"><span class="tsum-lbl">Achievement %</span><span class="tsum-kpi-ico"><i class="material-icons">donut_large</i></span></div>
        <div class="tsum-val" id="utSumPct">-</div>
        <div class="tsum-bar"><span id="utSumBar"></span></div>
      </div>
    </div>
  </div>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title ">{!! trans('panel.sales_users.target_users') !!} {!! trans('panel.global.list') !!}
            <span class="">
              <div class="btn-group header-frm-btn">
                @if(auth()->user()->can(['sales_target_users_download']))
                <form method="post" action="{{ URL::to('sales_users/target_users_download/download') }}" class="form-horizontal" id="targetDownloadForm">
                  @csrf
                  <div class="d-flex flex-wrap flex-row">


                    <div class="p-2" style="width:160px;">
                      <select class="selectpicker" name="branch_id" id="branch_id" data-style="select-with-transition" title="panel.sales_users.branch">
                        <option value="" disabled selected>{!! trans('panel.sales_users.branch') !!}</option>
                        @if(@isset($branches ))
                        @foreach($branches as $branch)
                        <option value="{!! $branch->id !!}">{!! $branch->branch_name !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>
                    <div class="p-2" style="width:160px;">
                      <select class="select2" name="user" id="user" data-style="select-with-transition" title="{!! trans('panel.sales_users.user_name') !!}">
                        <option value="" disabled selected>{!! trans('panel.sales_users.user_name') !!}</option>
                        @if(@isset($users ))
                        @foreach($users as $user)
                        <option value="{!! $user->id !!}">{!! $user->name !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>
                    <div class="p-2" style="width:160px;">
                      <select class="selectpicker" name="division" id="division" data-style="select-with-transition" title="{!! trans('panel.sales_users.select-divisions') !!}">
                        <option value="" disabled selected>{!! trans('panel.sales_users.select-divisions') !!}</option>
                        @if(@isset($divisions ))
                        @foreach($divisions as $division)
                        <option value="{!! $division->id !!}">{!! $division->division_name !!}</option>
                        @endforeach
                        @endif
                      </select>
                    </div>
                    <div class="p-2" style="width:160px;">
                      <select class="select2" name="type" id="type" data-style="select-with-transition" title="{!! trans('panel.sales_users.type') !!}">
                        <option value="" disabled selected>{!! trans('panel.sales_users.type') !!}</option>
                        <option value="primary">Primary</option>
                        <option value="secondary">Secondary</option>
                      </select>
                    </div>
                    <div class="p-2" style="width:160px;">
                      <select class="selectpicker" name="month" id="month" data-style="select-with-transition" title="Month">
                        <option value="" disabled selected>{!! trans('panel.sales_users.month') !!}</option>
                        @for ($month = 1; $month <= 12; $month++) <option value="{!! date('M', mktime(0, 0, 0, $month, 1)) !!}">{!! date('M', mktime(0, 0, 0, $month, 1)) !!}</option>
                          @endfor
                      </select>
                    </div>
                    <div class="p-2" style="width:160px;">
                      <select class="selectpicker" name="financial_year" id="financial_year" required data-style="select-with-transition" title="Year">
                        <option value="" disabled selected>{!! trans('panel.sales_users.year') !!}</option>
                        @foreach($years as $year)
                        @php
                        $startYear = $year - 1;
                        $endYear = $year;
                        @endphp
                        <option value="{!!$startYear!!}-{!!$endYear!!}">{!! $startYear!!} - {!! $endYear !!}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="p-2" style="display:flex;">
                      @if(auth()->user()->can(['sales_target_users_download']))
                      <button type="button" id="targetDownloadBtn" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.download') !!} {!! trans('panel.sales_target_user.title') !!}"><i class="material-icons">cloud_download</i></button>
                      @endif
                    </div>

                  </div>
                </form>
                @endif
                <div class="next-btn">
                  @if(auth()->user()->can(['sales_target_users_upload']))
                  <form action="{{ URL::to('sales_users/target_users_upload/upload') }}" class="form-horizontal" method="post" enctype="multipart/form-data">
                    {{ csrf_field() }}
                    <div class="input-group" id="collapse-btn" style="flex-wrap: nowrap; gap: 5px;">
                      <div class="fileinput fileinput-new text-center" data-provides="fileinput">
                        <span class="btn btn-just-icon btn-theme btn-file">
                          <span class="fileinput-new"><i class="material-icons">attach_file</i></span>
                          <span class="fileinput-exists">Change</span>
                          <input type="hidden">
                          <input type="file" title="Select File" name="import_file" style="flex-wrap: nowrap; gap: 5px;" required accept=".xls,.xlsx" />
                        </span>
                      </div>
                      <div class="input-group-append" style="flex-wrap: nowrap;">
                        <button class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.upload') !!} {!! trans('panel.sales_target_user.title') !!}">
                          <i class="material-icons">cloud_upload</i>
                          <div class="ripple-container"></div>
                        </button>
                      </div>
                    </div>
                  </form>
                  @endif
                  <!-- sales target user template creation -->
                  @if(auth()->user()->can(['sales_target_users_template']))
                  <a href="{{ URL::to('sales-target-users-template') }}" class="btn btn-just-icon btn-theme" title="{!!  trans('panel.global.template') !!} {!! trans('panel.sales_target_user.title') !!}"><i class="material-icons">text_snippet</i></a>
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
          @if (session('success'))
          <div class="alert alert-success">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            {{ session('success') }}
          </div>
          @endif
          @if (session('error'))
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            {{ session('error') }}
          </div>
          @endif
          <div class="alert " style="display: none;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <i class="material-icons">close</i>
            </button>
            <span class="message"></span>
          </div>
          <div class="table-responsive">
            <table id="getSalesTargetUser" class="table table-striped- table-bordered table-hover table-checkable no-wrap">
              <thead class=" text-primary">
                <th>{!! trans('panel.global.no') !!}</th>
                <th>{!! trans('panel.global.action') !!}</th>
                <th>{!! trans('panel.sales_users.employee_code') !!}</th>
                <th>{!! trans('panel.sales_users.user_name') !!}</th>
                <th>{!! trans('panel.sales_users.designation') !!}</th>
                <th>{!! trans('panel.sales_users.branch_name') !!}</th>
                <th>{!! trans('panel.sales_users.sales_type') !!}</th>
                <th>{!! trans('panel.sales_users.month') !!}</th>
                <th>{!! trans('panel.sales_users.year') !!}</th>
                <th>{!! trans('panel.sales_users.target') !!}</th>
                <th>{!! trans('panel.sales_users.achievement') !!}</th>
                <th>{!! trans('panel.sales_users.achievement_percent') !!}</th>
              </thead>
              <tbody>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal -->
  <div class="modal fade bd-example-modal-lg" id="editSalesTargetUser" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon">
            <i class="material-icons">perm_identity</i>
          </div>
          <h4 class="card-title"><span class="modal-title">{!! trans('panel.global.edit') !!} </span> {!! trans('panel.sales_users.target_users') !!}
            <span class="pull-right">
              <a href="javascript:void(0)" class="btn btn-just-icon btn-danger" data-dismiss="modal"><i class="material-icons">clear</i></a>
            </span>
          </h4>
        </div>
        <div class="modal-body">
          <form method="POST" action="{{ route('sales-target-users.store') }}" enctype="multipart/form-data" id="updateSalesTargetForm">
            @csrf
            <div class="row">
              <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{!! trans('panel.sales_target_user.fields.user') !!} <span class="text-danger"> *</span></label>
                
                    <div class="form-group has-default bmd-form-group">
                      <select class="select2" name="user_id" id="user_id" title="{!! trans('panel.sales_users.user_name') !!}">
                        <option value="form-control" disabled selected>{!! trans('panel.sales_users.target_users') !!}</option>
                        @if(@isset($users ))
                        @foreach($users as $user)
                        <option value="{!! $user->id !!}">{!! $user->name !!}</option>
                        @endforeach
                        @endif
                      </select>
                      @if ($errors->has('user_id'))
                      <div class="error">
                        <p class="text-danger">{{ $errors->first('user_id') }}</p>
                      </div>
                      @endif
                    </div>
                </div>
              </div>
  <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{!! trans('panel.sales_target_user.fields.type') !!} <span class="text-danger"> *</span></label>
                 
                    <div class="form-group has-default bmd-form-group">
                      <input type="text" name="type" id="type" class="form-control" value="{!! old('type') !!}" readonly>
                      @if ($errors->has('type'))
                      <div class="error">
                        <p class="text-danger">{{ $errors->first('type') }}</p>
                      </div>
                      @endif
                    </div>
               
                </div>
              </div>
      <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{!! trans('panel.sales_target_user.fields.month') !!} <span class="text-danger"> *</span></label>
                    <div class="form-group has-default bmd-form-group">
                      <select class="form-control" name="month" id="month" title="{!! trans('panel.sales_target_user.fields.month') !!}">
                        <option value="" disabled selected>{!! trans('panel.sales_users.month') !!}</option>
                        @for ($month = 1; $month <= 12; $month++) <option value="{!! date('M', mktime(0, 0, 0, $month, 1)) !!}">{!! date('M', mktime(0, 0, 0, $month, 1)) !!}</option>
                          @endfor
                      </select>
                      @if ($errors->has('month'))
                      <div class="error">
                        <p class="text-danger">{{ $errors->first('month') }}</p>
                      </div>
                      @endif
                    </div>
                  </div>
            
              </div>
  <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{!! trans('panel.sales_target_user.fields.year') !!} <span class="text-danger"> *</span></label>
               
                    <div class="form-group has-default bmd-form-group">
                      <select class="form-control" name="year" id="year" title="{!! trans('panel.sales_target_user.fields.year') !!}">
                        <option value="" disabled selected>{!! trans('panel.sales_users.year') !!}</option>
                        @foreach($years as $year)
                        <option value="{!! $year !!}">{!! $year !!}</option>
                        @endforeach
                      </select>
                      @if ($errors->has('year'))
                      <div class="error">
                        <p class="text-danger">{{ $errors->first('year') }}</p>
                      </div>
                      @endif
                </div>
              </div>
            </div>
                <div class="col-md-6">
                <div class="input_section">
                  <label class="col-form-label">{!! trans('panel.sales_target_user.fields.target') !!} <span class="text-danger"> *</span></label>
                  
                    <div class="form-group has-default bmd-form-group">
                      <input type="text" name="target" id="target" class="form-control" value="{!! old( 'target') !!}" maxlength="200">
                      @if ($errors->has('target'))
                      <div class="error">
                        <p class="text-danger">{{ $errors->first('target') }}</p>
                      </div>
                      @endif
                    </div>
                  </div>
              </div>
            </div>
            <div class="clearfix"></div>
            <div class="modal-footer">
              <input type="hidden" name="id" id="sales_target_id" />
              <button class="btn btn-info save"> {!! trans('panel.sales_target_user.fields.update') !!}</button>
          </form>
        </div>
      </div>
    </div>
  </div>
  </div>
  <script src="{{ url('/').'/'.asset('assets/js/validation_sales.js') }}"></script>
  <script src="{{ url('/').'/'.asset('assets/js/jquery.custom.js') }}"></script>
  <!-- download: ask the target type -->
  <div class="modal fade" id="targetTypeModal" tabindex="-1" role="dialog" aria-labelledby="targetTypeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
      <div class="modal-content" style="border-radius:14px;">
        <div class="modal-header" style="border:0;padding-bottom:0;">
          <h5 class="modal-title" id="targetTypeTitle" style="font-weight:600;">Download targets</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body" style="padding-top:8px;">
          <p style="color:#6b7385;font-size:13px;margin-bottom:14px;">Which sales type do you want to download?</p>
          <div style="display:grid;gap:8px;">
            <button type="button" class="btn btn-theme" data-target-type="primary" style="margin:0;">Primary</button>
            <button type="button" class="btn btn-theme" data-target-type="secondary" style="margin:0;">Secondary</button>
            <button type="button" class="btn btn-outline-secondary" data-target-type="all" style="margin:0;">Both</button>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script type="text/javascript">
    // Download: the sales type is required – use the filter, else ask in a popup
    $(function () {
      const form = $('#targetDownloadForm');
      const submitWith = (type) => {
        form.find('input[name="export_user"], input[name="type"][data-asked]').remove();
        form.append('<input type="hidden" name="export_user" value="true">');
        if (type) {
          $('#type').prop('disabled', true); // the hidden field wins over the (empty) filter
          form.append($('<input type="hidden" name="type" data-asked>').val(type));
        }
        form.trigger('submit');
        $('#type').prop('disabled', false);
      };
      $('#targetDownloadBtn').on('click', function () {
        if (!$('#financial_year').val()) { alert('Select the financial year first.'); return; }
        const chosen = $('#type').val();
        if (chosen) { submitWith(null); return; }
        $('#targetTypeModal').modal('show');
      });
      $('[data-target-type]').on('click', function () {
        $('#targetTypeModal').modal('hide');
        submitWith($(this).data('targetType'));
      });
    });
  </script>
  <script type="text/javascript">
    $(function() {
      $.ajaxSetup({
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
      });
      var token = $("meta[name='csrf-token']").attr("content");
      var table = $('#getSalesTargetUser').DataTable({
        processing: true,
        serverSide: true,
        "order": [
          [0, 'desc']
        ],
        "ajax": {
          'type': 'POST',
          'url': "{{ url('sales_users/target_users/list') }}",
          'data': function(d) {
            d._token = token,
              d.user_id = $('#user').val(),
              d.branch_id = $('#branch_id').val(),
              d.division = $('#division').val(),
              d.type = $('#type').val(),
              d.month = $('#month').val(),
              d.year = $('#financial_year').val()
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
            "defaultContent": ''
          },
          {
            data: 'user.employee_codes',
            name: 'employee_code',
            orderable: false,
            searchable: false,
            "defaultContent": ''
          },
          {
            data: 'user.name',
            name: 'name',
            orderable: false,
            searchable: false,
            "defaultContent": ''
          },
          {
            data: 'user.getdesignation.designation_name',
            name: 'designation',
            orderable: false,
            searchable: false,
            "defaultContent": ''
          },
          {
            data: 'branch.branch_name',
            name: 'branch',
            orderable: false,
            searchable: false,
            "defaultContent": ''
          },
          {
            data: 'type',
            name: 'type',
            orderable: true,
            searchable: true,
            "defaultContent": ''
          },
          {
            data: 'month',
            name: 'month',
            orderable: true,
            searchable: true,
            "defaultContent": ''
          },
          {
            data: 'year',
            name: 'year',
            orderable: true,
            searchable: true,
            "defaultContent": ''
          },
          {
            data: 'target',
            name: 'target',
            orderable: true,
            searchable: true,
            "defaultContent": ''
          },
          {
            data: 'achievement',
            name: 'achievement',
            orderable: true,
            searchable: true,
            "defaultContent": ''
          },
          {
            data: 'achievement_percent',
            name: 'achievement_percent',
            "defaultContent": ''
          },

        ]
      });


      $('#branch_id').change(function() {
        table.draw();
      });

      $('#user').change(function() {
        table.draw();
      });

      $('#division').change(function() {
        table.draw();
      });

      $('#type').change(function() {
        table.draw();
      });

      $('#month').change(function() {
        table.draw();
      });

      $('#financial_year').change(function() {
        table.draw();
      });

      // Total target & achievement card (follows branch / user / division / type filters)
      var utPeriod = 'today';
      var utXhr = null;
      var utLakh = function(v) {
        return 'Rs. ' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' L';
      };
      function loadUserSummary() {
        if (utXhr) utXhr.abort();
        $('#utSummary').addClass('loading');
        utXhr = $.ajax({
          url: "{{ route('sales_users.target_users.summary') }}",
          type: 'POST',
          dataType: 'json',
          data: {
            _token: token,
            period: utPeriod,
            user_id: $('#user').val(),
            branch_id: $('#branch_id').val(),
            division: $('#division').val(),
            type: $('#type').val()
          },
          success: function(d) {
            var target = Number(d.target || 0);
            var ach = Number(d.achievement || 0);
            var pct = Number(d.achievement_percent || 0);
            var tone = pct >= 90 ? '#16a34a' : (pct >= 60 ? '#d97706' : '#dc2626');
            var toneBg = pct >= 90 ? '#f0fdf4' : (pct >= 60 ? '#fffbeb' : '#fef2f2');
            var gap = target - ach;
            $('#utSummary').removeClass('loading');
            $('#utSumLabel').text(d.label || '');
            $('#utSumTarget').text(utLakh(target));
            $('#utSumRows').text((d.rows || 0) + ' target entr' + (d.rows === 1 ? 'y' : 'ies'));
            $('#utSumAch').text(utLakh(ach));
            $('#utSumGap').text(gap > 0 ? utLakh(gap) + ' to go' : (target > 0 ? 'Target achieved' : ''));
            $('#utSumPct').text(pct.toFixed(2) + '%');
            $('#utSumPctCard').css({ '--tone': tone, '--tone-bg': toneBg });
            $('#utSumBar').css({ width: Math.min(pct, 100) + '%', background: tone });
          },
          error: function(xhr, status) {
            if (status === 'abort') return;
            $('#utSummary').removeClass('loading');
            $('#utSumTarget, #utSumAch, #utSumPct').text('-');
            $('#utSumRows').text('Could not load summary (' + (xhr.status || 'network') + ')');
            $('#utSumGap').html('&nbsp;');
            $('#utSumBar').css('width', 0);
          }
        });
      }
      $('#utSummary .tsum-opt').on('click', function() {
        $('#utSummary .tsum-opt').removeClass('active');
        $(this).addClass('active');
        utPeriod = $(this).data('period');
        loadUserSummary();
      });
      $('#branch_id, #user, #division, #type').on('change', loadUserSummary);
      loadUserSummary();

      // edit sales target user
      $(document).on('click', '.edit', function() {
        var base_url = $('.baseurl').data('baseurl');
        var id = $(this).attr('id');
        $.ajax({
          url: base_url + '/sales-target-users/' + id,
          dataType: "json",
          success: function(data) {
            $('#user_id').val(data.user_id);
            $('#month').val(data.month);
            $('#year').val(data.year);
            $('#target').val(data.target);
            $('#type').val(data.type);
            $('#sales_target_id').val(data.id);
            
            $('#month option[value="' + data.month + '"]').prop('selected', true);
            $('#year option[value="' + data.year + '"]').prop('selected', true);
            $('#user_id').trigger('change');
            
            $('#action_button').val('Edit');
            $('#editSalesTargetUser').modal('show');
            $('.select2').select2();
          }
        })
      });

      // delete sales target user
      $('body').on('click', '.delete', function() {
        var id = $(this).attr("value");
        var token = $("meta[name='csrf-token']").attr("content");
        if (!confirm("Are You sure want to delete ?")) {
          return false;
        }
        $.ajax({
          url: "{{ url('sales_users/target_user/delete') }}",
          type: 'GET',
          data: {
            _token: token,
            id: id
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
    });
  </script>
</x-app-layout>