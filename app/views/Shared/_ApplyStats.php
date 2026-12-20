<?php
/**
 * পোস্টের Apply হিসাব — শুধু Super Admin দেখে (কার্ডের নিচে খোলা-বন্ধ করা যায়)।
 * $rows = Obj[] (GetCircularApplyStats / GetTeachPostApplyStats), $who = 'টিচার' | 'শিক্ষার্থী', $note = খালি হলে দেখানোর লেখা
 * $kind = 'c' (Tuition Circular) | 't' (Want to Teach) — "বিস্তারিত" পপআপের জন্য
 */
$rows = $rows ?? []; $who = $who ?? 'টিচার'; $kind = ($kind ?? 'c') === 't' ? 't' : 'c';
$n = count($rows);
$nPkg = count(array_filter($rows, fn($r) => $r->ViaName !== '' && !$r->IsApply));
$nApply = count(array_filter($rows, fn($r) => $r->IsApply));
$money = array_sum(array_map(fn($r) => $r->IsApply ? (int)$r->Amount : 0, $rows));
if (empty($GLOBALS['__apsCss'])): $GLOBALS['__apsCss'] = true; ?>
<style>
    .aps { margin: 10px 0 0; border: 1px dashed #C7D2FE; background: #F5F7FF; border-radius: 12px; font-size: 13px; color: #1E293B; }
    .aps > summary { list-style: none; cursor: pointer; padding: 8px 12px; display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; font-weight: 700; color: #3730A3; }
    .aps > summary::-webkit-details-marker { display: none; }
    .aps > summary .aps-k { font-weight: 600; color: #475569; font-size: 12px; background: #fff; border: 1px solid #E0E7FF; border-radius: 999px; padding: 2px 9px; }
    .aps > summary .aps-sa { margin-left: auto; font-size: 11px; font-weight: 700; color: #6D28D9; }
    .aps > summary .aps-ch { transition: transform .2s; }
    .aps[open] > summary .aps-ch { transform: rotate(180deg); }
    .aps-list { list-style: none; margin: 0; padding: 0 12px 10px; max-height: 320px; overflow: auto; }
    .aps-list li { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; padding: 7px 0; border-top: 1px solid #E0E7FF; }
    .aps-list a { font-weight: 700; color: #0F172A; text-decoration: none; }
    .aps-list a:hover { text-decoration: underline; }
    .aps-list .aps-t { color: #64748B; font-size: 12px; }
    .aps-b { margin-left: auto; font-size: 12px; font-weight: 700; border-radius: 8px; padding: 3px 9px; white-space: nowrap; }
    .aps-b.pkg { background: #DCFCE7; color: #166534; }
    .aps-b.one { background: #FEF3C7; color: #92400E; }
    .aps-b.free { background: #E0E7FF; color: #3730A3; }
    .aps-b.unk { background: #F1F5F9; color: #64748B; }
    .aps-empty { padding: 0 12px 10px; color: #64748B; }
    .aps-st { font-size: 11px; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
    .aps-st.Accepted { background: #DCFCE7; color: #166534; } .aps-st.Rejected { background: #FEE2E2; color: #991B1B; } .aps-st.Pending { background: #F1F5F9; color: #475569; }
    .aps-more { border: 1px solid #C7D2FE; background: #fff; color: #3730A3; font-weight: 700; font-size: 12px; border-radius: 8px; padding: 3px 10px; cursor: pointer; }
    .aps-more:hover { background: #EEF2FF; }
    .apd-bg { position: fixed; inset: 0; background: rgba(15,23,42,.55); z-index: 10050; display: flex; align-items: center; justify-content: center; padding: 16px; }
    .apd { background: #fff; border-radius: 16px; width: 100%; max-width: 640px; max-height: 90vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.25); font-size: 14px; color: #1E293B; }
    .apd-h { display: flex; align-items: center; gap: 10px; padding: 14px 18px; border-bottom: 1px solid #E2E8F0; }
    .apd-h b { font-size: 16px; } .apd-h .x { margin-left: auto; border: 0; background: #F1F5F9; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 16px; }
    .apd-b { padding: 6px 18px 18px; overflow: auto; }
    .apd-s { margin-top: 14px; } .apd-s h4 { font-size: 14px; font-weight: 800; margin: 0 0 8px; color: #312E81; display: flex; gap: 8px; align-items: center; }
    .apd-box { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 10px 12px; }
    .apd-big { font-size: 15px; font-weight: 800; } .apd-big.ok { color: #166534; } .apd-big.no { color: #991B1B; } .apd-big.wait { color: #92400E; }
    .apd-mut { color: #64748B; font-size: 12px; }
    .apd-pk { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: center; padding: 6px 0; border-top: 1px solid #E2E8F0; } .apd-pk:first-child { border-top: 0; }
    .apd-tag { font-size: 11px; font-weight: 700; border-radius: 999px; padding: 2px 8px; background: #DCFCE7; color: #166534; } .apd-tag.off { background: #F1F5F9; color: #64748B; }
    .apd-n { padding: 8px 0; border-top: 1px solid #E2E8F0; } .apd-n:first-child { border-top: 0; } .apd-n b { display: block; }
    .apd-chat { display: flex; flex-direction: column; gap: 6px; max-height: 340px; overflow: auto; background: #F1F5F9; border-radius: 12px; padding: 10px; }
    .apd-m { max-width: 80%; padding: 7px 10px; border-radius: 12px; background: #fff; align-self: flex-start; white-space: pre-wrap; word-break: break-word; }
    .apd-m.t { align-self: flex-end; background: #DBEAFE; } .apd-m small { display: block; color: #64748B; font-size: 11px; margin-top: 2px; }
</style>
<script>
(function () {
    function esc(x) { return String(x == null ? '' : x).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function bn(n) { return String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
    function close() { var m = document.getElementById('apdBg'); if (m) m.remove(); document.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') close(); }
    window.openApplyDetail = function (k, id) {
        close();
        var bg = document.createElement('div'); bg.className = 'apd-bg'; bg.id = 'apdBg';
        bg.innerHTML = '<div class="apd" role="dialog" aria-modal="true"><div class="apd-h"><i class="fas fa-magnifying-glass-chart" style="color:#4F46E5"></i><b>Apply এর বিস্তারিত</b><button class="x" type="button" aria-label="বন্ধ">✕</button></div><div class="apd-b"><p class="apd-mut" style="padding:20px 0">লোড হচ্ছে…</p></div></div>';
        document.body.appendChild(bg);
        bg.addEventListener('click', function (e) { if (e.target === bg || e.target.closest('.x')) close(); });
        document.addEventListener('keydown', onKey);
        fetch('/Tuition/ApplyDetail?k=' + k + '&id=' + id, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); }).then(function (d) {
                var b = bg.querySelector('.apd-b');
                if (!d.success) { b.innerHTML = '<p class="apd-mut" style="padding:20px 0">' + esc(d.message || 'তথ্য পাওয়া যায়নি।') + '</p>'; return; }
                var ulink = function (n, id) { return id ? '<a href="/Admin/UserOverview?id=' + id + '" target="_blank" rel="noopener">' + esc(n) + '</a>' : esc(n); };
                var isC = d.kind === 'c';
                var st = d.status === 'Accepted' ? ['ok', '✅ টিউশন পেয়েছে — ' + (isC ? 'শিক্ষার্থী Accept করেছে' : 'টিচার Accept করেছেন')]
                       : d.status === 'Rejected' ? ['no', '❌ পায়নি — ' + (isC ? 'শিক্ষার্থী Reject করেছে' : 'টিচার Reject করেছেন')]
                       : ['wait', '⏳ এখনো Pending — ' + (isC ? 'শিক্ষার্থী সিদ্ধান্ত নেয়নি' : 'টিচার সিদ্ধান্ত নেননি')];
                var h = '<div class="apd-s"><div class="apd-box"><div>' + (isC ? 'টিচার ' : 'শিক্ষার্থী ') + ulink(d.applicant, d.applicantId) + ' → ' + (isC ? 'শিক্ষার্থী ' : 'টিচার ') + ulink(d.poster, d.posterId) + ' এর পোস্টে Apply করেছে</div><div class="apd-mut">Apply: ' + esc(d.appliedAt) + '</div></div></div>';
                h += '<div class="apd-s"><h4><i class="fas fa-flag-checkered"></i> টিউশন পেয়েছে কিনা</h4><div class="apd-box"><div class="apd-big ' + st[0] + '">' + st[1] + '</div>' + (d.statusAt ? '<div class="apd-mut">' + esc(d.statusAt) + '</div>' : '') + '</div></div>';
                h += '<div class="apd-s"><h4><i class="fas fa-box"></i> পোস্টদাতার (' + esc(d.poster) + ') প্যাকেজ</h4><div class="apd-box">';
                if (!d.packages.length) h += '<div class="apd-big no" style="font-size:14px">প্যাকেজ নেই</div><div class="apd-mut">কখনো কোনো ' + (d.posterAud === 'Student' ? 'শিক্ষার্থী' : 'টিচার') + ' প্যাকেজ নেয়নি</div>';
                d.packages.forEach(function (p) {
                    h += '<div class="apd-pk"><b>' + esc(p.name) + '</b><span>' + (p.amount === null ? 'অ্যাডমিনের দেওয়া (ফ্রি)' : '৳' + bn(p.amount)) + '</span>'
                       + '<span class="apd-tag' + (p.active ? '' : ' off') + '">' + (p.active ? 'চালু' : (p.used ? 'ব্যবহার হয়ে গেছে' : 'মেয়াদ শেষ')) + '</span>'
                       + '<span class="apd-mut">কেনা: ' + esc(p.bought) + (p.ends ? ' · মেয়াদ: ' + esc(p.ends) : '') + '</span></div>';
                });
                h += '</div></div>';
                h += '<div class="apd-s"><h4><i class="fas fa-bell"></i> কী নোটিফিকেশন গেছে</h4><div class="apd-box">';
                if (!d.notifs.length) h += '<div class="apd-mut">কোনো নোটিফিকেশন পাওয়া যায়নি</div>';
                d.notifs.forEach(function (n) { h += '<div class="apd-n"><b>' + esc(n.title) + '</b><div>' + esc(n.msg) + '</div><div class="apd-mut">→ ' + esc(n.to) + ' · ' + esc(n.at) + ' · ' + (n.read ? '✓ পড়েছে' : 'এখনো পড়েনি') + '</div></div>'; });
                h += '</div></div>';
                d.chats.forEach(function (c) {
                    if (!c.msgs.length && c.label.indexOf('সরাসরি') === 0) return;
                    h += '<div class="apd-s"><h4><i class="fas fa-comments"></i> ' + esc(c.label) + ' <span class="apd-mut">(' + bn(c.msgs.length) + 'টা মেসেজ · শুধু পড়া যাবে)</span></h4>';
                    if (!c.msgs.length) h += '<div class="apd-box apd-mut">' + (d.status === 'Accepted' ? 'Accept হয়েছে, কিন্তু এখনো কেউ মেসেজ পাঠায়নি' : 'চ্যাট খোলেনি — Accept হলে চ্যাট খোলে') + '</div>';
                    else { h += '<div class="apd-chat">'; c.msgs.forEach(function (m) { h += '<div class="apd-m' + (m.mine ? ' t' : '') + '"><b style="font-size:12px">' + esc(m.from) + '</b><br>' + esc(m.body) + '<small>' + esc(m.at) + (m.read ? ' · ✓ দেখেছে' : '') + '</small></div>'; }); h += '</div>'; }
                    h += '</div>';
                });
                b.innerHTML = h;
            }).catch(function () { bg.querySelector('.apd-b').innerHTML = '<p class="apd-mut" style="padding:20px 0">লোড করা যায়নি, আবার চেষ্টা করুন।</p>'; });
    };
})();
</script>
<?php endif; ?>
<details class="aps">
    <summary>
        <i class="fas fa-chart-simple"></i> Apply: <?= e(bn_num($n)) ?> জন
        <?php if ($n): ?>
            <span class="aps-k">প্যাকেজ দিয়ে <?= e(bn_num($nPkg)) ?></span>
            <span class="aps-k">১টা Apply দিয়ে <?= e(bn_num($nApply)) ?><?= $money ? ' · ৳' . e(bn_num($money)) : '' ?></span>
        <?php endif; ?>
        <span class="aps-sa"><i class="fas fa-lock"></i> শুধু Super Admin</span>
        <i class="fas fa-chevron-down aps-ch"></i>
    </summary>
    <?php if (!$n): ?>
        <div class="aps-empty"><?= e($note ?? 'এখনো কেউ Apply করেনি।') ?></div>
    <?php else: ?>
        <ul class="aps-list">
            <?php foreach ($rows as $r):
                if ($r->ViaName === '') { $cls = 'unk'; $lbl = 'প্যাকেজ পাওয়া যায়নি'; }
                elseif ($r->IsApply) { $cls = 'one'; $lbl = '১টা Apply · ' . ($r->IsFree ? 'অ্যাডমিনের দেওয়া' : '৳' . bn_num((int)$r->Amount)); }
                elseif ($r->IsFree) { $cls = 'free'; $lbl = $r->ViaName . ' · ফ্রি'; }
                else { $cls = 'pkg'; $lbl = $r->ViaName . ' · ৳' . bn_num((int)$r->Amount); }
                $name = trim((string)($r->FullName ?? '')) ?: ((string)($r->UserName ?? '') ?: $who); ?>
                <li>
                    <?php if ($r->Uid): ?><a href="/Admin/UserOverview?id=<?= (int)$r->Uid ?>" target="_blank" rel="noopener"><?= e($name) ?></a>
                    <?php else: ?><b><?= e($name) ?></b><?php endif; ?>
                    <span class="aps-t"><?= $r->Uid ? 'ID ' . (int)$r->Uid . ' · ' : '' ?><?= e(fmt_date($r->CreatedAt, 'd M Y, h:i A')) ?></span>
                    <?php $st = in_array($r->Status ?? '', ['Accepted', 'Rejected'], true) ? $r->Status : 'Pending'; ?>
                    <span class="aps-st <?= $st ?>"><?= ['Accepted' => '✅ Accept', 'Rejected' => '❌ Reject', 'Pending' => '⏳ Pending'][$st] ?></span>
                    <span class="aps-b <?= $cls ?>"><?= e($lbl) ?></span>
                    <button type="button" class="aps-more" onclick="openApplyDetail('<?= $kind ?>', <?= (int)$r->AppId ?>)">বিস্তারিত</button>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</details>
