<x-app-layout>
<style>
  .ps-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px}
  .ps-filters .ps-f{flex:1 1 170px;min-width:150px}
  .ps-filters label{font-size:13px;color:#6b7385;margin:0 0 4px;display:block}
  .ps-filters .form-control{height:38px;border:1px solid #e1e5ee;border-radius:8px;padding:0 10px;background:#fff}
  .ps-totals{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:18px}
  .ps-tile{border:1px solid #e7eaf0;border-radius:12px;padding:12px 14px;background:#fff}
  .ps-tile span{display:block;font-size:12px;color:#6b7385;text-transform:uppercase;letter-spacing:.04em}
  .ps-tile b{display:block;font-size:19px;font-weight:600;color:#1d2433;margin-top:4px}
  .ps-tile.hl{border-color:#b9c7e2;background:#f3f6fc}
  .ps-hint{font-size:12.5px;color:#6b7385;margin:-6px 0 14px}
  .ps-titlebar{display:flex !important;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  .ps-actions{display:flex;align-items:center;gap:8px;margin-left:auto}
  .ps-actions form{display:flex;align-items:center;gap:8px;margin:0}
  .ps-actions .ps-round{border-radius:50% !important;margin:0}
  .ps-export{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:-4px 0 16px;padding:10px 12px;border:1px dashed #d5dbe7;border-radius:10px;background:#fafbfd}
  .ps-export .ps-f{flex:0 1 200px;min-width:150px}
  .ps-export .ps-x-note{font-size:12.5px;color:#6b7385;align-self:center;margin-left:auto}
  .ps-file{font-size:13px;color:#6b7385;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  #primarySalesTable td.num, #primarySalesTable th.num{text-align:right;white-space:nowrap}
</style>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header card-header-icon card-header-theme">
        <div class="card-icon"><i class="material-icons">receipt_long</i></div>
        <h4 class="card-title ps-titlebar">
          <span>Primary Sales</span>
          <span class="ps-actions">
            @if(auth()->user()->can('primary_sales_upload') && !isDistributorUser())
            <form id="psImportForm" action="{{ route('primary-sales.upload') }}" method="post" enctype="multipart/form-data">
              @csrf
              <input type="file" id="psFile" name="import_file" accept=".xls,.xlsx,.csv" hidden>
              <span class="ps-file" id="psFileName"></span>
              <button type="button" id="psChoose" class="btn btn-just-icon btn-theme ps-round" title="Import Primary Sales (choose SAP file)">
                <i class="material-icons">cloud_upload</i>
              </button>
            </form>
            @endif
            @if(auth()->user()->can('primary_sales_download'))
            <a href="#" id="psExport" class="btn btn-just-icon btn-theme ps-round" title="Export Primary Sales (with Value after discount)"><i class="material-icons">cloud_download</i></a>
            @endif
            @if(auth()->user()->can('primary_sales_template'))
            <a href="{{ route('primary-sales.template') }}" class="btn btn-just-icon btn-theme ps-round" title="Download Template"><i class="material-icons">text_snippet</i></a>
            @endif
          </span>
        </h4>
      </div>

      <div class="card-body">
        @if(session('success'))
        <div class="alert alert-success">
          <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
          <span>{{ session('success') }}</span>
        </div>
        @endif
        @if(count($errors) > 0)
        <div class="alert alert-danger">
          <button type="button" class="close" data-dismiss="alert" aria-label="Close"><i class="material-icons">close</i></button>
          <span>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</span>
        </div>
        @endif

        @if(auth()->user()->can('primary_sales_upload') && !isDistributorUser())
        <p class="ps-hint">Import the SAP billing file as it is (same columns as the template). Every line gets a <b>System ID</b>. To delete or correct lines: Export, put <b>Y</b> in the last column <b>Delete (Y/N)</b> (or change values), and import that file back. A fresh SAP file replaces the old lines of its invoices. <b>Value after discount</b> = Basic Value − Trade Dis value − Trade Dis Manual.</p>
        @endif

        <div class="ps-filters">
          <div class="ps-f"><label for="psFy">Financial year</label>
            <select id="psFy" class="form-control">
              <option value="">All years</option>
              @foreach($financialYears as $fy => $fyLabel)<option value="{{ $fy }}" {{ $fy === $currentFy ? 'selected' : '' }}>{{ $fyLabel }}{{ $fy === $currentFy ? ' (current)' : '' }}</option>@endforeach
            </select>
          </div>
          <div class="ps-f"><label for="psFrom">From date</label><input type="date" id="psFrom" class="form-control" value="{{ $currentFy }}-04-01"></div>
          <div class="ps-f"><label for="psTo">To date</label><input type="date" id="psTo" class="form-control" value="{{ $currentFy + 1 }}-03-31"></div>
          <div class="ps-f"><label for="psState">State</label>
            <select id="psState" class="form-control">
              <option value="">All states</option>
              @foreach($states as $state)<option value="{{ $state }}">{{ $state }}</option>@endforeach
            </select>
          </div>
          <div class="ps-f" style="flex-grow:2"><label for="psKeyword">Search</label><input type="text" id="psKeyword" class="form-control" placeholder="Invoice, customer, item code…"></div>
          <div><button type="button" id="psReset" class="btn btn-sm btn-outline-secondary" style="height:38px;margin:0">Reset</button></div>
        </div>

        @if(auth()->user()->can('primary_sales_download'))
        <div class="ps-export ps-filters">
          <div class="ps-f"><label for="psPerPage">Rows per download</label>
            <select id="psPerPage" class="form-control">
              <option value="">All rows (one file)</option>
              @foreach([1000, 5000, 10000, 20000] as $size)<option value="{{ $size }}">{{ number_format($size) }} rows</option>@endforeach
            </select>
          </div>
          <div class="ps-f" id="psPartWrap" style="display:none"><label for="psPart">Part</label>
            <select id="psPart" class="form-control"></select>
          </div>
          <div><button type="button" id="psDownload" class="btn btn-sm btn-theme" style="height:38px;margin:0"><i class="material-icons" style="font-size:18px;vertical-align:middle">cloud_download</i> Download</button></div>
          <span class="ps-x-note" id="psExportNote"></span>
        </div>
        @endif

        <div class="ps-totals">
          <div class="ps-tile"><span>Invoices</span><b id="tInvoices">–</b></div>
          <div class="ps-tile"><span>Quantity</span><b id="tQty">–</b></div>
          <div class="ps-tile"><span>Basic Value</span><b id="tBasic">–</b></div>
          <div class="ps-tile"><span>Net Value</span><b id="tNet">–</b></div>
          <div class="ps-tile hl"><span>Value after discount</span><b id="tAfter">–</b></div>
        </div>

        <div class="table-responsive">
          <table id="primarySalesTable" class="table table-striped table-bordered table-hover no-wrap" style="width:100%">
            <thead class="text-primary">
              <tr>
                <th>System ID</th>
                <th>Invoice No</th>
                <th>Posting Date</th>
                <th>Bill to Code</th>
                <th>Bill to Name</th>
                <th>Item Code</th>
                <th>Item Description</th>
                <th class="num">Qty</th>
                <th class="num">Basic Value</th>
                <th class="num">Trade Dis</th>
                <th class="num">Trade Dis Manual</th>
                <th class="num">Net Value</th>
                <th class="num">Value after discount</th>
                <th>State</th>
                <th>City</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
$(function () {
  const filters = () => ({
    from_date: $('#psFrom').val(),
    to_date: $('#psTo').val(),
    state: $('#psState').val(),
    keyword: $('#psKeyword').val(),
  });

  const table = $('#primarySalesTable').DataTable({
    processing: true,
    serverSide: true,
    searching: false,
    order: [[2, 'desc']],
    ajax: {
      url: "{{ route('primary-sales.index') }}",
      data: d => Object.assign(d, filters()),
    },
    columns: [
      { data: 'line_id', name: 'line_id' },
      { data: 'commercial_invoice_no', name: 'commercial_invoice_no' },
      { data: 'posting_date', name: 'posting_date' },
      { data: 'bill_to_code', name: 'bill_to_code', defaultContent: '' },
      { data: 'bill_to_name', name: 'bill_to_name', defaultContent: '' },
      { data: 'item_code', name: 'item_code', defaultContent: '' },
      { data: 'item_description', name: 'item_description', defaultContent: '' },
      { data: 'quantity', name: 'quantity', className: 'num' },
      { data: 'basic_value', name: 'basic_value', className: 'num' },
      { data: 'trade_dis_value', name: 'trade_dis_value', className: 'num' },
      { data: 'trade_dis_manual', name: 'trade_dis_manual', className: 'num' },
      { data: 'net_value', name: 'net_value', className: 'num' },
      { data: 'value_after_discount', name: 'value_after_discount', className: 'num' },
      { data: 'customer_state', name: 'customer_state', defaultContent: '' },
      { data: 'city', name: 'city', defaultContent: '' },
    ],
  });

  // Download in parts: rows per file + which part, built from the filtered row count
  let filteredRows = 0;
  const nf = n => Number(n).toLocaleString('en-IN');
  const renderParts = () => {
    const size = Number($('#psPerPage').val()) || 0;
    const $part = $('#psPart');
    const keep = $part.val();
    if (!size) {
      $('#psPartWrap').hide();
      $('#psExportNote').text(filteredRows ? `${nf(filteredRows)} rows will download in one file` : '');
      return;
    }
    const parts = Math.max(1, Math.ceil(filteredRows / size));
    $part.empty();
    for (let i = 1; i <= parts; i++) {
      const from = (i - 1) * size + 1, to = Math.min(i * size, filteredRows);
      $part.append(new Option(filteredRows ? `Part ${i}: rows ${nf(from)} – ${nf(to)}` : 'Part 1: no rows', i));
    }
    if (keep && keep <= parts) $part.val(keep);
    $('#psPartWrap').show();
    $('#psExportNote').text(`${nf(filteredRows)} rows → ${parts} part${parts > 1 ? 's' : ''} of ${nf(size)} (oldest first)`);
  };
  $('#psPerPage').on('change', () => { $('#psPart').val(''); renderParts(); });

  table.on('xhr', function (e, settings, json) {
    filteredRows = Number((json || {}).recordsFiltered) || 0;
    renderParts();
    const t = (json || {}).totals;
    if (!t) return;
    $('#tInvoices').text(t.invoices.toLocaleString('en-IN'));
    $('#tQty').text(Number(t.qty).toLocaleString('en-IN'));
    $('#tBasic').text(t.basic);
    $('#tNet').text(t.net);
    $('#tAfter').text(t.after_discount);
  });

  let timer;
  // Financial year fills From / To with 01 Apr - 31 Mar; editing the dates by hand switches it back to "All years"
  const fyRange = y => [`${y}-04-01`, `${Number(y) + 1}-03-31`];
  const currentFy = '{{ $currentFy }}';
  $('#psFy').on('change', function () {
    const y = $(this).val();
    const [from, to] = y ? fyRange(y) : ['', ''];
    $('#psFrom').val(from);
    $('#psTo').val(to);
    table.draw();
  });
  $('#psFrom, #psTo').on('change', () => {
    const y = $('#psFy').val();
    if (y) {
      const [from, to] = fyRange(y);
      if ($('#psFrom').val() !== from || $('#psTo').val() !== to) $('#psFy').val('');
    }
    table.draw();
  });
  $('#psState').on('change', () => table.draw());
  $('#psKeyword').on('input', () => { clearTimeout(timer); timer = setTimeout(() => table.draw(), 400); });
  // Reset goes back to the default view: current financial year, all states, no search
  $('#psReset').on('click', () => {
    const [from, to] = fyRange(currentFy);
    $('#psKeyword').val('');
    $('#psState').val('');
    $('#psFy').val(currentFy);
    $('#psFrom').val(from);
    $('#psTo').val(to);
    table.draw();
  });

  // Import: one button – pick the file, confirm, upload.
  $('#psChoose').on('click', () => $('#psFile').trigger('click'));
  $('#psFile').on('change', function () {
    const file = this.files[0];
    if (!file) return;
    $('#psFileName').text(file.name);
    if (confirm(`Import "${file.name}"?`)) {
      $('#psChoose').prop('disabled', true).find('i').text('hourglass_top');
      $('#psImportForm').trigger('submit');
    } else {
      this.value = '';
      $('#psFileName').text('');
    }
  });

  // Export uses the same filters as the list (+ rows per download / part when chosen).
  const exportNow = function (e) {
    e.preventDefault();
    const p = filters();
    const size = $('#psPerPage').val();
    if (size) { p.per_page = size; p.part = $('#psPart').val() || 1; }
    const q = $.param(Object.fromEntries(Object.entries(p).filter(([, v]) => v)));
    window.location = "{{ route('primary-sales.download') }}" + (q ? '?' + q : '');
  };
  $('#psExport, #psDownload').on('click', exportNow);
});
</script>
</x-app-layout>
