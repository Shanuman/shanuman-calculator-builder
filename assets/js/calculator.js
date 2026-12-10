(function () {
    /**
     * Safe recursive-descent math expression evaluator (no eval / no Function).
     * Supports: + - * / ^ ( ), numbers, variable keys, and round/ceil/floor/min/max/abs.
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
            return 0;
        }

        var result = parseExpr();
        return isFinite(result) ? result : 0;
    }

    function recalc(container) {
        var vars = {};
        container.querySelectorAll('.ucb-input').forEach(function (input) {
            var key = input.getAttribute('data-ucb-key');
            if (key) {
                vars[key] = parseFloat(input.value) || 0;
            }
        });

        container.querySelectorAll('.ucb-output').forEach(function (output) {
            var key      = output.getAttribute('data-ucb-key');
            var formula  = output.getAttribute('data-ucb-formula') || '0';
            var decimals = parseInt(output.getAttribute('data-ucb-decimals'), 10);
            if (isNaN(decimals)) decimals = 2;

            var value = evaluateFormula(formula, vars);
            if (key) {
                vars[key] = value;
            }
            output.value = value.toFixed(decimals);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.ucb-calculator').forEach(function (container) {
            container.querySelectorAll('.ucb-input').forEach(function (input) {
                input.addEventListener('input', function () { recalc(container); });
                input.addEventListener('change', function () { recalc(container); });
            });

            var updateBtn = container.querySelector('.ucb-btn-update');
            if (updateBtn) {
                updateBtn.addEventListener('click', function () {
                    recalc(container);
                });
            }

            var resetBtn = container.querySelector('.ucb-btn-reset');
            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    container.querySelectorAll('.ucb-input').forEach(function (input) {
                        var def = input.getAttribute('data-ucb-default');
                        input.value = def !== null ? def : '0';
                    });
                    recalc(container);
                });
            }

            recalc(container);
        });
    });
})();
