{{-- Shared look of the SAP distributor reports (Top Distributor, Distributor Growth) --}}
<style>
  .sr-page { --sr-brand: #2f5ba8; --sr-ink: #0f172a; --sr-ink2: #475569; --sr-ink3: #94a3b8; --sr-line: #e6eaf2; --sr-soft: #f6f8fc;
    font-family: inherit; color: var(--sr-ink); }
  .sr-page .sr-card { background: #fff; border: 1px solid var(--sr-line); border-radius: 16px; box-shadow: 0 1px 2px rgba(15,23,42,.04), 0 8px 24px -12px rgba(15,23,42,.10); }

  /* header */
  .sr-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 20px 22px; margin-bottom: 14px; position: relative; overflow: hidden; }
  .sr-head::after { content: ''; position: absolute; right: -80px; top: -120px; width: 320px; height: 320px; border-radius: 50%; background: radial-gradient(circle, rgba(47,91,168,.10), transparent 65%); pointer-events: none; }
  .sr-title { display: flex; align-items: center; gap: 14px; min-width: 0; }
  .sr-icon { width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center; color: #fff; flex-shrink: 0;
    background: linear-gradient(135deg, #4f7fd1, var(--sr-brand)); box-shadow: 0 10px 20px -10px rgba(47,91,168,.8); }
  .sr-icon .material-icons { font-size: 24px; }
  .sr-title h1 { margin: 0; font-size: 20px; font-weight: 700; letter-spacing: -.01em; color: var(--sr-ink); }
  .sr-title p { margin: 3px 0 0; font-size: 12.5px; color: var(--sr-ink2); max-width: 720px; }
  .sr-actions { display: flex; gap: 8px; position: relative; z-index: 1; }
  .sr-btn { display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 16px; border-radius: 10px; font-size: 13px; font-weight: 600; border: 1px solid var(--sr-line); background: #fff; color: var(--sr-ink2); cursor: pointer; transition: all .2s; text-transform: none; letter-spacing: 0; }
  .sr-btn:hover { border-color: #c9d5ea; color: var(--sr-ink); transform: translateY(-1px); }
  .sr-btn .material-icons { font-size: 18px; }
  .sr-btn.primary { background: linear-gradient(135deg, #4f7fd1, var(--sr-brand)); border-color: transparent; color: #fff; box-shadow: 0 8px 18px -10px rgba(47,91,168,.9); }
  .sr-btn.primary:hover { color: #fff; box-shadow: 0 10px 22px -10px rgba(47,91,168,1); }

  /* filters */
  .sr-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px 14px; padding: 16px 18px; margin-bottom: 14px; }
  .sr-filters .sr-f.wide { grid-column: span 2; }
  .sr-filters label { display: block; margin: 0 0 5px; font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--sr-ink3); }
  .sr-filters .form-control, .sr-filters .select2-container .select2-selection--single, .sr-filters .bootstrap-select > .dropdown-toggle {
    height: 40px !important; border: 1px solid var(--sr-line) !important; border-radius: 10px !important; background: var(--sr-soft) !important; padding: 0 12px !important;
    font-size: 13px !important; color: var(--sr-ink) !important; box-shadow: none !important; background-image: none !important; display: flex; align-items: center; }
  .sr-filters .form-control:focus { border-color: #9db5e0 !important; background: #fff !important; }
  .sr-filters .select2-container { width: 100% !important; }
  .sr-filters .select2-selection__rendered { line-height: 38px !important; padding: 0 !important; color: var(--sr-ink) !important; }
  .sr-filters .select2-selection__arrow { height: 38px !important; }
  .sr-filters .bootstrap-select { width: 100% !important; }
  .sr-filters .bootstrap-select > .dropdown-toggle { margin: 0 !important; text-transform: none !important; font-weight: 400 !important; letter-spacing: 0 !important; }
  .sr-filters .bootstrap-select .filter-option-inner-inner { color: var(--sr-ink); font-size: 13px; }

  /* KPI tiles */
  .sr-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; margin-bottom: 14px; }
  .sr-kpi { padding: 15px 16px; display: flex; gap: 12px; align-items: flex-start; position: relative; overflow: hidden; }
  .sr-kpi::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 3px; background: var(--t, var(--sr-brand)); }
  .sr-kpi .ki { width: 38px; height: 38px; border-radius: 11px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--t, var(--sr-brand)); background: color-mix(in srgb, var(--t, #2f5ba8) 12%, #fff); }
  .sr-kpi .ki .material-icons { font-size: 20px; }
  .sr-kpi span.l { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--sr-ink3); }
  .sr-kpi b { display: block; margin-top: 4px; font-size: 20px; font-weight: 700; color: var(--sr-ink); line-height: 1.15; font-variant-numeric: tabular-nums; }
  .sr-kpi small { display: block; margin-top: 3px; font-size: 11.5px; color: var(--sr-ink2); }

  /* table */
  .sr-tablecard { padding: 6px 18px 14px; }
  .sr-page table.dataTable { border-collapse: separate !important; border-spacing: 0; width: 100% !important; margin: 8px 0 !important; border: 0 !important; }
  .sr-page table.dataTable thead th { position: sticky; top: 0; z-index: 1; background: var(--sr-soft) !important; border: 0 !important; border-bottom: 1px solid var(--sr-line) !important;
    font-size: 11px !important; font-weight: 700 !important; letter-spacing: .06em; text-transform: uppercase; color: var(--sr-ink2) !important; padding: 12px 12px !important; white-space: nowrap; }
  .sr-page table.dataTable thead th:first-child { border-top-left-radius: 10px; }
  .sr-page table.dataTable thead th:last-child { border-top-right-radius: 10px; }
  .sr-page table.dataTable tbody td { border: 0 !important; border-bottom: 1px solid #eef1f6 !important; padding: 11px 12px !important; font-size: 13px; color: var(--sr-ink); vertical-align: middle; background: #fff !important; }
  .sr-page table.dataTable tbody tr:hover td { background: #f8faff !important; }
  .sr-page table.dataTable .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .sr-page .dataTables_wrapper .dataTables_length, .sr-page .dataTables_wrapper .dataTables_filter { margin: 10px 0 4px; font-size: 13px; color: var(--sr-ink2); }
  .sr-page .dataTables_wrapper .dataTables_filter input { height: 36px; border: 1px solid var(--sr-line); border-radius: 10px; background: var(--sr-soft); padding: 0 12px; min-width: 240px; }
  .sr-page .dataTables_wrapper .dataTables_info { font-size: 12.5px; color: var(--sr-ink3); }
  .sr-page .dataTables_processing { border-radius: 12px; box-shadow: 0 10px 30px -12px rgba(15,23,42,.35); border: 1px solid var(--sr-line); }

  /* cells */
  .sr-dist { display: flex; flex-direction: column; min-width: 220px; max-width: 360px; }
  .sr-dist b { font-weight: 600; font-size: 13px; color: var(--sr-ink); white-space: normal; line-height: 1.3; }
  .sr-dist small { margin-top: 3px; font-size: 11.5px; color: var(--sr-ink3); display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
  .sr-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; padding: 1px 6px; border-radius: 5px; background: #eef2f8; color: var(--sr-ink2); }
  .sr-person { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
  .sr-av { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 10.5px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #7aa2e3, #3e66b3); }
  .sr-rank { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 28px; border-radius: 9px; font-weight: 700; font-size: 12px; background: #f1f5f9; color: var(--sr-ink2); }
  .sr-rank.r1 { background: linear-gradient(135deg, #fde68a, #f59e0b); color: #78350f; }
  .sr-rank.r2 { background: linear-gradient(135deg, #e2e8f0, #94a3b8); color: #1e293b; }
  .sr-rank.r3 { background: linear-gradient(135deg, #fed7aa, #ea580c); color: #7c2d12; }
  .sr-bar { display: flex; align-items: center; gap: 8px; justify-content: flex-end; }
  .sr-bar .track { width: 70px; height: 6px; border-radius: 6px; background: #eef2f7; overflow: hidden; flex-shrink: 0; }
  .sr-bar .track i { display: block; height: 100%; border-radius: 6px; background: linear-gradient(90deg, #93b4ea, var(--sr-brand)); }
  .sr-bar small { font-size: 11px; color: var(--sr-ink3); min-width: 38px; text-align: right; }
  .sr-chip { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; white-space: nowrap; background: #eef2f8; color: var(--sr-ink2); }
  .sr-chip.Growth { background: #dcfce7; color: #15803d; } .sr-chip.De-growth { background: #fee2e2; color: #b91c1c; }
  .sr-chip.New { background: #dbeafe; color: #1d4ed8; } .sr-chip.Inactive { background: #f1f5f9; color: #64748b; } .sr-chip.Flat { background: #fef3c7; color: #92400e; }
  .sr-up { color: #15803d; font-weight: 600; } .sr-down { color: #dc2626; font-weight: 600; } .sr-na { color: var(--sr-ink3); }
  .sr-gp { display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 8px; font-weight: 700; font-size: 12px; }
  .sr-gp.up { background: #ecfdf3; color: #15803d; } .sr-gp.down { background: #fef2f2; color: #dc2626; }
  .sr-gp .material-icons { font-size: 15px; }
  @media (max-width: 768px) { .sr-filters .sr-f.wide { grid-column: auto; } .sr-actions { width: 100%; } }
</style>
