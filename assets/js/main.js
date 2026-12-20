/* =========================================================
   Smart Gym & Fitness Management System — main.js
   ========================================================= */
const $ = (s, c = document) => c.querySelector(s);
const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
const RED = '#e63946', BLUE = '#3a86ff', ORANGE = '#f4a261', GREEN = '#2a9d8f', PURPLE = '#7b2cbf';

/* ---------- Toast ---------- */
let toastTimer;
function toast(msg, isError = false) {
    const t = $('#toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.toggle('error', isError);
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 2600);
}

/* ---------- Fitness maths (same formulas as PHP) ---------- */
const Fit = {
    bmi: (w, h) => (w > 0 && h > 0) ? +(w / ((h / 100) ** 2)).toFixed(1) : 0,
    cat(b) {
        if (b <= 0) return ['-', 'muted'];
        if (b < 18.5) return ['Underweight', 'info'];
        if (b < 25) return ['Normal', 'success'];
        if (b < 30) return ['Overweight', 'warning'];
        return ['Obese', 'danger'];
    },
    bmr: (w, h, age, g) => Math.round(10 * w + 6.25 * h - 5 * age + (g === 'female' ? -161 : 5)),
    target(tdee, goal, g) {
        const min = g === 'female' ? 1200 : 1500;
        if (goal === 'fat_loss') return Math.max(min, tdee - 400);
        if (goal === 'muscle_gain') return tdee + 300;
        return Math.max(min, tdee);
    },
    split: { muscle_gain: [30, 45, 25], fat_loss: [35, 35, 30], general_fitness: [25, 50, 25] }
};

document.addEventListener('DOMContentLoaded', () => {
    document.documentElement.classList.add('js');

    /* ---------- Navigation ---------- */
    $('#navToggle')?.addEventListener('click', () => $('#navLinks').classList.toggle('open'));
    $('#sideToggle')?.addEventListener('click', () => $('#sidebar').classList.toggle('open'));
    const umBtn = $('#userMenuBtn'), um = $('#userMenu');
    umBtn?.addEventListener('click', e => { e.stopPropagation(); um.classList.toggle('open'); });
    document.addEventListener('click', e => { if (um && !um.contains(e.target)) um.classList.remove('open'); });

    /* ---------- Alerts ---------- */
    $$('.alert-close').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));
    setTimeout(() => $$('.flash-wrap .alert, .admin-content > .alert').forEach(a => { a.style.transition = '.4s'; a.style.opacity = 0; setTimeout(() => a.remove(), 400); }), 6000);

    /* ---------- Reveal on scroll + counters ---------- */
    const io = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('shown'); io.unobserve(en.target); } });
    }, { threshold: .12 }) : null;
    $$('.reveal').forEach(el => io ? io.observe(el) : el.classList.add('shown'));
    $$('[data-count]').forEach(el => {
        const end = +el.dataset.count; let cur = 0; const step = Math.max(1, Math.ceil(end / 40));
        const t = setInterval(() => { cur = Math.min(end, cur + step); el.textContent = cur + (cur === end ? '+' : ''); if (cur === end) clearInterval(t); }, 30);
    });

    /* ---------- Quick BMI (home) ---------- */
    $('#qCalc')?.addEventListener('click', () => {
        const h = +$('#qHeight').value, w = +$('#qWeight').value;
        if (h < 100 || h > 250 || w < 25 || w > 300) { toast('Enter a valid height (100–250 cm) and weight (25–300 kg).', true); return; }
        const b = Fit.bmi(w, h), [c, cls] = Fit.cat(b);
        $('#qResult').classList.remove('hidden');
        $('#qBmi').textContent = b;
        $('#qCat').textContent = c;
        $('#qCat').className = 'badge badge-' + cls;
        $('#qPointer').style.left = Math.min(98, Math.max(0, (b / 40) * 100)) + '%';
    });

    /* ---------- Password show/hide + strength ---------- */
    $$('.pass-toggle').forEach(b => b.addEventListener('click', () => {
        const i = b.previousElementSibling; i.type = i.type === 'password' ? 'text' : 'password';
        b.textContent = i.type === 'password' ? '👁️' : '🙈';
    }));
    $('#regPass')?.addEventListener('input', e => {
        const v = e.target.value; let s = 0;
        if (v.length >= 6) s++; if (v.length >= 10) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
        const bar = $('#strengthBar'); bar.style.width = s * 20 + '%';
        bar.style.background = ['#e63946', '#e63946', '#f4a261', '#ffd166', '#2a9d8f', '#2a9d8f'][s];
    });

    /* ---------- Form validation ---------- */
    function fieldMsg(el) {
        const v = el.value.trim();
        if (el.required && !v) return 'This field is required.';
        if (!v) return '';
        if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Enter a valid email address.';
        if (el.minLength > 0 && v.length < el.minLength) return `Minimum ${el.minLength} characters.`;
        if (el.pattern && !new RegExp('^(?:' + el.pattern + ')$').test(v)) return 'Invalid format.';
        if (el.type === 'number') {
            if (el.min !== '' && +v < +el.min) return `Must be at least ${el.min}.`;
            if (el.max !== '' && +v > +el.max) return `Must be at most ${el.max}.`;
        }
        if (el.type === 'date' && el.max && v > el.max) return 'Date cannot be after ' + el.max + '.';
        if (el.dataset.match && $('#' + el.dataset.match).value !== el.value) return 'Passwords do not match.';
        return '';
    }
    function showErr(el, msg) {
        el.classList.toggle('invalid', !!msg);
        const g = el.closest('.form-group');
        let er = g?.querySelector('.field-error');
        if (msg && g) { if (!er) { er = document.createElement('div'); er.className = 'field-error'; g.appendChild(er); } er.textContent = msg; }
        else er?.remove();
    }
    const fieldsOf = (root) => $$('input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]):not(:disabled):not(.hp), textarea, select', root)
        .filter(f => f.closest('.form-group'));
    window.validateFields = (root) => { let ok = true; fieldsOf(root).forEach(f => { const m = fieldMsg(f); showErr(f, m); if (m) ok = false; }); return ok; };
    $$('.validate-form').forEach(form => {
        // re-check a field only after it has been marked invalid (avoids layout jumps while clicking buttons)
        fieldsOf(form).forEach(f => ['input', 'change'].forEach(ev => f.addEventListener(ev, () => { if (f.classList.contains('invalid')) showErr(f, fieldMsg(f)); })));
        form.addEventListener('submit', e => {
            if (!validateFields(form)) {
                e.preventDefault();
                const bad = form.querySelector('.invalid');
                const step = bad?.closest('.reg-step');
                if (step && window.goStep) goStep(+step.dataset.step);
                bad?.focus();
                toast('Please fix the highlighted fields.', true);
            }
        });
    });

    /* ---------- Register: 3-step wizard + live BMI ---------- */
    const reg = $('#regForm');
    if (reg) {
        let step = 1;
        const steps = $$('.reg-step', reg), max = steps.length;
        const firstErr = $('.auth-card .alert-error');
        window.goStep = n => {
            step = n;
            steps.forEach(s => s.classList.toggle('active', +s.dataset.step === n));
            $$('.stepper span').forEach(s => { const k = +s.dataset.step; s.classList.toggle('active', k === n); s.classList.toggle('done', k < n); });
            $('#prevStep').style.visibility = n === 1 ? 'hidden' : 'visible';
            $('#nextStep').classList.toggle('hidden', n === max);
            $('#submitReg').classList.toggle('hidden', n !== max);
        };
        goStep(1);
        $('#nextStep').addEventListener('click', () => { if (validateFields(steps[step - 1])) goStep(step + 1); });
        $('#prevStep').addEventListener('click', () => goStep(step - 1));
        if (firstErr) { // after a server error, show the first step that has an invalid field
            for (let i = 0; i < max; i++) { if (!validateFields(steps[i])) { goStep(i + 1); break; } }
        }
        const live = () => {
            const b = Fit.bmi(+$('#regWeight').value, +$('#regHeight').value);
            if (!b) return;
            const [c] = Fit.cat(b);
            $('#regBmi').innerHTML = `Your BMI: <b>${b}</b> — <b>${c}</b>`;
        };
        $('#regHeight').addEventListener('input', live); $('#regWeight').addEventListener('input', live); live();
    }

    /* ---------- Chip filters (plans + diets) ---------- */
    const planGrid = $('#planGrid');
    if (planGrid) {
        const state = { goal: $('[data-filter=goal] .chip.active')?.dataset.val || 'all', level: 'all' };
        const apply = () => {
            let n = 0;
            $$('.plan-card', planGrid).forEach(c => {
                const show = (state.goal === 'all' || c.dataset.goal === state.goal) && (state.level === 'all' || c.dataset.level === state.level);
                c.style.display = show ? '' : 'none'; if (show) { n++; c.classList.add('shown'); }
            });
            $('#noPlans').classList.toggle('hidden', n > 0);
        };
        $$('[data-filter]').forEach(group => $$('.chip', group).forEach(ch => ch.addEventListener('click', () => {
            $$('.chip', group).forEach(x => x.classList.remove('active')); ch.classList.add('active');
            state[group.dataset.filter] = ch.dataset.val; apply();
        })));
        apply();
    }
    const dietGrid = $('#dietGrid');
    if (dietGrid) {
        const chips = $$('[data-filter=diet] .chip');
        const apply = v => $$('.diet-card', dietGrid).forEach(c => c.style.display = (v === 'all' || c.dataset.goal === v) ? '' : 'none');
        chips.forEach(ch => ch.addEventListener('click', () => { chips.forEach(x => x.classList.remove('active')); ch.classList.add('active'); apply(ch.dataset.val); }));
        apply($('[data-filter=diet] .chip.active')?.dataset.val || 'all');
    }

    /* ---------- Exercise library ---------- */
    const exGrid = $('#exGrid');
    if (exGrid) {
        let muscle = 'all';
        const apply = () => {
            const t = $('#exSearch').value.trim().toLowerCase(); let n = 0;
            $$('.ex-card', exGrid).forEach(c => { const s = (muscle === 'all' || c.dataset.muscle === muscle) && (!t || c.dataset.search.includes(t)); c.style.display = s ? '' : 'none'; if (s) n++; });
            $('#noEx').classList.toggle('hidden', n > 0);
        };
        $('#exSearch').addEventListener('input', apply);
        $$('#muscleChips .chip').forEach(ch => ch.addEventListener('click', () => { $$('#muscleChips .chip').forEach(x => x.classList.remove('active')); ch.classList.add('active'); muscle = ch.dataset.val; apply(); }));
    }

    /* ---------- Modal ("How?" buttons) ---------- */
    const modal = $('#infoModal');
    $$('.how-btn').forEach(b => b.addEventListener('click', () => {
        $('#modalTitle').textContent = b.dataset.title;
        const steps = b.dataset.text.split('|').filter(Boolean);
        const ol = document.createElement('ol');
        steps.forEach(s => { const li = document.createElement('li'); li.textContent = s; ol.appendChild(li); });
        $('#modalBody').replaceChildren(ol);
        modal.classList.add('open');
    }));
    modal?.addEventListener('click', e => { if (e.target === modal || e.target.classList.contains('modal-close')) modal.classList.remove('open'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') modal?.classList.remove('open'); });

    /* ---------- Plan day tabs ---------- */
    $$('.day-tab').forEach(t => t.addEventListener('click', () => {
        $$('.day-tab').forEach(x => x.classList.remove('active')); t.classList.add('active');
        $$('.day-panel').forEach(p => p.classList.toggle('active', p.dataset.day === t.dataset.day));
    }));

    /* ---------- Water tracker ---------- */
    const wg = $('#waterGlasses');
    if (wg) {
        const goal = +wg.dataset.goal; let count = +wg.dataset.glasses;
        const render = () => {
            wg.innerHTML = '';
            for (let i = 0; i < Math.max(goal, count); i++) { const g = document.createElement('div'); g.className = 'glass' + (i < count ? ' full' : ''); g.title = (i + 1) + ' glass'; wg.appendChild(g); }
            $('#waterText').textContent = `${count} / ${goal}`;
        };
        const send = async delta => {
            try {
                const r = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'water', delta, csrf: CSRF }) });
                const d = await r.json();
                if (d.ok) { const before = count; count = d.glasses; render(); if (before < goal && count >= goal) toast('🎉 Daily water goal reached!'); }
                else toast(d.message || 'Error', true);
            } catch (e) { toast('Could not update water. Check your connection.', true); }
        };
        $('#waterPlus').addEventListener('click', () => send(1));
        $('#waterMinus').addEventListener('click', () => send(-1));
        wg.addEventListener('click', e => { if (e.target.classList.contains('glass')) send(e.target.classList.contains('full') ? -1 : 1); });
        render();
    }

    /* ---------- Log workout: dynamic rows, kcal preview, volume ---------- */
    const logRows = $('#logRows');
    if (logRows) {
        const tpl = $('.log-row', logRows).cloneNode(true);
        const update = () => {
            const rows = $$('.log-row', logRows);
            let kcalSum = 0, cnt = 0, vol = 0, sets = 0;
            rows.forEach(r => {
                const opt = $('select', r).selectedOptions[0];
                const s = +r.querySelector('[name="sets[]"]').value || 0, rp = +r.querySelector('[name="reps[]"]').value || 0, w = +r.querySelector('[name="weight[]"]').value || 0;
                if (opt && opt.value) { kcalSum += +opt.dataset.kcal; cnt++; }
                vol += s * rp * w; sets += s;
            });
            const dur = +$('[name=duration_min]').value || 0;
            $('#kcalPreview').value = cnt ? '≈ ' + Math.round(dur * kcalSum / cnt) + ' kcal' : '—';
            $('#volume').textContent = Math.round(vol).toLocaleString();
            $('#totalSets').textContent = sets;
        };
        $('#addRow').addEventListener('click', () => {
            const r = tpl.cloneNode(true);
            $('select', r).value = ''; r.querySelector('[name="sets[]"]').value = 3; r.querySelector('[name="reps[]"]').value = 10; r.querySelector('[name="weight[]"]').value = '';
            logRows.appendChild(r); $('select', r).focus(); update();
        });
        logRows.addEventListener('click', e => {
            if (e.target.classList.contains('row-del')) {
                if ($$('.log-row', logRows).length > 1) { e.target.closest('.log-row').remove(); update(); }
                else toast('At least one exercise is required.', true);
            }
        });
        logRows.addEventListener('input', update); logRows.addEventListener('change', update);
        $('[name=duration_min]').addEventListener('input', update);
        update();
    }

    /* ---------- Quick start (plan → day select) ---------- */
    const qsPlan = $('#qsPlan');
    if (qsPlan) {
        const fill = () => {
            const days = +qsPlan.selectedOptions[0].dataset.days, cur = new URLSearchParams(location.search).get('day');
            $('#qsDay').innerHTML = Array.from({ length: days }, (_, i) => `<option value="${i + 1}" ${String(i + 1) === cur ? 'selected' : ''}>Day ${i + 1}</option>`).join('');
        };
        qsPlan.addEventListener('change', fill); fill();
    }

    /* ---------- Rest timer ---------- */
    const ring = $('#timerRing');
    if (ring) {
        const C = 326.7; let total = 60, left = 60, tick = null;
        const draw = () => {
            $('#timerText').textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
            ring.style.strokeDashoffset = C * (1 - left / total);
        };
        const stop = () => { clearInterval(tick); tick = null; $('#timerStart').textContent = 'Start'; };
        const beep = () => { try { const a = new (window.AudioContext || window.webkitAudioContext)(); const o = a.createOscillator(); o.connect(a.destination); o.frequency.value = 880; o.start(); setTimeout(() => { o.stop(); a.close(); }, 400); } catch (e) {} };
        $('#timerStart').addEventListener('click', () => {
            if (tick) { stop(); return; }
            if (left === 0) left = total;
            $('.timer-ring').classList.remove('done');
            $('#timerStart').textContent = 'Pause';
            tick = setInterval(() => { left--; draw(); if (left <= 0) { stop(); $('.timer-ring').classList.add('done'); beep(); toast('⏰ Rest over — next set!'); } }, 1000);
        });
        $('#timerReset').addEventListener('click', () => { stop(); left = total; $('.timer-ring').classList.remove('done'); draw(); });
        $$('.timer-presets .chip').forEach(c => c.addEventListener('click', () => {
            $$('.timer-presets .chip').forEach(x => x.classList.remove('active')); c.classList.add('active');
            stop(); total = left = +c.dataset.sec; draw();
        }));
        draw();
    }

    /* ---------- Meal planner: food search + preview ---------- */
    const pick = $('#foodPick');
    if (pick) {
        $('#foodSearch').addEventListener('input', e => {
            const t = e.target.value.trim().toLowerCase();
            $$('.fp-item', pick).forEach(i => i.style.display = !t || i.dataset.search.includes(t) ? '' : 'none');
        });
        const preview = () => {
            const r = $('input[name=food_id]:checked', pick), s = +$('#servings').value || 0;
            if (!r) return;
            const f = k => Math.round(+r.dataset[k] * s);
            $('#foodPreview').innerHTML = `<b>${f('cal')} kcal</b> · Protein ${f('p')}g · Carbs ${f('c')}g · Fat ${f('f')}g`;
        };
        pick.addEventListener('change', preview); $('#servings').addEventListener('input', preview);
        $$('.add-to-meal').forEach(b => b.addEventListener('click', () => {
            $('#mealType').value = b.dataset.meal;
            $('#addFoodForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => $('#foodSearch').focus(), 400);
        }));
        $('#addFoodForm').addEventListener('submit', e => {
            if (!$('input[name=food_id]:checked', pick)) { e.preventDefault(); toast('Please select a food from the list.', true); }
        });
    }

    /* ---------- Calculators page ---------- */
    const calc = $('#calcForm');
    if (calc) {
        const run = () => {
            const g = $('input[name=cGender]:checked').value, age = +$('#cAge').value, h = +$('#cHeight').value, w = +$('#cWeight').value;
            const act = +$('#cActivity').value, goal = $('#cGoal').value, err = $('#calcError');
            if (age < 12 || age > 90 || h < 100 || h > 250 || w < 25 || w > 300) {
                err.textContent = 'Please enter age 12–90, height 100–250 cm and weight 25–300 kg.'; err.classList.remove('hidden'); return;
            }
            err.classList.add('hidden');
            const b = Fit.bmi(w, h), [c, cls] = Fit.cat(b), bmr = Fit.bmr(w, h, age, g), tdee = Math.round(bmr * act), t = Fit.target(tdee, goal, g);
            $('#rBmi').textContent = b;
            $('#rBmiCat').textContent = c; $('#rBmiCat').className = 'badge badge-' + cls;
            const hm = (h / 100) ** 2;
            $('#rBmiText').textContent = `A healthy weight for your height is ${(18.5 * hm).toFixed(1)} – ${(24.9 * hm).toFixed(1)} kg.`;
            const angle = Math.max(-90, Math.min(90, (Math.min(b, 40) - 10) / 30 * 180 - 90));
            $('#gNeedle').style.transform = `rotate(${angle}deg)`;
            $('#rBmr').textContent = bmr.toLocaleString();
            $('#rTdee').textContent = tdee.toLocaleString();
            $('#rTarget').textContent = t.toLocaleString();
            $('#rTargetText').textContent = { fat_loss: 'kcal/day to lose fat', muscle_gain: 'kcal/day to build muscle', general_fitness: 'kcal/day to maintain' }[goal];
            $('#rIdeal').textContent = `${(18.5 * hm).toFixed(0)}–${(24.9 * hm).toFixed(0)}`;
            $('#rWater').textContent = (w * 0.035).toFixed(1);
            const sp = Fit.split[goal], grams = [Math.round(t * sp[0] / 400), Math.round(t * sp[1] / 400), Math.round(t * sp[2] / 900)];
            $('#rProtein').textContent = grams[0];
            $('#rMacros').innerHTML = [['Protein', 'p', 0], ['Carbs', 'c', 1], ['Fat', 'f', 2]].map(([n, k, i]) =>
                `<div class="macro-row"><div class="macro-label"><span>${n} (${sp[i]}%)</span><b>${grams[i]} g</b></div><div class="progress ${k}"><i style="width:${sp[i] * 2}%"></i></div></div>`).join('');
        };
        calc.addEventListener('input', run); calc.addEventListener('change', run); run();
    }

    /* ---------- Admin: dynamic plan / diet rows ---------- */
    const addRowTo = (btnSel, boxSel, rowSel, after) => {
        const box = $(boxSel); if (!box) return;
        const tpl = $(rowSel, box).cloneNode(true);
        $(btnSel).addEventListener('click', () => {
            const r = tpl.cloneNode(true);
            $$('select', r).forEach(s => { if (s.name !== 'meal_type[]') s.value = ''; });
            const last = $$(rowSel, box).pop();
            if (last && r.querySelector('[name="day[]"]')) { r.querySelector('[name="day[]"]').value = last.querySelector('[name="day[]"]').value; r.querySelector('[name="day_title[]"]').value = last.querySelector('[name="day_title[]"]').value; }
            box.appendChild(r); after && after();
        });
        box.addEventListener('click', e => { if (e.target.classList.contains('row-del')) { if ($$(rowSel, box).length > 1) { e.target.closest(rowSel).remove(); after && after(); } else toast('At least one row is required.', true); } });
    };
    const dietTotal = () => {
        if (!$('#dietTotal')) return;
        let t = 0; $$('#dietRows .pr-row').forEach(r => { const o = $('.diet-food', r).selectedOptions[0]; if (o && o.value) t += +o.dataset.cal * (+$('.diet-serv', r).value || 0); });
        $('#dietTotal').textContent = `— total ${Math.round(t)} kcal`;
    };
    addRowTo('#addPlanRow', '#planRows', '.pr-row');
    addRowTo('#addDietRow', '#dietRows', '.pr-row', dietTotal);
    $('#dietRows')?.addEventListener('input', dietTotal); $('#dietRows')?.addEventListener('change', dietTotal); dietTotal();

    /* ---------- Auto-submit selects ---------- */
    $$('.auto-submit').forEach(s => s.addEventListener('change', () => s.form.submit()));
});

/* =========================================================
   Charts (Chart.js loaded only on pages that need it)
   ========================================================= */
function chartDefaults() {
    if (!window.Chart) return false;
    Chart.defaults.font.family = 'Poppins, sans-serif';
    Chart.defaults.color = '#6b7280';
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.maintainAspectRatio = false;
    return true;
}
function gradient(ctx, color) {
    const g = ctx.createLinearGradient(0, 0, 0, 280);
    g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00');
    return g;
}
function lineChart(id, labels, datasets, opts = {}) {
    const el = document.getElementById(id);
    if (!el || !chartDefaults()) return null;
    return new Chart(el, {
        type: 'line',
        data: { labels, datasets },
        options: { plugins: { legend: { display: datasets.length > 1 } }, interaction: { intersect: false, mode: 'index' },
                   scales: { y: { grid: { color: '#f0f1f4' }, ...opts.y }, x: { grid: { display: false } } }, spanGaps: true }
    });
}
function mainLine(el, label, data, color = RED) {
    return { label, data, borderColor: color, backgroundColor: gradient(el.getContext('2d'), color), fill: true, tension: .35, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderWidth: 2 };
}
function targetLine(target, n) {
    return { label: 'Target', data: Array(n).fill(target), borderColor: GREEN, borderDash: [6, 6], pointRadius: 0, fill: false };
}

function initDashboardCharts() {
    const d = window.dashData; if (!d) return;
    const wEl = document.getElementById('weightChart');
    if (wEl) {
        const sets = [mainLine(wEl, 'Weight (kg)', d.weights)];
        if (d.target) sets.push(targetLine(d.target, d.weights.length));
        lineChart('weightChart', d.weightLabels, sets);
    }
    const k = document.getElementById('weekChart');
    if (k && chartDefaults()) {
        new Chart(k, { type: 'bar', data: { labels: d.weekLabels, datasets: [{ label: 'Minutes', data: d.weekMins, backgroundColor: d.weekMins.map(v => v ? RED : '#eef0f4'), borderRadius: 8 }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#f0f1f4' } }, x: { grid: { display: false } } } } });
    }
}

function initMacroChart(vals) {
    const el = document.getElementById('macroChart');
    if (!el || !chartDefaults() || !vals.some(v => v > 0)) return;
    new Chart(el, { type: 'doughnut', data: { labels: ['Protein', 'Carbs', 'Fat'], datasets: [{ data: vals, backgroundColor: [RED, ORANGE, BLUE], borderWidth: 0 }] },
        options: { cutout: '65%', plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => `${c.label}: ${c.raw} kcal (${Math.round(c.raw / vals.reduce((a, b) => a + b, 0) * 100)}%)` } } } } });
}

function initProgressChart(s) {
    const el = document.getElementById('progressChart');
    if (!el || !chartDefaults()) return;
    const meta = { weight: ['Weight (kg)', RED], body_fat: ['Body Fat (%)', ORANGE], waist: ['Waist (cm)', PURPLE], bmi: ['BMI', BLUE] };
    let chart;
    const draw = key => {
        chart?.destroy();
        const sets = [mainLine(el, meta[key][0], s[key], meta[key][1])];
        if (key === 'weight' && s.target) sets.push(targetLine(s.target, s.labels.length));
        chart = lineChart('progressChart', s.labels, sets);
    };
    document.querySelectorAll('#chartSwitch .chip').forEach(c => c.addEventListener('click', () => {
        document.querySelectorAll('#chartSwitch .chip').forEach(x => x.classList.remove('active')); c.classList.add('active');
        const key = c.dataset.series;
        if (!s[key].some(v => v !== null)) { toast('No data recorded yet for this measurement.', true); }
        draw(key);
    }));
    draw('weight');
}

function initSimpleLine(id, labels, data, label) {
    const el = document.getElementById(id);
    if (el) lineChart(id, labels, [mainLine(el, label, data)]);
}

function initAdminCharts(d) {
    if (!chartDefaults()) return;
    const w = document.getElementById('aWorkouts');
    if (w) new Chart(w, { type: 'bar', data: { labels: d.days, datasets: [{ label: 'Workouts', data: d.counts, backgroundColor: RED, borderRadius: 6 }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0f1f4' } }, x: { grid: { display: false } } } } });
    const g = document.getElementById('aGoals');
    if (g) new Chart(g, { type: 'doughnut', data: { labels: d.goalLabels, datasets: [{ data: d.goalValues, backgroundColor: [PURPLE, RED, BLUE], borderWidth: 0 }] },
        options: { cutout: '60%', plugins: { legend: { position: 'bottom' } } } });
}
