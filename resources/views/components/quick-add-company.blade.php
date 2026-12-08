@props(['label' => null, 'buttonClass' => null])

@php
    $label = $label ?: __('Quick add');
    $field = 'w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-amber-100 focus:border-[#b8893b] outline-none';
@endphp

{{-- Trigger: drop this component anywhere on a page that needs the quick-add button. --}}
<button type="button" data-quick-add-company
    class="{{ $buttonClass ?: 'inline-flex items-center gap-1 text-xs font-semibold text-[#6d4c2f] hover:underline' }}">
    <span class="material-symbols-outlined text-base leading-none">add_circle</span>
    {{ $label }}
</button>

@once
    {{--
        The modal itself, rendered once per page and reused by every trigger.
        It opens from the top, needs only the customer name, and answers with a
        "company:added" event (detail: {id, name, created}) so the page can pick
        the new customer up without a reload. Open it from JS with
        QuickAddCompany.open().
    --}}
    <div id="quick-add-company" class="hidden fixed inset-0 z-[70]" data-quick-add-company-modal>
        <div class="absolute inset-0 bg-slate-900/40" data-quick-add-close></div>
        <div class="relative mx-auto w-full max-w-lg px-3" data-quick-add-panel
            style="transform:translateY(-110%);transition:transform .28s cubic-bezier(.22,1,.36,1)">
            <div class="mt-4 rounded-2xl bg-white shadow-2xl border border-slate-100 overflow-hidden">
                <div class="flex items-start justify-between gap-3 px-4 py-3 border-b border-slate-100" style="background:linear-gradient(180deg,#fdfaf5,#ffffff)">
                    <div>
                        <h2 class="font-semibold text-slate-800 text-sm">{{ __('Add a customer') }}</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ __('Only the name is required. The rest can be completed later.') }}</p>
                    </div>
                    <button type="button" data-quick-add-close class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="{{ __('Close') }}">
                        <span class="material-symbols-outlined text-lg leading-none">close</span>
                    </button>
                </div>

                <div class="px-4 py-4" data-quick-add-form>
                    <input type="hidden" data-quick-token value="{{ csrf_token() }}">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('Company name') }} <span class="text-red-500">*</span></label>
                            <input type="text" data-quick-field="name" maxlength="255" autocomplete="off" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('Contact Person') }}</label>
                            <input type="text" data-quick-field="contact_name" maxlength="255" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('Phone') }}</label>
                            <input type="tel" data-quick-field="contact_phone" dir="ltr" maxlength="60" class="{{ $field }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-semibold text-slate-500 mb-1">{{ __('Email') }}</label>
                            <input type="email" data-quick-field="contact_email" dir="ltr" maxlength="255" class="{{ $field }}">
                        </div>
                    </div>
                    <p class="hidden text-xs text-red-600 mt-2" data-quick-add-error></p>
                    <div class="flex items-center justify-end gap-2 mt-4">
                        <button type="button" data-quick-add-close class="text-sm text-slate-500 px-3 py-2 rounded-xl hover:bg-slate-50">{{ __('Cancel') }}</button>
                        <button type="button" data-quick-add-save class="bg-[#6d4c2f] text-white text-sm font-semibold px-4 py-2 rounded-xl hover:bg-[#5a3d24] transition-colors">{{ __('Save customer') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var modal = document.querySelector('[data-quick-add-company-modal]');
        if (!modal || window.QuickAddCompany) return;

        // A parent with a backdrop filter or transform would trap the fixed panel,
        // so the modal always lives directly on the body.
        if (modal.parentElement !== document.body) document.body.appendChild(modal);

        var panel = modal.querySelector('[data-quick-add-panel]');
        var box = modal.querySelector('[data-quick-add-form]');
        var error = modal.querySelector('[data-quick-add-error]');
        var nameInput = box.querySelector('[data-quick-field="name"]');
        var saveButton = modal.querySelector('[data-quick-add-save]');
        var url = @json(route('admin.companies.quick-store'));
        var lastAdded = null;
        var opener = null;

        function showError(message) {
            error.textContent = message || @json(__('Could not save the customer.'));
            error.classList.remove('hidden');
        }

        function open(trigger) {
            opener = trigger || null;
            error.classList.add('hidden');
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(function () { panel.style.transform = 'translateY(0)'; });
            setTimeout(function () { nameInput.focus(); }, 180);
        }

        function close() {
            panel.style.transform = 'translateY(-110%)';
            document.body.style.overflow = '';
            setTimeout(function () { modal.classList.add('hidden'); }, 260);
            if (opener && typeof opener.focus === 'function') opener.focus();
        }

        function save() {
            if (!nameInput.value.trim()) {
                showError(@json(__('Type the customer name first.')));
                nameInput.focus();
                return;
            }
            var body = new FormData();
            box.querySelectorAll('[data-quick-field]').forEach(function (input) { body.append(input.dataset.quickField, input.value); });
            body.append('_token', box.querySelector('[data-quick-token]').value);
            saveButton.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': box.querySelector('[data-quick-token]').value, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: body
            }).then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (payload) {
                    if (!response.ok) {
                        var first = payload && payload.errors ? Object.values(payload.errors)[0] : null;
                        throw new Error(Array.isArray(first) ? first[0] : (payload.message || ''));
                    }
                    return payload;
                });
            }).then(function (payload) {
                lastAdded = payload;
                box.querySelectorAll('[data-quick-field]').forEach(function (input) { input.value = ''; });
                close();
                document.dispatchEvent(new CustomEvent('company:added', { detail: payload }));
            }).catch(function (problem) {
                showError(problem.message);
            }).finally(function () {
                saveButton.disabled = false;
            });
        }

        document.querySelectorAll('[data-quick-add-company]').forEach(function (button) {
            button.addEventListener('click', function () { open(button); });
        });
        modal.querySelectorAll('[data-quick-add-close]').forEach(function (element) {
            element.addEventListener('click', close);
        });
        saveButton.addEventListener('click', save);
        box.querySelectorAll('[data-quick-field="name"]').forEach(function (input) {
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') { event.preventDefault(); save(); }
            });
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
        });

        window.QuickAddCompany = {
            open: function () { open(null); },
            close: close,
            lastAdded: function () { return lastAdded; }
        };
    })();
    </script>
@endonce
