{{-- Shared inline behaviors, bound unobtrusively so no on*= attributes are
     needed (CSP blocks inline event handlers). --}}
<script nonce="{{ \App\Support\Csp::nonce() }}">
    (function () {
        if (window.__appBehaviorsBound) return;
        window.__appBehaviorsBound = true;

        // data-confirm on a <form> or a submit <button>: ask before acting.
        function confirmMessage(el) {
            var node = el;
            while (node) {
                if (node.getAttribute && node.getAttribute('data-confirm')) {
                    return node.getAttribute('data-confirm');
                }
                node = node.parentElement;
            }
            return null;
        }

        document.addEventListener('submit', function (e) {
            var message = confirmMessage(e.target);
            if (message !== null && !window.confirm(message)) {
                e.preventDefault();
            }
        });

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-confirm]');
            if (btn && btn.form) {
                var message = confirmMessage(btn);
                if (message !== null && !window.confirm(message)) {
                    e.preventDefault();
                }
            }
        });

        // data-autosubmit on a <select>: submit its form when changed.
        document.addEventListener('change', function (e) {
            var select = e.target.closest('select[data-autosubmit]');
            if (select && select.form) {
                select.form.submit();
            }
        });
    })();
</script>
