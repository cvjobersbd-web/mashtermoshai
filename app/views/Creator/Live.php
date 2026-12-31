<?php
/** Content Creator এর লাইভ কোর্স — আবেদন (বিষয়, কতজন, কত ঘণ্টা) + আমার লাইভ কোর্সগুলো। ফি অ্যাডমিন বসান */
$c = $Model; $apps = $ViewBag->Apps ?? []; $week = (int)($ViewBag->Week ?? 0);
$ViewData['Title'] = 'আমার লাইভ কোর্স';
$ViewData['Robots'] = 'noindex, nofollow';
$desc = $c ? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", (string)$c->Description)), ENT_QUOTES, 'UTF-8')) : '';
$durs = [30 => '৩০ মিনিট', 60 => '১ ঘণ্টা', 90 => '১ ঘণ্টা ৩০ মিনিট', 120 => '২ ঘণ্টা', 150 => '২ ঘণ্টা ৩০ মিনিট', 180 => '৩ ঘণ্টা'];
$st = ['Pending' => ['অ্যাডমিন দেখছেন', 'warn'], 'Approved' => ['Approve হয়েছে', 'ok'], 'Rejected' => ['গ্রহণ করা হয়নি', 'no']];
?>
<?php partial('Course/_Styles'); ?>
<style>
    .cl-r { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; border: 1px solid #E3EAF3; border-radius: 16px; padding: 14px 16px; margin-bottom: 12px; }
    .cl-r h4 { margin: 6px 0 4px; font-size: 16px; color: #0B1F44; } .cl-r .m { display: flex; flex-wrap: wrap; gap: 4px 14px; color: #64748B; font-size: 13.5px; }
    .cl-r .n { margin: 8px 0 0; font-size: 13.5px; color: #334155; } .cl-a { display: flex; flex-direction: column; gap: 8px; }
    .cl-ok { background: #F0FDF4; border: 1px solid #BBF7D0; color: #14532D; border-radius: 14px; padding: 12px 16px; margin: 16px 0; font-weight: 600; }
    @media (max-width: 640px) { .cl-r, .cx-grid2 { grid-template-columns: minmax(0, 1fr); } .cl-a { flex-direction: row; flex-wrap: wrap; } }
</style>
<?= csrf_field() ?>
<div class="cx-page"><div class="cx-wrap narrow">
    <a class="cx-back" href="/Profile/Show"><i class="fas fa-arrow-left"></i> আমার প্রোফাইল</a>
    <h1 class="cx-h1"><i class="fas fa-tower-broadcast" style="color:#DC2626;"></i> আমার লাইভ কোর্স</h1>
    <p class="cx-sub">আবেদন করুন → অ্যাডমিন জন প্রতি ফি ঠিক করে Approve করবেন → কোর্সটা Course পেজে যাবে → আপনি ক্লাসের তারিখ দিয়ে লাইভ ক্লাস নেবেন। সপ্তাহে ৩টা লাইভ ক্লাস — শেষ ৭ দিনে নিয়েছেন <b><?= e(bn_num($week)) ?>টা</b>।</p>
    <?php if ((int)input_int('sent', 0)): ?><div class="cl-ok"><i class="fas fa-circle-check"></i> আবেদন অ্যাডমিনের কাছে পাঠানো হয়েছে! Approve হলে নোটিফিকেশন পাবেন।</div><?php endif; ?>

    <?php if ($apps): ?>
    <div class="cx-card" style="margin-top:16px;"><h3><i class="fas fa-list-check"></i> আমার লাইভ কোর্স</h3>
        <?php foreach ($apps as $a): $s = $st[$a->AppStatus] ?? $st['Pending']; $l = $a->Lesson; $next = $l && $l->StartsAt && strtotime((string)$l->StartsAt) + 60 * (int)$l->DurationMin > time(); ?>
        <div class="cl-r"><div>
            <span class="cx-pill <?= $s[1] ?>"><?= e($s[0]) ?></span>
            <h4><?= e($a->Title) ?></h4>
            <div class="m"><span><i class="fas fa-users"></i> <?= e(bn_num((int)$a->StudentCount)) ?>/<?= e(bn_num($a->MaxStudents)) ?> জন</span><span><i class="far fa-clock"></i> <?= e($durs[$a->ClassMin] ?? bn_num($a->ClassMin) . ' মিনিট') ?></span>
                <?php if ($a->AppStatus === 'Approved'): ?><span><i class="fas fa-tag"></i> জন প্রতি <?= e(taka($a->Price)) ?></span><?php endif; ?></div>
            <?php if ($a->AppStatus === 'Approved'): ?><p class="n"><?= $next ? 'সামনের ক্লাস: <b>' . e(fmt_date($l->StartsAt, 'd M Y, h:i A')) . '</b>' : '<b style="color:#B45309;">সামনের ক্লাসের তারিখ দিন</b> — তারিখ দিলে শিক্ষার্থীরা ভর্তি হতে পারবে।' ?></p>
            <?php elseif ($a->AppStatus === 'Rejected' && $a->AppNote !== ''): ?><p class="n" style="color:#991B1B;">কারণ: <?= e($a->AppNote) ?></p><?php endif; ?>
        </div><div class="cl-a">
            <?php if ($a->AppStatus === 'Approved'): ?>
                <?php if ($next && strtotime((string)$l->StartsAt) < time() + 1800): ?><a class="cx-btn live sm" href="/Live/Lesson/<?= (int)$l->Id ?>" target="_blank" rel="noopener"><i class="fas fa-tower-broadcast"></i> ক্লাস শুরু করুন</a><?php endif; ?>
                <a class="cx-btn pri sm" href="/Course/Build/<?= (int)$a->Id ?>"><i class="far fa-calendar-plus"></i> ক্লাসের তারিখ</a>
                <a class="cx-btn ghost sm" href="/Course/Details/<?= (int)$a->Id ?>"><i class="fas fa-eye"></i> Course পেজে দেখুন</a>
            <?php else: ?><a class="cx-btn ghost sm" href="/Creator/Live?id=<?= (int)$a->Id ?>#clForm"><i class="fas fa-pen"></i> <?= $a->AppStatus === 'Rejected' ? 'ঠিক করে আবার পাঠান' : 'বদলান' ?></a>
                <button type="button" class="cx-btn red sm" data-del="<?= (int)$a->Id ?>" data-name="<?= e($a->Title) ?>"><i class="fas fa-trash"></i> ডিলিট</button><?php endif; ?>
        </div></div>
        <?php endforeach; ?>
        <a href="/Course/Earnings" style="font-weight:700;font-size:14px;">আমার আয় দেখুন →</a>
    </div>
    <?php endif; ?>

    <form id="clForm" class="cx-card" autocomplete="off" style="margin-top:16px;">
        <h3><i class="fas <?= $c ? 'fa-pen' : 'fa-plus-circle' ?>"></i> <?= $c ? 'আবেদন বদলান' : 'নতুন লাইভ কোর্সের আবেদন' ?></h3>
        <input type="hidden" name="id" value="<?= (int)($c->Id ?? 0) ?>">
        <div class="cx-f" data-f="title"><label for="clT">কী নিয়ে ক্লাস করাবেন *</label><input type="text" id="clT" name="title" maxlength="150" value="<?= e($c->Title ?? '') ?>" placeholder="যেমন: HSC Physics — গতিবিদ্যা"></div>
        <div class="cx-f" data-f="description"><label for="clD">কী কী শেখাবেন <small>(ঐচ্ছিক)</small></label><textarea id="clD" name="description" rows="4" maxlength="4000"><?= e($desc) ?></textarea></div>
        <div class="cx-grid2">
            <div class="cx-f" data-f="maxStudents"><label for="clM">কতজন স্টুডেন্ট থাকবে *</label><input type="number" id="clM" name="maxStudents" min="1" max="500" value="<?= $c ? (int)$c->MaxStudents : 20 ?>"></div>
            <div class="cx-f" data-f="classMin"><label for="clH">প্রতিটা লাইভ ক্লাস কত ঘণ্টার *</label><select id="clH" name="classMin"><?php foreach ($durs as $m => $lb): ?><option value="<?= $m ?>"<?= ($c ? $c->ClassMin : 60) === $m ? ' selected' : '' ?>><?= e($lb) ?></option><?php endforeach; ?></select></div>
        </div>
        <button type="submit" class="cx-btn pri lg" id="clGo"><i class="fas fa-paper-plane"></i> অ্যাডমিনের কাছে পাঠান</button>
        <?php if ($c): ?><a class="cx-btn ghost" href="/Creator/Live">বাতিল</a><?php endif; ?>
        <span class="cx-msg" id="clMsg"></span>
    </form>
</div></div>
<script>
document.querySelectorAll('[data-del]').forEach(function (b) { b.addEventListener('click', async function () {
    if (!confirm('“' + b.dataset.name + '” মুছে ফেলবেন? মুছলে আর ফেরত আনা যাবে না।')) return;
    b.disabled = true;
    var d = await cxPost('/Course/Delete', { id: b.dataset.del });
    if (d.success) location.href = '/Creator/Live'; else { b.disabled = false; alert(d.message || 'মোছা যায়নি — আবার চেষ্টা করুন।'); }
}); });
document.getElementById('clForm').addEventListener('submit', async function (e) {
    e.preventDefault(); var f = this, b = document.getElementById('clGo'), m = document.getElementById('clMsg');
    f.querySelectorAll('.bad').forEach(function (x) { x.classList.remove('bad'); });
    b.disabled = true; m.className = 'cx-msg'; m.textContent = 'পাঠানো হচ্ছে...';
    var d = await cxPost('/Creator/Live', new FormData(f));
    b.disabled = false; m.className = 'cx-msg ' + (d.success ? 'ok' : 'err'); m.textContent = d.message || '';
    if (!d.success && d.field) { var x = f.querySelector('[data-f="' + d.field + '"]'); if (x) x.classList.add('bad'); }
    if (d.redirect) location.href = d.redirect;
});
</script>
