@extends('layout.admin.layout')
@section('content')
    <style>
        #customers-table_paginate .pagination {
            float: right !important;
        }
    </style>
    <div class="page-content h-100">
        <div class="container-fluid h-100 d-flex flex-column">

            <div class="row flex-grow-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="from_date" class="form-label">From Date</label>
                                    <input type="date" id="from_date" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label for="to_date" class="form-label">To Date</label>
                                    <input type="date" id="to_date" class="form-control">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button id="filterBtn" class="btn btn-primary me-2">Filter</button>
                                    <button id="resetBtn" class="btn btn-secondary">Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row flex-grow-1 mt-1">
                <div class="col-12">
                    <div class="card h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0 d-flex align-items-center flex-wrap gap-2">
                                <span>Customers</span>
                            </h5>

                            {{-- Disposition filter chips --}}
                            <div class="d-flex flex-wrap gap-2">
                                {{-- "All" chip --}}
                                <span class="badge bg-light text-dark fw-normal is-active border disp-filter p-1"
                                    role="button"
                                    data-disp="">
                                    All ({{ array_sum($dispositionCounts ?? []) }})
                                </span>

                                @foreach(($dispositionCounts ?? []) as $label => $count)
                                    @php $bg = $dispositionColors[$label] ?? '#f1f1f1'; @endphp
                                    <span class="badge fw-normal border text-white disp-filter p-1"
                                        role="button"
                                        style="background-color: {{ $bg }}; color: #000;"
                                        data-disp="{{ $label }}">
                                        {{ $label }} ({{ $count }})
                                    </span>
                                @endforeach
                            </div>
                        </div>
                        <div class="card-body">
                            @if (session('success'))
                                <div class="alert alert-success">{{ session('success') }}</div>
                            @endif
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="table-responsive overflow-hidden">
                                        <table id="customers-table" class="table table-striped table-bordered"
                                               style="width:100%;">
                                            <thead>
                                            <tr>
                                                <th>Created At</th>
                                                @foreach ($fieldPermission as $field => $meta)
                                                    <th>{{ $meta['title'] }}</th>
                                                @endforeach

                                                {{-- NEW --}}
                                                <th>Disposition</th>
                                                <th>Remark</th>
                                                <th>Action</th>
                                            </tr>
                                            </thead>
                                        </table>
                                    </div>
                                </div>
                            </div> <!-- /row -->
                        </div><!-- /card-body -->
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Purge Progress Modal -->
    <div class="modal fade" id="purgeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content shadow-sm">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1">Deletion Progress</h5>
                        <div class="small text-muted">
                            <span>Customer: </span><span class="fw-semibold" id="pmUsername">—</span>
                            <span class="ms-2">• Purge ID: </span><span id="pmPurgeId">—</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span id="pmModeBadge" class="badge bg-secondary">—</span>
                        <span id="pmStatusBadge" class="badge bg-info text-dark">Queued</span>
                    </div>

                    <div class="mb-2 small text-muted">
                        Phase: <span id="pmPhase" class="text-body">starting…</span>
                    </div>

                    <div class="progress" style="height: 18px;">
                        <div id="pmBar" class="progress-bar progress-bar-striped progress-bar-animated"
                             role="progressbar" style="width:0%">0%</div>
                    </div>

                    <div id="pmError" class="text-danger small mt-2" style="display:none;"></div>
                </div>

                <div class="modal-footer">
                    <div class="me-auto">
                        <button id="pmCancel" type="button" class="btn btn-outline-secondary btn-sm">
                            Cancel (queued only)
                        </button>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Copy Progress Modal -->
    <div class="modal fade" id="copyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content shadow-sm">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1">Customer Copy Progress</h5>
                        <div class="small text-muted">
                            <span>Source:</span> <span class="fw-semibold" id="cmSourceUsername">—</span>
                            <span class="ms-2">• Copy ID:</span> <span id="cmCopyId">—</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span id="cmStatusBadge" class="badge bg-info text-dark">Queued</span>
                    </div>

                    <div class="mb-2 small text-muted">
                        Phase: <span id="cmPhase" class="text-body">starting…</span>
                    </div>

                    <div class="progress" style="height: 18px;">
                        <div id="cmBar" class="progress-bar progress-bar-striped progress-bar-animated"
                             role="progressbar" style="width:0%">0%</div>
                    </div>

                    <div class="mt-2 small text-muted">
                        Note: Media files are <b>reused</b> from the source store (no new uploads). Images & banners remain linked to the originals.
                    </div>

                    <div class="row mt-3 g-2 small">
                        <div class="col">
                            <div class="border rounded p-2">
                                <div class="text-muted">Categories</div>
                                <div id="cmCat" class="fw-semibold">0</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded p-2">
                                <div class="text-muted">Products</div>
                                <div id="cmProd" class="fw-semibold">0</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded p-2">
                                <div class="text-muted">Images <span class="text-muted">(linked)</span></div>
                                <div id="cmImg" class="fw-semibold">0</div>
                            </div>
                        </div>
                        <div class="col">
                            <div class="border rounded p-2">
                                <div class="text-muted">Banners <span class="text-muted">(linked)</span></div>
                                <div id="cmBan" class="fw-semibold">0</div>
                            </div>
                        </div>
                    </div>

                    <div id="cmError" class="text-danger small mt-2" style="display:none;"></div>
                </div>

                <div class="modal-footer">
                    <a id="cmOpenNew" href="#" target="_blank" class="btn btn-success btn-sm d-none">Open New Store</a>
                    <button id="cmCloseBtn" type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <!-- jQuery and DataTables -->
    {{-- <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script> --}}
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Initialize DataTable dynamically -->
    <script>

        function esc(s){
        return String(s || '')
            .replace(/&/g,'&amp;')
            .replace(/</g,'&lt;')
            .replace(/>/g,'&gt;')
            .replace(/"/g,'&quot;');
        }
        $(document).ready(function() {
            let fieldPermission = @json($fieldPermission);


            let columns = [];
            columns.push({
                data: 'created_at',
                name: 'created_at',
                render: function (data) {
                    if (!data) return '—';
                    return new Intl.DateTimeFormat('en-GB', {
                        day: 'numeric',
                        month: 'short',
                        year: 'numeric'
                    }).format(new Date(data));
                }
            });
            columns = columns.concat(
                Object.keys(fieldPermission).map(function(field) {
                    return { data: field, name: field };
                })
            );

            columns.push(
            { data: 'disposition', name: 'cs.disposition', orderable: false, searchable: true },
            {
                data: 'remark',
                name: 'remark',
                orderable: false,
                searchable: false,
                render: function (data) {
                const full = String(data || '').trim();
                if (!full) return '<span class="text-muted">—</span>';
                return `
                    <span
                        class="text-muted"
                        data-bs-toggle="tooltip"
                        data-bs-placement="top"
                        data-bs-custom-class="tooltip-wide"
                        title="${esc(full)}"
                        style="cursor:help"
                        aria-label="Remark details"
                    >
                        <i class="fas fa-file-alt"></i>
                    </span>
                    `;
                }


            }
            );

            columns.push({
                data: 'action',
                name: 'action',
                orderable: false,
                searchable: false
            });
            let selectedDisposition = '';
            let table = $('#customers-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.customers.data') }}',
                    data: function(d) {
                        d.from_date = $('#from_date').val();
                        d.to_date = $('#to_date').val();
                        d.disposition = selectedDisposition || '';
                    }
                },
                columns: columns,
                responsive: false,
                autoWidth: false,
                lengthMenu: [100, 200],
                scrollY: '60vh',
                scrollX: true,
                scrollCollapse: true,
                columnDefs: [{
                    width: '200px',
                    targets: -1
                }],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search customers..."
                },
                dom: "<'row mb-3'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-end'f>>" +
                    "<'row'<'col-sm-12'tr>>" +
                    "<'row mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });


             function initTooltips(){
            // Re-init without overthinking; Bootstrap handles duplicates fine in practice
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
                if (!bootstrap.Tooltip.getInstance(el)) new bootstrap.Tooltip(el, { boundary: 'window' });
            });
            }
            table.on('draw', initTooltips);
            initTooltips();


            // Click a chip → set selection, update active state, reload table
            $(document).on('click', '.disp-filter', function() {
            const $chip = $(this);
            selectedDisposition = $chip.data('disp') || '';

            // toggle active class
            $('.disp-filter').removeClass('is-active');
            $chip.addClass('is-active');

            // reload table with new disposition param
            $('#customers-table').DataTable().ajax.reload();
            });

            // Reset button should clear date + disposition
            $('#resetBtn').off('click').on('click', function() {
            $('#from_date, #to_date').val('');
            selectedDisposition = '';
            $('.chipbar .chip').removeClass('is-active');
            $('.chipbar .chip--all').addClass('is-active');
            $('#customers-table').DataTable().ajax.reload();
            });


            $('#filterBtn').click(function() {
                table.ajax.reload();
            });

            $('#resetBtn').click(function() {
                $('#from_date').val('');
                $('#to_date').val('');
                table.ajax.reload();
            });

            $(document).on('submit', '.delete-form', function(e) {
                e.preventDefault();
                let form = this;
                Swal.fire({
                    title: "Are you sure?",
                    text: "This action cannot be undone!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#d33",
                    cancelButtonColor: "#3085d6",
                    confirmButtonText: "Yes, delete it!"
                }).then((result) => {
                    if (result.isConfirmed) form.submit();
                });
            });
        });
    </script>

    <!-- Purge queue + progress (unchanged) -->
    <script>
        (function($) {
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const STATUS_BASE = "{{ url('admin/customers/purge-status') }}/";
            const CANCEL_BASE = "{{ url('admin/customers/purge-cancel') }}/";

            let pollTimer = null;
            let activePurgeId = null;
            let activeMode = null; // 'account' | 'content'

            function toast(type, text) {
                Swal.fire({
                    icon: type,
                    text,
                    timer: 1800,
                    showConfirmButton: false
                });
            }

            async function post(url, query = '') {
                const res = await fetch(url + (query ? ('?' + query) : ''), {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json().catch(() => ({}));
                return {
                    ok: res.ok,
                    status: res.status,
                    data
                };
            }

            async function get(url) {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json().catch(() => ({}));
                return {
                    ok: res.ok,
                    status: res.status,
                    data
                };
            }

            function stateBadge(state) {
                switch ((state || '').toLowerCase()) {
                    case 'queued':
                        return { cls: 'bg-info text-dark', text: 'Queued' };
                    case 'running':
                        return { cls: 'bg-primary', text: 'Running' };
                    case 'completed':
                        return { cls: 'bg-success', text: 'Completed' };
                    case 'failed':
                        return { cls: 'bg-danger', text: 'Failed' };
                    case 'canceled':
                        return { cls: 'bg-secondary', text: 'Canceled' };
                    default:
                        return { cls: 'bg-light text-dark', text: state || '—' };
                }
            }

            function setBar(pct) {
                const v = Math.max(0, Math.min(100, parseInt(pct || 0)));
                $('#pmBar').css('width', v + '%').text(v + '%');
            }

            function toggleCancel(allow) { $('#pmCancel').prop('disabled', !allow); }

            function applyStatusView(s) {
                const state = (typeof s?.status === 'string' ? s.status : (s?.state || '—')).toLowerCase();
                const b = stateBadge(state);
                $('#pmStatusBadge').attr('class', 'badge ' + b.cls).text(b.text);
                $('#pmPhase').text(s?.phase ?? '—');
                setBar(s?.progress ?? 0);
                toggleCancel(state === 'queued');
                if (s?.error) { $('#pmError').show().text(s.error); } else { $('#pmError').hide().text(''); }
            }

            function stopPolling() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

            function startPolling(purgeId) {
                stopPolling();
                const tick = async () => {
                    const res = await fetch(STATUS_BASE + purgeId, { headers: { 'Accept':'application/json' } });
                    const status = res.status;
                    const data = await res.json().catch(() => ({}));

                    if (status === 404) {
                        stopPolling();
                        const msg = (activeMode === 'account') ? 'Account deletion finished.' : 'Deletion finished.';
                        toast('success', msg);
                        try { const modal = bootstrap.Modal.getInstance(document.getElementById('purgeModal')); if (modal) modal.hide(); } catch (e) {}
                        try { $('#customers-table').DataTable().ajax.reload(null, false); } catch (e) {}
                        return;
                    }

                    if (!res.ok) return;

                    applyStatusView(data);
                    const state = (typeof data?.status === 'string' ? data.status : (data?.state || '')).toLowerCase();
                    if (['completed','failed','canceled'].includes(state)) {
                        stopPolling();
                        if (state === 'completed') toast('success', activeMode === 'account' ? 'Account deleted successfully.' : 'Content deleted successfully.');
                        else if (state === 'failed') toast('error','Deletion failed.');
                        else if (state === 'canceled') toast('info','Deletion canceled.');
                        try { const modal = bootstrap.Modal.getInstance(document.getElementById('purgeModal')); if (modal) modal.hide(); } catch (e) {}
                        try { $('#customers-table').DataTable().ajax.reload(null, false); } catch (e) {}
                    }
                };

                tick();
                pollTimer = setInterval(tick, 2000);
            }

            function openModal({ purgeId, username, mode }) {
                activePurgeId = purgeId; activeMode = mode || null;
                $('#pmPurgeId').text(purgeId);
                $('#pmUsername').text(username || '—');
                $('#pmModeBadge')
                    .text(mode === 'account' ? 'Account' : 'Content')
                    .attr('class', 'badge ' + (mode === 'account' ? 'bg-danger' : 'bg-warning text-dark'));
                $('#pmPhase').text('starting…');
                $('#pmError').hide().text('');
                $('#pmStatusBadge').attr('class', 'badge bg-info text-dark').text('Queued');
                setBar(1); toggleCancel(true);
                new bootstrap.Modal(document.getElementById('purgeModal')).show();
                startPolling(purgeId);
            }

            async function askGraceDays() {
                const { value } = await Swal.fire({
                    title: 'Grace period?',
                    input: 'number',
                    inputLabel: 'Grace days (optional)',
                    inputPlaceholder: '0',
                    inputAttributes: { min: 0 },
                    showCancelButton: true,
                    confirmButtonText: 'Queue'
                });
                if (value === undefined) return null;
                const n = parseInt(value, 10);
                return isNaN(n) ? 0 : Math.max(0, n);
            }

            async function queue(url, mode, username) {
                const days = await askGraceDays();
                if (days === null) return;
                const query = days > 0 ? ('grace_days=' + encodeURIComponent(days)) : '';
                const { ok, status, data } = await post(url, query);

                if ((ok || status === 202) && data?.purge_id) {
                    toast('success', data.message || 'Queued');
                    openModal({ purgeId: data.purge_id, username, mode });
                } else if (status === 409 && data?.purge_id) {
                    toast('info', data.message || 'Already queued/running');
                    openModal({ purgeId: data.purge_id, username, mode });
                } else {
                    toast('error', (data && data.message) || 'Failed to queue');
                }
            }

            $(document).on('click', '.js-purge-content', function() {
                queue($(this).data('url'), 'content', $(this).data('username'));
            });

            $(document).on('click', '.js-purge-account', function() {
                Swal.fire({
                    icon: 'warning',
                    title: 'Are you absolutely sure?',
                    html: '<div class="text-start">This will remove the <b>ACCOUNT</b> and <b>ALL</b> of its data.</div>',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, continue',
                    confirmButtonColor: '#d33'
                }).then(res => {
                    if (res.isConfirmed) queue($(this).data('url'), 'account', $(this).data('username'));
                });
            });

            $('#pmCancel').on('click', async function() {
                if (!activePurgeId) return;
                const { ok, data } = await post(CANCEL_BASE + activePurgeId);
                if (ok) {
                    toast('success', 'Purge canceled');
                    const s = await get(STATUS_BASE + activePurgeId);
                    if (s.ok) applyStatusView(s.data);
                    stopPolling();
                } else {
                    toast('error', (data && data.message) || 'Cannot cancel');
                }
            });

        })(jQuery);
    </script>

    <!-- Copy queue + progress (LOCKED until done) -->
    <script>
        (function($){
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const FRONTEND = "{{ rtrim(env('APP_FRONTEND_URL'), '/') }}";
            const COPY_STATUS_BASE = "{{ url('admin/customers/copy') }}/"; // e.g. /admin/customers/copy/{id}

            // Toast
            function toast(icon, text) { Swal.fire({ icon, text, timer: 1800, showConfirmButton: false }); }

            function statusBadge(state){
                switch((state||'').toLowerCase()){
                    case 'queued':   return { cls:'bg-info text-dark', text:'Queued' };
                    case 'running':  return { cls:'bg-primary',        text:'Running' };
                    case 'finished': return { cls:'bg-success',        text:'Finished' };
                    case 'failed':   return { cls:'bg-danger',         text:'Failed' };
                    case 'canceled': return { cls:'bg-secondary',      text:'Canceled' };
                    default:         return { cls:'bg-light text-dark',text: state || '—' };
                }
            }

            function setCopyBar(pct){
                const v = Math.max(0, Math.min(100, parseInt(pct||0)));
                $('#cmBar').css('width', v + '%').text(v + '%');
            }

            function setMetrics(m){
                $('#cmCat').text(m?.categories ?? m?.category_count ?? 0);
                $('#cmProd').text(m?.products   ?? m?.product_count  ?? 0);
                $('#cmImg').text(m?.images     ?? m?.image_count    ?? 0);
                $('#cmBan').text(m?.banners    ?? m?.banners_copied ?? 0);
            }

            function guessProgress(m){
                const c = (m?.categories ?? m?.category_count ?? 0);
                const p = (m?.products   ?? m?.product_count  ?? 0);
                const i = (m?.images     ?? m?.image_count    ?? 0);
                const b = (m?.banners    ?? m?.banners_copied ?? 0);
                const totalWeight = 20 + 65 + 10 + 5;
                const score = Math.min(20, c*2) + Math.min(65, p*3) + Math.min(10, i/10) + Math.min(5, b);
                return Math.max(5, Math.min(95, Math.round((score/totalWeight)*100)));
            }

            // ====== LOCK CONTROL ======
            let cmLocked = false;
            document.addEventListener('hide.bs.modal', function(e){
                if (e.target?.id === 'copyModal' && cmLocked) e.preventDefault();
            });

            function toggleCloseControls(show){
                const $ctrls = $('#copyModal .btn-close, #copyModal [data-bs-dismiss="modal"]');
                if (show) $ctrls.removeClass('d-none').prop('disabled', false).show();
                else $ctrls.addClass('d-none').prop('disabled', true).hide();
            }

            function applyCopyView(payload){
                const sRaw = (typeof payload?.status === 'string' ? payload.status : '—');
                const s = (sRaw || '—').toLowerCase();
                const b = statusBadge(s);
                $('#cmStatusBadge').attr('class', 'badge ' + b.cls).text(b.text);

                const phase = payload?.phase || (s === 'running' ? 'cloning data & media' : (s||'—'));
                $('#cmPhase').text(phase);

                if (typeof payload?.progress === 'number') {
                    setCopyBar(payload.progress);
                } else {
                    if (s === 'queued') setCopyBar(1);
                    else if (s === 'running') setCopyBar(guessProgress(payload?.metrics || {}));
                    else if (['finished','failed','canceled'].includes(s)) setCopyBar(100);
                }

                setMetrics(payload?.metrics || {});
                if (payload?.error) $('#cmError').show().text(payload.error);
                else $('#cmError').hide().text('');

                const newUsername = payload?.new_username;
                if (s === 'finished' && newUsername) {
                    const url = FRONTEND + '/customer/' + encodeURIComponent(newUsername);
                    $('#cmOpenNew').removeClass('d-none').attr('href', url);
                } else {
                    $('#cmOpenNew').addClass('d-none').attr('href', '#');
                }

                // Lock/Unlock + show/hide close controls
                if (['finished','failed','canceled'].includes(s)) {
                    cmLocked = false;
                    toggleCloseControls(true);
                } else {
                    cmLocked = true;
                    toggleCloseControls(false);
                }
            }

            let copyPollTimer = null;
            function stopCopyPolling(){ if (copyPollTimer) { clearInterval(copyPollTimer); copyPollTimer = null; } }

            async function fetchCopyStatus(copyId){
                const res = await fetch(COPY_STATUS_BASE + copyId, { headers:{ 'Accept':'application/json' } });
                const data = await res.json().catch(()=>({}));
                return { ok: res.ok, status: res.status, data };
            }

            function startCopyPolling(copyId){
                stopCopyPolling();
                const tick = async () => {
                    const { ok, status, data } = await fetchCopyStatus(copyId);
                    if (!ok) {
                        if (status === 404) {
                            // Treat missing record as terminal success
                            stopCopyPolling();
                            toast('success', 'Copy finished.');
                            try { $('#customers-table').DataTable().ajax.reload(null, false); } catch(e){}
                            cmLocked = false;
                            toggleCloseControls(true);
                        }
                        return;
                    }

                    applyCopyView(data);

                    const state = (data?.status || '').toLowerCase();
                    if (['finished','failed','canceled'].includes(state)) {
                        stopCopyPolling();
                        if (state === 'finished') toast('success','Copy completed.');
                        else if (state === 'failed') toast('error','Copy failed.');
                        else toast('info','Copy canceled.');
                        try { $('#customers-table').DataTable().ajax.reload(null, false); } catch(e){}
                        cmLocked = false;
                        toggleCloseControls(true);
                    }
                };

                tick();
                copyPollTimer = setInterval(tick, 2000);
            }

            function openCopyModal({ copyId, sourceUsername }){
                $('#cmCopyId').text(copyId);
                $('#cmSourceUsername').text(sourceUsername || '—');
                $('#cmPhase').text('starting…');
                $('#cmError').hide().text('');
                $('#cmStatusBadge').attr('class','badge bg-info text-dark').text('Queued');
                setCopyBar(1);
                setMetrics({categories:0,products:0,images:0,banners:0});

                const modalEl = document.getElementById('copyModal');
                const cm = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl, {
                    backdrop: 'static',   // keep dim backdrop, ignore outside click
                    keyboard: false       // disable ESC
                });

                cmLocked = true;
                toggleCloseControls(false); // hide both header X and footer Close

                cm.show();
                startCopyPolling(copyId);
            }

            async function postJson(url, payload){
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload || {})
                });
                const data = await res.json().catch(()=>({}));
                return { ok: res.ok, status: res.status, data };
            }

            // Bind the Copy button rendered from the server in the Action column
            $(document).on('click', '.js-copy-customer', async function(){
                const $btn = $(this);
                const url  = $btn.data('url');
                const username = $btn.data('username');

                const confirmRes = await Swal.fire({
                    icon: 'question',
                    title: `Create a copy of @${username}?`,
                    html: '<div class="text-start">This will duplicate categories and products, and <b>reuse</b> existing media (no file copies). Slugs and names will get <b>-copy</b>/<b>&nbsp;Copy</b> suffixes.</div>',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, copy',
                    confirmButtonColor: '#0d6efd'
                });
                if (!confirmRes.isConfirmed) return;

                const old = $btn.html();
                $btn.prop('disabled', true).html('Copying…');

                try {
                    const { ok, status, data } = await postJson(url, {
                        queue: true,
                        name_affix: ' Copy',  // keep leading space
                        slug_suffix: '-copy'
                    });

                    if ((ok || status === 202) && data?.copy_id) {
                        toast('success', data?.message || 'Copy queued.');
                        openCopyModal({ copyId: data.copy_id, sourceUsername: username });
                    } else if (status === 409 && data?.message) {
                        toast('info', data.message);
                    } else {
                        toast('error', data?.message || 'Failed to queue copy.');
                    }
                } catch (e) {
                    console.error(e);
                    toast('error','Network error.');
                } finally {
                    // Do NOT toggle close controls here — keep modal locked until terminal state.
                    $btn.prop('disabled', false).html(old);
                }
            });

        })(jQuery);


        $('#customers-table').on('click', '.js-view-password', function() {
            const btn  = $(this);
            const id   = btn.data('id');
            const url  = btn.data('url');           // fully-resolved route with {customer} filled
            const span = $('#pw-' + id);

            if (!span.hasClass('d-none')) {
                span.addClass('d-none').text('');
                btn.text('View Password');
                return;
            }

            $.get(url, function(res) {
                span.text(res.password).removeClass('d-none');
                btn.hide();
                btn.text('Hide Password');
            }).fail(function(xhr){
                alert('Unable to fetch password (status '+xhr.status+').');
            });
        });





    </script>

@endpush
