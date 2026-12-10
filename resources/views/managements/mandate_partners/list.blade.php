@extends('layouts.master')
@section('content')
@php
    $inputCls = 'w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors';
    $labelCls = 'block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-1.5';
    $editPayload = $partners->mapWithKeys(fn ($p) => [$p->uuid => [
        'name'                         => $p->name,
        'abbreviation'                 => $p->abbreviation,
        'student_max_cash_loan_amount' => (float) $p->student_max_cash_loan_amount,
        'intern_max_cash_loan_amount'  => (float) $p->intern_max_cash_loan_amount,
        'status'                       => $p->status,
        'logo_url'                     => $p->logo_url,
    ]]);
@endphp
<div class="page-wrapper" style="background-color:#f1f5f9;">
    <div class="page-content">

        {{-- Breadcrumb --}}
        <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-5">
            <div class="breadcrumb-title pe-3">
                <span class="text-lg font-bold text-slate-700">Mandate Partners</span>
            </div>
            <div class="ps-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 p-0">
                        <li class="breadcrumb-item"><a href="{{ route('settings.index') }}" class="text-slate-400"><i class="bx bx-cog"></i></a></li>
                        <li class="breadcrumb-item"><a href="{{ route('settings.index') }}" class="text-slate-400">Settings</a></li>
                        <li class="breadcrumb-item active text-slate-500" aria-current="page">Mandate Partners</li>
                    </ol>
                </nav>
            </div>
            <div class="ms-auto flex items-center gap-3">
                <span class="inline-flex items-center bg-emerald-100 text-emerald-700 text-xs font-semibold px-3 py-1.5 rounded-full">
                    {{ $partners->count() }} {{ Str::plural('Partner', $partners->count()) }}
                </span>
                @can('create mandate partners')
                <button type="button" id="add_partner_btn" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors">
                    <i class="bx bx-plus"></i> Add Mandate Partner
                </button>
                @endcan
            </div>
        </div>

        {{-- Main Card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="bg-gradient-to-r from-slate-800 to-slate-900 px-6 py-4 flex items-center gap-3">
                <div class="w-9 h-9 bg-white/10 rounded-lg flex items-center justify-center">
                    <i class="bx bx-buildings text-white text-xl"></i>
                </div>
                <h6 class="text-sm font-semibold uppercase tracking-wider text-white mb-0">Mandate Partners</h6>
            </div>
            <div class="p-6">
                <div class="table-responsive">
                    <table id="mandate_partners_table" class="table w-full" style="width:100%">
                        <thead>
                            <tr class="bg-slate-100 text-slate-600">
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">#</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Partner</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Student Max Cash Loan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Intern Max Cash Loan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Created</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider whitespace-nowrap">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse ($partners as $partner)
                            <tr class="border-t border-slate-100 hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-sm font-medium text-slate-700 whitespace-nowrap">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($partner->logo_url)
                                            <a href="{{ $partner->logo_url }}" target="_blank">
                                                <img src="{{ $partner->logo_url }}" alt="{{ $partner->name }}" class="w-10 h-10 rounded-lg object-contain border border-slate-200 bg-white">
                                            </a>
                                        @else
                                            <div class="w-10 h-10 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center text-sm font-bold shrink-0">
                                                {{ Str::upper(Str::substr($partner->abbreviation ?: $partner->name, 0, 4)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="text-sm font-semibold text-slate-800">{{ $partner->name }}</div>
                                            @if ($partner->abbreviation)
                                                <div class="text-xs text-slate-400">{{ $partner->abbreviation }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm font-semibold text-slate-800 whitespace-nowrap">TZS {{ number_format($partner->student_max_cash_loan_amount) }}</td>
                                <td class="px-4 py-3 text-sm font-semibold text-slate-800 whitespace-nowrap">TZS {{ number_format($partner->intern_max_cash_loan_amount) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($partner->status)
                                        <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">Active</span>
                                    @else
                                        <span class="inline-flex items-center text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-200 text-slate-600">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-500 whitespace-nowrap">{{ $partner->created_at?->format('d M Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex gap-1">
                                        @can('edit mandate partners')
                                        <button type="button" class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors edit-btn"
                                                data-uuid="{{ $partner->uuid }}" title="Edit">
                                            <i class="bx bx-edit text-sm"></i>
                                        </button>
                                        @endcan
                                        @can('change mandate partners status')
                                        <button type="button" class="inline-flex items-center justify-center w-8 h-8 {{ $partner->status ? 'bg-amber-500 hover:bg-amber-600' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white rounded-lg transition-colors status-btn"
                                                data-uuid="{{ $partner->uuid }}" data-name="{{ $partner->name }}" data-active="{{ $partner->status ? 1 : 0 }}"
                                                title="{{ $partner->status ? 'Deactivate' : 'Activate' }}">
                                            <i class="bx {{ $partner->status ? 'bx-pause' : 'bx-play' }} text-sm"></i>
                                        </button>
                                        @endcan
                                        @can('delete mandate partners')
                                        <button type="button" class="inline-flex items-center justify-center w-8 h-8 bg-red-500 hover:bg-red-600 text-white rounded-lg transition-colors delete-btn"
                                                data-uuid="{{ $partner->uuid }}" data-name="{{ $partner->name }}" title="Delete">
                                            <i class="bx bx-trash text-sm"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">
                                    <i class="bx bx-buildings text-3xl block mb-2"></i>
                                    No mandate partners yet. Click <strong>Add Mandate Partner</strong> to create one.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ════════ Create / Edit Modal ════════ --}}
<div class="modal fade" id="partnerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-xl rounded-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-blue-700 to-blue-900 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center">
                        <i class="bx bx-buildings text-white text-lg"></i>
                    </div>
                    <h5 class="text-white font-semibold text-base mb-0" id="partner_modal_title">Add Mandate Partner</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-6">
                <form method="POST" id="partner_form" enctype="multipart/form-data"
                      data-store-url="{{ route('mandate-partners.store') }}"
                      data-update-url="{{ route('mandate-partners.update', ['mandatePartner' => '__UUID__']) }}">
                    @csrf
                    <input type="hidden" name="_method" id="form_method" value="POST">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="{{ $labelCls }}">Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" class="{{ $inputCls }}" placeholder="e.g. CRDB Bank PLC" required>
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Abbreviation <span class="text-red-500">*</span></label>
                            <input type="text" name="abbreviation" class="{{ $inputCls }} uppercase" placeholder="e.g. CRDB, NMB" maxlength="20" required>
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Student Max Cash Loan (TZS) <span class="text-red-500">*</span></label>
                            <input type="number" name="student_max_cash_loan_amount" class="{{ $inputCls }}" min="0" step="0.01" required>
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Intern Max Cash Loan (TZS) <span class="text-red-500">*</span></label>
                            <input type="number" name="intern_max_cash_loan_amount" class="{{ $inputCls }}" min="0" step="0.01" required>
                        </div>
                        <div>
                            <label class="{{ $labelCls }}">Logo <span class="normal-case font-normal text-slate-400">(JPG, PNG, WEBP - max 2MB)</span></label>
                            <input type="file" name="logo" id="partner_logo" class="{{ $inputCls }}" accept=".jpg,.jpeg,.png,.webp">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-600 mt-2 d-none" id="remove_logo_wrap">
                                <input type="hidden" name="remove_logo" value="0">
                                <input type="checkbox" name="remove_logo" value="1" class="form-check-input" id="remove_logo"> Remove current logo
                            </label>
                        </div>
                        <div class="flex items-center gap-4">
                            <img id="logo_preview" src="" alt="Logo preview" class="w-20 h-20 rounded-lg object-contain border border-slate-200 bg-white d-none">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                                <input type="hidden" name="status" value="0">
                                <input type="checkbox" name="status" value="1" class="form-check-input" id="partner_status" checked> Active
                            </label>
                        </div>
                    </div>

                    <div id="partner_alert" class="mt-4"></div>

                    <div class="flex justify-end gap-2 mt-5 pt-4 border-t border-slate-100">
                        <button type="button" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium px-4 py-2 rounded-lg transition-colors" data-bs-dismiss="modal">
                            <i class="bx bx-x"></i> Cancel
                        </button>
                        <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg transition-colors" id="partner_submit_btn">
                            <i class="bx bx-save"></i> Save Partner
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    function init() {
        const csrfToken   = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const partners    = @json($editPayload);
        const form        = document.getElementById('partner_form');
        const modal       = bootstrap.Modal.getOrCreateInstance(document.getElementById('partnerModal'));
        const alertDiv    = document.getElementById('partner_alert');
        const submitBtn   = document.getElementById('partner_submit_btn');
        const logoInput   = document.getElementById('partner_logo');
        const preview     = document.getElementById('logo_preview');
        const removeWrap  = document.getElementById('remove_logo_wrap');
        const removeLogo  = document.getElementById('remove_logo');
        const idleLabel   = '<i class="bx bx-save"></i> Save Partner';
        const defaults    = { name: '', abbreviation: '', student_max_cash_loan_amount: '', intern_max_cash_loan_amount: '', status: true, logo_url: null };
        let currentLogo   = null;

        try {
            if (window.jQuery && jQuery.fn && jQuery.fn.DataTable && !jQuery.fn.DataTable.isDataTable('#mandate_partners_table')) {
                jQuery('#mandate_partners_table').DataTable();
            }
        } catch (e) { console.warn('[MandatePartners] DataTable init skipped:', e.message); }

        function showPreview(src) {
            preview.src = src || '';
            preview.classList.toggle('d-none', !src);
        }

        function fill(values) {
            form.querySelector('[name="name"]').value = values.name ?? '';
            form.querySelector('[name="abbreviation"]').value = values.abbreviation ?? '';
            form.querySelector('[name="student_max_cash_loan_amount"]').value = values.student_max_cash_loan_amount ?? '';
            form.querySelector('[name="intern_max_cash_loan_amount"]').value = values.intern_max_cash_loan_amount ?? '';
            document.getElementById('partner_status').checked = !!values.status;
            logoInput.value = '';
            removeLogo.checked = false;
            currentLogo = values.logo_url || null;
            removeWrap.classList.toggle('d-none', !currentLogo);
            showPreview(currentLogo);
        }

        logoInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                removeLogo.checked = false;
                showPreview(URL.createObjectURL(file));
            } else {
                showPreview(currentLogo);
            }
        });

        removeLogo.addEventListener('change', function () {
            showPreview(this.checked ? null : currentLogo);
        });

        document.getElementById('add_partner_btn')?.addEventListener('click', function () {
            form.action = form.dataset.storeUrl;
            document.getElementById('form_method').value = 'POST';
            document.getElementById('partner_modal_title').textContent = 'Add Mandate Partner';
            alertDiv.innerHTML = '';
            fill(defaults);
            modal.show();
        });

        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const uuid = this.dataset.uuid;
                form.action = form.dataset.updateUrl.replace('__UUID__', uuid);
                document.getElementById('form_method').value = 'PUT';
                document.getElementById('partner_modal_title').textContent = 'Update Mandate Partner';
                alertDiv.innerHTML = '';
                fill(Object.assign({}, defaults, partners[uuid] || {}));
                modal.show();
            });
        });

        async function send(url, options) {
            const response = await fetch(url, Object.assign({
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }, options));
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error(`Server returned ${response.status}. Check the Network tab.`);
            }
            const data = await response.json();
            if (response.status === 422 && data.errors) {
                throw new Error(Object.values(data.errors).flat().join('<br>'));
            }
            if (response.status === 419) throw new Error('Session expired. Please reload the page.');
            if (!response.ok || data.success === false) throw new Error(data.debug || data.message || 'An error occurred');
            return data;
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            submitBtn.innerHTML = '<i class="bx bx-loader bx-spin me-1"></i> Saving...';
            submitBtn.disabled = true;
            alertDiv.innerHTML = '';
            try {
                const data = await send(form.action, { method: 'POST', body: new FormData(form) });
                alertDiv.innerHTML = `<div class="alert alert-success"><i class="bx bx-check-circle me-2"></i>${data.message}</div>`;
                setTimeout(() => location.reload(), 800);
            } catch (err) {
                alertDiv.innerHTML = `<div class="alert alert-danger"><i class="bx bx-error-circle me-2"></i>${err.message}</div>`;
            } finally {
                submitBtn.innerHTML = idleLabel;
                submitBtn.disabled = false;
            }
        });

        const baseUrl = "{{ url('settings/mandate-partners') }}/";

        function notify(msg, type) {
            if (window.$ && $.notify) { $.notify(msg, type); } else { alert(msg); }
        }

        document.querySelectorAll('.status-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const { uuid, name, active } = this.dataset;
                const verb = active === '1' ? 'Deactivate' : 'Activate';
                swal({
                    title: `${verb} Mandate Partner`,
                    text: `${verb} "${name}"?`,
                    type: 'warning', showCancelButton: true, confirmButtonText: `Yes, ${verb}`, cancelButtonText: 'Cancel'
                }, function () {
                    send(baseUrl + uuid + '/status', { method: 'POST' })
                        .then(d => { notify(d.message, 'success'); setTimeout(() => location.reload(), 500); })
                        .catch(err => notify(err.message, 'error'));
                });
            });
        });

        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const { uuid, name } = this.dataset;
                swal({
                    title: 'Delete Mandate Partner',
                    text: `Are you sure you want to delete "${name}"?`,
                    type: 'warning', showCancelButton: true, confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Yes, Delete', cancelButtonText: 'Cancel'
                }, function () {
                    send(baseUrl + uuid, { method: 'DELETE' })
                        .then(d => { notify(d.message, 'success'); setTimeout(() => location.reload(), 500); })
                        .catch(err => notify(err.message, 'error'));
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
@endpush
