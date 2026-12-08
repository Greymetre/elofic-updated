<x-app-layout>
  <style>
    .td-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px}
    .td-filters .td-f{flex:1 1 170px;min-width:150px}
    .td-filters label{font-size:13px;color:#6b7385;margin:0 0 4px;display:block}
    .td-filters .form-control{height:38px;border:1px solid #e1e5ee;border-radius:8px;padding:0 10px;background:#fff}
    .td-filters .select2-container{width:100% !important}
    .td-sum{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .td-tile{flex:1 1 160px;border:1px solid #e7eaf0;border-radius:12px;padding:10px 14px;background:#fff}
    .td-tile span{display:block;font-size:12px;color:#6b7385;text-transform:uppercase;letter-spacing:.04em}
    .td-tile b{display:block;font-size:19px;font-weight:600;color:#1d2433;margin-top:3px}
    .td-tile small{font-size:12px;color:#6b7385}
    .td-tile.hl{border-color:#b9c7e2;background:#f3f6fc}
    #distributorGrowth td.num, #distributorGrowth th.num{text-align:right}
    .dg-up{color:#15803d;font-weight:600}.dg-down{color:#dc2626;font-weight:600}.dg-na{color:#94a3b8}
    .dg-tag{display:inline-block;padding:2px 9px;border-radius:12px;font-size:11.5px;font-weight:600}
    .dg-tag.Growth{background:#dcfce7;color:#15803d}.dg-tag.De-growth{background:#fee2e2;color:#b91c1c}
    .dg-tag.New{background:#dbeafe;color:#1d4ed8}.dg-tag.Inactive{background:#f1f5f9;color:#475569}.dg-tag.Flat{background:#fef3c7;color:#92400e}
  </style>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon"><i class="material-icons">trending_up</i></div>
          <h4 class="card-title">Distributor Growth List</h4>
        </div>
        <div class="card-body">
          @if(count($errors) > 0)
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
            <span>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</span>
          </div>
          @endif

          <p style="font-size:12.5px;color:#6b7385;margin:-4px 0 14px">SAP primary sale (value after discount, in lakh) of each distributor for the chosen months this year (CYTD) against the same months last year (LYTD). The running month is compared up to the same day last year.</p>

          <form method="POST" action="{{ url('dealer_growth/download') }}" id="dgForm">
            @csrf
            <div class="td-filters">
              <div class="td-f"><label for="dg_fy">Financial year</label>
                <select class="form-control" name="financial_year" id="dg_fy">
                  @foreach($financialYears as $value => $label)
                  <option value="{{ $value }}" {{ (int) $value === $currentFy ? 'selected' : '' }}>{{ $label }}{{ (int) $value === $currentFy ? ' (current)' : '' }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="dg_month">Month</label>
                <select class="selectpicker" multiple name="month[]" id="dg_month" data-style="select-with-transition" title="All months" data-width="100%">
                  @foreach(['Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar'] as $m)
                  <option value="{{ $m }}">{{ $m }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="dg_remark">Remark</label>
                <select class="form-control" name="remark" id="dg_remark">
                  <option value="">All</option>
                  @foreach($remarks as $value => $label)
                  <option value="{{ $value }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f" style="flex-grow:2"><label for="dg_dealer">Distributor</label>
                <select class="select2" name="dealer_id" id="dg_dealer">
                  <option value="">All distributors</option>
                  @foreach($distributors as $d)
                  <option value="{{ $d->code }}">{{ $d->name }} ({{ $d->code }})</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="dg_exec">Sales person</label>
                <select class="select2" name="executive_id" id="dg_exec">
                  <option value="">All sales persons</option>
                  @foreach($salesPersons as $sp)
                  <option value="{{ $sp->user_id }}">{{ $sp->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="dg_sort">Sort by</label>
                <select class="form-control" name="sort" id="dg_sort">
                  <option value="">Growth % (high to low)</option>
                  <option value="growth_value">Growth value (high to low)</option>
                  <option value="degrowth">Biggest drop first</option>
                  <option value="cy">CYTD sale (high to low)</option>
                </select>
              </div>
              <div>
                <button type="button" id="dg_reset" class="btn btn-sm btn-outline-secondary" style="height:38px;margin:0">Reset</button>
                @if(auth()->user()->can(['dealer_growth_download']))
                <button type="submit" class="btn btn-sm btn-theme" style="height:38px;margin:0" title="Download Distributor Growth (month-wise LY vs CY)"><i class="material-icons" style="font-size:18px;vertical-align:middle">cloud_download</i> Export</button>
                @endif
              </div>
            </div>
          </form>

          <div class="td-sum">
            <div class="td-tile"><span>Period</span><b id="dgPeriod" style="font-size:15px">-</b></div>
            <div class="td-tile"><span>LYTD (L)</span><b id="dgLy">-</b></div>
            <div class="td-tile hl"><span>CYTD (L)</span><b id="dgCy">-</b></div>
            <div class="td-tile"><span>Growth</span><b id="dgGrowth">-</b></div>
            <div class="td-tile"><span>Distributors</span><b id="dgCount">-</b><small id="dgSplit"></small></div>
          </div>

          <div class="table-responsive">
            <table id="distributorGrowth" class="table table-striped- table-bordered table-hover table-checkable no-wrap" style="width:100%">
              <thead class="text-primary">
                <th>No</th>
                <th>Distributor Code</th>
                <th>Distributor Name</th>
                <th>City</th>
                <th>State</th>
                <th>Sales Person</th>
                <th class="num">LYTD (L)</th>
                <th class="num">CYTD (L)</th>
                <th class="num">Growth (L)</th>
                <th class="num">Growth %</th>
                <th>Remark</th>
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
      $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
      var lakh = function(v) { return Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      var signed = function(v, suffix) {
        if (v === null || v === undefined || v === '') return '<span class="dg-na">-</span>';
        var n = Number(v);
        return '<span class="' + (n > 0 ? 'dg-up' : n < 0 ? 'dg-down' : '') + '">' + (n > 0 ? '+' : '') + (suffix === '%' ? n.toFixed(2) + '%' : lakh(n)) + '</span>';
      };

      var table = $('#distributorGrowth').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        ajax: {
          url: "{{ route('dealer_growth.list') }}",
          data: function(d) {
            d.financial_year = $('#dg_fy').val();
            d.month = $('#dg_month').val();
            d.remark = $('#dg_remark').val();
            d.dealer_id = $('#dg_dealer').val();
            d.executive_id = $('#dg_exec').val();
            d.sort = $('#dg_sort').val();
          }
        },
        columns: [
          { data: 'DT_RowIndex' },
          { data: 'dealer_code', defaultContent: '' },
          { data: 'dealer', defaultContent: '' },
          { data: 'city', defaultContent: '' },
          { data: 'state', defaultContent: '' },
          { data: 'sales_person', defaultContent: '-' },
          { data: 'ly_total_net_amounts', className: 'num', render: function(v) { return lakh(v); } },
          { data: 'cy_total_net_amounts', className: 'num', render: function(v) { return lakh(v); } },
          { data: 'growth_value', className: 'num', render: function(v) { return signed(v); } },
          { data: 'growth', className: 'num', render: function(v) { return signed(v, '%'); } },
          { data: 'remark', render: function(v) { return '<span class="dg-tag ' + v + '">' + v + '</span>'; } }
        ]
      });

      table.on('xhr', function(e, settings, json) {
        var s = (json || {}).summary;
        if (!s) return;
        $('#dgPeriod').text(s.period);
        $('#dgLy').text(lakh(s.ly));
        $('#dgCy').text(lakh(s.cy));
        $('#dgGrowth').html(signed(s.growth_pct, '%'));
        $('#dgCount').text(Number(s.distributors).toLocaleString('en-IN'));
        $('#dgSplit').text(s.growing + ' growing · ' + s.declining + ' declining');
      });

      $('#dg_fy, #dg_month, #dg_remark, #dg_dealer, #dg_exec, #dg_sort').on('change', function() { table.draw(); });
      $('#dg_reset').on('click', function() {
        $('#dg_fy').val($('#dg_fy option[selected]').val() || $('#dg_fy option:first').val());
        $('#dg_remark, #dg_sort').val('');
        $('#dg_month').selectpicker('deselectAll');
        $('#dg_dealer, #dg_exec').val('').trigger('change.select2');
        table.draw();
      });
    });
  </script>
</x-app-layout>
