@once

<style>
    /* =========================================
       GLOBAL LOADER SYSTEM
    ========================================= */

    .global-loader {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* Spinner */

    .global-spinner {
        width: 19px;
        height: 19px;
        border: 3px solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: global-spin .7s linear infinite;
        flex-shrink: 0;
    }

    @keyframes global-spin {
        to {
            transform: rotate(360deg);
        }
    }

    /* Loading colors */

    [data-loading-color="success"] {
        --loader-color: #16a34a;
    }

    [data-loading-color="primary"] {
        --loader-color: #2563eb;
    }

    [data-loading-color="danger"] {
        --loader-color: #dc2626;
    }

    [data-loading-color="search"] {
        --loader-color: #7c3aed;
    }

    [data-loading-color="cart"] {
        --loader-color: #ea580c;
    }

    [data-loading-color="favorite"] {
        --loader-color: #ec4899;
    }

    [data-loading-color="warning"] {
        --loader-color: #d97706;
    }

    [data-loading-color="secondary"] {
        --loader-color: #64748b;
    }

    .global-spinner {
        color: var(--loader-color, currentColor);
    }

    /* Button loading */

    button.is-loading {
        cursor: wait !important;
        pointer-events: none;
        opacity: .85;
    }

    /* Accessibility */

    @media (prefers-reduced-motion: reduce) {
        .global-spinner {
            animation-duration: 2s;
        }
    }
</style>

<script>
(function (window, document) {

    'use strict';

    if (window.GlobalLoader) return;

    const originalContent = new WeakMap();

    /* =========================================
       START LOADING
    ========================================= */

    function start(button) {

        if (
            !button ||
            !(button instanceof HTMLElement) ||
            button.disabled ||
            originalContent.has(button)
        ) {
            return false;
        }

        originalContent.set(button, {
            html: button.innerHTML,
            disabled: button.disabled
        });

        const color = button.dataset.loadingColor || 'secondary';

        const loader = document.createElement('span');
        loader.className = 'global-loader';
        loader.dataset.loadingColor = color;
        loader.setAttribute('aria-hidden', 'true');

        const spinner = document.createElement('span');
        spinner.className = 'global-spinner';

        loader.appendChild(spinner);

        button.disabled = true;
        button.classList.add('is-loading');
        button.setAttribute('aria-busy', 'true');

        button.replaceChildren(loader);

        return true;
    }

    /* =========================================
       STOP LOADING
    ========================================= */

    function stop(button) {

        if (!button || !(button instanceof HTMLElement)) {
            return;
        }

        const original = originalContent.get(button);

        if (!original) return;

        button.innerHTML = original.html;
        button.disabled = original.disabled;

        button.classList.remove('is-loading');
        button.removeAttribute('aria-busy');

        originalContent.delete(button);
    }

    /* =========================================
       FORM SUBMIT
    ========================================= */

    document.addEventListener('submit', function (event) {

        const form = event.target;

        if (!(form instanceof HTMLFormElement)) return;

        const button = event.submitter;

        if (!button || !button.hasAttribute('data-loading')) return;

        start(button);

    }, true);

    /* =========================================
       AJAX / FETCH
    ========================================= */

    async function run(button, callback) {

        if (!start(button)) return;

        try {

            return await callback();

        } finally {

            stop(button);

        }
    }

    /* =========================================
       LIVEWIRE INTEGRATION
       يعتمد على wire:loading الأصلي
    ========================================= */

    function initLivewire() {

        document.querySelectorAll('[data-global-livewire]').forEach(button => {

            if (button.querySelector('.global-livewire-loader')) return;

            const color = button.dataset.loadingColor || 'secondary';

            const spinner = document.createElement('span');

            spinner.className = 'global-spinner';
            spinner.dataset.loadingColor = color;

            const loader = document.createElement('span');

            loader.className = 'global-loader global-livewire-loader';
            loader.setAttribute('aria-hidden', 'true');
            loader.appendChild(spinner);

            button.appendChild(loader);

        });

    }

    document.addEventListener('DOMContentLoaded', initLivewire);

    document.addEventListener('livewire:navigated', initLivewire);

    /* =========================================
       PUBLIC API
    ========================================= */

    window.GlobalLoader = {

        start: start,

        stop: stop,

        run: run

    };

    /* =========================================
       RESTORE AFTER BROWSER BACK
    ========================================= */

    window.addEventListener('pageshow', function () {

        document.querySelectorAll('.is-loading').forEach(stop);

    });

})(window, document);
</script>

@endonce