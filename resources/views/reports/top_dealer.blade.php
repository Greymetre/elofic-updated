<x-app-layout>
  @include('reports.partials.sap_report_styles')
  <div class="sr-page">
    <div class="sr-card sr-head">
      <div class="sr-title">
        <span class="sr-icon"><i class="material-icons">emoji_events</i></span>
        <div>
          <h1>Top Distributor List</h1>
          <p>Distributors ranked by SAP primary sale (value after discount, in lakh). Export uses the same filters, with month-wise sale, average, projection and slab.</p>
        </div>
      </div>
      <div class="sr-actions">
        <button type="button" id="td_reset" class="sr-btn"><i class="material-icons">restart_alt</i>Reset</button>
        @if(auth()->user()->can(['top_dealer_download']))
        <button type="submit" form="tdForm" class="sr-btn primary"><i class="material-icons">file_download</i>Export</button>
        @endif
      </div>
    </div>

    @if(count($errors) > 0)
    <div class="alert alert-danger">
      <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
      <span>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</span>
    </div>
    @endif

    <form method="POST" action="{{ url('top_dealer/download') }}" id="tdForm" class="sr-card sr-filters">
      @csrf
      <div class="sr-f"><label for="td_fy">Financial year</label>
        <select class="form-control" name="financial_year" id="td_fy">
          @foreach($financialYears as $value => $label)
          <option value="{{ $value }}" {{ (int) $value === $currentFy ? 'selected' : '' }}>{{ $label }}{{ (int) $value === $currentFy ? ' (current)' : '' }}</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="td_month">Month</label>
        <select class="selectpicker" multiple name="month[]" id="td_month" data-style="select-with-transition" title="All months" data-width="100%" data-actions-box="true">
          @foreach(['Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec','Jan','Feb','Mar'] as $m)
          <option value="{{ $m }}">{{ $m }}</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f wide"><label for="td_dealer">Distributor</label>
        <select class="select2" name="dealer_id" id="td_dealer">
          <option value="">All distributors</option>
          @foreach($distributors as $d)
          <option value="{{ $d->code }}">{{ $d->name }} ({{ $d->code }})</option>
          @endforeach
        </select>
      </div>
      <div class="sr-f"><label for="td_exec">Sales person</label>
        <select class="select2" name="executive_id" id="td_exec">
          <option value="">All sales persons</option>
          @foreach($salesPersons as $sp)
          <option value="{{ $sp->user_id }}">{{ $sp->name }}</option>
          @endforeach
        </select>
      </div>
    </form>

    <div class="sr-kpis">
      <div class="sr-card sr-kpi" style="--t:#2f5ba8"><span class="ki"><i class="material-icons">event</i></span><div><span class="l">Period</span><b id="tdPeriod" style="font-size:15px">-</b><small>SAP posting date</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#0891b2"><span class="ki"><i class="material-icons">storefront</i></span><div><span class="l">Distributors with sale</span><b id="tdCount">-</b><small>billed in the period</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#16a34a"><span class="ki"><i class="material-icons">currency_rupee</i></span><div><span class="l">Total sale</span><b id="tdSale">-</b><small>in lakh, after discount</small></div></div>
      <div class="sr-card sr-kpi" style="--t:#7c3aed"><span class="ki"><i class="material-icons">insights</i></span><div><span class="l">Avg per distributor</span><b id="tdAvg">-</b><small>in lakh</small></div></div>
    </div>

    <div class="sr-card sr-tablecard">
      <div class="table-responsive">
        <table id="topDistributors" class="table" style="width:100%">
          <thead>
            <th style="width:56px">Rank</th>
            <th>Distributor</th>
            <th>Sales Person</th>
            <th class="num">Invoices</th>
            <th class="num">Total Sale (L)</th>
            <th class="num">Share</th>
            <th class="num">Avg / Month (L)</th>
            <th>Slab</th>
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
      var totalSale = 0;

      var table = $('#topDistributors').DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        language: { search: '', searchPlaceholder: 'Search distributor, code or city…', processing: 'Loading…' },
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
          { data: 'DT_RowIndex', render: function(v) { return '<span class="sr-rank' + (v <= 3 ? ' r' + v : '') + '">' + v + '</span>'; } },
          { data: 'dealer', render: function(v, t, r) {
              var place = [r.city, r.state].filter(Boolean).join(', ');
              return '<div class="sr-dist"><b>' + esc(v) + '</b><small><span class="sr-code">' + esc(r.dealer_code) + '</span>' + (place ? esc(place) : '') + '</small></div>';
          } },
          { data: 'sales_person', render: function(v) { return v ? '<span class="sr-person"><span class="sr-av">' + esc(initials(v)) + '</span>' + esc(v) + '</span>' : '<span class="sr-na">-</span>'; } },
          { data: 'invoices', className: 'num', render: function(v) { return Number(v || 0).toLocaleString('en-IN'); } },
          { data: 'total_net_amounts', className: 'num', render: function(v) { return '<b>' + lakh(v) + '</b>'; } },
          { data: 'total_net_amounts', className: 'num', render: function(v) {
              var pct = totalSale > 0 ? Number(v) / totalSale * 100 : 0;
              return '<span class="sr-bar"><span class="track"><i style="width:' + Math.min(100, Math.max(pct, 1)).toFixed(1) + '%"></i></span><small>' + pct.toFixed(1) + '%</small></span>';
          } },
          { data: 'avg_sale', className: 'num', render: function(v) { return lakh(v); } },
          { data: 'slab', render: function(v) { return '<span class="sr-chip">' + esc(v) + '</span>'; } }
        ]
      });

      // summary arrives with the rows, before they are drawn (share column uses the total)
      table.on('xhr', function(e, settings, json) {
        var s = (json || {}).summary;
        if (!s) return;
        totalSale = Number(s.sale) || 0;
        $('#tdPeriod').text(s.period);
        $('#tdCount').text(Number(s.distributors).toLocaleString('en-IN'));
        $('#tdSale').text(lakh(s.sale));
        $('#tdAvg').text(s.distributors ? lakh(totalSale / s.distributors) : '-');
      });

      $('#td_fy, #td_month, #td_dealer, #td_exec').on('change', function() { table.draw(); });
      $('#td_reset').on('click', function() {
        $('#td_fy').val($('#td_fy option[selected]').val() || $('#td_fy option:first').val());
        $('#td_month').selectpicker('deselectAll');
        $('#td_dealer, #td_exec').val('').trigger('change.select2');
        table.search('').draw();
      });
    });
  </script>
</x-app-layout>
