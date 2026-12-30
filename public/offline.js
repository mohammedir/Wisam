/* نسخة العمل بلا إنترنت: تعرض البيانات المحفوظة على الجهاز، وتضيف إليها العمليات التي لم تُرفع بعد. */
(() => {
  const $ = i => document.getElementById(i), view = $('view');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const p2 = n => String(n).padStart(2, '0'), iso = d => d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate());
  const day = s => { const [a, b, c] = s.split('-').map(Number); return new Date(a, b - 1, c); }, shift = (s, n) => { const d = day(s); d.setDate(d.getDate() + n); return iso(d); }, today = () => iso(new Date());
  const MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'], DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
  const month = m => MONTHS[+m.slice(5, 7) - 1] + ' ' + m.slice(0, 4), date = (s, full) => s ? (full ? DAYS[day(s).getDay()] + ' ' : '') + +s.slice(8, 10) + ' ' + month(s) : '—';
  const mins = t => +t.slice(0, 2) * 60 + +t.slice(3, 5), clock = m => p2(Math.floor(m / 60)) + ':' + p2(m % 60), t12 = t => (+t.slice(0, 2) % 12 || 12) + ':' + t.slice(3, 5) + (+t.slice(0, 2) < 12 ? ' ص' : ' م');
  const round = n => Math.round((n + Number.EPSILON) * 1000) / 1000, sum = (a, f) => round(a.reduce((t, x) => t + f(x), 0));
  const stamp = t => { const d = new Date(t); return date(iso(d)) + ' الساعة ' + t12(p2(d.getHours()) + ':' + p2(d.getMinutes())); };
  const byName = (a, b) => a.name.localeCompare(b.name, 'ar'), plain = wisam.plain;
  const ICON = { home: 'M3 11l9-8 9 8M5 9v12h14V9M10 21v-6h4v6', schedule: 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4M8 14h3M8 17h6', students: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 3.5-6 8-6s8 2 8 6', payments: 'M3 6h18v12H3zM12 15a3 3 0 100-6 3 3 0 000 6z', payouts: 'M3 7h18v13H3zM3 7l13-4v4M16 13h5v3h-5z', expenses: 'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6', reports: 'M4 21V11M10 21V4M16 21v-7M21 21H3', courses: 'M12 6c-2-2-5-2-9-2v14c4 0 7 0 9 2 2-2 5-2 9-2V4c-4 0-7 0-9 2zM12 6v14', sync: 'M4 12a8 8 0 0114-5l2 2M20 4v5h-5M20 12a8 8 0 01-14 5l-2-2M4 20v-5h5', more: 'M4 7h16M4 12h16M4 17h16' };
  const icon = n => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="${ICON[n]}"/></svg>`;

  let D = null, S = null, O = [], ids = {}, net = navigator.onLine ? 'wait' : 'offline', draft = null, seen = 0, day0 = today(), q = '';
  const can = a => !!D?.can[a], money = n => { const t = (Number(n) || 0).toLocaleString('en-US', { maximumFractionDigits: D.center.decimals }); return '\u2066' + t + '\u2069 ' + D.center.sign; };
  const ref = x => String(ids[x] ?? x), wire = x => /^\d+$/.test(x) ? +x : x;

  /* ---------- دمج البيانات المحفوظة مع العمليات المحلية ---------- */
  function build() {
    const map = (list, k = 'id') => new Map(list.map(x => [String(x[k]), { ...x, id: String(x.id) }]));
    S = { students: map(D.students), courses: map(D.courses), rooms: map(D.rooms), teachers: map(D.teachers), sessions: map(D.sessions), enr: D.enrollments.map(e => ({ ...e, student: String(e.student), course: String(e.course), open: (e.open || []).map(o => [...o]) })), payments: D.payments.map(p => ({ ...p, student: String(p.student), course: String(p.course) })), payouts: D.payouts.map(p => ({ ...p })), expenses: D.expenses.map(p => ({ ...p })), balances: D.balances.map(b => ({ ...b })) };
    for (const [id, s] of S.sessions) S.sessions.set(id, { ...s, seen: { ...s.seen } });
    const join = (student, course, price, on, first) => { if (!S.enr.some(e => e.student === student && e.course === course)) S.enr.push({ student, course, price: price ?? S.courses.get(course)?.price ?? 0, joined_on: on, due_on: first || null, open: [], left_on: null, total: 0, attended: 0, adjustment: 0, paid: 0, wait: true }); };
    for (const o of O) {
      if (o.user !== D.user.id) continue;
      const d = o.data, bad = o.state === 'failed', id = ref(o.uuid), wait = o.state !== 'done';
      if (o.type === 'student.create') {
        if (!S.students.has(id)) S.students.set(id, { ...d, id, active: true, wait });
        (d.courses || []).forEach(c => { const x = S.courses.get(String(c)); if (x) join(id, x.id, x.price, d.joined_on > x.starts_on ? d.joined_on : x.starts_on); });
      } else if (o.type === 'enroll') join(ref(d.student), String(d.course), d.price, d.joined_on, d.due_on);
      else if (bad) continue;
      else if (o.type === 'student.update') { const s = S.students.get(ref(d.student)); if (s) for (const k in d.changes) s[k] = d.changes[k].to; }
      else if (o.type === 'payment') { const s = ref(d.student), c = String(d.course), e = S.enr.find(e => e.student === s && e.course === c); let when = null; if (e) { plan(e); when = e.open[0] ? { due: e.open[0][0], days: Math.max(0, gap(e.open[0][0], d.paid_on)) } : { due: null, days: 0 }; e.paid = round(e.paid + d.amount); let left = d.amount; while (left > .0005 && e.open.length) { const part = Math.min(left, e.open[0][1]); left -= part; e.open[0][1] = round(e.open[0][1] - part); if (e.open[0][1] < .0005) e.open.shift(); } } S.payments.unshift({ ...d, id: o.uuid, student: s, course: c, wait, when }); }
      else if (o.type === 'session.create') S.sessions.set(id, { ...d, teacher_id: d.teacher_id || S.courses.get(String(d.course_id))?.teacher_id, id, status: 'planned', seen: {}, wait });
      else if (o.type === 'session.cancel') { const s = S.sessions.get(ref(d.session)); if (s) s.status = 'cancelled'; }
      else if (o.type === 'attendance') {
        const s = S.sessions.get(ref(d.session)); if (!s) continue;
        const here = d.present.map(ref);
        for (const r of d.roster.map(ref)) { const e = S.enr.find(e => e.student === r && e.course === String(s.course_id)), was = s.seen[r], now = here.includes(r) ? 1 : 0; if (e) { if (was === undefined) e.total++; e.attended += now - (was || 0); } s.seen[r] = now; }
        s.status = 'done';
      } else if (o.type === 'expense') S.expenses.unshift({ ...d, id: o.uuid, wait });
      else if (o.type === 'payout') { S.payouts.unshift({ ...d, id: o.uuid, wait }); const b = d.course_id && S.balances.find(b => b.teacher === d.teacher_id && b.course === d.course_id); if (b) b.paid = round(b.paid + d.amount); }
    }
    for (const e of S.enr) { e.s = S.students.get(e.student); e.c = S.courses.get(e.course); plan(e); e.balance = round(e.due - (e.paid || 0)); e.next = e.balance > 0 && e.open[0] ? e.open[0][0] : null; e.late = e.next ? Math.max(0, gap(e.next, today())) : 0; }
    S.enr = S.enr.filter(e => e.s && e.c);
  }
  const gap = (a, b) => Math.round((Date.parse(b) - Date.parse(a)) / 864e5);
  const addMonths = (d, n) => { const m = +d.slice(0, 4) * 12 + +d.slice(5, 7) - 1 + n, y = Math.floor(m / 12), last = new Date(y, m % 12 + 1, 0).getDate(); return y + '-' + p2(m % 12 + 1) + '-' + p2(Math.min(+d.slice(8, 10), last)); };
  // ما استُحق بعد آخر تحديث للبيانات (شهر جديد مثلاً) يُضاف إلى الاستحقاقات المفتوحة بموعده
  function plan(e) {
    e.c ??= S.courses.get(e.course); e.due = due(e);
    const extra = round(e.due - (e.paid || 0) - sum(e.open, o => o[1])); if (extra <= .0005 || !e.c) return;
    const first = e.due_on || e.joined_on, n = e.c.billing === 'monthly' ? months(e.joined_on, today()) - 1 : 0;
    e.open.push([e.c.billing === 'monthly' ? addMonths(first, Math.max(0, n)) : e.open.length || e.paid ? today() : first, extra]);
  }
  function months(from, to) {
    if (to < from) return 0;
    const last = new Date(+to.slice(0, 4), +to.slice(5, 7), 0).getDate();
    return (to.slice(0, 4) - from.slice(0, 4)) * 12 + (to.slice(5, 7) - from.slice(5, 7)) + (+to.slice(8, 10) >= Math.min(+from.slice(8, 10), last) ? 1 : 0);
  }
  // الحساب نفسه الموجود في app/Services/Finance.php
  function due(e) {
    const c = e.c; if (!c || e.price === undefined) return 0;
    const units = c.charge_absent ? e.total : e.attended;
    const t = c.billing === 'session' ? units * e.price : c.billing === 'monthly' ? months(e.joined_on, [today(), e.left_on, c.ends_on].filter(Boolean).sort()[0]) * e.price
      : c.billing === 'package' ? Math.max(1, Math.ceil(units / Math.max(1, c.package_size || 1))) * e.price : e.price;
    return round(Math.max(0, t + (e.adjustment || 0)));
  }
  const roster = s => S.enr.filter(e => e.course === String(s.course_id) && e.joined_on <= s.date && (!e.left_on || e.left_on >= s.date)).map(e => e.s).sort(byName);
  const sessions = d => [...S.sessions.values()].filter(s => s.date === d).sort((a, b) => a.starts_at.localeCompare(b.starts_at));
  const hits = (list, room, teacher, a, b) => list.find(s => s.status !== 'cancelled' && mins(s.starts_at) < b && mins(s.ends_at) > a && (String(s.room_id) === String(room) || String(s.teacher_id) === String(teacher)));
  function suggest(d) {
    const len = mins(d.ends_at) - mins(d.starts_at), want = mins(d.starts_at), open = mins(D.center.opens), close = mins(D.center.closes), list = sessions(d.date), now = d.date === today() ? new Date().getHours() * 60 + new Date().getMinutes() : -1;
    const n = S.enr.filter(e => e.course === String(d.course_id) && !e.left_on).length, slots = [], out = [];
    for (let s = open; s + len <= close; s += 30) if (s !== want && s > now) slots.push(s);
    slots.sort((a, b) => Math.abs(a - want) - Math.abs(b - want) || a - b);
    const put = (room_id, s, on) => out.push({ room_id: +room_id, date: on, starts_at: clock(s), ends_at: clock(s + len) });
    slots.filter(s => !hits(list, d.room_id, d.teacher_id, s, s + len)).slice(0, 3).forEach(s => put(d.room_id, s, d.date));
    [...S.rooms.values()].filter(r => r.active && r.id !== String(d.room_id) && (!r.capacity || r.capacity >= n)).slice(0, 4).forEach(r => { const s = [want, ...slots].find(s => !hits(list, r.id, d.teacher_id, s, s + len)); if (s !== undefined) put(r.id, s, d.date); });
    for (let i = 1, k = 0; i < 15 && k < 2; i++) { const on = shift(d.date, i); if (!hits(sessions(on), d.room_id, d.teacher_id, want, want + len)) { put(d.room_id, want, on); k++; } }
    return out;
  }

  /* ---------- أجزاء الصفحات ---------- */
  const fld = (n, l, v = '', x = '', t = 'text') => `<label><span>${l}${x.includes('required') ? ' <i class="need">مطلوب</i>' : ''}</span><input type="${t}" name="${n}" id="${n}" value="${esc(v)}" ${t === 'number' ? 'step="any" inputmode="decimal"' : ''} ${x}></label>`;
  const sel = (n, l, o, v = '', x = '') => `<label><span>${l}${x.includes('required') ? ' <i class="need">مطلوب</i>' : ''}</span><select name="${n}" id="${n}" ${x}>${o.map(([k, t, e = '']) => `<option value="${esc(k)}" ${String(k) === String(v) ? 'selected' : ''} ${e}>${esc(t)}</option>`).join('')}</select></label>`;
  const times = v => { const o = []; for (let m = 360; m < 1440; m += 15) o.push(clock(m)); if (v && !o.includes(v)) o.push(v); return o.sort().map(t => [t, t12(t)]); };
  const choice = (n, l, o) => `<fieldset class="choice"><legend>${l}</legend>${o.map(([k, t], i) => `<label><input type="radio" name="${n}" value="${esc(k)}" ${i ? '' : 'checked'}><span>${esc(t)}</span></label>`).join('')}</fieldset>`;
  const more = (t, h, open) => `<details class="more" ${open ? 'open' : ''}><summary>${t}</summary><div class="fields">${h}</div></details>`;
  const table = (h, rows) => `<table class="stack"><thead><tr>${h.map(x => `<th>${x}</th>`).join('')}</tr></thead><tbody>${rows.map(r => `<tr>${r.map(c => `<td>${c}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
  const blank = t => `<p class="blank">${t}</p>`, wait = x => x.wait ? ' <em class="wait">لم يُرفع بعد</em>' : '', name = (m, i) => esc(S[m].get(String(i))?.name || '—');
  const form = (act, body, save, back) => `<form class="card" data-do="${act}">${body}<p class="err" role="alert"></p><div class="save"><button class="btn main">${save}</button><a class="btn" href="#${back}">رجوع</a></div></form>`;
  const row = s => `<a class="ses ${s.status}" ${can('attendance.manage') || can('schedule.manage') ? `href="#session/${s.id}"` : ''}><time>${t12(s.starts_at)}</time><span><b>${name('courses', s.course_id)}</b><small>${name('rooms', s.room_id)} · ${name('teachers', s.teacher_id)} · حتى ${t12(s.ends_at)}</small></span><em>${s.wait ? 'لم تُرفع بعد' : { done: 'سُجّل الحضور', cancelled: 'ملغاة' }[s.status] || (s.date <= today() ? 'سجّل الحضور' : 'محجوزة')}</em></a>`;
  const lateNote = e => e.balance > 0 && e.late > 0 ? ` <small class="late">متأخر ${wisam.daysText(e.late)}، موعدها ${date(e.next)}</small>` : e.balance > 0 && e.next ? ` <small class="mut">موعدها ${date(e.next)}</small>` : '';
  const when = p => !p.when ? '' : p.when.days > 0 ? `<small class="late">دفع متأخراً ${wisam.daysText(p.when.days)}</small> <small class="mut">موعدها ${date(p.when.due)}</small>` : p.when.due ? '<small class="good">في موعدها</small>' : '<small class="mut">دفعة مقدمة</small>';
  const phone = t => `<a href="tel:${esc(String(t || '').replace(/[^0-9+]/g, ''))}" dir="ltr">${esc(t)}</a>`, way = k => esc((D.center.names || D.center.methods)[k] || k), list = (id, a) => `<datalist id="${id}">${(a || []).map(x => `<option value="${esc(x)}"></option>`).join('')}</datalist>`;
  const methods = () => Object.entries(D.center.methods), dues = () => S.enr.filter(e => e.balance > 0).sort((a, b) => b.balance - a.balance);

  const V = {
    home() {
      const tiles = [['add', 'تسجيل طالب جديد', 'students.manage', 'students'], ['payments', 'استلام دفعة من طالب', 'payments.manage', 'payments', 'payments.view'], ['book', 'حجز قاعة لحصة', 'schedule.manage', 'schedule'], ['payouts', 'دفع راتب مدرس', 'payouts.manage', 'payouts', 'payouts.view'], ['expenses', 'تسجيل مصروف', 'expenses.manage', 'expenses'], ['reports', 'معرفة الأرباح', 'reports.view', 'reports']].filter(t => can(t[2]) && (!t[4] || can(t[4]))), list = sessions(today()), d = dues();
      return `<h1>مرحباً ${esc(D.user.name)}</h1><p class="date">${date(today(), true)}</p>${tiles.length ? `<h2>ماذا تريد أن تفعل؟</h2><div class="tiles">${tiles.map(t => `<a href="#${t[0]}">${icon(t[3])}<b>${t[1]}</b></a>`).join('')}</div>` : ''}
      ${can('schedule.view') || can('attendance.manage') ? `<h2>حصص اليوم</h2><div class="list">${list.map(row).join('') || blank('لا توجد حصص اليوم.')}</div>` : ''}${can('payments.view') && d.length ? `<h2>الباقي على الطلاب: <span class="bad">${money(sum(d, e => e.balance))}</span></h2>` : ''}`;
    },
    students() {
      const w = plain(q).split(' '), list = [...S.students.values()].filter(s => s.active !== false && w.every(x => plain([s.name, s.phone, s.guardian, s.guardian_phone, s.address].join(' ')).includes(x))).sort(byName);
      return `<div class="head"><h1>الطلاب</h1>${can('students.manage') ? '<a class="btn main" href="#add">طالب جديد</a>' : ''}</div><input type="search" id="q" value="${esc(q)}" placeholder="ابحث بالاسم أو الرقم أو السكن" aria-label="بحث"><div class="result"><b>${list.length} طالب</b></div>${list.length ? table(['الطالب', 'رقم التواصل', 'السكن', 'الدورات', ...(can('payments.view') ? ['المتبقي'] : [])], list.slice(0, 200).map(s => { const e = S.enr.filter(e => e.student === s.id && !e.left_on), b = sum(S.enr.filter(e => e.student === s.id), e => e.balance); return [`<a href="#student/${s.id}"><b>${esc(s.name)}</b></a>${wait(s)}`, `<span dir="ltr">${esc(s.phone)}</span>`, esc(s.address), e.map(e => esc(e.c.name)).join('، '), ...(can('payments.view') ? [`<span class="${b > 0 ? 'bad' : 'good'}">${money(b)}</span>`] : [])]; })) + (list.length > 200 ? '<p class="mut">يظهر أول 200 طالب. استخدم البحث للوصول إلى البقية.</p>' : '') : blank('لا نتائج مطابقة.')}`;
    },
    student(id) {
      const s = S.students.get(ref(id)); if (!s) return blank('هذا الطالب غير موجود في البيانات المحفوظة.');
      const e = S.enr.filter(e => e.student === s.id), pay = S.payments.filter(p => p.student === s.id), free = [...S.courses.values()].filter(c => c.active && !e.some(x => x.course === c.id));
      const facts = [['الجنس', D.center.genders?.[s.gender]], ['تاريخ الميلاد', s.birth_date && date(s.birth_date)], ['مكان السكن', s.address], ['ولي الأمر', s.guardian], ['رقم ولي الأمر', s.guardian_phone], ['مهنة ولي الأمر', s.guardian_job], ['الصف', s.grade], ['ملاحظات', s.notes]].filter(f => f[1]);
      return `<div class="head"><div><h1>${esc(s.name)}</h1>${wait(s)}<p class="phone"><a href="tel:${esc(String(s.phone || '').replace(/[^0-9+]/g, ''))}" dir="ltr">${esc(s.phone)}</a></p></div>${can('students.manage') ? `<a class="btn" href="#edit/${s.id}">تعديل</a>` : ''}</div>${facts.length ? `<dl class="facts">${facts.map(f => `<div><dt>${f[0]}</dt><dd>${esc(f[1])}</dd></div>`).join('')}</dl>` : ''}
      <h2>دورات الطالب</h2>${e.length ? table(['الدورة', 'تاريخ التسجيل', 'الحضور', ...(can('payments.view') ? ['المستحق', 'المدفوع', 'المتبقي', ''] : [])], e.map(x => [esc(x.c.name) + wait(x), date(x.joined_on), x.attended + ' من ' + x.total, ...(can('payments.view') ? [money(x.due), money(x.paid), `<span class="${x.balance > 0 ? 'bad' : 'good'}">${money(x.balance)}</span>${lateNote(x)}`, can('payments.manage') ? `<a class="btn small main" href="#payments/${x.student}/${x.course}">استلام دفعة</a>` : ''] : [])])) : blank('الطالب غير مسجل في أي دورة.')}
      ${can('students.manage') && free.length ? `<form class="card inline" data-do="enroll" data-id="${s.id}">${sel('course', 'تسجيل في دورة', [['', 'اختر الدورة'], ...free.map(c => [c.id, c.name + ' – ' + money(c.price)])], '', 'required')}${fld('joined_on', 'تاريخ التسجيل', today(), 'required', 'date')}${fld('due_on', 'موعد أول دفعة (اختياري)', '', '', 'date')}<button class="btn main">تسجيل</button><p class="err" role="alert"></p></form>` : ''}
      ${can('payments.view') ? `<h2>المدفوعات</h2>${pays(pay)}` : ''}`;
    },
    add() { return `<h1>تسجيل طالب جديد</h1><p class="lead-text">اكتب الاسم ورقم التواصل فقط، ثم اضغط حفظ.</p>` + form('add', person({}) + `<fieldset><legend>في أي دورة يسجّل؟ (اختياري)</legend><div class="ticks">${[...S.courses.values()].filter(c => c.active).map(c => `<label class="check"><input type="checkbox" name="courses" value="${c.id}"> <span><b>${esc(c.name)}</b> <small class="mut">${money(c.price)} ${esc(D.center.billing[c.billing])}</small></span></label>`).join('') || 'لا توجد دورات.'}</div></fieldset>`, 'حفظ الطالب', 'students'); },
    edit(id) { const s = S.students.get(ref(id)); return s ? `<h1>تعديل بيانات الطالب</h1>` + form('edit', `<input type="hidden" name="id" value="${s.id}">` + person(s, true), 'حفظ التعديل', 'student/' + s.id) : blank('هذا الطالب غير موجود.'); },
    schedule(d) {
      d = /^\d{4}-\d\d-\d\d$/.test(d || '') ? d : today(); day0 = d;
      const list = sessions(d), used = list.map(s => String(s.room_id)), rooms = [...S.rooms.values()].filter(r => r.active || used.includes(r.id)), open = Math.floor(Math.min(mins(D.center.opens), ...list.map(s => mins(s.starts_at))) / 60), close = Math.ceil(Math.max(mins(D.center.closes), ...list.map(s => mins(s.ends_at))) / 60), span = Math.max(1, close - open);
      const cells = r => Array.from({ length: span }, (_, i) => can('schedule.manage') && r.active ? `<a class="cell" data-book="${r.id}|${d}|${p2(open + i)}:00" href="#book" aria-label="احجز ${esc(r.name)} ${t12(p2(open + i) + ':00')}"></a>` : '<span class="cell"></span>').join('');
      return `<div class="head"><div><h1>جدول الحصص والقاعات</h1><p class="date">${date(d, true)}</p></div>${can('schedule.manage') ? '<a class="btn main" href="#book">حجز حصة</a>' : ''}</div><div class="row bar"><a class="btn" href="#schedule/${shift(d, -1)}">السابق</a><a class="btn" href="#schedule/${today()}">اليوم</a><a class="btn" href="#schedule/${shift(d, 1)}">التالي</a><input type="date" id="goto" value="${d}" aria-label="التاريخ"></div>
      ${rooms.length ? `<div class="scroll"><div class="grid" style="--rooms:${rooms.length};--hours:${span}"><div class="hours"><i></i>${Array.from({ length: span }, (_, i) => `<span>${t12(p2(open + i) + ':00')}</span>`).join('')}</div>${rooms.map(r => `<div class="room"><h2>${esc(r.name)}</h2><div class="track">${cells(r)}${list.filter(s => String(s.room_id) === r.id && s.status !== 'cancelled').map(s => `<a class="slot ${s.status}" href="#session/${s.id}" style="top:${(mins(s.starts_at) - open * 60) / span / .6}%;height:${(mins(s.ends_at) - mins(s.starts_at)) / span / .6}%"><b>${name('courses', s.course_id)}</b><span>${t12(s.starts_at)} – ${t12(s.ends_at)}</span><span>${s.wait ? 'لم تُرفع بعد' : name('teachers', s.teacher_id)}</span></a>`).join('')}</div></div>`).join('')}</div></div>` : blank('لا توجد قاعات في البيانات المحفوظة.')}`;
    },
    book() {
      const d = draft || {}, r = [...S.rooms.values()].filter(r => r.active), c = [...S.courses.values()].filter(c => c.active);
      if (!r.length || !c.length) return blank('تحتاج إلى قاعة ودورة قبل الحجز، وإضافتهما تحتاج إلى الإنترنت.');
      return `<h1>حجز حصة في قاعة</h1><div id="clash"></div>` + form('book', `<h2>أي حصة؟</h2><div class="fields">${sel('course_id', 'الدورة', [['', 'اختر الدورة'], ...c.map(c => [c.id, c.name])], d.course_id, 'required data-search="اكتب اسم الدورة"')}${sel('type', 'نوع الحصة', Object.entries(D.center.types), d.type)}</div><h2>أين ومتى؟</h2><div class="fields">${sel('room_id', 'القاعة', r.map(r => [r.id, r.name]), d.room_id)}${fld('date', 'اليوم', d.date || day0, 'required', 'date')}<div class="pair">${sel('starts_at', 'من الساعة', times(d.starts_at), d.starts_at || '16:00')}${sel('ends_at', 'إلى الساعة', times(d.ends_at), d.ends_at || '17:00')}</div></div>${more('مدرس بديل أو ملاحظة (اختياري)', sel('teacher_id', 'المدرس', [['', 'مدرس الدورة'], ...[...S.teachers.values()].filter(t => t.active).map(t => [t.id, t.name])], d.teacher_id) + fld('note', 'ملاحظة', d.note), d.teacher_id || d.note)}`, 'تأكيد الحجز', 'schedule/' + day0);
    },
    session(id) {
      const s = S.sessions.get(ref(id)); if (!s) return blank('هذه الحصة غير موجودة في البيانات المحفوظة.');
      const list = roster(s), head = `<div class="head"><div><h1>${name('courses', s.course_id)}</h1><p class="mut">${date(s.date, true)}، من ${t12(s.starts_at)} إلى ${t12(s.ends_at)} · ${name('rooms', s.room_id)} · ${name('teachers', s.teacher_id)}</p></div>${can('schedule.manage') && s.status === 'planned' ? `<form data-do="cancel" data-id="${s.id}" data-confirm="إلغاء الحصة؟ سيصبح وقت القاعة متاحاً."><button class="btn danger">إلغاء الحصة</button></form>` : ''}</div>`;
      if (s.status === 'cancelled') return head + blank('هذه الحصة ملغاة.');
      if (!can('attendance.manage')) return head;
      if (s.date > today()) return head + blank('يُفتح تسجيل الحضور يوم الحصة. المسجلون: ' + list.length + '.');
      return head + form('attendance', `<input type="hidden" name="id" value="${s.id}"><h2>من حضر؟</h2><p class="lead-text">الكل محدد «حاضر». اضغط على كلمة «حاضر» بجانب الغائب لتصبح «غائب»، ثم احفظ. اضغط على اسم الطالب لرؤية بياناته. يمكن تسجيل حضور الطالب حتى لو لم يدفع.</p><div class="present">${list.map(x => { const e = S.enr.find(e => e.student === x.id && e.course === String(s.course_id)); return `<div class="who"><details><summary><b>${esc(x.name)}</b></summary><dl><dt>تاريخ التسجيل</dt><dd>${date(e.joined_on)}</dd><dt>الحضور</dt><dd>${e.attended} من ${e.total}</dd>${can('payments.view') ? `<dt>المدفوع</dt><dd>${money(e.paid)}</dd><dt>المتبقي عليه</dt><dd class="${e.balance > 0 ? 'bad' : 'good'}"><b>${money(Math.max(0, e.balance))}</b>${lateNote(e)}</dd>` : ''}${can('students.view') ? `<dt>رقم التواصل</dt><dd>${phone(x.phone)}</dd>${x.guardian_phone ? `<dt>ولي الأمر</dt><dd>${phone(x.guardian_phone)}</dd>` : ''}` : ''}</dl>${can('students.view') ? `<a class="btn small" href="#student/${x.id}">ملف الطالب</a>` : ''}</details><label><input type="checkbox" name="present" value="${x.id}" aria-label="حضور ${esc(x.name)}" ${s.seen[x.id] === 0 ? '' : 'checked'}><span class="yes">حاضر</span><span class="no">غائب</span></label></div>`; }).join('') || 'لا يوجد طلاب مسجلون في هذه الدورة.'}</div>`, 'حفظ الحضور', 'schedule/' + s.date);
    },
    payments(s, c) {
      const pick = s ? ref(s) + '|' + c : '', e = S.enr.find(e => e.student + '|' + e.course === pick), d = dues(), m = today().slice(0, 7);
      return `<h1>رسوم الطلاب</h1>${can('payments.manage') && S.enr.length ? form('pay', `<h2>استلام دفعة</h2><div class="fields">${sel('to', 'الطالب', [['', 'اختر'], ...[...S.enr].sort((a, b) => byName(a.s, b.s)).map(e => [e.student + '|' + e.course, e.s.name + ' – ' + e.c.name + (e.balance > 0 ? ' (عليه ' + money(e.balance) + ')' : ''), `data-b="${Math.max(0, e.balance)}" data-due="${e.next || ''}"`])], pick, 'required data-balance data-search="اكتب اسم الطالب"').replace('<label>', '<label class="wide">')}<p class="wide timing" id="timing" role="status" hidden></p>${fld('amount', 'المبلغ المستلم', e && e.balance > 0 ? e.balance : '', 'required min="0.001"', 'number')}${choice('method', 'كيف دفع؟', methods())}${fld('payer_account', 'اسم الحساب الذي حُوّل منه المبلغ', '', `maxlength="150" data-when="method=${esc((D.center.accounts || ['transfer']).join(','))}"`)}</div>${more('تغيير التاريخ أو إضافة ملاحظة (اختياري)', fld('paid_on', 'التاريخ', today(), `max="${today()}"`, 'date') + fld('note', 'ملاحظة'))}`, 'حفظ الدفعة وعرض الإيصال', '') : ''}
      <h2>الباقي على الطلاب: <span class="bad">${money(sum(d, e => e.balance))}</span></h2>${d.length ? table(['الطالب', 'رقم التواصل', 'الدورة', 'المتبقي', 'التأخير', ''], d.map(e => [`<a href="#student/${e.student}">${esc(e.s.name)}</a>`, `<span dir="ltr">${esc(e.s.phone)}</span>`, esc(e.c.name), `<span class="bad">${money(e.balance)}</span>`, lateNote(e), can('payments.manage') ? `<a class="btn small main" href="#payments/${e.student}/${e.course}">استلام دفعة</a>` : ''])) : blank('لا توجد رسوم مستحقة.')}
      <h2>استلمنا في ${month(m)}: ${money(sum(S.payments.filter(p => p.paid_on.startsWith(m)), p => p.amount))}</h2>${pays(S.payments.slice(0, 100), true)}<p class="mut">يظهر آخر 100 دفعة.</p>`;
    },
    receipt(id) {
      const p = S.payments.find(p => String(p.id) === ref(id) || String(p.id) === id); if (!p) return blank('هذه الدفعة غير موجودة في البيانات المحفوظة.');
      const e = S.enr.find(e => e.student === p.student && e.course === p.course);
      return `<article class="card receipt"><h1>${esc(D.center.name)}</h1>${D.center.phone ? `<p dir="ltr">${esc(D.center.phone)}</p>` : ''}<h2>${p.wait ? 'إيصال مؤقت ' + esc(p.id.slice(0, 8).toUpperCase()) : 'إيصال استلام رقم ' + esc(p.id)}</h2><dl><dt>الطالب</dt><dd>${name('students', p.student)}</dd><dt>الدورة</dt><dd>${name('courses', p.course)}</dd><dt>المبلغ</dt><dd><b>${money(p.amount)}</b></dd><dt>الطريقة</dt><dd>${way(p.method)}</dd>${p.payer_account ? `<dt>محوَّل من حساب</dt><dd>${esc(p.payer_account)}</dd>` : ''}${p.when?.due ? `<dt>موعد الاستحقاق</dt><dd>${date(p.when.due)}</dd>${p.when.days > 0 ? `<dt>التأخير</dt><dd class="late">${wisam.daysText(p.when.days)}</dd>` : ''}` : ''}<dt>التاريخ</dt><dd>${date(p.paid_on)}</dd>${p.note ? `<dt>ملاحظة</dt><dd>${esc(p.note)}</dd>` : ''}<dt>المتبقي حالياً</dt><dd>${money(Math.max(0, e?.balance || 0))}</dd></dl>${p.wait ? '<p class="mut">سُجّلت بلا إنترنت. يصدر الرقم النهائي بعد رفعها.</p>' : ''}</article><div class="row no-print center"><button type="button" class="btn main" data-print>طباعة</button><a class="btn" href="#payments">رسوم الطلاب</a></div>`;
    },
    payouts() {
      const m = today().slice(0, 7), pay = (t, c, a) => can('payouts.manage') ? `<details class="edit"><summary>دفع للمدرس</summary><form data-do="payout"><input type="hidden" name="teacher_id" value="${t}"><input type="hidden" name="course_id" value="${c}">${fld('amount', 'المبلغ', a > 0 ? a : '', 'required min="0.001"', 'number')}${sel('method', 'الطريقة', methods())}${fld('paid_on', 'التاريخ', today(), `required max="${today()}"`, 'date')}${fld('note', 'ملاحظة')}<p class="err" role="alert"></p><button class="btn main">تأكيد الدفع</button></form></details>` : '';
      const fixed = [...S.teachers.values()].filter(t => t.salary > 0 && t.active), got = t => sum(S.payouts.filter(p => !p.course_id && p.month === m && String(p.teacher_id) === t.id), p => p.amount);
      return `<h1>رواتب المدرسين</h1><h2>بحسب الدورة</h2>${S.balances.length ? table(['المدرس', 'الدورة', 'المستحق', 'المدفوع', 'المتبقي', ''], S.balances.map(b => [name('teachers', b.teacher), name('courses', b.course), money(b.earned), money(b.paid), money(round(b.earned - b.paid)), pay(b.teacher, b.course, round(b.earned - b.paid))])) + '<p class="mut">لا يدخل في المستحق ما سجلته بلا إنترنت إلا بعد رفعه.</p>' : blank('لا مستحقات في البيانات المحفوظة.')}
      <h2>الرواتب الثابتة، ${month(m)}</h2>${fixed.length ? table(['المدرس', 'الراتب', 'صُرف', 'المتبقي', ''], fixed.map(t => [esc(t.name), money(t.salary), money(got(t.id)), money(round(t.salary - got(t.id))), pay(t.id, '', round(t.salary - got(t.id)))])) : blank('لا يوجد مدرس براتب ثابت.')}
      <h2>آخر المدفوعات</h2>${S.payouts.length ? table(['التاريخ', 'المدرس', 'عن', 'المبلغ'], S.payouts.slice(0, 50).map(p => [date(p.paid_on) + wait(p), name('teachers', p.teacher_id), p.course_id ? name('courses', p.course_id) : 'راتب ' + month(p.month), money(p.amount)])) : blank('لا مدفوعات.')}`;
    },
    expenses() { return `<h1>المصروفات</h1>` + form('expense', `<div class="fields">${fld('title', 'البيان', '', 'required')}${sel('category', 'التصنيف', D.center.expenses.map(x => [x, x]))}${fld('amount', 'المبلغ', '', 'required min="0.001"', 'number')}${fld('spent_on', 'التاريخ', today(), `required max="${today()}"`, 'date')}</div>`, 'حفظ المصروف', '') + (S.expenses.length ? table(['التاريخ', 'البيان', 'التصنيف', 'المبلغ'], S.expenses.slice(0, 100).map(x => [date(x.spent_on) + wait(x), esc(x.title), esc(x.category), money(x.amount)])) : blank('لا مصروفات.')); },
    courses() { return `<h1>الدورات</h1><p class="lead-text">إضافة الدورات وتعديلها يحتاج إلى الإنترنت.</p>${table(['الدورة', 'المدرس', 'نظام الرسوم', 'السعر', 'الطلاب'], [...S.courses.values()].filter(c => c.active).map(c => [`<a href="#course/${c.id}"><b>${esc(c.name)}</b></a>`, name('teachers', c.teacher_id), esc(D.center.billing[c.billing]), money(c.price), S.enr.filter(e => e.course === c.id && !e.left_on).length]))}`; },
    course(id) { const c = S.courses.get(id); if (!c) return blank('هذه الدورة غير موجودة.'); const e = S.enr.filter(e => e.course === id).sort((a, b) => byName(a.s, b.s)); return `<h1>${esc(c.name)}</h1><p class="mut">${name('teachers', c.teacher_id)}</p><h2>الطلاب</h2>${e.length ? table(['الطالب', 'تاريخ التسجيل', 'الحضور', ...(can('payments.view') ? ['المتبقي'] : [])], e.map(x => [can('students.view') ? `<a href="#student/${x.student}">${esc(x.s.name)}</a>` : esc(x.s.name), date(x.joined_on), x.attended + ' من ' + x.total, ...(can('payments.view') ? [money(x.balance) + lateNote(x)] : [])])) : blank('لا يوجد طلاب.')}`; },
    reports() { return `<h1>الأرباح</h1><p class="lead-text">حتى آخر تحديث للبيانات، ولا تشمل ما لم يُرفع بعد. التصدير إلى Excel يحتاج إلى الإنترنت.</p>${(D.reports || []).map(r => `<h2>${esc(r.name)}</h2><div class="figs"><div class="lead"><span>صافي الربح</span><b class="${r.net < 0 ? 'bad' : ''}">${money(r.net)}</b></div><div><span>المحصّل من الطلاب</span><b>${money(r.revenue)}</b></div><div><span>المدفوع للمدرسين</span><b>${money(r.payouts)}</b></div><div><span>المصروفات</span><b>${money(r.expenses)}</b></div></div>${r.courses.length ? table(['الدورة', 'المحصّل', 'مستحق المدرس', 'الربح'], r.courses.map(c => [esc(c.name), money(c.revenue), money(c.cost), money(c.profit)])) : ''}`).join('')}`; },
    sync() {
      const mine = O.filter(o => o.user === D?.user.id && o.state !== 'done'), other = O.filter(o => o.user !== D?.user.id && o.state !== 'done').length, bad = mine.filter(o => o.state === 'failed'), wait = mine.filter(o => o.state !== 'failed');
      const line = o => `<li class="op ${o.state}"><b>${esc(o.label)}</b><small>${stamp(o.at)}</small>${o.message ? `<p>${esc(o.message)}</p>` : ''}<div class="row">${Object.entries(o.choices || {}).map(([k, t]) => `<button type="button" class="btn small main" data-op="${o.seq}" data-choice="${esc(k)}">${esc(t)}</button>`).join('')}${(o.suggest || []).slice(0, 6).map((s, i) => `<button type="button" class="btn small" data-op="${o.seq}" data-slot="${i}">${name('rooms', s.room_id)}، ${date(s.date, true)}، ${t12(s.starts_at)} – ${t12(s.ends_at)}</button>`).join('')}${o.state === 'failed' ? `<button type="button" class="btn small" data-op="${o.seq}" data-again>إعادة المحاولة</button>` : ''}<button type="button" class="btn small danger" data-op="${o.seq}" data-drop>حذف</button></div></li>`;
      return `<div class="head"><h1>المزامنة</h1><button type="button" class="btn main" data-now>مزامنة الآن</button></div>${D ? `<p class="lead-text">آخر تحديث للبيانات على هذا الجهاز: ${stamp(D.at)}</p>` : ''}
      ${bad.length ? `<h2 class="bad">تحتاج إلى قرارك (${bad.length})</h2><ul class="ops">${bad.map(line).join('')}</ul>` : ''}<h2>بانتظار الرفع (${wait.length})</h2>${wait.length ? `<ul class="ops">${wait.map(line).join('')}</ul>` : blank(bad.length ? 'لا توجد عمليات أخرى.' : 'كل ما سجلته وصل إلى السيرفر.')}${other ? `<p class="msg err">توجد ${other} عملية سجلها حساب آخر على هذا الجهاز. تُرفع عند دخول صاحبها.</p>` : ''}`;
    },
  };
  const person = (s, open) => `<div class="fields">${fld('name', 'اسم الطالب', s.name, 'required maxlength="150" autocomplete="off"')}${fld('phone', 'رقم التواصل', s.phone, 'required maxlength="40" inputmode="tel" dir="ltr" autocomplete="off"', 'tel')}</div>${more('بيانات إضافية (اختيارية)', sel('gender', 'الجنس', [['', 'غير محدد'], ...Object.entries(D.center.genders || {})], s.gender) + fld('birth_date', 'تاريخ الميلاد', s.birth_date, `max="${today()}"`, 'date') + fld('address', 'مكان السكن', s.address, 'maxlength="200" list="areas"') + fld('guardian', 'اسم ولي الأمر', s.guardian, 'maxlength="150"') + fld('guardian_phone', 'رقم التواصل مع ولي الأمر', s.guardian_phone, 'maxlength="40" inputmode="tel" dir="ltr"', 'tel') + fld('guardian_job', 'مهنة ولي الأمر', s.guardian_job, 'maxlength="200"') + fld('grade', 'الصف الدراسي', s.grade, 'maxlength="80" list="grades"') + fld('notes', 'ملاحظات', s.notes, 'maxlength="2000"'), open)}${list('areas', D.center.areas)}${list('grades', D.center.grades)}`;
  const pays = (rows, who) => rows.length ? table(['التاريخ', ...(who ? ['الطالب'] : []), 'الدورة', 'المبلغ', 'الالتزام بالموعد', ''], rows.map(p => [date(p.paid_on) + wait(p), ...(who ? [name('students', p.student)] : []), name('courses', p.course), money(p.amount), when(p), `<a class="btn small" href="#receipt/${p.id}">إيصال</a>`])) : blank('لا توجد مدفوعات.');
  const NEED = { students: ['students.view'], student: ['students.view'], add: ['students.manage'], edit: ['students.manage'], schedule: ['schedule.view'], book: ['schedule.manage'], session: ['attendance.manage', 'schedule.manage'], payments: ['payments.view'], receipt: ['payments.view'], payouts: ['payouts.view'], expenses: ['expenses.manage'], courses: ['courses.view'], course: ['courses.view'], reports: ['reports.view'] };
  const allowed = v => !NEED[v] || NEED[v].some(can);

  /* ---------- العرض ---------- */
  const route = () => { const [v, ...a] = decodeURIComponent(location.hash.slice(1)).split('/'); return [V[v] ? v : 'home', a]; };
  let shown = null; // آخر صفحة عُرضت، حتى لا يُعاد رسم نموذج بدأ المستخدم بتعبئته
  function render() {
    const [v, a] = route(); shown = location.hash;
    status();
    if (!D && v !== 'sync') { view.innerHTML = `<h1>لا توجد بيانات محفوظة على هذا الجهاز</h1><p class="lead-text">اتصل بالإنترنت وسجّل الدخول مرة واحدة مع اختيار «أبقني داخل الحساب على هذا الجهاز». بعدها يمكنك العمل حتى دون اتصال.</p><a class="btn main" href="./">فتح النظام</a>`; return; }
    if (D) {
      $('center').textContent = D.center.name; $('who').textContent = D.user.name;
      const menu = [['home', 'الرئيسية'], ['schedule', 'جدول الحصص'], ['students', 'الطلاب'], ['payments', 'رسوم الطلاب'], ['payouts', 'رواتب المدرسين'], ['expenses', 'المصروفات'], ['reports', 'الأرباح'], ['courses', 'الدورات'], ['sync', 'المزامنة']].filter(m => allowed(m[0]));
      const group = { student: 'students', add: 'students', edit: 'students', session: 'schedule', book: 'schedule', receipt: 'payments', course: 'courses' }[v] || v, link = (m, s) => `<a href="#${m[0]}" ${m[0] === group ? 'aria-current="page"' : ''}>${icon(m[0])}${s ? `<span>${m[1]}</span>` : m[1]}</a>`;
      $('links').innerHTML = menu.map(m => link(m)).join('');
      $('tabs').innerHTML = menu.slice(0, 4).map(m => link(m, true)).join('') + `<button type="button" data-more>${icon('more')}<span>المزيد</span></button>`;
    }
    try { view.innerHTML = allowed(v) ? V[v](...a) : blank('لا تملك صلاحية لهذه الصفحة.'); } catch (e) { console.error(e); view.innerHTML = blank('تعذر عرض هذه الصفحة. جرّب صفحة أخرى.'); }
    wisam.enhance(view);
  }
  function status() {
    const n = O.filter(o => o.user === D?.user.id && o.state !== 'done'), bad = n.filter(o => o.state === 'failed').length;
    const text = { ok: 'أنت متصل بالإنترنت.', offline: 'تعمل الآن بلا إنترنت. ما تسجله يُحفظ على هذا الجهاز ويُرفع عند عودة الاتصال.', wait: 'جارٍ فحص الاتصال…', login: 'انتهى الدخول إلى الحساب. سجّل الدخول لرفع ما سجلته.', error: 'الاتصال موجود، لكن السيرفر لم يكمل المزامنة. سنعيد المحاولة.' }[net];
    $('net').className = 'net no-print ' + net;
    $('net').innerHTML = `<span>${text}${n.length ? ` <a href="#sync">${bad ? bad + ' عملية تحتاج إلى قرارك' : n.length + ' عملية بانتظار الرفع'}</a>` : ''}</span>${net === 'ok' ? '<a class="btn small main" href="./">فتح النظام الكامل</a>' : net === 'login' ? '<a class="btn small main" href="login">تسجيل الدخول</a>' : ''}`;
  }
  const busy = () => { const f = view.querySelector('form.card[data-do]'); return f && (f.dataset.dirty || f.contains(document.activeElement)); };
  let last = ''; // لا يُعاد الرسم إذا لم تتغير البيانات
  async function refresh(force) {
    [D, O, ids] = [await Sync.get('data') || null, await Sync.ops(), await Sync.get('ids') || {}];
    if (D) build();
    const now = JSON.stringify([D?.at, D?.user.id, O.map(o => [o.seq, o.state, o.message])]), same = now === last && shown === location.hash;
    if (force || (!same && !busy())) { last = now; render(); } else status();
  }
  async function sync(force) { if (net !== 'ok') { net = 'wait'; status(); } const r = await Sync.run(force); net = r.state; await refresh(); return r; }
  let clear; const say = t => { $('done').innerHTML = `<p class="msg ok">${esc(t)}</p>`; clearTimeout(clear); clear = setTimeout(() => $('done').innerHTML = '', 6000); };
  const go = h => { if (location.hash === '#' + h) render(); else location.hash = h; };
  /** يحفظ العملية على الجهاز، ثم يحاول رفعها في الخلفية. */
  async function save(type, data, label, next) {
    const op = await Sync.add(D.user.id, type, data, label);
    await refresh(true); say(net === 'ok' ? 'تم الحفظ.' : 'تم الحفظ على هذا الجهاز، وسيُرفع عند عودة الإنترنت.');
    go(typeof next === 'function' ? next(op.uuid) : next); scrollTo(0, 0);
    if (navigator.onLine) sync();
  }
  const fail = m => { throw { say: m }; };
  const opt = v => v === '' || v === undefined ? null : v;
  const KEYS = ['name', 'phone', 'birth_date', 'address', 'guardian', 'guardian_job', 'guardian_phone', 'gender', 'grade', 'notes'];
  const DO = {
    add(f) { const d = Object.fromEntries(KEYS.map(k => [k, opt(f.get(k).trim())])); if (!d.name || !d.phone) fail('اكتب الاسم ورقم التواصل.'); return save('student.create', { ...d, courses: f.getAll('courses').map(Number), joined_on: today() }, 'طالب جديد: ' + d.name, id => 'student/' + id); },
    edit(f) {
      const s = S.students.get(ref(f.get('id'))), changes = {};
      for (const k of KEYS) { const to = opt(f.get(k).trim()); if ((s[k] ?? null) !== to) changes[k] = { from: s[k] ?? null, to }; }
      if (changes.name?.to === null || changes.phone?.to === null) fail('اكتب الاسم ورقم التواصل.');
      return Object.keys(changes).length ? save('student.update', { student: wire(s.id), changes }, 'تعديل بيانات: ' + s.name, 'student/' + s.id) : go('student/' + s.id);
    },
    enroll(f, el) { const s = S.students.get(ref(el.dataset.id)), c = S.courses.get(f.get('course')); if (!c) fail('اختر الدورة.'); return save('enroll', { student: wire(s.id), course: +c.id, price: c.price, joined_on: f.get('joined_on'), due_on: opt(f.get('due_on')) }, `تسجيل ${s.name} في ${c.name}`, 'student/' + s.id); },
    pay(f) {
      const [s, c] = f.get('to').split('|'), amount = round(+f.get('amount')), on = f.get('paid_on') || today(), e = S.enr.find(e => e.student === s && e.course === c);
      if (!e) fail('اختر الطالب من القائمة.'); if (!(amount > 0)) fail('أدخل المبلغ.'); if (on > today()) fail('التاريخ لا يكون في المستقبل.');
      return save('payment', { student: wire(s), course: +c, amount, method: f.get('method'), paid_on: on, note: opt(f.get('note')), payer_account: (D.center.accounts || ['transfer']).includes(f.get('method')) ? opt(f.get('payer_account').trim()) : null }, `دفعة ${money(amount)} من ${e.s.name}`, id => 'receipt/' + id);
    },
    book(f) {
      const d = Object.fromEntries(['type', 'date', 'starts_at', 'ends_at'].map(k => [k, f.get(k)])), c = S.courses.get(f.get('course_id')); if (!c) fail('اختر الدورة من القائمة.'); if (!d.date) fail('حدد اليوم.'); if (d.ends_at <= d.starts_at) fail('وقت النهاية يجب أن يكون بعد وقت البداية.');
      Object.assign(d, { course_id: +c.id, room_id: +f.get('room_id'), teacher_id: +f.get('teacher_id') || c.teacher_id, note: opt(f.get('note')) });
      const x = hits(sessions(d.date), d.room_id, d.teacher_id, mins(d.starts_at), mins(d.ends_at));
      if (x) {
        const list = suggest(d); $('clash').innerHTML = `<section class="clash" role="alert"><h2>هذا الوقت محجوز</h2><p>${String(x.room_id) === String(d.room_id) ? 'القاعة محجوزة' : 'المدرس لديه حصة'}: ${name('courses', x.course_id)}، من ${t12(x.starts_at)} إلى ${t12(x.ends_at)}.</p>${list.length ? `<h3>أوقات متاحة، اضغط على ما يناسبك</h3><div class="row">${list.map(s => `<button type="button" class="btn" data-use="${esc(JSON.stringify(s))}">${name('rooms', s.room_id)}، ${date(s.date, true)}، ${t12(s.starts_at)} – ${t12(s.ends_at)}</button>`).join('')}</div>` : ''}</section>`;
        $('clash').scrollIntoView({ block: 'start' }); return;
      }
      draft = null; day0 = d.date;
      return save('session.create', d, `حجز ${c.name}، ${date(d.date, true)} ${t12(d.starts_at)}`, 'schedule/' + d.date);
    },
    cancel(f, el) { const s = S.sessions.get(ref(el.dataset.id)); return save('session.cancel', { session: wire(s.id) }, `إلغاء حصة ${S.courses.get(String(s.course_id))?.name || ''}، ${date(s.date)}`, 'schedule/' + s.date); },
    attendance(f) { const s = S.sessions.get(ref(f.get('id'))); return save('attendance', { session: wire(s.id), was: s.status, roster: roster(s).map(x => wire(x.id)), present: f.getAll('present').map(wire) }, `حضور ${S.courses.get(String(s.course_id))?.name || ''}، ${date(s.date)}`, 'schedule/' + s.date); },
    expense(f) { const amount = round(+f.get('amount')); if (!(amount > 0)) fail('أدخل المبلغ.'); return save('expense', { title: f.get('title').trim(), category: f.get('category'), amount, spent_on: f.get('spent_on') }, `مصروف ${money(amount)}: ${f.get('title')}`, 'expenses'); },
    payout(f) { const amount = round(+f.get('amount')), c = +f.get('course_id') || null, t = +f.get('teacher_id'); if (!(amount > 0)) fail('أدخل المبلغ.'); return save('payout', { teacher_id: t, course_id: c, month: c ? null : today().slice(0, 7), amount, method: f.get('method'), paid_on: f.get('paid_on'), note: opt(f.get('note')) }, `دفع ${money(amount)} للمدرس ${S.teachers.get(String(t))?.name || ''}`, 'payouts'); },
  };

  /* ---------- الأحداث ---------- */
  document.addEventListener('submit', async e => {
    const f = e.target.closest('form[data-do]'); if (!f || e.defaultPrevented) return;
    e.preventDefault(); if (f.dataset.saving) return; f.dataset.saving = 1;
    const err = f.querySelector('.err'); if (err) err.textContent = '';
    try { await DO[f.dataset.do](new FormData(f), f); } catch (x) { if (!x.say) console.error(x); if (err) err.textContent = x.say || 'تعذر الحفظ على الجهاز. تأكد من وجود مساحة كافية.'; } finally { delete f.dataset.saving; delete f.dataset.sure; }
  });
  view.addEventListener('input', e => { const f = e.target.closest('form'); if (f) f.dataset.dirty = 1; if (e.target.id === 'q') { q = e.target.value; const at = e.target.selectionStart; render(); $('q').focus(); $('q').setSelectionRange(at, at); } });
  view.addEventListener('change', e => { if (e.target.id === 'goto' && e.target.value) go('schedule/' + e.target.value); });
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-op],[data-use],[data-book],[data-now],[data-more]'); if (!b) { if (e.target.closest('#nav a')) $('nav').classList.remove('open'); return; }
    if ('more' in b.dataset) { $('nav').classList.toggle('open'); return scrollTo(0, 0); }
    if (b.dataset.book) { const [room_id, date, starts_at] = b.dataset.book.split('|'); draft = { room_id, date, starts_at, ends_at: clock(Math.min(1425, mins(starts_at) + 60)) }; day0 = date; return; }
    if (b.dataset.use) { const s = JSON.parse(b.dataset.use), f = view.querySelector('[data-do=book]'); for (const k in s) { const i = f.elements[k]; if (i.options && ![...i.options].some(o => o.value === String(s[k]))) i.add(new Option(t12(s[k]), s[k])); i.value = s[k]; } $('clash').innerHTML = ''; f.querySelector('.save .main').focus(); return say('عُبئ النموذج بالوقت المختار. اضغط «تأكيد الحجز».'); }
    if ('now' in b.dataset) { b.disabled = true; const r = await sync(true); b.disabled = false; return say({ ok: 'اكتملت المزامنة.', offline: 'لا يوجد اتصال بالإنترنت الآن.', login: 'سجّل الدخول أولاً.', error: 'لم تكتمل المزامنة. أعد المحاولة بعد قليل.' }[r.state]); }
    const o = O.find(o => o.seq === +b.dataset.op); if (!o) return;
    if ('drop' in b.dataset) {
      const tied = O.filter(x => x !== o && [x.data.student, x.data.session, ...(x.data.present || []), ...(x.data.roster || [])].includes(o.uuid) && x.state !== 'done');
      if (!await wisam.ask('حذف «' + o.label + '»؟ لن تُرفع إلى السيرفر.' + (tied.length ? ' وستُحذف معها ' + tied.length + ' عملية مرتبطة بها.' : ''))) return;
      for (const x of [o, ...tied]) await Sync.remove(x.seq);
      return refresh(true);
    }
    const data = { ...o.data }; if (b.dataset.choice) data.choice = b.dataset.choice; if (b.dataset.slot) Object.assign(data, o.suggest[b.dataset.slot]);
    await Sync.change(o.seq, { data, state: 'pending', message: '', choices: null, suggest: null }); await refresh(true); sync();
  });
  addEventListener('hashchange', () => { if (location.hash === shown) return; const [v] = route(); if (v !== 'book') draft = null; render(); scrollTo(0, 0); $('nav').classList.remove('open'); });
  addEventListener('online', () => sync()); addEventListener('offline', () => { net = 'offline'; status(); });
  addEventListener('beforeunload', e => { if (busy()) e.preventDefault(); });
  if (Sync.bus) Sync.bus.onmessage = () => refresh();
  setInterval(() => { if (document.visibilityState === 'visible' && navigator.onLine) sync(); }, 30000);
  refresh(true).then(() => sync()).catch(e => { console.error(e); view.innerHTML = blank('لا يسمح هذا المتصفح بحفظ البيانات. لا تستخدم وضع التصفح الخفي.'); });
})();
