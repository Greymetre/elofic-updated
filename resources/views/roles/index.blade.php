<x-app-layout>
<style>
  .rp { --rp-ink:#1d2433; --rp-muted:#6b7385; --rp-line:#e7eaf0; --rp-soft:#f6f8fb; --rp-brand:#3860a4; --rp-brand-dark:#1f3a6b; --rp-danger:#d63b3b; color:var(--rp-ink); font-family:'Poppins',sans-serif; }
  .rp *{box-sizing:border-box}
  .rp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin:4px 0 20px;flex-wrap:wrap}
  .rp-head h2{font-size:26px;font-weight:600;margin:0 0 4px;color:var(--rp-ink)}
  .rp-head p{margin:0;color:var(--rp-muted);font-size:14px}
  .rp-actions{display:flex;gap:10px;align-items:center}
  .rp-btn{display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 16px;border-radius:10px;border:1px solid var(--rp-line);background:#fff;color:var(--rp-ink);font-size:14px;font-weight:500;cursor:pointer;transition:background .15s,border-color .15s,opacity .15s;white-space:nowrap}
  .rp-btn:hover:not(:disabled){background:var(--rp-soft)}
  .rp-btn:disabled{opacity:.45;cursor:not-allowed}
  .rp-btn .material-icons{font-size:18px}
  .rp-btn-primary{background:var(--rp-brand);border-color:var(--rp-brand);color:#fff}
  .rp-btn-primary:hover:not(:disabled){background:var(--rp-brand-dark)}
  .rp-btn-danger{color:var(--rp-danger);border-color:#f1c4c4}
  .rp-btn-danger:hover:not(:disabled){background:#fff5f5}
  .rp-btn-sm{height:36px;padding:0 12px;font-size:13px}
  .rp-dirty{font-size:13px;color:#b26a00;background:#fff6e5;border-radius:999px;padding:4px 10px;display:none}
  .rp-dirty.on{display:inline-block}

  .rp-grid{display:grid;grid-template-columns:300px minmax(0,1fr);gap:20px;align-items:start}
  .rp-card{background:#fff;border:1px solid var(--rp-line);border-radius:16px;box-shadow:0 1px 2px rgba(16,24,40,.04)}
  .rp-roles{padding:18px;position:sticky;top:90px}
  .rp-label{font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--rp-muted);margin:2px 4px 12px}
  .rp-role-list{display:flex;flex-direction:column;gap:4px;max-height:calc(100vh - 300px);overflow:auto;margin:0 -4px;padding:0 4px}
  .rp-role{display:block;width:100%;text-align:left;border:0;background:transparent;border-radius:12px;padding:12px 14px;cursor:pointer;color:var(--rp-ink);transition:background .15s}
  .rp-role:hover{background:var(--rp-soft)}
  .rp-role.active{background:var(--rp-brand-dark);color:#fff}
  .rp-role-name{font-size:15px;font-weight:600;display:flex;align-items:center;gap:6px}
  .rp-role-name .material-icons{font-size:15px;opacity:.7}
  .rp-role-meta{font-size:12.5px;color:var(--rp-muted);margin-top:3px}
  .rp-role.active .rp-role-meta{color:rgba(255,255,255,.78)}
  .rp-add{width:100%;justify-content:center;margin-top:14px}
  .rp-addform{display:none;margin-top:14px;padding:14px;border:1px dashed var(--rp-line);border-radius:12px;background:var(--rp-soft)}
  .rp-addform.on{display:block}
  .rp-addform label{font-size:12px;color:var(--rp-muted);margin:0 0 4px;display:block}
  .rp-addform .rp-row{display:flex;gap:8px;margin-top:10px}

  .rp-input{height:40px;width:100%;border:1px solid var(--rp-line);border-radius:10px;padding:0 12px;font-size:14px;color:var(--rp-ink);background:#fff;outline:none;transition:border-color .15s,box-shadow .15s}
  .rp-input:focus{border-color:var(--rp-brand);box-shadow:0 0 0 3px rgba(56,96,164,.15)}
  .rp-input:disabled{background:var(--rp-soft);color:var(--rp-muted)}
  select.rp-input{padding:0 8px}

  .rp-editor{padding:20px;min-width:0}
  .rp-toolbar{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:14px}
  .rp-field{flex:1 1 240px;min-width:200px}
  .rp-field label{font-size:13px;color:var(--rp-muted);margin:0 0 6px;display:block}
  .rp-search{position:relative;flex:1 1 220px;min-width:180px}
  .rp-search .material-icons{position:absolute;left:10px;top:50%;transform:translateY(-50%);font-size:20px;color:var(--rp-muted)}
  .rp-search .rp-input{padding-left:38px}
  .rp-tools{display:flex;gap:8px;flex-wrap:wrap}
  .rp-chips{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px}
  .rp-chip{border:1px solid var(--rp-line);background:#fff;border-radius:999px;padding:5px 12px;font-size:12.5px;color:var(--rp-ink);cursor:pointer;transition:background .15s}
  .rp-chip:hover{background:var(--rp-soft)}
  .rp-chip.active{background:var(--rp-ink);border-color:var(--rp-ink);color:#fff}
  .rp-chip small{opacity:.65;margin-left:4px}
  .rp-banner{display:none;margin-bottom:12px;padding:10px 14px;border-radius:10px;background:#fff6e5;color:#8a5300;font-size:13px}
  .rp-banner.on{display:block}

  .rp-table-wrap{border:1px solid var(--rp-line);border-radius:12px;overflow:auto;max-height:calc(100vh - 330px);min-height:320px}
  .rp-table{width:100%;border-collapse:separate;border-spacing:0;min-width:1080px;font-size:14px}
  .rp-table th,.rp-table td{border-bottom:1px solid var(--rp-line);padding:0 8px;height:52px;text-align:center;vertical-align:middle}
  .rp-table thead th{position:sticky;top:0;z-index:3;background:var(--rp-soft);font-weight:600;color:var(--rp-muted);font-size:13px;height:48px;white-space:nowrap}
  .rp-table thead th button{all:unset;cursor:pointer;padding:4px 6px;border-radius:6px}
  .rp-table thead th button:hover{background:#e9edf5;color:var(--rp-ink)}
  .rp-table th:first-child,.rp-table td:first-child{text-align:left;padding-left:18px;position:sticky;left:0;z-index:2;background:#fff;min-width:240px}
  .rp-table thead th:first-child{z-index:4;background:var(--rp-soft)}
  .rp-table td.rp-mod{font-weight:500}
  .rp-table td.rp-mod small{display:block;font-weight:400;color:var(--rp-muted);font-size:11.5px;margin-top:2px}
  .rp-table tr.rp-sec td{height:44px;background:#eef2f8;font-weight:600;font-size:13px;letter-spacing:.02em;color:var(--rp-brand-dark);text-align:left;position:sticky;top:48px;z-index:1}
  .rp-table tr.rp-sec td:first-child{z-index:2;background:#eef2f8}
  .rp-sec-inner{display:flex;align-items:center;gap:10px}
  .rp-sec-count{font-weight:500;color:var(--rp-muted);font-size:12px}
  .rp-sec-note{font-weight:400;color:var(--rp-muted);font-size:12px}
  .rp-table tbody tr.rp-modrow:hover td{background:#fafbfd}
  .rp-dash{color:#c3c8d2}
  .rp-cb{width:18px;height:18px;accent-color:var(--rp-brand-dark);cursor:pointer;margin:0;vertical-align:middle;position:static;opacity:1;pointer-events:auto}
  .rp-cb:disabled{cursor:not-allowed;opacity:.35}
  .rp-others{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-start;padding:8px 0}
  .rp-other{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--rp-line);border-radius:8px;padding:4px 8px;font-size:12.5px;cursor:pointer;margin:0;white-space:nowrap;color:var(--rp-ink);background:#fff}
  .rp-other:has(input:checked){border-color:#b9c7e2;background:#f0f4fb}
  .rp-other .rp-cb{width:15px;height:15px}
  .rp-table td.rp-othercell{text-align:left;min-width:220px}
  .rp-empty{padding:40px;text-align:center;color:var(--rp-muted);display:none}

  .rp-toast{position:fixed;right:24px;bottom:24px;z-index:9999;background:var(--rp-ink);color:#fff;padding:12px 18px;border-radius:10px;font-size:14px;box-shadow:0 8px 24px rgba(0,0,0,.18);opacity:0;transform:translateY(10px);transition:all .2s;pointer-events:none}
  .rp-toast.on{opacity:1;transform:none}
  .rp-toast.err{background:var(--rp-danger)}

  @media (max-width: 991px){
    .rp-grid{grid-template-columns:minmax(0,1fr)}
    .rp-roles{position:static;min-width:0}
    .rp-field,.rp-search{flex-basis:100%;min-width:0}
    .rp-role-list{flex-direction:row;overflow-x:auto;max-height:none}
    .rp-role{min-width:180px}
    .rp-table-wrap{max-height:none}
  }
</style>

<div class="rp">
  <div class="rp-head">
    <div>
      <h2>Roles &amp; Permissions</h2>
      <p>Pick a role on the left, tick what it can do, then Save.</p>
    </div>
    <div class="rp-actions">
      <span class="rp-dirty" id="rpDirty"></span>
      <button type="button" class="rp-btn" id="rpDiscard" disabled>Discard</button>
      @if($can['edit'])
      <button type="button" class="rp-btn rp-btn-primary" id="rpSave" disabled><i class="material-icons">check</i> Save</button>
      @endif
    </div>
  </div>

  <div class="rp-grid">
    {{-- ============ Roles list ============ --}}
    <aside class="rp-card rp-roles">
      <div class="rp-label">Roles</div>
      <div class="rp-role-list" id="rpRoleList"></div>

      @if($can['create'])
      <button type="button" class="rp-btn rp-add" id="rpAddToggle"><i class="material-icons">person_add</i> Add role</button>
      <form class="rp-addform" id="rpAddForm" autocomplete="off">
        <label for="rpNewName">Role name</label>
        <input class="rp-input" id="rpNewName" maxlength="100" required placeholder="e.g. Zonal Manager">
        <label for="rpCopyFrom" style="margin-top:10px">Start with permissions of</label>
        <select class="rp-input" id="rpCopyFrom"><option value="">— Nothing (empty role) —</option></select>
        <div class="rp-row">
          <button type="submit" class="rp-btn rp-btn-primary rp-btn-sm" style="flex:1;justify-content:center">Create</button>
          <button type="button" class="rp-btn rp-btn-sm" id="rpAddCancel">Cancel</button>
        </div>
      </form>
      @endif
    </aside>

    {{-- ============ Editor ============ --}}
    <section class="rp-card rp-editor">
      <div class="rp-toolbar">
        <div class="rp-field">
          <label for="rpRoleName">Editing role</label>
          <input class="rp-input" id="rpRoleName" maxlength="100">
        </div>
        <div class="rp-search">
          <i class="material-icons">search</i>
          <input class="rp-input" id="rpSearch" placeholder="Search module or permission">
        </div>
        <div class="rp-tools">
          <button type="button" class="rp-btn" id="rpSelectAll">Select all</button>
          <button type="button" class="rp-btn" id="rpClearAll">Clear all</button>
          @if($can['delete'])
          <button type="button" class="rp-btn rp-btn-danger" id="rpRemove"><i class="material-icons">delete_outline</i> Remove role</button>
          @endif
        </div>
      </div>

      <div class="rp-chips" id="rpChips">
        <button type="button" class="rp-chip active" data-sec="">All</button>
        @foreach($matrix as $section)
          <button type="button" class="rp-chip" data-sec="{{ $section['key'] }}">{{ $section['label'] }}<small data-chipcount="{{ $section['key'] }}"></small></button>
        @endforeach
      </div>

      <div class="rp-banner" id="rpBanner"></div>

      <div class="rp-table-wrap">
        <table class="rp-table" id="rpTable">
          <thead>
            <tr>
              <th>Module</th>
              <th><button type="button" data-colall="all" title="Toggle every visible row">All</button></th>
              @foreach($columns as $key => $label)
                <th><button type="button" data-colall="{{ $key }}" title="Toggle {{ $label }} for every visible module">{{ $label }}</button></th>
              @endforeach
              <th style="text-align:left">Other</th>
            </tr>
          </thead>
          <tbody>
          @foreach($matrix as $section)
            <tr class="rp-sec" data-sec="{{ $section['key'] }}">
              <td colspan="{{ count($columns) + 3 }}">
                <div class="rp-sec-inner">
                  <input type="checkbox" class="rp-cb" data-secall="{{ $section['key'] }}" title="Select whole section">
                  <span>{{ $section['label'] }}</span>
                  <span class="rp-sec-count" data-seccount="{{ $section['key'] }}"></span>
                  @if(!empty($section['note']))<span class="rp-sec-note">— {{ $section['note'] }}</span>@endif
                </div>
              </td>
            </tr>
            @foreach($section['modules'] as $module)
              @php
                $allNames = collect($module['cells'])->pluck('names')->flatten()
                    ->merge(collect($module['others'])->pluck('names')->flatten())->unique()->implode(' ');
              @endphp
              <tr class="rp-modrow" data-sec="{{ $section['key'] }}" data-search="{{ strtolower($module['label'].' '.$section['label'].' '.$allNames.' '.collect($module['others'])->pluck('label')->implode(' ')) }}">
                <td class="rp-mod" title="{{ $allNames }}">{{ $module['label'] }}</td>
                <td><input type="checkbox" class="rp-cb" data-rowall></td>
                @foreach($columns as $key => $label)
                  <td>
                    @if(isset($module['cells'][$key]))
                      <input type="checkbox" class="rp-cb rp-p" data-col="{{ $key }}"
                             data-ids="{{ implode(',', $module['cells'][$key]['ids']) }}"
                             title="{{ implode(', ', $module['cells'][$key]['names']) }}"
                             aria-label="{{ $module['label'] }} – {{ $label }}">
                    @else
                      <span class="rp-dash">–</span>
                    @endif
                  </td>
                @endforeach
                <td class="rp-othercell">
                  @if(count($module['others']))
                    <div class="rp-others">
                      @foreach($module['others'] as $other)
                        <label class="rp-other" title="{{ implode(', ', $other['names']) }}">
                          <input type="checkbox" class="rp-cb rp-p" data-col="other" data-ids="{{ implode(',', $other['ids']) }}">
                          {{ $other['label'] }}
                        </label>
                      @endforeach
                    </div>
                  @else
                    <span class="rp-dash">–</span>
                  @endif
                </td>
              </tr>
            @endforeach
          @endforeach
          </tbody>
        </table>
        <div class="rp-empty" id="rpEmpty">No module matches your search.</div>
      </div>
    </section>
  </div>

  <div class="rp-toast" id="rpToast"></div>
</div>

<script>
(function () {
  const ROLES = @json($rolesData);
  const GRANTABLE = @json($grantable); // null = superadmin, can change everything
  const CAN = @json($can);
  const BASE = @json(url('roles'));
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const grantable = GRANTABLE ? new Set(GRANTABLE) : null;
  const boxes = $$('.rp-p').map(el => ({ el, ids: el.dataset.ids.split(',').map(Number) }));
  boxes.forEach(b => b.el._ids = b.ids);
  const rows = $$('.rp-modrow');

  let current = null;     // role object
  let working = new Set(); // permission ids being edited
  let original = new Set();
  let nameOriginal = '';
  let section = '';

  // ---------- helpers ----------
  const canChange = ids => !grantable || ids.every(id => grantable.has(id));
  const isLocked = () => !current || current.locked || !CAN.edit;
  const plural = (n, w) => `${n} ${w}${n === 1 ? '' : 's'}`;
  const toast = (msg, err) => {
    const t = $('#rpToast'); t.textContent = msg; t.classList.toggle('err', !!err); t.classList.add('on');
    clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('on'), 2600);
  };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  function diffCount() {
    let n = 0;
    working.forEach(id => { if (!original.has(id)) n++; });
    original.forEach(id => { if (!working.has(id)) n++; });
    return n;
  }
  function isDirty() {
    return current && (diffCount() > 0 || $('#rpRoleName').value.trim() !== nameOriginal);
  }

  // ---------- rendering ----------
  function renderRoles() {
    const list = $('#rpRoleList');
    list.innerHTML = ROLES.map(r => `
      <button type="button" class="rp-role ${current && r.id === current.id ? 'active' : ''}" data-role="${r.id}">
        <div class="rp-role-name">${esc(r.name)}${r.locked ? '<i class="material-icons" title="Read-only">lock</i>' : ''}</div>
        <div class="rp-role-meta">${plural(r.permissions.length, 'permission')} · ${plural(r.users, 'user')}</div>
      </button>`).join('');
    const copy = $('#rpCopyFrom');
    if (copy) copy.innerHTML = '<option value="">— Nothing (empty role) —</option>' +
      ROLES.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
  }

  function syncBox(b) {
    const on = b.ids.filter(id => working.has(id)).length;
    b.el.checked = on === b.ids.length;
    b.el.indeterminate = on > 0 && on < b.ids.length;
    b.el.disabled = isLocked() || !canChange(b.ids);
  }

  function syncAggregates() {
    // row "All"
    rows.forEach(tr => {
      const own = $$('.rp-p', tr).map(el => el._ids).flat();
      const on = own.filter(id => working.has(id)).length;
      const cb = $('[data-rowall]', tr);
      cb.checked = own.length > 0 && on === own.length;
      cb.indeterminate = on > 0 && on < own.length;
      cb.disabled = isLocked() || !canChange(own);
    });
    // section counts + section checkbox + chip counts
    $$('[data-secall]').forEach(cb => {
      const key = cb.dataset.secall;
      const ids = $$(`.rp-modrow[data-sec="${key}"] .rp-p`).map(el => el._ids).flat();
      const on = ids.filter(id => working.has(id)).length;
      cb.checked = ids.length > 0 && on === ids.length;
      cb.indeterminate = on > 0 && on < ids.length;
      cb.disabled = isLocked() || !canChange(ids);
      $(`[data-seccount="${key}"]`).textContent = `${on} / ${ids.length}`;
      const chip = $(`[data-chipcount="${key}"]`);
      if (chip) chip.textContent = on ? on : '';
    });
    // dirty state
    const n = diffCount();
    const dirty = isDirty();
    const badge = $('#rpDirty');
    badge.textContent = n ? `${plural(n, 'unsaved change')}` : 'Name changed';
    badge.classList.toggle('on', !!dirty);
    $('#rpDiscard').disabled = !dirty;
    if ($('#rpSave')) $('#rpSave').disabled = !dirty || isLocked();
    // live count in sidebar
    if (current) {
      const meta = $(`.rp-role[data-role="${current.id}"] .rp-role-meta`);
      if (meta) meta.textContent = `${plural(working.size, 'permission')} · ${plural(current.users, 'user')}`;
    }
  }

  function syncAll() { boxes.forEach(syncBox); syncAggregates(); }

  function selectRole(id, force) {
    const role = ROLES.find(r => r.id === id) || ROLES[0];
    if (!role) return;
    if (!force && current && role.id !== current.id && isDirty() &&
        !confirm(`Discard unsaved changes to "${current.name}"?`)) return;
    current = role;
    working = new Set(role.permissions);
    original = new Set(role.permissions);
    nameOriginal = role.name;
    const nameInput = $('#rpRoleName');
    nameInput.value = role.name;
    nameInput.disabled = isLocked() || role.name.toLowerCase() === 'superadmin';
    const banner = $('#rpBanner');
    banner.classList.toggle('on', isLocked());
    banner.textContent = !CAN.edit ? 'You can view permissions but not change them.'
      : role.locked ? 'This role is read-only for you (it is your own role or the super admin role).' : '';
    if ($('#rpRemove')) $('#rpRemove').disabled = role.locked || role.name.toLowerCase() === 'superadmin';
    $$('#rpSelectAll, #rpClearAll').forEach(b => b.disabled = isLocked());
    renderRoles();
    syncAll();
    try { history.replaceState(null, '', `${BASE}?role=${role.id}`); } catch (e) {}
  }

  function setIds(ids, on) {
    ids.forEach(id => {
      if (grantable && !grantable.has(id)) return;
      on ? working.add(id) : working.delete(id);
    });
  }

  const visibleBoxes = () => boxes.filter(b => b.el.closest('tr').style.display !== 'none');

  // ---------- filtering ----------
  function applyFilter() {
    const q = $('#rpSearch').value.trim().toLowerCase();
    let shown = 0;
    rows.forEach(tr => {
      const ok = (!section || tr.dataset.sec === section) && (!q || tr.dataset.search.includes(q));
      tr.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    $$('.rp-sec').forEach(tr => {
      const any = rows.some(r => r.dataset.sec === tr.dataset.sec && r.style.display !== 'none');
      tr.style.display = any ? '' : 'none';
    });
    $('#rpEmpty').style.display = shown ? 'none' : 'block';
  }

  // ---------- events ----------
  $('#rpRoleList').addEventListener('click', e => {
    const btn = e.target.closest('[data-role]');
    if (btn) selectRole(Number(btn.dataset.role));
  });

  $('#rpTable').addEventListener('change', e => {
    const el = e.target;
    if (el.classList.contains('rp-p')) {
      setIds(el._ids, el.checked);
    } else if (el.hasAttribute('data-rowall')) {
      setIds($$('.rp-p', el.closest('tr')).map(x => x._ids).flat(), el.checked);
    } else if (el.dataset.secall) {
      const key = el.dataset.secall;
      setIds($$(`.rp-modrow[data-sec="${key}"]`).filter(r => r.style.display !== 'none')
        .map(r => $$('.rp-p', r).map(x => x._ids).flat()).flat(), el.checked);
    } else return;
    syncAll();
  });

  $('#rpTable thead').addEventListener('click', e => {
    const btn = e.target.closest('[data-colall]');
    if (!btn || isLocked()) return;
    const col = btn.dataset.colall;
    const targets = visibleBoxes().filter(b => col === 'all' || b.el.dataset.col === col).filter(b => canChange(b.ids));
    const ids = targets.map(b => b.ids).flat();
    const allOn = ids.length && ids.every(id => working.has(id));
    setIds(ids, !allOn);
    syncAll();
  });

  $('#rpSearch').addEventListener('input', applyFilter);
  $('#rpChips').addEventListener('click', e => {
    const chip = e.target.closest('.rp-chip');
    if (!chip) return;
    section = chip.dataset.sec;
    $$('.rp-chip').forEach(c => c.classList.toggle('active', c === chip));
    applyFilter();
  });

  $('#rpSelectAll').addEventListener('click', () => { setIds(visibleBoxes().map(b => b.ids).flat(), true); syncAll(); });
  $('#rpClearAll').addEventListener('click', () => { setIds(visibleBoxes().map(b => b.ids).flat(), false); syncAll(); });
  $('#rpRoleName').addEventListener('input', syncAggregates);
  $('#rpDiscard').addEventListener('click', () => selectRole(current.id, true));

  async function api(url, method, body) {
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || `Request failed (${res.status})`);
      throw new Error(msg);
    }
    return data;
  }

  const saveBtn = $('#rpSave');
  if (saveBtn) saveBtn.addEventListener('click', async () => {
    if (!isDirty() || isLocked()) return;
    saveBtn.disabled = true;
    try {
      const data = await api(`${BASE}/${current.id}`, 'PUT', {
        name: $('#rpRoleName').value.trim(),
        permissions: Array.from(working),
      });
      current.name = data.role.name;
      current.permissions = data.role.permissions;
      selectRole(current.id, true);
      toast(`Saved "${current.name}" – users with this role are updated.`);
    } catch (err) {
      toast(err.message, true);
      syncAggregates();
    }
  });

  const removeBtn = $('#rpRemove');
  if (removeBtn) removeBtn.addEventListener('click', async () => {
    if (!current || !confirm(`Remove role "${current.name}"? This cannot be undone.`)) return;
    try {
      await api(`${BASE}/${current.id}`, 'DELETE');
      const i = ROLES.findIndex(r => r.id === current.id);
      ROLES.splice(i, 1);
      toast('Role removed');
      current = null;
      selectRole(ROLES[Math.max(0, i - 1)]?.id, true);
    } catch (err) { toast(err.message, true); }
  });

  const addToggle = $('#rpAddToggle'), addForm = $('#rpAddForm');
  if (addToggle) {
    addToggle.addEventListener('click', () => { addForm.classList.add('on'); addToggle.style.display = 'none'; $('#rpNewName').focus(); });
    $('#rpAddCancel').addEventListener('click', () => { addForm.classList.remove('on'); addToggle.style.display = ''; addForm.reset(); });
    addForm.addEventListener('submit', async e => {
      e.preventDefault();
      if (isDirty() && !confirm(`Discard unsaved changes to "${current.name}"?`)) return;
      try {
        const data = await api(BASE, 'POST', { name: $('#rpNewName').value.trim(), copy_from: $('#rpCopyFrom').value || null });
        ROLES.push(data.role);
        addForm.reset(); addForm.classList.remove('on'); addToggle.style.display = '';
        selectRole(data.role.id, true);
        toast(`Role "${data.role.name}" created – now tick its permissions.`);
      } catch (err) { toast(err.message, true); }
    });
  }

  window.addEventListener('beforeunload', e => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });

  selectRole(@json($selectedRole) || (ROLES[0] && ROLES[0].id), true);
})();
</script>
</x-app-layout>
