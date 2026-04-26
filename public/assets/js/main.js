/**
 * Client-side helpers:
 *   1. Inline form validation (HTML5 + custom).
 *   2. Live total preview on the grading form (weights from data-weight).
 *   3. Confirm dialog for destructive actions.
 */

(function () {
    function showModal(message, onConfirm) {
        var overlay = document.createElement('div');
        overlay.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(2,6,23,.7);backdrop-filter:blur(4px)';
        var box = document.createElement('div');
        box.style.cssText = 'background:#1e293b;border:1px solid rgba(148,163,184,.22);border-radius:18px;padding:28px;max-width:420px;width:90%;box-shadow:0 24px 80px rgba(2,6,23,.5)';
        box.innerHTML = '<p style="color:#f8fafc;font-size:15px;margin:0 0 20px;line-height:1.5">' + message.replace(/</g,'&lt;') + '</p>'
            + '<div style="display:flex;gap:10px;justify-content:flex-end">'
            + '<button id="_mc" style="padding:8px 18px;border-radius:999px;border:1px solid rgba(148,163,184,.22);background:rgba(15,23,42,.82);color:#e2e8f0;cursor:pointer;font-weight:700;font-size:14px">Cancel</button>'
            + '<button id="_mo" style="padding:8px 18px;border-radius:999px;border:1px solid rgba(239,68,68,.4);background:linear-gradient(135deg,#ef4444,#fb7185);color:#450a0a;cursor:pointer;font-weight:800;font-size:14px">Confirm</button>'
            + '</div>';
        overlay.appendChild(box);
        document.body.appendChild(overlay);
        overlay.querySelector('#_mc').focus();
        overlay.querySelector('#_mc').onclick = function () { document.body.removeChild(overlay); };
        overlay.querySelector('#_mo').onclick = function () { document.body.removeChild(overlay); onConfirm(); };
        overlay.addEventListener('click', function (e) { if (e.target === overlay) document.body.removeChild(overlay); });
    }

    document.querySelectorAll('form').forEach(function (form) {
        form.setAttribute('novalidate', '');
        form.addEventListener('submit', function (ev) {
            if (!form.checkValidity()) {
                ev.preventDefault();
                var first = form.querySelector(':invalid');
                if (first) {
                    first.focus();
                    first.style.borderColor = '#ef4444';
                    first.style.boxShadow = '0 0 0 4px rgba(239,68,68,.12)';
                    var msg = first.validationMessage || 'This field is required.';
                    var tip = first.parentNode.querySelector('.field-error');
                    if (!tip) {
                        tip = document.createElement('span');
                        tip.className = 'field-error';
                        tip.style.cssText = 'color:#ef4444;font-size:12px;display:block;margin-top:4px';
                        first.parentNode.appendChild(tip);
                    }
                    tip.textContent = first.value === '' ? 'This field is required.' : 'Please check this field.';
                    setTimeout(function () { first.style.borderColor = ''; first.style.boxShadow = ''; if (tip) tip.remove(); }, 3000);
                }
            }
        });
    });

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            ev.preventDefault();
            var form = el.closest('form');
            showModal(el.getAttribute('data-confirm'), function () {
                if (form) {
                    var tmp = form.querySelector('[data-confirm]');
                    if (tmp) tmp.removeAttribute('data-confirm');
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
            });
        });
    });

    var csvInput = document.getElementById('csvFile');
    var csvLabel = document.getElementById('csvFileName');
    var csvForm  = document.getElementById('csvForm');
    if (csvInput && csvLabel) {
        csvInput.addEventListener('change', function () {
            csvLabel.textContent = csvInput.files.length ? csvInput.files[0].name : 'No file chosen';
            csvLabel.style.color = csvInput.files.length ? '#f8fafc' : '';
        });
    }
    if (csvForm && csvInput) {
        csvForm.addEventListener('submit', function (ev) {
            if (!csvInput.files.length) {
                ev.preventDefault();
                csvLabel.textContent = 'Please select a file first.';
                csvLabel.style.color = '#ef4444';
            }
        });
    }

    var gradeForm = document.getElementById('grade-form');
    if (gradeForm) {
        var preview = document.getElementById('total-preview');
        var inputs  = gradeForm.querySelectorAll('input.score-input');

        function recompute() {
            var total = 0;
            var allFilled = true;
            inputs.forEach(function (input) {
                var v = parseFloat(input.value);
                var w = parseFloat(input.getAttribute('data-weight'));
                if (isNaN(v) || v < 0 || v > 100) {
                    allFilled = false;
                    return;
                }
                total += v * w / 100;
            });
            if (preview) {
                if (allFilled) {
                    preview.innerHTML = 'Live total: <strong>' + total.toFixed(2) + '</strong> / 100';
                } else {
                    preview.innerHTML = 'Live total: <strong>—</strong> (fill all 8 scores 0-100)';
                }
            }
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', recompute);
        });
        recompute();
    }
})();
