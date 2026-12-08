<x-app-layout>
  @include('reports.partials.sap_report_styles')
  <div class="sr-page">
    <div class="sr-card sr-head">
      <div class="sr-title">
        <span class="sr-icon" style="background:linear-gradient(135deg,#34d399,#059669);box-shadow:0 10px 20px -10px rgba(5,150,105,.8)"><i class="material-icons">trending_up</i></span>
        <div>
          <h1>Distributor Growth List</h1>
          <p>SAP primary sale (after discount, in lakh) for the chosen months this year (CYTD) against the same months last year (LYTD). The running month is compared up to the same day last year.</p>
        </div>
      </div>
      <div class="sr-actions">
        <button type="button" id="dg_reset" class="sr-btn"><i class="material-icons">restart_alt</i>Reset</button>
        @if(auth()->user()->can(['dealer_growth_download']))
        <button type="submit" form="dgForm" class="sr-btn primary"><i class="material-icons">file_download</i>Export</button>
        @endif
      </div>
    </div>

    @if(count($errors) > 0)
    <div class="alert alert-danger">
      <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
      <span>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</span>
    </div>
    @endif

    <form method="POST" action="{{ url('dealer_growth/download') }}" id="dgForm" class="sr-card sr-filters">
      @csrf
      <div class="sr-f"><label for="dg_fy">Financial year</label>
        <select class="form-control" name="financial_year" id="dg_fy">
          @foreach($financialYears as $value => $label)
          <option value="{{ $value }}" {{ (int) $value === $currentFy ? 'selected' : '' }}>{{ $label }}{{ (int) $value === $currentFy ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="dg_month">Month</label>
        <select class="selectpicker" multiple name="month[]" id="dg_month" data-style="select-with-transition" title="All months" data-width="100%" data-actions-box="true">
          @foreach(['Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar'] as $m)
          <option value="{{ $m }}">{{ $m }}</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="dg_remark">Remark</label>
        <select class="form-control" name="remark" id="dg_remark">
          <option value="">All</option>
          @foreach($remarks as $value => $label)
          <option value="{{ $value }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="dg_sort">Sort by</label>
        <select class="form-control" name="sort" id="dg_sort">
          <option value="">Growth % (high to low)</option>
          <option value="growth_value">Growth value (high to low)</option>
          <option value="degrowth">Biggest drop first</option>
          <option value="cy">CYTD sale (high to low)</option>
        </select>
      </div>
      <div class="sr-f wide"><label for="dg_dealer">Distributor</label>
        <select class="select2" name="dealer_id" id="dg_dealer">
          <option value="">All distributors</option>
          @foreach($distributors as $d)
          <option value="{{ $d->code }}">{{ $d->name }} ({{ $d->code }})</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="dg_exec">Sales person</label>
        <select class="select2" name="executive_id" id="dg_exec">
          <option value="">All sales persons</option>
          @foreach($salesPersons as $sp)
          <option value="{{ $sp->user_id }}">{{ $sp->name }}</option>
          @endforeach
        </select>
      </div>
    </form>

    <div class="sr-kpis">
      <div class="sr-card sr-kpi" style="--t:#2f5ba8"><span class="ki"><i class="material-icons">event</i></span><div><span class="l">Period</span><b id="dgPeriod" style="font-size:14px">-</b><small>same months, both years</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#64748b"><span class="ki"><i class="material-icons">history</i></span><div><span class="l">LYTD</span><b id="dgLy">-</b><small>last year, in lakh</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#16a34a"><span class="ki"><i class="material-icons">currency_rupee</i></span><div><span class="l">CYTD</span><b id="dgCy">-</b><small>this year, in lakh</small></div></div>
      <div class="sr-card sr-kpi" id="dgGrowthTile" style="--t:#0891b2"><span class="ki"><i class="material-icons" id="dgGrowthIcon">trending_flat</i></span><div><span class="l">Growth</span><b id="dgGrowth">-</b><small id="dgGrowthVal">vs last year</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#7c3aed"><span class="ki"><i class="material-icons">storefront</i></span><div><span class="l">Distributors</span><b id="dgCount">-</b><small id="dgSplit">-</small></div></div>
    </div>

    <div class="sr-card sr-tablecard">
      <div class="table-responsive">
        <table id="distributorGrowth" class="table" style="width:100%">
          <thead>
            <th style="width:48px">No</th>
            <th>Distributor</th>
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

  <script type="text/javascript">
    $(function() {
      $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
      var esc = function(s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
      var lakh = function(v) { return Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      var initials = function(n) { return String(n || '').trim().split(/\s+/).slice(0, 2).map(function(w) { return w.charAt(0).toUpperCase(); }).join(''); };
      var signed = function(v) {
        var n = Number(v || 0);
        return '<span class="' + (n > 0 ? 'sr-up' : n < 0 ? 'sr-down' : 'sr-na') + '">' + (n > 0 ? '+' : '') + lakh(n) + '</span>';
      };
      var pctPill = function(v) {
        if (v === null || v === undefined || v === '') return '<span class="sr-na">-</span>';
        var n = Number(v);
        var cls = n > 0 ? 'up' : n < 0 ? 'down' : '';
        var icon = n > 0 ? 'arrow_upward' : n < 0 ? 'arrow_downward' : 'remove';
        return '<span class="sr-gp ' + cls + '"><i class="material-icons">' + icon + '</i>' + Math.abs(n).toFixed(1) + '%</span>';
      };

      var table = $('#distributorGrowth').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        language: { search: '', searchPlaceholder: 'Search distributor, code or city…', processing: 'Loading…' },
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
          { data: 'DT_RowIndex', render: function(v) { return '<span class="sr-rank">' + v + '</span>'; } },
          { data: 'dealer', render: function(v, t, r) {
              var place = [r.city, r.state].filter(Boolean).join(', ');
              return '<div class="sr-dist"><b>' + esc(v) + '</b><small><span class="sr-code">' + esc(r.dealer_code) + '</span>' + (place ? esc(place) : '') + '</small></div>';
          } },
          { data: 'sales_person', render: function(v) { return v ? '<span class="sr-person"><span class="sr-av">' + esc(initials(v)) + '</span>' + esc(v) + '</span>' : '<span class="sr-na">-</span>'; } },
          { data: 'ly_total_net_amounts', className: 'num', render: function(v) { return '<span style="color:#64748b">' + lakh(v) + '</span>'; } },
          { data: 'cy_total_net_amounts', className: 'num', render: function(v) { return '<b>' + lakh(v) + '</b>'; } },
          { data: 'growth_value', className: 'num', render: function(v) { return signed(v); } },
          { data: 'growth', className: 'num', render: function(v) { return pctPill(v); } },
          { data: 'remark', render: function(v) { return '<span class="sr-chip ' + esc(v) + '">' + esc(v) + '</span>'; } }
        ]
      });

      table.on('xhr', function(e, settings, json) {
        var s = (json || {}).summary;
        if (!s) return;
        $('#dgPeriod').text(s.period);
        $('#dgLy').text(lakh(s.ly));
        $('#dgCy').text(lakh(s.cy));
        var g = s.growth_pct;
        var diff = Number(s.cy) - Number(s.ly);
        $('#dgGrowth').html(g === null ? '<span class="sr-na">-</span>' : '<span class="' + (g > 0 ? 'sr-up' : g < 0 ? 'sr-down' : '') + '">' + (g > 0 ? '+' : '') + Number(g).toFixed(1) + '%</span>');
        $('#dgGrowthVal').html((diff >= 0 ? '+' : '') + lakh(diff) + ' L vs last year');
        $('#dgGrowthIcon').text(g > 0 ? 'trending_up' : g < 0 ? 'trending_down' : 'trending_flat');
        $('#dgGrowthTile').css('--t', g > 0 ? '#16a34a' : g < 0 ? '#dc2626' : '#0891b2');
        $('#dgCount').text(Number(s.distributors).toLocaleString('en-IN'));
        $('#dgSplit').html('<span class="sr-up">' + s.growing + ' growing</span> · <span class="sr-down">' + s.declining + ' declining</span>');
      });

      $('#dg_fy, #dg_month, #dg_remark, #dg_dealer, #dg_exec, #dg_sort').on('change', function() { table.draw(); });
      $('#dg_reset').on('click', function() {
        $('#dg_fy').val($('#dg_fy option[selected]').val() || $('#dg_fy option:first').val());
        $('#dg_remark, #dg_sort').val('');
        $('#dg_month').selectpicker('deselectAll');
        $('#dg_dealer, #dg_exec').val('').trigger('change.select2');
        table.search('').draw();
      });
    });
  </script>
</x-app-layout>
