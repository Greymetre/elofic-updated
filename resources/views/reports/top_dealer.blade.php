<x-app-layout>
  <style>
    .td-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px}
    .td-filters .td-f{flex:1 1 180px;min-width:160px}
    .td-filters label{font-size:13px;color:#6b7385;margin:0 0 4px;display:block}
    .td-filters .form-control{height:38px;border:1px solid #e1e5ee;border-radius:8px;padding:0 10px;background:#fff}
    .td-filters .select2-container{width:100% !important}
    .td-sum{display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px}
    .td-tile{flex:1 1 180px;border:1px solid #e7eaf0;border-radius:12px;padding:10px 14px;background:#fff}
    .td-tile span{display:block;font-size:12px;color:#6b7385;text-transform:uppercase;letter-spacing:.04em}
    .td-tile b{display:block;font-size:19px;font-weight:600;color:#1d2433;margin-top:3px}
    .td-tile.hl{border-color:#b9c7e2;background:#f3f6fc}
    #topDistributors td.num, #topDistributors th.num{text-align:right}
    .td-rank{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:26px;border-radius:8px;font-weight:700;font-size:12px;background:#eef2f7;color:#475569}
    .td-rank.r1{background:#fde68a;color:#92400e}.td-rank.r2{background:#e2e8f0;color:#334155}.td-rank.r3{background:#fed7aa;color:#9a3412}
  </style>
  <div class="row">
    <div class="col-md-12">
      <div class="card">
        <div class="card-header card-header-icon card-header-theme">
          <div class="card-icon"><i class="material-icons">emoji_events</i></div>
          <h4 class="card-title">Top Distributor List</h4>
        </div>
        <div class="card-body">
          @if(count($errors) > 0)
          <div class="alert alert-danger">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
            <span>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</span>
          </div>
          @endif

          <p style="font-size:12.5px;color:#6b7385;margin:-4px 0 14px">Distributors ranked by SAP primary sale (value after discount), in lakh. The download uses the same filters, with month-wise sale, average, projection and slab.</p>

          <form method="POST" action="{{ url('top_dealer/download') }}" id="tdForm">
            @csrf
            <div class="td-filters">
              <div class="td-f"><label for="td_fy">Financial year</label>
                <select class="form-control" name="financial_year" id="td_fy">
                  @foreach($financialYears as $value => $label)
                  <option value="{{ $value }}" {{ (int) $value === $currentFy ? 'selected' : '' }}>{{ $label }}{{ (int) $value === $currentFy ? ' (current)' : '' }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="td_month">Month</label>
                <select class="selectpicker" multiple name="month[]" id="td_month" data-style="select-with-transition" title="All months" data-width="100%">
                  @foreach(['Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar'] as $m)
                  <option value="{{ $m }}">{{ $m }}</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f" style="flex-grow:2"><label for="td_dealer">Distributor</label>
                <select class="select2" name="dealer_id" id="td_dealer">
                  <option value="">All distributors</option>
                  @foreach($distributors as $d)
                  <option value="{{ $d->code }}">{{ $d->name }} ({{ $d->code }})</option>
                  @endforeach
                </select>
              </div>
              <div class="td-f"><label for="td_exec">Sales person</label>
                <select class="select2" name="executive_id" id="td_exec">
                  <option value="">All sales persons</option>
                  @foreach($salesPersons as $sp)
                  <option value="{{ $sp->user_id }}">{{ $sp->name }}</option>
                  @endforeach
                </select>
              </div>
              <div>
                <button type="button" id="td_reset" class="btn btn-sm btn-outline-secondary" style="height:38px;margin:0">Reset</button>
                @if(auth()->user()->can(['top_dealer_download']))
                <button type="submit" class="btn btn-sm btn-theme" style="height:38px;margin:0" title="Download Top Distributors (month-wise)"><i class="material-icons" style="font-size:18px;vertical-align:middle">cloud_download</i> Export</button>
                @endif
              </div>
            </div>
          </form>

          <div class="td-sum">
            <div class="td-tile"><span>Period</span><b id="tdPeriod">-</b></div>
            <div class="td-tile"><span>Distributors with sale</span><b id="tdCount">-</b></div>
            <div class="td-tile hl"><span>Total sale (L)</span><b id="tdSale">-</b></div>
          </div>

          <div class="table-responsive">
            <table id="topDistributors" class="table table-striped- table-bordered table-hover table-checkable no-wrap" style="width:100%">
              <thead class="text-primary">
                <th>Rank</th>
                <th>Distributor Code</th>
                <th>Distributor Name</th>
                <th>City</th>
                <th>State</th>
                <th>Sales Person</th>
                <th class="num">Invoices</th>
                <th class="num">Total Sale (L)</th>
                <th class="num">Avg / Month (L)</th>
                <th>Slab</th>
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

      var table = $('#topDistributors').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        ajax: {
          url: "{{ route('top_dealer.list') }}",
          data: function(d) {
            d.financial_year = $('#td_fy').val();
            d.month = $('#td_month').val();
            d.dealer_id = $('#td_dealer').val();
            d.executive_id = $('#td_exec').val();
          }
        },
        columns: [
          { data: 'DT_RowIndex', render: function(v) { return '<span class="td-rank' + (v <= 3 ? ' r' + v : '') + '">' + v + '</span>'; } },
          { data: 'dealer_code', defaultContent: '' },
          { data: 'dealer', defaultContent: '' },
          { data: 'city', defaultContent: '' },
          { data: 'state', defaultContent: '' },
          { data: 'sales_person', defaultContent: '-' },
          { data: 'invoices', className: 'num', defaultContent: '0' },
          { data: 'total_net_amounts', className: 'num', defaultContent: '0' },
          { data: 'avg_sale', className: 'num', defaultContent: '0' },
          { data: 'slab', defaultContent: '' }
        ]
      });

      table.on('xhr', function(e, settings, json) {
        var s = (json || {}).summary;
        if (!s) return;
        $('#tdPeriod').text(s.period);
        $('#tdCount').text(Number(s.distributors).toLocaleString('en-IN'));
        $('#tdSale').text(Number(s.sale).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
      });

      $('#td_fy, #td_month, #td_dealer, #td_exec').on('change', function() { table.draw(); });
      $('#td_reset').on('click', function() {
        $('#td_fy').val($('#td_fy option[selected]').val() || $('#td_fy option:first').val());
        $('#td_month').selectpicker('deselectAll');
        $('#td_dealer, #td_exec').val('').trigger('change.select2');
        table.draw();
      });
    });
  </script>
</x-app-layout>
