(function () {
    /**
     * Safe recursive-descent math expression evaluator (no eval / no Function).
     * Supports: + - * / ^ ( ), numbers, variable keys, and round/ceil/floor/min/max/abs/pow/sqrt.
     */
    function tokenize(expr) {
        var tokens = [];
        var i = 0;
        var len = expr.length;
        while (i < len) {
            var ch = expr[i];
            if (/\s/.test(ch)) {
                i++;
                continue;
            }
            if (/[0-9.]/.test(ch)) {
                var num = '';
                while (i < len && /[0-9.]/.test(expr[i])) {
                    num += expr[i++];
                }
                tokens.push({ type: 'num', value: parseFloat(num) || 0 });
                continue;
            }
            if (/[a-zA-Z_]/.test(ch)) {
                var id = '';
                while (i < len && /[a-zA-Z0-9_]/.test(expr[i])) {
                    id += expr[i++];
                }
                tokens.push({ type: 'id', value: id });
                continue;
            }
            if ('+-*/^(),'.indexOf(ch) !== -1) {
                tokens.push({ type: 'op', value: ch });
                i++;
                continue;
            }
            i++;
        }
        return tokens;
    }

    function evaluateFormula(expr, vars) {
        var tokens = tokenize(expr);
        var pos = 0;

        function peek() {
            return tokens[pos] || null;
        }
        function consume() {
            return tokens[pos++] || null;
        }

        function parseExpr() {
            var left = parseTerm();
            while (peek() && peek().type === 'op' && (peek().value === '+' || peek().value === '-')) {
                var op = consume().value;
                var right = parseTerm();
                left = op === '+' ? left + right : left - right;
            }
            return left;
        }

        function parseTerm() {
            var left = parsePower();
            while (peek() && peek().type === 'op' && (peek().value === '*' || peek().value === '/')) {
                var op = consume().value;
                var right = parsePower();
                left = op === '*' ? left * right : (right === 0 ? 0 : left / right);
            }
            return left;
        }

        function parsePower() {
            var base = parseUnary();
            if (peek() && peek().type === 'op' && peek().value === '^') {
                consume();
                return Math.pow(base, parsePower());
            }
            return base;
        }

        function parseUnary() {
            if (peek() && peek().type === 'op' && (peek().value === '+' || peek().value === '-')) {
                var op = consume().value;
                var val = parseUnary();
                return op === '-' ? -val : val;
            }
            return parsePrimary();
        }

        function parsePrimary() {
            var tok = peek();
            if (!tok) return 0;

            if (tok.type === 'num') {
                consume();
                return tok.value;
            }

            if (tok.type === 'id') {
                consume();
                if (peek() && peek().type === 'op' && peek().value === '(') {
                    consume();
                    var args = [];
                    if (!peek() || peek().value !== ')') {
                        args.push(parseExpr());
                        while (peek() && peek().type === 'op' && peek().value === ',') {
                            consume();
                            args.push(parseExpr());
                        }
                    }
                    if (peek() && peek().value === ')') consume();
                    return applyFn(tok.value.toLowerCase(), args);
                }
                return Object.prototype.hasOwnProperty.call(vars, tok.value) ? vars[tok.value] : 0;
            }

            if (tok.type === 'op' && tok.value === '(') {
                consume();
                var val = parseExpr();
                if (peek() && peek().value === ')') consume();
                return val;
            }

            return 0;
        }

        function applyFn(name, args) {
            if (!args.length) return 0;
            if (name === 'round') return Math.round(args[0]);
            if (name === 'ceil')  return Math.ceil(args[0]);
            if (name === 'floor') return Math.floor(args[0]);
            if (name === 'abs')   return Math.abs(args[0]);
            if (name === 'min')   return Math.min.apply(null, args);
            if (name === 'max')   return Math.max.apply(null, args);
            if (name === 'pow')   return args.length >= 2 ? Math.pow(args[0], args[1]) : 0;
            if (name === 'sqrt')  return args[0] >= 0 ? Math.sqrt(args[0]) : 0;
            return 0;
        }

        var result = parseExpr();
        return isFinite(result) ? result : 0;
    }

    function formatThousands(formattedNum) {
        var parts = String(formattedNum).split('.');
        var sign = parts[0].charAt(0) === '-' ? '-' : '';
        var intPart = sign ? parts[0].slice(1) : parts[0];
        parts[0] = sign + intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return parts.join('.');
    }

    function hasDollarInput(container) {
        var units = container.querySelectorAll('.shancb-unit');
        for (var i = 0; i < units.length; i++) {
            if (/\$|\b(?:dollar|dollars|aud|usd|nzd|cad)\b/i.test(units[i].textContent || '')) {
                return true;
            }
        }
        return false;
    }

    function isDollarOutput(output, containerHasDollar) {
        var row = output.closest('.shancb-row');
        var labelEl = row ? row.querySelector('.shancb-col-label') : null;
        var labelText = labelEl ? (labelEl.textContent || '') : '';
        if (/\$|\b(?:dollar|dollars|aud|usd|nzd|cad|sgd|hkd)\b/i.test(labelText)) {
            return true;
        }
        if (containerHasDollar && !/%|\b(?:rate|percent|percentage|years?|months?|days?|count|qty|quantity)\b/i.test(labelText)) {
            if (/\b(?:amount|balance|total|cost|price|interest|payment|savings|quote|profit|revenue|fee|income|value)\b/i.test(labelText)) {
                return true;
            }
        }
        return false;
    }

    function parseNumeric(raw) {
        var cleaned = String(raw === null || raw === undefined ? '' : raw).replace(/[,$\s]/g, '');
        var val = parseFloat(cleaned);
        return isFinite(val) ? val : 0;
    }

    function formatCurrencyInput(input) {
        if (!input || input.getAttribute('data-shancb-currency') !== '1') {
            return;
        }
        var val = String(input.value || '');
        var selEnd = typeof input.selectionEnd === 'number' ? input.selectionEnd : val.length;
        var digitsBeforeCaret = val.slice(0, selEnd).replace(/[^0-9.\-]/g, '').length;

        var cleaned = val.replace(/[^0-9.\-]/g, '');
        var neg = cleaned.charAt(0) === '-' ? '-' : '';
        cleaned = cleaned.replace(/-/g, '');
        var dotIdx = cleaned.indexOf('.');
        var intRaw = dotIdx === -1 ? cleaned : cleaned.slice(0, dotIdx);
        var decRaw = dotIdx === -1 ? '' : cleaned.slice(dotIdx + 1).replace(/\./g, '');

        if (intRaw === '' && dotIdx === -1) {
            if (val !== neg) {
                input.value = neg;
            }
            return;
        }
        var intFormatted = intRaw.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        if (intFormatted === '' && dotIdx !== -1) {
            intFormatted = '0';
        }
        var nextVal = neg + intFormatted + (dotIdx !== -1 ? '.' + decRaw : '');
        if (nextVal !== val) {
            input.value = nextVal;
            if (typeof input.setSelectionRange === 'function' && document.activeElement === input) {
                var newPos = 0;
                var seen = 0;
                for (var i = 0; i < nextVal.length; i++) {
                    if (seen >= digitsBeforeCaret) break;
                    newPos++;
                    if (/[0-9.\-]/.test(nextVal.charAt(i))) {
                        seen++;
                    }
                }
                input.setSelectionRange(newPos, newPos);
            }
        }
    }

    function recalc(container) {
        var vars = {};
        var dollarCalc = hasDollarInput(container);
        container.querySelectorAll('.shancb-input').forEach(function (input) {
            var key = input.getAttribute('data-shancb-key');
            if (key) {
                vars[key] = parseNumeric(input.value);
            }
        });

        container.querySelectorAll('.shancb-output').forEach(function (output) {
            var key      = output.getAttribute('data-shancb-key');
            var formula  = output.getAttribute('data-shancb-formula') || '0';
            var decimals = parseInt(output.getAttribute('data-shancb-decimals'), 10);
            if (isNaN(decimals)) decimals = 2;

            var value = evaluateFormula(formula, vars);
            if (key) {
                vars[key] = value;
            }
            var fixed = value.toFixed(decimals);
            output.value = isDollarOutput(output, dollarCalc) ? formatThousands(fixed) : fixed;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.shancb-calculator').forEach(function (container) {
            container.querySelectorAll('.shancb-input').forEach(function (input) {
                if (input.getAttribute('data-shancb-currency') === '1') {
                    formatCurrencyInput(input);
                    input.addEventListener('input', function () {
                        formatCurrencyInput(input);
                        recalc(container);
                    });
                    input.addEventListener('change', function () {
                        formatCurrencyInput(input);
                        recalc(container);
                    });
                } else {
                    input.addEventListener('input', function () { recalc(container); });
                    input.addEventListener('change', function () { recalc(container); });
                }
            });

            var updateBtn = container.querySelector('.shancb-btn-update');
            if (updateBtn) {
                updateBtn.addEventListener('click', function () {
                    container.querySelectorAll('.shancb-input[data-shancb-currency="1"]').forEach(formatCurrencyInput);
                    recalc(container);
                });
            }

            var resetBtn = container.querySelector('.shancb-btn-reset');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    container.querySelectorAll('.shancb-input').forEach(function (input) {
                        var def = input.getAttribute('data-shancb-default');
                        input.value = def !== null ? def : '0';
                        formatCurrencyInput(input);
                    });
                    recalc(container);
                });
            }

            recalc(container);
        });
    });
})();
