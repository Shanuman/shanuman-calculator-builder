(function () {
    document.addEventListener('DOMContentLoaded', function () {
        document.addEventListener('click', function (e) {
            if (!e.target) {
                return;
            }
            if (e.target.classList.contains('shancb-remove-row')) {
                var tr = e.target.closest('tr');
                if (tr) {
                    tr.remove();
                }
                return;
            }
            if (e.target.classList.contains('shancb-shortcode-chip')) {
                var chip = e.target;
                var code = chip.getAttribute('data-shancb-code');
                if (!code) {
                    return;
                }
                var orig = chip.textContent;
                var showChipCopied = function () {
                    chip.textContent = 'Copied!';
                    setTimeout(function () { chip.textContent = orig; }, 1300);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code).then(showChipCopied);
                }
            }
        });

        var addInputBtn = document.querySelector('.shancb-add-input');
        if (addInputBtn) {
            addInputBtn.addEventListener('click', function () {
                var tbody = document.querySelector('#shancb-inputs-table tbody');
                if (!tbody) return;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><input type="hidden" name="shancb_in_type[]" value="field"><strong>Input</strong></td>' +
                    '<td><input type="text" name="shancb_in_key[]" value="" placeholder="e.g. weight" required></td>' +
                    '<td><input type="text" name="shancb_in_label[]" value="" placeholder="e.g. Weight" required></td>' +
                    '<td><input type="text" name="shancb_in_unit[]" value="" placeholder="g"></td>' +
                    '<td><input type="number" step="any" name="shancb_in_default[]" value="0"></td>' +
                    '<td><button type="button" class="button shancb-remove-row">Remove</button></td>';
                tbody.appendChild(tr);
            });
        }

        var addInputHeadingBtn = document.querySelector('.shancb-add-input-heading');
        if (addInputHeadingBtn) {
            addInputHeadingBtn.addEventListener('click', function () {
                var tbody = document.querySelector('#shancb-inputs-table tbody');
                if (!tbody) return;
                var tr = document.createElement('tr');
                tr.className = 'shancb-heading-row';
                tr.innerHTML =
                    '<td><input type="hidden" name="shancb_in_type[]" value="heading"><strong>Heading</strong></td>' +
                    '<td colspan="4">' +
                        '<input type="hidden" name="shancb_in_key[]" value="">' +
                        '<input type="text" name="shancb_in_label[]" value="" placeholder="Section heading text..." required>' +
                        '<input type="hidden" name="shancb_in_unit[]" value="">' +
                        '<input type="hidden" name="shancb_in_default[]" value="0">' +
                    '</td>' +
                    '<td><button type="button" class="button shancb-remove-row">Remove</button></td>';
                tbody.appendChild(tr);
            });
        }

        var addOutputBtn = document.querySelector('.shancb-add-output');
        if (addOutputBtn) {
            addOutputBtn.addEventListener('click', function () {
                var tbody = document.querySelector('#shancb-outputs-table tbody');
                if (!tbody) return;
                var tr = document.createElement('tr');
                tr.innerHTML =
                    '<td><input type="hidden" name="shancb_out_type[]" value="output"><strong>Output</strong></td>' +
                    '<td><input type="text" name="shancb_out_key[]" value="" placeholder="e.g. units" required></td>' +
                    '<td><input type="text" name="shancb_out_label[]" value="" placeholder="e.g. Units Needed" required></td>' +
                    '<td><input type="text" name="shancb_out_formula[]" value="" placeholder="round(volume / 50)" required></td>' +
                    '<td><input type="url" name="shancb_out_url[]" value="" placeholder="https://..."></td>' +
                    '<td><input type="number" min="0" max="6" name="shancb_out_decimals[]" value="0"></td>' +
                    '<td><button type="button" class="button shancb-remove-row">Remove</button></td>';
                tbody.appendChild(tr);
            });
        }

        var addOutputHeadingBtn = document.querySelector('.shancb-add-output-heading');
        if (addOutputHeadingBtn) {
            addOutputHeadingBtn.addEventListener('click', function () {
                var tbody = document.querySelector('#shancb-outputs-table tbody');
                if (!tbody) return;
                var tr = document.createElement('tr');
                tr.className = 'shancb-heading-row';
                tr.innerHTML =
                    '<td><input type="hidden" name="shancb_out_type[]" value="heading"><strong>Heading</strong></td>' +
                    '<td colspan="5">' +
                        '<input type="hidden" name="shancb_out_key[]" value="">' +
                        '<input type="text" name="shancb_out_label[]" value="" placeholder="Section heading text..." required>' +
                        '<input type="hidden" name="shancb_out_formula[]" value="">' +
                        '<input type="hidden" name="shancb_out_url[]" value="">' +
                        '<input type="hidden" name="shancb_out_decimals[]" value="0">' +
                    '</td>' +
                    '<td><button type="button" class="button shancb-remove-row">Remove</button></td>';
                tbody.appendChild(tr);
            });
        }

        // Live-sync Embed Shortcode input when "Show Calculator Title" is toggled
        var showTitleCb    = document.getElementById('shancb_show_title');
        var shortcodeInput = document.getElementById('shancb-embed-shortcode-input');
        var copyBtn        = document.getElementById('shancb-copy-shortcode-btn');

        function syncShortcodeValue() {
            if (!shortcodeInput) return;
            var postId = shortcodeInput.getAttribute('data-post-id');
            if (!postId) return;
            var includeTitle = showTitleCb && showTitleCb.checked;
            shortcodeInput.value = includeTitle
                ? '[shanuman_calculator id="' + postId + '" show_title="true"]'
                : '[shanuman_calculator id="' + postId + '"]';
        }

        if (shortcodeInput) {
            shortcodeInput.addEventListener('click', function () {
                shortcodeInput.select();
            });
        }

        if (showTitleCb && shortcodeInput) {
            showTitleCb.addEventListener('change', syncShortcodeValue);
            syncShortcodeValue();
        }

        if (copyBtn && shortcodeInput) {
            copyBtn.addEventListener('click', function () {
                shortcodeInput.select();
                var text = shortcodeInput.value;
                var orig = copyBtn.textContent;
                var showCopied = function () {
                    copyBtn.textContent = 'Copied!';
                    setTimeout(function () { copyBtn.textContent = orig; }, 1300);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(showCopied, function () {
                        document.execCommand('copy');
                        showCopied();
                    });
                } else {
                    document.execCommand('copy');
                    showCopied();
                }
            });
        }
    });
})();
