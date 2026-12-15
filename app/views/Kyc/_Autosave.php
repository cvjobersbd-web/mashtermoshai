<?php
/**
 * ফর্ম নিজে নিজে সেভ (খসড়া) — অর্ধেক পূরণ করে চলে গেলেও আবার এসে সেখান থেকেই শুরু।
 * লেখা: থামার একটু পরেই সার্ভারে সেভ · ছবি: বাছাই করলেই আপলোড (ব্যক্তিগত ফোল্ডারে, শুধু নিজে আর অ্যাডমিন দেখেন)
 * দরকার: $form (student | teacher), $formId, $files (ইনপুটের name => খসড়ার ঘর), $draftAt (আগের খসড়া থাকলে সময়)
 */
$draftAt = $draftAt ?? null;
?>
<?php if ($draftAt): ?>
    <div class="as-restored" id="asRestored">
        <i class="fas fa-clock-rotate-left"></i>
        <div><b>আগের অসম্পূর্ণ ফর্ম ফিরিয়ে আনা হয়েছে</b><span>আপনি যত টুকু পূরণ করেছিলেন (<?= e(fmt_date($draftAt, 'd M, h:i A')) ?>) সব বসানো আছে — বাকিটা পূরণ করুন।</span></div>
        <button type="button" id="asReset">নতুন করে শুরু</button>
    </div>
<?php endif; ?>
<style>
    .as-restored { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; background: #EFF7FF; border: 1px solid #CFE4FB; color: #24476E; border-radius: 14px; padding: 12px 14px; margin: 0 0 14px; font-size: 14px; line-height: 1.5; }
    .as-restored > i { color: #1A6FD8; font-size: 20px; }
    .as-restored > div { flex: 1 1 240px; min-width: 0; } .as-restored b { display: block; color: #08224A; }
    .as-restored button { border: 1.5px solid #CFE4FB; background: #fff; color: #1A6FD8; font-weight: 700; border-radius: 10px; padding: 7px 14px; cursor: pointer; font-family: inherit; }
    .as-st { position: fixed; left: 16px; bottom: 16px; z-index: 2500; background: #0F172A; color: #fff; font-size: 13px; padding: 8px 14px; border-radius: 10px; opacity: 0; transform: translateY(8px); transition: opacity .25s, transform .25s; pointer-events: none; }
    .as-st.on { opacity: 1; transform: none; } .as-st.err { background: #B91C1C; }
    @media (max-width: 600px) { .as-st { left: 12px; right: 12px; bottom: 84px; text-align: center; } }
</style>
<script>
(function () {
    var FORM = <?= js($form) ?>, FILES = <?= js($files) ?>;
    function start() {
        var f = document.getElementById(<?= js($formId) ?>); if (!f) return;
        var tokEl = document.querySelector('input[name="__RequestVerificationToken"]');
        var st = document.createElement('div'); st.className = 'as-st'; document.body.appendChild(st);
        var stT;
        function say(m, bad) { st.textContent = m; st.className = 'as-st on' + (bad ? ' err' : ''); clearTimeout(stT); stT = setTimeout(function () { st.className = 'as-st' + (bad ? ' err' : ''); }, bad ? 4000 : 1800); }
        function post(url, fd, keep) {
            fd.append('form', FORM); if (tokEl) fd.append('__RequestVerificationToken', tokEl.value);
            return fetch(url, { method: 'POST', body: fd, keepalive: !!keep, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); });
        }
        // লেখাগুলো — ছবি, টোকেন আর পেজের নিয়ন্ত্রণের ঘর বাদে
        function serialize() {
            var fd = new FormData(f), p = new URLSearchParams();
            fd.forEach(function (v, k) { if (typeof v !== 'string' || k === '__RequestVerificationToken' || k === 'edit' || k === 'next' || k === 'UserId') return; p.append(k, v); });
            return p.toString();
        }
        var last = serialize(), tm = null, busy = false;
        function save(keep) {
            clearTimeout(tm);
            var s = serialize(); if (s === last || busy) return;
            busy = true; var fd = new FormData(); fd.append('data', s);
            post('/Kyc/SaveDraft', fd, keep).then(function (d) { busy = false; if (d && d.success) { last = s; if (!keep) say('✓ সেভ হয়েছে — পরে এলেও এখান থেকেই শুরু করতে পারবেন'); } })
                .catch(function () { busy = false; });
        }
        function later() { clearTimeout(tm); tm = setTimeout(save, 1500); }
        f.addEventListener('input', later); f.addEventListener('change', later);
        // আলাদা পেজে গেলে / ট্যাব বন্ধ করলে — সাথে সাথে
        document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') save(true); });
        window.addEventListener('pagehide', function () { save(true); });
        // ছবি — বাছাই করলেই আপলোড
        Object.keys(FILES).forEach(function (name) {
            var inp = f.querySelector('input[type="file"][name="' + name + '"]'); if (!inp) return;
            inp.addEventListener('change', function () {
                var file = inp.files && inp.files[0]; if (!file) return;
                var fd = new FormData(); fd.append('field', FILES[name]); fd.append('file', file);
                say('ছবি সেভ হচ্ছে…');
                post('/Kyc/DraftFile', fd).then(function (d) {
                    if (d && d.success) { inp.dataset.kycHas = '1'; inp.dataset.asSaved = '1'; say('✓ ছবি সেভ হয়েছে'); }
                    else say((d && d.message) || 'ছবি সেভ হয়নি — জমা দেওয়ার সময় আবার চেষ্টা হবে।', true);
                }).catch(function () { say('ইন্টারনেট সমস্যা — ছবি পরে আবার সেভ হবে।', true); });
            });
        });
        // জমা দেওয়ার সময়: আগেই সেভ হয়ে যাওয়া ছবি আবার পাঠানোর দরকার নেই (সার্ভার খসড়া থেকে নেয়)
        f.addEventListener('submit', function () {
            Object.keys(FILES).forEach(function (name) { var inp = f.querySelector('input[type="file"][name="' + name + '"]'); if (inp && inp.dataset.asSaved === '1') inp.disabled = true; });
            setTimeout(function () { Object.keys(FILES).forEach(function (name) { var inp = f.querySelector('input[type="file"][name="' + name + '"]'); if (inp) inp.disabled = false; }); }, 50);
        }, true);
        var rs = document.getElementById('asReset');
        if (rs) rs.addEventListener('click', function () {
            if (!confirm('এখন পর্যন্ত পূরণ করা সব তথ্য আর ছবি মুছে নতুন করে শুরু করবেন?')) return;
            rs.disabled = true;
            post('/Kyc/DiscardDraft', new FormData()).then(function () { location.href = location.pathname + location.search; }).catch(function () { rs.disabled = false; });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
