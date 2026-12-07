<?php
/**
 * লাইভ ক্লাসের আবেদন (টিচার) — টাইটেল, কী শেখাবেন, কতক্ষণ, কতজন, জন প্রতি ফি, প্রোমো ভিডিও, কবে
 * ধাপ: আবেদন → অ্যাডমিন প্লাটফর্ম ফি ঠিক করেন → টিচার EPS এ ফি দেন → অ্যাডমিন Approve → কোর্স পেজে শিক্ষার্থীরা কেনে
 */
$c = $Model; $isEdit = (bool)$c;
$apps = $ViewBag->Apps ?? [];
$cats = $ViewBag->Cats ?? [];
$ViewData['Title'] = 'লাইভ ক্লাসের আবেদন';
$ViewData['Robots'] = 'noindex, nofollow';
$l = $c ? ($c->Lesson ?? null) : null;
$desc = $c ? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", (string)$c->Description)), ENT_QUOTES, 'UTF-8')) : '';
$startVal = $l && $l->StartsAt ? date('Y-m-d\TH:i', strtotime((string)$l->StartsAt)) : '';
$minStart = date('Y-m-d\TH:i', time() + 86400);
$durs = [30 => '৩০ মিনিট', 45 => '৪৫ মিনিট', 60 => '১ ঘণ্টা', 90 => '১ ঘণ্টা ৩০ মিনিট', 120 => '২ ঘণ্টা', 150 => '২ ঘণ্টা ৩০ মিনিট', 180 => '৩ ঘণ্টা'];
$curDur = (int)($l->DurationMin ?? 60);
$sent = (int)input_int('sent', 0);
$stInfo = [
    'Pending'  => ['অ্যাডমিন দেখছেন', 'p', 'fa-hourglass-half', 'অ্যাডমিন আপনার আবেদন দেখে প্লাটফর্ম ফি ঠিক করে দেবেন — দরকার হলে চ্যাট, কল বা WhatsApp এ যোগাযোগ করবেন।'],
    'FeeSent'  => ['প্লাটফর্ম ফি দিন', 'f', 'fa-credit-card', ''],
    'Paid'     => ['ফি পরিশোধ — Approve বাকি', 'pd', 'fa-circle-check', 'ফি পাওয়া গেছে। অ্যাডমিন Approve করলেই ক্লাসটা কোর্স পেজে প্রকাশ হবে।'],
    'Approved' => ['Approve হয়েছে — কোর্স পেজে আছে', 'ok', 'fa-tower-broadcast', ''],
    'Rejected' => ['গ্রহণ করা হয়নি', 'no', 'fa-circle-xmark', ''],
];
?>
<?php partial('Course/_Styles'); ?>
<style>
    .la-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin: 16px 0 20px; }
    .la-steps div { background: #fff; border: 1px solid #E3EAF3; border-radius: 14px; padding: 12px 14px; font-size: 13.5px; color: #475569; line-height: 1.45; }
    .la-steps b { display: flex; align-items: center; gap: 8px; color: #0B1F44; font-size: 14px; margin-bottom: 3px; }
    .la-steps b span { width: 24px; height: 24px; border-radius: 50%; background: #0EA5E9; color: #fff; display: grid; place-items: center; font-size: 12.5px; flex: none; }
    .la-app { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; border: 1px solid #E3EAF3; border-radius: 16px; padding: 14px 16px; margin-bottom: 12px; background: #fff; }
    .la-app h4 { margin: 0 0 4px; font-size: 16px; color: #0B1F44; }
    .la-app .meta { display: flex; flex-wrap: wrap; gap: 6px 14px; color: #64748B; font-size: 13px; }
    .la-app .meta i { color: #94A3B8; margin-right: 3px; }
    .la-app .note { margin-top: 8px; font-size: 13.5px; border-radius: 10px; padding: 8px 12px; background: #F8FAFC; color: #334155; }
    .la-app .note.no { background: #FEF2F2; color: #991B1B; } .la-app .note.f { background: #FFFBEB; color: #92400E; } .la-app .note.ok { background: #F0FDF4; color: #166534; }
    .la-st { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; border-radius: 999px; padding: 4px 11px; margin-bottom: 6px; }
    .la-st.p { background: #EFF6FF; color: #1D4ED8; } .la-st.f { background: #FEF3C7; color: #92400E; } .la-st.pd { background: #ECFDF5; color: #047857; }
    .la-st.ok { background: #DCFCE7; color: #166534; } .la-st.no { background: #FEE2E2; color: #991B1B; }
    .la-act { display: flex; flex-direction: column; gap: 8px; align-items: stretch; }
    .la-sent { background: #F0FDF4; border: 1px solid #BBF7D0; color: #14532D; border-radius: 14px; padding: 12px 16px; margin-bottom: 16px; font-weight: 600; }
    @media (max-width: 760px) { .la-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); } .la-app { grid-template-columns: minmax(0, 1fr); } .la-act { flex-direction: row; flex-wrap: wrap; } }
    @media (max-width: 640px) { .cx-grid2, .cx-grid3 { grid-template-columns: minmax(0, 1fr); } }
</style>
<?= csrf_field() ?>
<div class="cx-page">
    <div class="cx-wrap narrow">
        <a class="cx-back" href="/Teacher/TeacherDashboard"><i class="fas fa-arrow-left"></i> টিচার ড্যাশবোর্ড</a>
        <h1 class="cx-h1"><i class="fas fa-tower-broadcast" style="color:#DC2626;"></i> লাইভ ক্লাসের আবেদন</h1>
        <p class="cx-sub">আপনার নিজের লাইভ ক্লাস — শিক্ষার্থীরা কোর্স পেজ থেকে জন প্রতি ফি দিয়ে কিনে সরাসরি ক্লাসে যোগ দেবে। ক্লাস শেষে অ্যাডমিন আপনার পাওনা টাকা পাঠাবেন।</p>
        <div class="la-steps">
            <div><b><span>১</span> আবেদন</b>নিচের ফর্ম পূরণ করে পাঠান</div>
            <div><b><span>২</span> প্লাটফর্ম ফি</b>অ্যাডমিন ফি ঠিক করলে EPS এ দিন</div>
            <div><b><span>৩</span> Approve</b>ক্লাস কোর্স পেজে প্রকাশ হয়</div>
            <div><b><span>৪</span> ক্লাস ও পেমেন্ট</b>ক্লাস নিন, শেষে টাকা পান</div>
        </div>

        <?php if ($sent): ?><div class="la-sent"><i class="fas fa-circle-check"></i> আবেদন অ্যাডমিনের কাছে পাঠানো হয়েছে! অ্যাডমিন প্লাটফর্ম ফি ঠিক করে দিলে নোটিফিকেশন পাবেন।</div><?php endif; ?>

        <?php if ($apps): ?>
            <div class="cx-card">
                <h3><i class="fas fa-list-check"></i> আমার আবেদন</h3>
                <?php foreach ($apps as $a): $si = $stInfo[$a->AppStatus] ?? $stInfo['Pending']; $al = $a->Lesson ?? null; ?>
                    <div class="la-app">
                        <div>
                            <span class="la-st <?= $si[1] ?>"><i class="fas <?= $si[2] ?>"></i> <?= e($si[0]) ?></span>
                            <h4><?= e($a->Title) ?></h4>
                            <div class="meta">
                                <?php if ($al && $al->StartsAt): ?><span><i class="far fa-calendar"></i><?= e(fmt_date($al->StartsAt, 'd M Y, h:i A')) ?></span><?php endif; ?>
                                <span><i class="far fa-clock"></i><?= e(bn_num((int)($al->DurationMin ?? 0))) ?> মিনিট</span>
                                <span><i class="fas fa-users"></i><?= e(bn_num((int)$a->StudentCount)) ?> / <?= e(bn_num($a->MaxStudents)) ?> জন</span>
                                <span><i class="fas fa-tag"></i>জন প্রতি <?= e(taka($a->Price)) ?></span>
                                <?php if ($a->PlatformFee !== null): ?><span><i class="fas fa-receipt"></i>প্লাটফর্ম ফি <?= e(taka($a->PlatformFee)) ?></span><?php endif; ?>
                            </div>
                            <?php if ($a->AppStatus === 'FeeSent'): ?>
                                <div class="note f"><?= $a->FeePending ? '<i class="fas fa-hourglass-half"></i> আপনার ফি এর পেমেন্ট যাচাই হচ্ছে — Accept হলেই অ্যাডমিন Approve করবেন।'
                                    : '<i class="fas fa-circle-info"></i> অ্যাডমিন এই ক্লাসের প্লাটফর্ম ফি ' . e(taka((int)$a->PlatformFee)) . ' ঠিক করেছেন' . ($a->TeacherPct !== null ? ' — প্রতিটা বিক্রির ' . e(bn_num($a->TeacherPct)) . '% আপনার' : '') . '। ফি দিলে অ্যাডমিন Approve করবেন।' ?></div>
                            <?php elseif ($a->AppStatus === 'Rejected'): ?>
                                <div class="note no"><i class="fas fa-circle-xmark"></i> <?= $a->AppNote !== '' ? 'কারণ: ' . e($a->AppNote) . ' — ' : '' ?>চাইলে ঠিক করে আবার পাঠাতে পারেন।</div>
                            <?php elseif ($a->AppStatus === 'Approved'): ?>
                                <div class="note ok"><i class="fas fa-circle-check"></i> শিক্ষার্থীরা কোর্স পেজ থেকে কিনতে পারছে। ক্লাসের সময় "ক্লাস শুরু করুন" থেকে লাইভে যান।<?= $a->TeacherPct !== null ? ' প্রতিটা বিক্রির ' . e(bn_num($a->TeacherPct)) . '% আপনার।' : '' ?></div>
                            <?php elseif ($si[3] !== ''): ?>
                                <div class="note"><?= e($si[3]) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="la-act">
                            <?php if ($a->AppStatus === 'FeeSent' && !$a->FeePending): ?><a class="cx-btn pri" href="/Payment/Checkout?publish=<?= (int)$a->Id ?>"><i class="fas fa-credit-card"></i> <?= e(taka((int)$a->PlatformFee)) ?> পেমেন্ট করুন</a><?php endif; ?>
                            <?php if (in_array($a->AppStatus, ['Pending', 'Rejected'], true)): ?><a class="cx-btn ghost sm" href="/Course/LiveApply?id=<?= (int)$a->Id ?>#laForm"><i class="fas fa-pen-to-square"></i> <?= $a->AppStatus === 'Rejected' ? 'ঠিক করে আবার পাঠান' : 'এডিট করুন' ?></a><?php endif; ?>
                            <?php if ($a->AppStatus === 'Approved'): ?>
                                <a class="cx-btn live sm" href="/Course/Build/<?= (int)$a->Id ?>"><i class="fas fa-tower-broadcast"></i> ক্লাস ও শিক্ষার্থী</a>
                                <a class="cx-btn ghost sm" href="/Course/Details/<?= (int)$a->Id ?>"><i class="fas fa-eye"></i> কোর্স পেজে দেখুন</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form id="laForm" class="cx-card" autocomplete="off">
            <h3><i class="fas <?= $isEdit ? 'fa-pen-to-square' : 'fa-plus-circle' ?>"></i> <?= $isEdit ? 'আবেদন এডিট — ' . e($c->Title) : 'নতুন লাইভ ক্লাসের আবেদন' ?></h3>
            <input type="hidden" name="id" value="<?= (int)($c->Id ?? 0) ?>" />
            <div class="cx-f" data-f="title"><label for="laTitle">কোন বিষয়ে লাইভ ক্লাস — টাইটেল *</label>
                <input type="text" id="laTitle" name="title" maxlength="150" value="<?= e($c->Title ?? '') ?>" placeholder="যেমন: SSC গণিত — বীজগণিতের সব সূত্র এক ক্লাসে" /></div>
            <div class="cx-f" data-f="description"><label for="laDesc">লাইভ ক্লাসে কী কী শেখাবেন *</label>
                <textarea id="laDesc" name="description" rows="6" maxlength="4000" placeholder="কোন কোন টপিক, কারা করবে (ক্লাস / লেভেল), ক্লাস শেষে শিক্ষার্থী কী পারবে…"><?= e($desc) ?></textarea></div>
            <div class="cx-grid2">
                <div class="cx-f" data-f="startsAt"><label for="laStart">ক্লাস কবে, কয়টায় *</label>
                    <input type="datetime-local" id="laStart" name="startsAt" min="<?= e($minStart) ?>" value="<?= e($startVal) ?>" /><div class="hint">অন্তত ১ দিন পরের সময় দিন</div></div>
                <div class="cx-f" data-f="durationMin"><label for="laDur">ক্লাস কতক্ষণের *</label>
                    <select id="laDur" name="durationMin"><?php foreach ($durs as $m => $lb): ?><option value="<?= $m ?>"<?= $curDur === $m ? ' selected' : '' ?>><?= e($lb) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="cx-grid2">
                <div class="cx-f" data-f="maxStudents"><label for="laMax">কতজন শিক্ষার্থী নিয়ে ক্লাস *</label>
                    <input type="number" id="laMax" name="maxStudents" min="1" max="500" value="<?= (int)($c->MaxStudents ?? 20) ?>" /><div class="hint">এতজন কেনার পর আর কেনা যাবে না</div></div>
                <div class="cx-f" data-f="price"><label for="laPrice">জন প্রতি ফি (৳) *</label>
                    <input type="number" id="laPrice" name="price" min="10" max="999999" value="<?= $c ? (int)$c->Price : '' ?>" placeholder="যেমন: 200" /><div class="hint" id="laTotal"></div></div>
            </div>
            <div class="cx-grid2">
                <div class="cx-f" data-f="promoUrl"><label for="laPromo">প্রোমো ভিডিওর লিংক *</label>
                    <input type="url" id="laPromo" name="promoUrl" maxlength="500" value="<?= e($c->PromoUrl ?? '') ?>" placeholder="https://youtu.be/… বা Facebook ভিডিওর লিংক" />
                    <div class="hint">YouTube / Facebook এ ১–২ মিনিটের ভিডিও দিন — ক্লাসে কী পাবে, আপনি কে। শিক্ষার্থীরা কেনার আগে দেখবে।</div></div>
                <div class="cx-f"><label for="laCat">বিভাগ <small>(ঐচ্ছিক)</small></label>
                    <input type="text" id="laCat" name="category" maxlength="60" list="laCats" value="<?= e($c->Category ?? '') ?>" placeholder="যেমন: SSC, HSC, Admission, IELTS" />
                    <datalist id="laCats"><?php foreach ($cats as $ct): ?><option value="<?= e($ct) ?>"></option><?php endforeach; ?></datalist></div>
            </div>
            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:6px;">
                <button type="submit" class="cx-btn pri lg" id="laSave"><i class="fas fa-paper-plane"></i> <?= $isEdit ? 'আবার অ্যাডমিনের কাছে পাঠান' : 'অ্যাডমিনের কাছে আবেদন করুন' ?></button>
                <?php if ($isEdit): ?><a class="cx-btn ghost" href="/Course/LiveApply">বাতিল</a><?php endif; ?>
                <span class="cx-msg" id="laMsg"></span>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var f = document.getElementById('laForm');
    var tot = document.getElementById('laTotal');
    function calc() {
        var p = parseInt(f.elements.price.value || '0', 10), n = parseInt(f.elements.maxStudents.value || '0', 10);
        tot.textContent = p > 0 && n > 0 ? ('সব সিট বিক্রি হলে মোট ৳' + (p * n).toLocaleString('en-US')) : '';
    }
    f.elements.price.addEventListener('input', calc); f.elements.maxStudents.addEventListener('input', calc); calc();
    f.addEventListener('submit', async function (e) {
        e.preventDefault();
        f.querySelectorAll('.cx-f.bad').forEach(function (x) { x.classList.remove('bad'); });
        var b = document.getElementById('laSave'), m = document.getElementById('laMsg'); b.disabled = true; m.className = 'cx-msg'; m.textContent = 'পাঠানো হচ্ছে...';
        var d = await cxPost('/Course/LiveApply', new FormData(f));
        b.disabled = false; m.className = 'cx-msg ' + (d.success ? 'ok' : 'err'); m.textContent = d.message || '';
        if (!d.success && d.field) { var x = f.querySelector('[data-f="' + d.field + '"]'); if (x) { x.classList.add('bad'); x.scrollIntoView({ behavior: 'smooth', block: 'center' }); } }
        if (d.success && d.redirect) location.href = d.redirect;
    });
})();
</script>
