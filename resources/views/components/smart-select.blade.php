{{-- resources/views/components/smart-select.blade.php --}}
@props([
    'name' => '',
    'items' => [],
    'selectedId' => null,
    'placeholder' => 'اختر...',
    'emptyLabel' => '',
    'clearable' => true,
])

@php
    $uniqueId = 'ss_' . preg_replace('/[^a-zA-Z0-9]/', '_', $name) . '_' . substr(md5(uniqid('', true)), 0, 6);

    // تطبيع العناصر لتدعم Array أو Model
    $normalizedItems = collect($items)->map(function ($item) {
        if (is_array($item)) {
            return [
                'id'   => (string) ($item['id']   ?? ''),
                'name' => (string) ($item['name'] ?? ''),
            ];
        }
        return [
            'id'   => (string) ($item->id   ?? ''),
            'name' => (string) ($item->name ?? ''),
        ];
    })->values()->all();

    $selectedItem = collect($normalizedItems)->firstWhere('id', (string) $selectedId);
    $displayValue = $selectedItem['name'] ?? '';

    $itemsJson = json_encode($normalizedItems, JSON_UNESCAPED_UNICODE);
    $itemsJson = str_replace('</', '<\/', $itemsJson); // حماية XSS
@endphp

<div class="relative"
     data-smart-select
     data-ss-name="{{ $name }}"
     data-ss-id="{{ $uniqueId }}">

    {{-- Input --}}
    <input type="text"
           data-ss-input
           value="{{ $displayValue }}"
           placeholder="{{ $placeholder }}"
           autocomplete="off"
           spellcheck="false"
           {{ $attributes->merge([
               'class' => 'w-full px-3 py-2.5 pe-9 min-h-[44px] text-sm bg-slate-50 border-2 border-slate-200 rounded-lg focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all'
           ]) }}>

    {{-- Clear Button --}}
    @if($clearable)
        <button type="button"
                data-ss-clear
                class="hidden absolute end-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full hover:bg-slate-200 flex items-center justify-center text-slate-400 hover:text-slate-700 transition z-10"
                title="مسح">
            <i class="fas fa-times text-[10px]"></i>
        </button>
    @endif

    {{-- Hidden Input (form submission) --}}
    <input type="hidden"
           name="{{ $name }}"
           data-ss-hidden
           value="{{ $selectedId ?? '' }}">

    {{-- Dropdown --}}
    <div data-ss-dropdown
         class="hidden absolute z-[100] top-full start-0 end-0 mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
        <div data-ss-list class="py-1"></div>
    </div>

    {{-- Items Data --}}
    <script type="application/json" data-ss-items>{!! $itemsJson !!}</script>

    @if($emptyLabel)
        <span data-ss-empty-label class="hidden">{{ $emptyLabel }}</span>
    @endif
</div>

@once
@push('scripts')
<script>
(function () {
    'use strict';

    if (window.__smartSelectLoaded) return;
    window.__smartSelectLoaded = true;

    class SmartSelect {
        constructor(root) {
            this.root        = root;
            this.input       = root.querySelector('[data-ss-input]');
            this.hidden      = root.querySelector('[data-ss-hidden]');
            this.clearBtn    = root.querySelector('[data-ss-clear]');
            this.dropdown    = root.querySelector('[data-ss-dropdown]');
            this.list        = root.querySelector('[data-ss-list]');
            this.emptyLabelEl = root.querySelector('[data-ss-empty-label]');
            this.emptyLabel  = this.emptyLabelEl ? this.emptyLabelEl.textContent.trim() : '';
            this.highlightedIndex = -1;

            try {
                const raw = root.querySelector('[data-ss-items]').textContent.trim();
                this.items = JSON.parse(raw) || [];
            } catch (e) {
                console.error('SmartSelect: failed to parse items', e);
                this.items = [];
            }

            this.bind();
            this.updateClearBtn();
        }

        bind() {
            this.input.addEventListener('input', () => {
                this.highlightedIndex = -1;
                this.updateClearBtn();
                this.open();
            });
            this.input.addEventListener('focus', () => this.open());
            this.input.addEventListener('keydown', (e) => this.onKeydown(e));
            this.clearBtn?.addEventListener('click', () => this.clear());

            // Click outside
            document.addEventListener('click', (e) => {
                if (!this.root.contains(e.target)) {
                    this.close();
                    // إعادة النص الأصلي إذا لم يتم اختيار صحيح
                    const currentName = this.getSelectedName();
                    if (!this.hidden.value && this.input.value.trim()) {
                        this.input.value = '';
                        this.updateClearBtn();
                    } else if (this.hidden.value && this.input.value !== currentName) {
                        this.input.value = currentName;
                    }
                }
            });
        }

        onKeydown(e) {
            const options = this.list.querySelectorAll('[data-ss-option]');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!options.length) return;
                this.highlightedIndex = (this.highlightedIndex + 1) % options.length;
                this.renderList();
                this.scrollToHighlighted();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!options.length) return;
                this.highlightedIndex = (this.highlightedIndex - 1 + options.length) % options.length;
                this.renderList();
                this.scrollToHighlighted();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (this.highlightedIndex >= 0 && options[this.highlightedIndex]) {
                    const el = options[this.highlightedIndex];
                    this.select(el.dataset.ssId, el.dataset.ssName);
                } else {
                    this.validateOnEnter();
                }
            } else if (e.key === 'Escape') {
                e.preventDefault();
                this.close();
                this.input.blur();
            }
        }

        validateOnEnter() {
            const val = this.input.value.trim();

            if (!val || val === this.emptyLabel) {
                this.clear();
                return;
            }

            const match = this.items.find(i => i.name === val);
            if (match) {
                this.select(match.id, match.name);
            } else {
                this.fireWarning('اختر من القائمة');
                this.input.value = this.getSelectedName() || '';
                this.updateClearBtn();
            }
        }

        scrollToHighlighted() {
            const options = this.list.querySelectorAll('[data-ss-option]');
            options[this.highlightedIndex]?.scrollIntoView({ block: 'nearest' });
        }

        open() {
            this.dropdown.classList.remove('hidden');
            this.renderList();
        }

        close() {
            this.dropdown.classList.add('hidden');
            this.highlightedIndex = -1;
        }

        renderList() {
            const term = this.input.value.trim().toLowerCase();
            let filtered = this.items.filter(i => i.name.toLowerCase().includes(term));

            // إضافة خيار "الكل" (فقط عند عدم البحث)
            const options = [];
            if (this.emptyLabel && !term) {
                options.push({ id: '', name: this.emptyLabel, isClear: true });
            }
            options.push(...filtered);

            if (!options.length) {
                this.list.innerHTML = `
                    <div class="px-4 py-3 text-center text-sm text-slate-500">
                        <i class="fas fa-search text-slate-300 mb-2 block text-lg"></i>
                        لا توجد نتائج
                    </div>`;
                return;
            }

            this.list.innerHTML = options.map((item, idx) => {
                const isHighlighted = idx === this.highlightedIndex;
                const isCurrent = String(item.id) === String(this.hidden.value);
                const itemClass = item.isClear
                    ? 'text-slate-500 italic'
                    : (isHighlighted ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-700');
                
                const checkIcon = isCurrent
                    ? '<i class="fas fa-check text-emerald-500 text-xs"></i>'
                    : `<i class="fas fa-check text-emerald-500 text-xs opacity-0 ${isHighlighted ? 'opacity-100' : ''}"></i>`;

                return `
                    <div data-ss-option
                         data-ss-id="${this.escapeAttr(item.id)}"
                         data-ss-name="${this.escapeAttr(item.name)}"
                         class="px-4 py-2.5 text-sm cursor-pointer flex items-center justify-between transition-colors ${itemClass}">
                        <span>${this.escapeHtml(item.name)}</span>
                        ${checkIcon}
                    </div>
                `;
            }).join('');

            this.list.querySelectorAll('[data-ss-option]').forEach(el => {
                el.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    this.select(el.dataset.ssId, el.dataset.ssName);
                });
            });
        }

        select(id, name) {
            const prevId = this.hidden.value;
            this.input.value = name;
            this.hidden.value = id;
            this.updateClearBtn();
            this.close();

            if (String(prevId) !== String(id)) {
                this.emit(id, name);
            }
        }

        clear() {
            const prevId = this.hidden.value;
            this.input.value = '';
            this.hidden.value = '';
            this.updateClearBtn();
            this.close();

            if (prevId) this.emit('', '');
        }

        getSelectedName() {
            const found = this.items.find(i => String(i.id) === String(this.hidden.value));
            return found ? found.name : '';
        }

        updateClearBtn() {
            if (!this.clearBtn) return;
            this.clearBtn.classList.toggle('hidden', !this.input.value.trim());
        }

 emit(id, name) {

    this.hidden.dispatchEvent(
        new Event('change', { bubbles: true })
    );

    this.root.dispatchEvent(
        new CustomEvent('smartselect:change', {
            bubbles: true,
            detail: {
                id,
                name,
                field: this.root.dataset.ssName,
                instance: this,
            },
        })
    );

}

        fireWarning(message) {
            this.root.dispatchEvent(new CustomEvent('smartselect:warning', {
                bubbles: true,
                detail: { message },
            }));
        }

        escapeHtml(s) {
            return String(s ?? '').replace(/[&<>"']/g, m => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[m]));
        }

        escapeAttr(s) {
            return String(s ?? '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
        }
    }

    function initSmartSelects() {
        document.querySelectorAll('[data-smart-select]:not([data-ss-init])').forEach(root => {
            root.setAttribute('data-ss-init', '1');
            root._smartSelect = new SmartSelect(root);
        });
    }

    window.initSmartSelects = initSmartSelects;
    window.SmartSelect = SmartSelect;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSmartSelects);
    } else {
        initSmartSelects();
    }
})();
</script>
@endpush
@endonce