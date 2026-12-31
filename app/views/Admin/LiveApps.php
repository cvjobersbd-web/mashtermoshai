<?php
/** Admin → লাইভ ক্লাসের আবেদন: টিচারের তথ্য ও যোগাযোগ, প্লাটফর্ম ফি পাঠানো, পেমেন্ট দেখে Approve / Reject */
$ViewData['Title'] = 'Live Class আবেদন';
$list = is_array($Model) ? $Model : [];
$S = (string)$ViewBag->S; $C = $ViewBag->Counts ?? [];
$fmt = fn($d) => $d ? date('d M Y, h:i A', strtotime((string)$d)) : '';
$isSuper = admin_is_super();
$stBn = ['Pending' => ['নতুন আবেদন', 'p', 'fa-inbox'], 'FeeSent' => ['ফি পাঠানো — পেমেন্টের অপেক্ষা', 'f', 'fa-hourglass-half'], 'Paid' => ['ফি পরিশোধ — Approve বাকি', 'pd', 'fa-sack-dollar'],
    'Approved' => ['Approved', 'ok', 'fa-circle-check'], 'Rejected' => ['Rejected', 'no', 'fa-circle-xmark']];
$tabs = ['' => 'সব', 'Pending' => 'নতুন আবেদন', 'FeeSent' => 'ফি পাঠানো', 'Paid' => 'ফি পরিশোধ', 'Approved' => 'Approved', 'Rejected' => 'Rejected'];
$total = array_sum($C);
$bdPhone = function (string $n): string { $d = preg_replace('/\D/', '', $n); if (str_starts_with($d, '880')) $d = substr($d, 2); return $d; };
?>
<style>
    .admin-main-content { margin-left: 250px; padding: 20px 20px 90px; min-height: calc(100vh - 80px); }
    .la h2 { color: #08224A; margin: 0; font-size: 24px; }
    .la .sub { color: #64748B; margin: 4px 0 16px; font-size: 14px; max-width: 920px; line-height: 1.6; }
    .la-tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 14px; }
    .la-tabs a { padding: 8px 15px; border-radius: 999px; background: #fff; color: #334155; font-weight: 700; font-size: 13.5px; text-decoration: none; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
    .la-tabs a.on { background: #08224A; color: #fff; } .la-tabs a .n { margin-left: 4px; opacity: .75; }
    .la-tabs a.hot:not(.on) { background: #FEF3C7; color: #92400E; }
    .la-c { background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); border-left: 5px solid #CBD5E1; padding: 18px 20px; margin-bottom: 16px; }
    .la-c.p { border-left-color: #3B82F6; } .la-c.f { border-left-color: #F59E0B; } .la-c.pd { border-left-color: #10B981; } .la-c.ok { border-left-color: #16A34A; } .la-c.no { border-left-color: #DC2626; }
    .la-top { display: flex; gap: 14px; align-items: flex-start; flex-wrap: wrap; }
    .la-av { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; background: #08224A; color: #fff; display: grid; place-items: center; font-weight: 800; flex: none; }
    .la-who { flex: 1 1 260px; min-width: 0; }
    .la-who a.nm { font-weight: 800; font-size: 17px; color: #08224A; text-decoration: none; } .la-who a.nm:hover { text-decoration: underline; }
    .la-who small { display: block; color: #64748B; font-size: 13px; margin-top: 2px; }
    .la-pk { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 700; border-radius: 999px; padding: 3px 10px; margin-top: 6px; }
    .la-pk.y { background: #DCFCE7; color: #166534; } .la-pk.n { background: #F1F5F9; color: #475569; }
    .la-st { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 800; border-radius: 999px; padding: 5px 12px; white-space: nowrap; }
    .la-st.p { background: #DBEAFE; color: #1E40AF; } .la-st.f { background: #FEF3C7; color: #92400E; } .la-st.pd { background: #D1FAE5; color: #065F46; } .la-st.ok { background: #DCFCE7; color: #166534; } .la-st.no { background: #FEE2E2; color: #991B1B; }
    .la-ct { display: flex; gap: 8px; flex-wrap: wrap; margin: 14px 0 4px; }
    .la-ct a, .la-ct button { display: inline-flex; align-items: center; gap: 7px; height: 36px; padding: 0 13px; border-radius: 10px; font-size: 13.5px; font-weight: 700; text-decoration: none; border: 1.5px solid #E2E8F0; background: #fff; color: #0F172A; cursor: pointer; font-family: inherit; }
    .la-ct a:hover, .la-ct button:hover { border-color: #94A3B8; }
    .la-ct .call i { color: #0EA5E9; } .la-ct .wa i { color: #16A34A; } .la-ct .mail i { color: #DC2626; } .la-ct .chat i { color: #7C3AED; } .la-ct .prof i { color: #08224A; }
    .la-ct span.num { color: #64748B; font-weight: 600; }
    .la-body { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 18px; margin-top: 14px; }
    .la-body h3 { margin: 0 0 6px; font-size: 18px; color: #0B1F44; }
    .la-desc { color: #334155; font-size: 14px; line-height: 1.65; max-height: 190px; overflow: auto; background: #F8FAFC; border-radius: 12px; padding: 10px 12px; }
    .la-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .la-facts div { background: #F8FAFC; border-radius: 12px; padding: 9px 12px; } .la-facts small { display: block; color: #64748B; font-size: 12px; } .la-facts b { color: #0B1F44; font-size: 15px; }
    .la-pe { margin-left: 6px; border: 1px solid #CBD5E1; background: #fff; color: #0F172A; border-radius: 8px; height: 26px; padding: 0 9px; font-size: 12px; font-weight: 700; cursor: pointer; font-family: inherit; vertical-align: middle; } .la-pe:hover { border-color: #64748B; }
    .la-promo { display: inline-flex; align-items: center; gap: 7px; margin-top: 10px; color: #DC2626; font-weight: 700; text-decoration: none; word-break: break-all; }
    .la-act { margin-top: 16px; padding-top: 14px; border-top: 1px dashed #E2E8F0; display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; }
    .la-act label { font-size: 12.5px; font-weight: 700; color: #334155; display: block; margin-bottom: 4px; }
    .la-act input { height: 40px; border: 1.5px solid #DCE6F0; border-radius: 10px; padding: 0 12px; font-size: 14px; font-family: inherit; outline: none; }
    .la-act input.fee { width: 130px; } .la-act input.pct { width: 90px; } .la-act input.note { flex: 1 1 220px; min-width: 0; }
    .la-btn { height: 40px; padding: 0 16px; border-radius: 10px; border: none; font-weight: 800; font-size: 14px; cursor: pointer; font-family: inherit; color: #fff; background: #08224A; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; }
    .la-btn.ok { background: #16A34A; } .la-btn.no { background: #DC2626; } .la-btn.fee { background: #F59E0B; } .la-btn.gh { background: #F1F5F9; color: #0F172A; }
    .la-btn:disabled { opacity: .55; cursor: default; }
    .la-info { font-size: 13.5px; border-radius: 10px; padding: 9px 12px; margin-top: 12px; }
    .la-info.f { background: #FFFBEB; color: #92400E; } .la-info.pd { background: #ECFDF5; color: #065F46; } .la-info.no { background: #FEF2F2; color: #991B1B; } .la-info.ok { background: #F0FDF4; color: #166534; }
    .la-empty { background: #fff; border-radius: 18px; text-align: center; padding: 50px 10px; color: #94A3B8; } .la-empty i { font-size: 38px; display: block; margin-bottom: 8px; }
    .la-toast { position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%); background: #0F172A; color: #fff; padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 600; z-index: 3000; display: none; max-width: 92vw; }
    @media (max-width: 992px) { .admin-main-content { margin-left: 0; padding: 14px 14px 80px; } .la-body { grid-template-columns: minmax(0, 1fr); } }
</style>
<?= csrf_field() ?>
<?php partial('Shared/_AdminSidebar'); ?>
<div class="admin-main-content la">
    <h2><i class="fas fa-tower-broadcast" style="color:#DC2626;"></i> লাইভ ক্লাসের আবেদন</h2>
    <p class="sub">টিচার আবেদন করেন → আপনি কথা বলে <b>প্লাটফর্ম ফি</b> ঠিক করে পাঠান → টিচার EPS এ ফি দেন → ফি এসেছে দেখে <b>Approve</b> করলে ক্লাসটা কোর্স পেজে প্রকাশ হয়, শিক্ষার্থীরা কেনে। ক্লাস শেষে টিচারের পাওনা <a href="/Admin/LiveClasses">Live Classes</a> পেজ থেকে পাঠান।<br><b>Content Creator</b> এর আবেদনে প্লাটফর্ম ফি নেই — <b>জন প্রতি ফি</b> বসিয়ে সরাসরি Approve করুন।</p>
    <div class="la-tabs">
        <?php foreach ($tabs as $k => $lb): $n = $k === '' ? $total : (int)($C[$k] ?? 0); ?>
            <a href="/Admin/LiveApps<?= $k !== '' ? '?s=' . $k : '' ?>" class="<?= $S === $k ? 'on' : '' ?><?= in_array($k, ['Pending', 'Paid'], true) && $n ? ' hot' : '' ?>"><?= e($lb) ?><span class="n">(<?= $n ?>)</span></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$list): ?><div class="la-empty"><i class="fas fa-tower-broadcast"></i>এখানে কোনো আবেদন নেই।</div><?php endif; ?>

    <?php foreach ($list as $a): $st = $stBn[$a->AppStatus] ?? $stBn['Pending']; $l = $a->Lesson ?? null; $tid = (int)$a->TeacherId;
        $mob = $bdPhone((string)($a->TeacherMobile ?? '')); $wa = $bdPhone((string)$a->WhatsApp); $mail = trim((string)($a->TeacherEmail ?? ''));
        $fp = $a->FeePay; $fpPending = $fp && $fp->Status === 'Pending'; ?>
        <div class="la-c <?= $st[1] ?>" id="la-<?= (int)$a->Id ?>">
            <div class="la-top">
                <?php if (!is_blank($a->TeacherPhoto ?? null)): ?><img class="la-av" src="<?= e($a->TeacherPhoto) ?>" alt="<?= e($a->TeacherName) ?>" /><?php else: ?><span class="la-av"><?= e(initials((string)$a->TeacherName, 'T')) ?></span><?php endif; ?>
                <div class="la-who">
                    <a class="nm" href="/Profile/Show/<?= $tid ?>" target="_blank" title="প্রোফাইল দেখুন"><?= e($a->TeacherName ?: $a->TeacherUser) ?></a>
                    <small>@<?= e((string)$a->TeacherUser) ?> · আবেদন: <?= e($fmt($a->AppAt ?? $a->CreatedAt)) ?></small>
                    <?php if ($a->Sub): ?><span class="la-pk y"><i class="fas fa-crown"></i> প্যাকেজ চালু — <?= e((string)$a->Sub->PackageName) ?><?= !empty($a->Sub->EndsAt) ? ' · ' . e(date('d M Y', strtotime((string)$a->Sub->EndsAt))) . ' পর্যন্ত' : '' ?></span>
                    <?php else: ?><span class="la-pk n"><i class="fas fa-ban"></i> কোনো প্যাকেজ কেনেননি</span><?php endif; ?>
                </div>
                <span class="la-st <?= $st[1] ?>"><i class="fas <?= $st[2] ?>"></i> <?= e($st[0]) ?></span>
            </div>

            <div class="la-ct">
                <?php if ($mob !== ''): ?><a class="call" href="tel:<?= e($mob) ?>"><i class="fas fa-phone"></i> কল <span class="num"><?= e($mob) ?></span></a><?php endif; ?>
                <?php if ($wa !== ''): ?><a class="wa" href="https://wa.me/88<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> WhatsApp <span class="num"><?= e($wa) ?></span></a><?php endif; ?>
                <?php if ($mail !== ''): ?><a class="mail" href="mailto:<?= e($mail) ?>?subject=<?= rawurlencode('লাইভ ক্লাসের আবেদন — ' . $a->Title) ?>"><i class="fas fa-envelope"></i> ইমেইল <span class="num"><?= e($mail) ?></span></a><?php endif; ?>
                <?php if ($isSuper): ?><form method="post" action="/Chat/AdminStart" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="userId" value="<?= $tid ?>" /><button type="submit" class="chat"><i class="fas fa-comment-dots"></i> সাইটের চ্যাট</button></form><?php endif; ?>
                <a class="prof" href="/Profile/Show/<?= $tid ?>" target="_blank"><i class="fas fa-user"></i> প্রোফাইল</a>
            </div>

            <div class="la-body">
                <div>
                    <h3><?php if ($a->CreatorApp): ?><span class="la-pk y" style="margin:0 6px 0 0;"><i class="fas fa-photo-film"></i> Content Creator</span><?php endif; ?><?= e($a->Title) ?></h3>
                    <div class="la-desc"><?= sanitize_rich_html((string)$a->Description) ?></div>
                    <?php if ($a->PromoUrl !== ''): ?><a class="la-promo" href="<?= e($a->PromoUrl) ?>" target="_blank" rel="noopener"><i class="fab fa-youtube"></i> প্রোমো ভিডিও দেখুন ↗</a><?php endif; ?>
                </div>
                <div class="la-facts">
                    <div><small><?= $a->CreatorApp ? 'সামনের ক্লাস' : 'ক্লাস কবে' ?></small><b><?= $l && $l->StartsAt ? e($fmt($l->StartsAt)) : '—' ?></b></div>
                    <div><small><?= $a->CreatorApp ? 'প্রতিটা ক্লাস' : 'কতক্ষণ' ?></small><b><?= e(bn_num($a->CreatorApp ? $a->ClassMin : (int)($l->DurationMin ?? 0))) ?> মিনিট</b></div>
                    <div><small>শিক্ষার্থী (সর্বোচ্চ)</small><b><?= e(bn_num($a->MaxStudents)) ?> জন</b></div>
                    <div><small>জন প্রতি ফি (লাইভ ক্লাসের প্রাইস)</small><b><?= $a->CreatorApp && !$a->Price ? 'আপনি বসাবেন' : e(taka($a->Price)) ?></b><?php if ($a->AppStatus !== 'Rejected' && !($a->CreatorApp && $a->AppStatus === 'Pending')): ?> <button type="button" class="la-pe" data-price="<?= (int)$a->Id ?>" data-cur="<?= (int)$a->Price ?>" title="জন প্রতি ফি বদলান"><i class="fas fa-pen"></i> বদলান</button><?php endif; ?></div>
                    <div><small>সব সিট বিক্রি হলে</small><b><?= e(taka($a->Price * $a->MaxStudents)) ?></b></div>
                    <?php if (!$a->CreatorApp): ?><div><small>প্লাটফর্ম ফি</small><b><?= $a->PlatformFee !== null ? e(taka($a->PlatformFee)) : '—' ?></b></div><?php endif; ?>
                    <?php if ($a->AppStatus === 'Approved'): ?>
                        <div><small>বিক্রি</small><b><?= e(bn_num($a->Sold)) ?> জন · <?= e(taka($a->Gross)) ?></b></div>
                        <div><small>টিচারের পাওনা (এই ক্লাস)</small><b><?= e(taka($a->TShare)) ?></b></div>
                    <?php endif; ?>
                    <?php if (!is_blank($a->Category)): ?><div><small>বিভাগ</small><b><?= e($a->Category) ?></b></div><?php endif; ?>
                </div>
            </div>

            <?php if ($fp): ?>
                <div class="la-info <?= $fp->Status === 'Approved' ? 'pd' : ($fp->Status === 'Pending' ? 'f' : 'no') ?>">
                    <i class="fas fa-receipt"></i> প্লাটফর্ম ফি এর পেমেন্ট: <b><?= e(taka((int)$fp->Amount)) ?></b> · <?= e((string)$fp->MethodName) ?><?= !is_blank($fp->TxnId) ? ' · TxnID ' . e($fp->TxnId) : '' ?> · <?= e($fmt($fp->CreatedAt)) ?> —
                    <b><?= $fp->Status === 'Approved' ? 'পরিশোধ হয়েছে ✅' : ($fp->Status === 'Pending' ? 'যাচাই বাকি' : 'বাতিল') ?></b>
                    <?php if ($fpPending): ?> · <a href="/Admin/LivePayments">পেমেন্ট পেজে Accept করুন →</a><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($a->AppStatus === 'Rejected' && $a->AppNote !== ''): ?><div class="la-info no"><i class="fas fa-circle-xmark"></i> কারণ: <?= e($a->AppNote) ?></div><?php endif; ?>

            <div class="la-act" data-id="<?= (int)$a->Id ?>">
                <?php if ($a->CreatorApp && $a->AppStatus === 'Pending'): ?>
                    <div><label>জন প্রতি ফি (৳)</label><input class="price" type="number" min="10" max="999999" placeholder="যেমন 500" style="width:130px" /></div>
                    <button type="button" class="la-btn ok" data-do="Approve"><i class="fas fa-check"></i> Approve — কোর্স পেজে প্রকাশ</button>
                <?php elseif (in_array($a->AppStatus, ['Pending', 'FeeSent'], true)): ?>
                    <div><label>প্লাটফর্ম ফি (৳)</label><input class="fee" type="number" min="0" max="999999" value="<?= $a->PlatformFee !== null ? (int)$a->PlatformFee : '' ?>" placeholder="যেমন 500" /></div>
                    <button type="button" class="la-btn fee" data-do="fee"<?= $fpPending ? ' disabled title="ফি এর পেমেন্ট যাচাই বাকি"' : '' ?>><i class="fas fa-paper-plane"></i> <?= $a->AppStatus === 'FeeSent' ? 'ফি বদলে পাঠান' : 'ফি ঠিক করে পাঠান' ?></button>
                <?php endif; ?>
                <?php if ($a->AppStatus === 'Paid'): ?>
                    <button type="button" class="la-btn ok" data-do="Approve"><i class="fas fa-check"></i> Approve — কোর্স পেজে প্রকাশ</button>
                <?php elseif ($a->AppStatus === 'FeeSent'): ?>
                    <button type="button" class="la-btn ok" disabled title="টিচার ফি দিলে Approve করা যাবে"><i class="fas fa-check"></i> Approve (ফি পরিশোধের পর)</button>
                <?php endif; ?>
                <?php if ($a->AppStatus === 'Approved'): ?>
                    <a class="la-btn gh" href="/Admin/CourseView/<?= (int)$a->Id ?>"><i class="fas fa-users"></i> শিক্ষার্থী ও ক্লাস</a>
                    <a class="la-btn gh" href="/Course/Details/<?= (int)$a->Id ?>" target="_blank"><i class="fas fa-eye"></i> কোর্স পেজে দেখুন</a>
                    <a class="la-btn gh" href="/Admin/LiveClasses"><i class="fas fa-money-bill-transfer"></i> টিচারকে টাকা পাঠান</a>
                <?php endif; ?>
                <?php if ($a->AppStatus !== 'Rejected' && !($a->AppStatus === 'Approved' && $a->Sold > 0)): ?>
                    <input class="note" type="text" maxlength="300" placeholder="বাতিলের কারণ (ঐচ্ছিক) — টিচার দেখবেন" />
                    <button type="button" class="la-btn no" data-do="Reject"><i class="fas fa-xmark"></i> Reject</button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<script>
(function () {
    var tok = document.querySelector('input[name="__RequestVerificationToken"]').value;
    function toast(m) { var t = document.querySelector('.la-toast'); if (!t) { t = document.createElement('div'); t.className = 'la-toast'; document.body.appendChild(t); } t.textContent = m; t.style.display = 'block'; clearTimeout(t._h); t._h = setTimeout(function () { t.style.display = 'none'; }, 4000); }
    async function post(url, data) {
        var fd = new FormData(); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); }); fd.append('__RequestVerificationToken', tok);
        try { return await (await fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); } catch (e) { return { success: false, message: 'সার্ভারে সমস্যা — আবার চেষ্টা করুন।' }; }
    }
    // জন প্রতি ফি (লাইভ ক্লাসের প্রাইস) — অ্যাডমিন বদলাতে পারেন
    document.addEventListener('click', async function (e) {
        var b = e.target.closest('[data-price]'); if (!b) return;
        var v = prompt('নতুন জন প্রতি ফি (লাইভ ক্লাসের প্রাইস) — টাকায় লিখুন:', b.dataset.cur);
        if (v === null) return; v = String(v).replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }).trim();
        b.disabled = true; var d = await post('/Admin/LiveAppPrice', { id: b.dataset.price, price: v }); b.disabled = false;
        toast(d.message || ''); if (d.success) setTimeout(function () { location.reload(); }, 1200);
    });
    document.addEventListener('click', async function (e) {
        var b = e.target.closest('.la-act [data-do]'); if (!b || b.disabled) return;
        var box = b.closest('.la-act'), id = box.dataset.id, act = b.dataset.do, d;
        if (act === 'fee') {
            var fee = box.querySelector('.fee').value.trim();
            if (fee === '') { toast('প্লাটফর্ম ফি দিন (ফি না নিলে 0)।'); return; }
            if (!confirm('প্লাটফর্ম ফি ৳' + fee + ' — টিচারকে পাঠাবেন?')) return;
            b.disabled = true; d = await post('/Admin/LiveAppFee', { id: id, fee: fee });
        } else {
            var note = (box.querySelector('.note') || {}).value || '', pr = box.querySelector('.price');
            if (act === 'Approve' && pr && !(+pr.value >= 10)) { toast('আগে জন প্রতি ফি বসান (অন্তত ৳১০)।'); pr.focus(); return; }
            if (!confirm(act === 'Approve' ? 'Approve করলে ক্লাসটা কোর্স পেজে প্রকাশ হবে। করবেন?' : 'আবেদনটা বাতিল করবেন?')) return;
            b.disabled = true; d = await post('/Admin/LiveAppDecide', { id: id, action: act, note: note, price: pr ? pr.value : '' });
        }
        b.disabled = false; toast(d.message || '');
        if (d.success) setTimeout(function () { location.reload(); }, 1200);
    });
})();
</script>
