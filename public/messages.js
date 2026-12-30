// قسم الرسائل: يجهّز رسالة لكل شخص، ثم يفتحها في واتساب أو في تطبيق الرسائل بالترتيب
(() => {
  const src = document.getElementById('data');
  if (!src) return;
  const D = JSON.parse(src.textContent), $ = s => document.querySelector(s), all = s => [...document.querySelectorAll(s)];
  const ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (/Mac/.test(navigator.userAgent) && navigator.maxTouchPoints > 1), mobile = ios || /Android/i.test(navigator.userAgent);
  const read = k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } }, save = (k, v) => { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, JSON.stringify(v)); } catch {} };
  const radio = n => $(`[name=${n}]:checked`)?.value, set = (n, v) => { const i = $(`[name=${n}][value="${v}"]`); if (i) i.checked = true; };
  const people = n => n === 1 ? 'شخص واحد' : n === 2 ? 'شخصين' : n % 100 >= 3 && n % 100 <= 10 ? n + ' أشخاص' : n + ' شخصاً';
  const url = location.pathname + location.search;

  let rows = D.people;
  if (D.picked) { let ids = []; try { ids = JSON.parse(sessionStorage.getItem('picked') || '[]').map(String); } catch {} const s = read('wisam-send'); if (!ids.length && s?.url === url) ids = s.ids.map(String); rows = rows.filter(r => ids.includes(String(r.id))); }
  const off = new Set(), box = $('#text'), offer = $('#offer select');

  // النصوص الجاهزة، وما يعدله المستخدم يُحفظ على جهازه للمرة القادمة
  const hello = to => to === 'guardian' ? 'السلام عليكم، ولي أمر [الاسم]،' : 'السلام عليكم [الاسم]،';
  const ready = (kind, to) => {
    if (kind === 'fees') return hello(to) + '\nنذكركم بأن الرسوم المتبقية عن [الدورة] هي [المبلغ]، وموعدها [الموعد].\nإذا دفعتم فلا داعي للرد على هذه الرسالة. شكراً لكم.\n[المركز]';
    const c = kind === 'promo' && D.offers.find(o => String(o.id) === offer.value);
    if (kind === 'promo') return c ? hello(to) + '\nيسرنا دعوتكم للتسجيل في دورة «' + c.name + '» مع ' + c.teacher + '.' + (c.from ? '\nتبدأ ' + c.from + '.' : '') + (c.price ? '\nالرسوم: ' + c.price + '.' : '') + '\nللتسجيل أو الاستفسار تواصلوا معنا.\n[المركز]' : '';
    return hello(to) + '\n\n[المركز]';
  };
  const slot = () => 'wisam-text-' + radio('kind') + '-' + radio('to') + (radio('kind') === 'promo' ? '-' + offer.value : '');
  const fill = () => {
    box.value = read(slot()) ?? ready(radio('kind'), radio('to'));
    set('named', box.value.includes('[الاسم]') || !box.value ? 1 : 0);
    $('#offer').hidden = radio('kind') !== 'promo'; draw();
  };

  const NEED = { '[المبلغ]': ['amount', 'لا رسوم عليه'], '[الموعد]': ['due', 'لا رسوم عليه'], '[الدورة]': ['course', 'غير مسجل في دورة'] };
  const write = (text, r) => text.replace(/\[(الاسم|المبلغ|الموعد|الدورة|المركز)\]/g, (_, k) => ({ الاسم: r.name, المبلغ: r.amount, الموعد: r.due, المركز: D.center, الدورة: /\[(المبلغ|الموعد)\]/.test(text) ? r.owed_course : r.course })[k]);
  /** من ستصله الرسالة، ومن لن تصله ولماذا */
  const build = (o, list) => {
    const go = [], no = [], seen = new Map();
    for (const r of list) {
      const num = o.to === 'guardian' ? r.guardian_to : r.to, raw = o.to === 'guardian' ? r.guardian_phone : r.phone;
      const miss = Object.entries(NEED).find(([k, [f]]) => o.text.includes(k) && !r[f]);
      const why = o.kind === 'promo' && r.in.includes(+o.offer) ? 'مسجل في هذه الدورة' : miss ? miss[1][1] : !num ? (raw ? 'رقم غير صالح: ' + raw : o.to === 'guardian' ? 'لا يوجد رقم ولي الأمر' : 'لا يوجد رقم') : '';
      if (why) { no.push({ r, why, fix: !num && !miss }); continue; }
      const text = write(o.text, r), same = seen.get(num + text);
      if (same) { no.push({ r, why: 'الرقم نفسه مع ' + same + '، فتصله رسالة واحدة' }); continue; }
      seen.set(num + text, r.name); go.push({ r, num, text });
    }
    return { go, no };
  };
  const state = () => ({ kind: radio('kind'), to: radio('to'), offer: offer.value, text: box.value.trim(), way: radio('way') });
  // الرسالة العربية 70 حرفاً، وإذا طالت صارت أجزاء من 67
  const parts = t => /^[\x20-\x7e\n]*$/.test(t) ? (t.length <= 160 ? 1 : Math.ceil(t.length / 153)) : t.length <= 70 ? 1 : Math.ceil(t.length / 67);

  let ready2go = [];
  const draw = () => {
    const o = state(), { go, no } = build(o, rows), left = go.filter(x => !off.has(x.r.id)); ready2go = left;
    $('#names summary span').textContent = rows.length ? `ستصل إلى ${people(left.length)}. اضغط لعرض الأسماء` : 'لا يوجد طلاب بهذه المواصفات';
    $('#names .people').replaceChildren(...go.map(x => {
      const l = document.createElement('label'), i = document.createElement('input'), s = document.createElement('span'), m = document.createElement('small');
      l.className = 'check'; i.type = 'checkbox'; i.checked = !off.has(x.r.id); i.onchange = () => { i.checked ? off.delete(x.r.id) : off.add(x.r.id); draw(); };
      s.textContent = x.r.name; m.className = 'mut'; m.textContent = x.r.amount ? 'عليه ' + x.r.amount : ''; l.append(i, s, m); return l;
    }));
    $('#left').hidden = !no.length; $('#left summary span').textContent = `لن تصل إلى ${people(no.length)}. اضغط لمعرفة السبب`;
    $('#left ul').replaceChildren(...no.map(x => { const li = document.createElement('li'); li.textContent = x.r.name + ': ' + x.why + ' '; if (x.fix && D.edit) { const a = document.createElement('a'); a.href = D.edit + '/' + x.r.id + '/edit'; a.textContent = 'تعديل الرقم'; li.append(a); } return li; }));
    const one = left[0];
    $('#for').textContent = one ? 'هكذا تصل إلى ' + one.r.name + ':' : 'هكذا تصل الرسالة:'; $('#preview').textContent = one ? one.text : o.text; $('#preview').hidden = !o.text;
    const sms = o.way === 'sms', n = left.reduce((s, x) => s + parts(x.text), 0);
    $('#way-note').textContent = sms ? (mobile ? '' : 'رسائل الشريحة تعمل من الجوال فقط. افتح هذه الصفحة من جوالك. ') + (left.length ? `تُخصم من رصيد الشريحة أو باقتها: حوالي ${n} رسالة.` : '') : 'تُرسل من رقم واتساب الموجود على هذا الجهاز.';
    const blank = !o.text ? (o.kind === 'promo' && !o.offer ? 'اختر الدورة المعلن عنها أولاً.' : 'اكتب نص الرسالة أولاً.') : o.kind === 'general' && o.text === ready('general', o.to).trim() ? 'اكتب نص الرسالة أولاً.' : /\[(?!(الاسم|المبلغ|الموعد|الدورة|المركز)\])[^\]\n]*\]/.test(o.text) ? 'في النص كلمة بين قوسين [ ] غير معروفة. صححها أو احذفها.' : !left.length ? 'لا يوجد من تصله الرسالة.' : '';
    $('#stop').textContent = blank; $('#start').disabled = !!blank || (sms && !mobile); $('#start').textContent = 'ابدأ الإرسال' + (left.length ? ' إلى ' + people(left.length) : '');
  };

  // الأزرار التي تضيف بيانات الشخص إلى النص
  [['[الاسم]', 'اسم الطالب'], ['[الدورة]', 'الدورة'], ...(D.money ? [['[المبلغ]', 'المبلغ المستحق'], ['[الموعد]', 'موعد الدفع']] : []), ['[المركز]', 'اسم المركز']].forEach(([k, t]) => {
    const b = document.createElement('button'); b.type = 'button'; b.className = 'btn small'; b.textContent = t;
    b.onclick = () => { box.setRangeText(k, box.selectionStart, box.selectionEnd, 'end'); box.focus(); typed(); }; $('#chips').append(b);
  });
  const reset = document.createElement('button'); reset.type = 'button'; reset.className = 'btn small'; reset.textContent = 'استعادة النص الجاهز'; reset.onclick = () => { save(slot(), null); fill(); }; $('#chips').append(reset);
  const typed = () => { save(slot(), box.value); set('named', box.value.includes('[الاسم]') ? 1 : 0); draw(); };
  box.addEventListener('input', typed);
  all('[name=named]').forEach(i => i.addEventListener('change', () => {
    if (i.value === '0') box.value = box.value.replace(/ولي أمر \[الاسم\]/g, 'ولي الأمر الكريم').replace(/ ?\[الاسم\]/g, '');
    else if (!box.value.includes('[الاسم]')) { const h = hello(radio('to')), lines = box.value.split('\n'); if (/^السلام عليكم/.test(lines[0]) && lines[0].length < 40) lines[0] = h; else lines.unshift(h); box.value = lines.join('\n'); }
    save(slot(), box.value); draw();
  }));
  all('[name=kind],[name=to]').forEach(i => i.addEventListener('change', fill)); offer.addEventListener('change', fill);
  all('[name=way]').forEach(i => i.addEventListener('change', () => { save('wisam-way', i.value); draw(); }));
  all('[data-every]').forEach(b => b.addEventListener('click', () => { off.clear(); if (b.dataset.every === '0') rows.forEach(r => off.add(r.id)); draw(); }));
  // تغيير الدورة أو الرسوم يحدّث الأسماء مباشرة
  $('#who')?.addEventListener('change', e => { if (e.target.name === 'course' || e.target.name === 'owing') $('#who').requestSubmit(); });

  D.offers.forEach(o => offer.add(new Option(o.name, o.id))); if (!D.offers.length) $('[data-offer]').hidden = true; if (!D.money) $('[data-money]').hidden = true;
  if (D.promo && D.offers.some(o => o.id === D.promo)) { offer.value = D.promo; set('kind', 'promo'); } else set('kind', D.owing ? 'fees' : 'general');
  set('way', mobile ? read('wisam-way') || 'whatsapp' : 'whatsapp'); fill();

  // الإرسال بالترتيب. يُحفظ التقدم على الجهاز، فإن أُغلق التطبيق تكمل من حيث توقفت
  let S = null, list = [], cur = null, busy = false;
  const link = (way, x) => way === 'sms' ? `sms:+${x.num}${ios ? '&' : '?'}body=${encodeURIComponent(x.text)}` : mobile ? `whatsapp://send?phone=${x.num}&text=${encodeURIComponent(x.text)}` : `https://wa.me/${x.num}?text=${encodeURIComponent(x.text)}`;
  const keep = () => save('wisam-send', S);
  const step = () => {
    busy = false; cur = list.find(x => !S.done.includes(x.r.id) && !S.skip.includes(x.r.id));
    const n = list.filter(x => S.done.includes(x.r.id)).length, skipped = list.filter(x => S.skip.includes(x.r.id)), last = list.find(x => x.r.id === S.last);
    $('#count').textContent = `${n} من ${list.length}`; $('#sender .meter u').style.width = (list.length ? n / list.length * 100 : 0) + '%';
    $('#last').hidden = !last; if (last) $('#last span').textContent = 'فُتحت رسالة ' + last.r.name + '.';
    $('#now').hidden = !cur; $('#end').hidden = !!cur; $('#pause').hidden = !cur;
    if (!cur) { $('#end p').textContent = `فُتحت الرسالة إلى ${people(n)}.` + (skipped.length ? ' تخطيت: ' + skipped.map(x => x.r.name).join('، ') + '.' : ''); $('#again').hidden = !skipped.length; return; }
    $('#now h2').textContent = cur.r.name; $('#now .mut').textContent = '+' + cur.num; $('#now .bubble').textContent = cur.text;
    const a = $('#open'), b = $('#other'), wa = S.way === 'whatsapp', desk = x => { mobile || x.href.startsWith('sms') ? x.removeAttribute('target') : x.target = 'wisam-whatsapp'; };
    a.href = link(S.way, cur); a.textContent = wa ? 'افتح الرسالة في واتساب' : 'افتح الرسالة لإرسالها'; desk(a);
    b.hidden = !mobile; b.href = link(wa ? 'sms' : 'whatsapp', cur); b.textContent = wa ? 'أرسلها من الشريحة' : 'أرسلها بواتساب';
    $('#tip').textContent = 'اضغط زر الإرسال هناك، ثم ارجع إلى هنا لتجد الشخص التالي.';
  };
  const run = () => { list = build(S, rows.filter(r => S.ids.includes(r.id))).go; $('#compose').hidden = true; $('#sender').hidden = false; step(); scrollTo(0, 0); };
  const opened = e => { if (busy) return e.preventDefault(); busy = true; S.done.push(cur.r.id); S.last = cur.r.id; keep(); setTimeout(() => { if (busy && document.visibilityState === 'visible') step(); }, 1500); };
  $('#open').addEventListener('click', opened); $('#other').addEventListener('click', opened);
  document.addEventListener('visibilitychange', () => { if (S && busy && document.visibilityState === 'visible') step(); });
  $('#last button').addEventListener('click', () => { S.done = S.done.filter(i => i !== S.last); const x = list.findIndex(i => i.r.id === S.last); list.unshift(...list.splice(x, 1)); S.last = null; keep(); step(); });
  $('#skip').addEventListener('click', () => { if (busy) return; S.skip.push(cur.r.id); S.last = null; keep(); step(); });
  $('#again').addEventListener('click', () => { S.skip = []; S.last = null; keep(); step(); });
  const back = () => { S = null; $('#sender').hidden = true; $('#compose').hidden = false; offerResume(); scrollTo(0, 0); };
  $('#pause').addEventListener('click', back);
  $('#finish').addEventListener('click', () => { save('wisam-send', null); back(); });
  $('#start').addEventListener('click', async () => {
    const old = read('wisam-send'); if (old && old.user === D.user && old.done.length && !await wisam.ask('لديك إرسال سابق لم يكتمل. هل تبدأ إرسالاً جديداً بدلاً منه؟')) return;
    S = { ...state(), user: D.user, url, ids: ready2go.map(x => x.r.id), done: [], skip: [], last: null }; keep(); run();
  });
  function offerResume() {
    const s = read('wisam-send'); $('#resume').hidden = true; if (!s || s.user !== D.user) return;
    const n = s.ids.length - s.done.length; if (n < 1) return save('wisam-send', null);
    $('#resume').hidden = false; $('#resume span').textContent = `إرسال لم يكتمل: باقٍ ${n} من ${s.ids.length}.`;
    $('#resume [data-go]').onclick = () => { if (s.url === url) { S = s; run(); } else { location.href = s.url + '#go'; } };
    $('#resume [data-drop]').onclick = () => { save('wisam-send', null); offerResume(); };
  }
  offerResume();
  if (location.hash === '#go') { const s = read('wisam-send'); history.replaceState(null, '', url); if (s?.url === url && s.user === D.user) { S = s; run(); } }
})();
