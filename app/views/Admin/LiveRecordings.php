<?php
/** Admin → লাইভ রেকর্ডিং: Content Creator দের লাইভ ক্লাস নিজে থেকে রেকর্ড হয়ে এখানে আসে → বাছাই করে রেকর্ডেড কোর্স হিসেবে ছাড়া */
$ViewData['Title'] = 'লাইভ রেকর্ডিং';
$list = is_array($Model) ? $Model : [];
$fmt = fn($d) => $d ? date('d M Y, h:i A', strtotime((string)$d)) : '';
?>
<style>
    .admin-main-content { margin-left: 250px; padding: 20px 20px 90px; min-height: calc(100vh - 80px); }
    .lr h2 { color: #08224A; margin: 0; font-size: 24px; } .lr .sub { color: #64748B; margin: 4px 0 16px; font-size: 14px; max-width: 920px; line-height: 1.6; }
    .lr-c { background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); padding: 18px 20px; margin-bottom: 16px; }
    .lr-c h3 { margin: 0; font-size: 18px; color: #0B1F44; } .lr-c small { color: #64748B; font-size: 13px; }
    .lr-l { display: flex; gap: 12px; align-items: center; border: 1px solid #EEF2F7; border-radius: 12px; padding: 10px 14px; margin-top: 8px; flex-wrap: wrap; }
    .lr-l input { width: 18px; height: 18px; } .lr-l .t { flex: 1 1 200px; min-width: 0; } .lr-l .t b { display: block; color: #0F172A; font-size: 14.5px; }
    .lr-p { font-size: 12.5px; font-weight: 700; border-radius: 999px; padding: 4px 11px; background: #FEF3C7; color: #92400E; } .lr-p.ok { background: #DCFCE7; color: #166534; } .lr-p.no { background: #FEE2E2; color: #991B1B; }
    .lr-f { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-top: 14px; padding-top: 14px; border-top: 1px dashed #E2E8F0; }
    .lr-f label { font-size: 12.5px; font-weight: 700; color: #334155; display: block; } .lr-f label.g { flex: 1 1 240px; }
    .lr-f input { display: block; height: 40px; width: 100%; margin-top: 4px; border: 1.5px solid #DCE6F0; border-radius: 10px; padding: 0 12px; font: inherit; font-size: 14px; box-sizing: border-box; }
    .lr-b { height: 40px; padding: 0 16px; border-radius: 10px; border: 0; font: inherit; font-weight: 800; font-size: 14px; cursor: pointer; color: #fff; background: #16A34A; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; }
    .lr-b.gh { background: #F1F5F9; color: #0F172A; } .lr-b:disabled { opacity: .55; }
    .lr-m { width: 100%; margin: 0; font-weight: 700; font-size: 14px; color: #166534; } .lr-m.err { color: #B91C1C; }
    .lr-e { background: #fff; border-radius: 18px; text-align: center; padding: 50px 10px; color: #64748B; }
    @media (max-width: 992px) { .admin-main-content { margin-left: 0; padding: 14px 14px 80px; } }
</style>
<?= csrf_field() ?>
<?php partial('Shared/_AdminSidebar'); ?>
<div class="admin-main-content lr">
    <h2><i class="fas fa-film" style="color:#DC2626;"></i> লাইভ রেকর্ডিং</h2>
    <p class="sub">Content Creator লাইভ ক্লাস নিলে নিজে থেকে রেকর্ড হয়ে এখানে আসে। যেগুলো ছাড়তে চান টিক দিয়ে দাম বসান — রেকর্ডেড কোর্স হিসেবে Course পেজে যাবে। <a href="/Admin/LiveRecordings?sync=1"><b>নতুন রেকর্ডিং খুঁজুন</b></a></p>
    <?php if (!$ViewBag->BbbReady): ?><p class="lr-p no" style="display:inline-block;">লাইভ ক্লাসের সার্ভার সেট করা নেই — রেকর্ডিং আসবে না।</p><?php endif; ?>
    <?php if (!$list): ?><div class="lr-e">এখনো কোনো Creator লাইভ ক্লাস নেননি।</div><?php endif; ?>
    <?php foreach ($list as $c): $rel = $c->Released; $ready = 0; ?>
    <form class="lr-c" data-id="<?= (int)$c->Id ?>">
        <h3><?= e($c->Title) ?></h3><small><?= e($c->TeacherName ?: $c->TeacherUser) ?> · লাইভ কোর্সের ফি <?= e(taka($c->Price)) ?></small>
        <?php foreach ($c->Recs as $l): $done = in_array($l->Id, $c->ReleasedIds, true); $ok = !empty($l->RecordingUrl); if ($ok) $ready++; ?>
        <div class="lr-l">
            <input type="checkbox" value="<?= (int)$l->Id ?>" aria-label="<?= e($l->Title) ?>"<?= $ok && !$done ? ' checked' : ' disabled' ?>>
            <div class="t"><b><?= e($l->Title) ?></b><small><?= e($fmt($l->LiveStartedAt)) ?><?= $l->RecordingMin ? ' · ' . e(bn_num($l->RecordingMin)) . ' মিনিট' : '' ?></small></div>
            <?php if ($done): ?><span class="lr-p ok">Course পেজে আছে</span><?php elseif ($ok): ?><span class="lr-p ok">রেকর্ডিং রেডি</span>
            <?php elseif (strtotime((string)$l->LiveStartedAt) > time() - 86400): ?><span class="lr-p">ক্লাস চলছে বা রেকর্ডিং তৈরি হচ্ছে</span><?php else: ?><span class="lr-p no">রেকর্ডিং পাওয়া যায়নি</span><?php endif; ?>
            <?php if ($ok): ?><a class="lr-b gh" href="<?= e($l->RecordingUrl) ?>" target="_blank" rel="noopener"><i class="fas fa-play"></i> দেখুন</a><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($ready || $rel): ?>
        <div class="lr-f">
            <label class="g">রেকর্ডেড কোর্সের নাম<input name="title" maxlength="150" value="<?= e($rel ? $rel->Title : mb_substr($c->Title . ' (রেকর্ডেড)', 0, 150)) ?>"></label>
            <label>জন প্রতি দাম (৳)<input name="price" inputmode="numeric" style="width:130px" value="<?= $rel ? (int)$rel->Price : '' ?>" placeholder="যেমন 200"></label>
            <button class="lr-b"><i class="fas fa-upload"></i> <?= $rel ? 'আপডেট করুন' : 'Course পেজে ছাড়ুন' ?></button>
            <?php if ($rel): ?><a class="lr-b gh" href="/Course/Details/<?= (int)$rel->Id ?>" target="_blank"><i class="fas fa-eye"></i> Course পেজে দেখুন</a><a class="lr-b gh" href="/Admin/CourseView/<?= (int)$rel->Id ?>"><i class="fas fa-users"></i> কারা কিনেছে</a><?php endif; ?>
            <p class="lr-m" role="status"></p>
        </div>
        <?php endif; ?>
    </form>
    <?php endforeach; ?>
</div>
<script>
document.querySelectorAll('form.lr-c').forEach(function (f) {
    f.addEventListener('submit', async function (e) {
        e.preventDefault(); var b = f.querySelector('button.lr-b'), m = f.querySelector('.lr-m'), fd = new FormData(), d;
        fd.append('id', f.dataset.id); fd.append('title', f.elements.title.value);
        fd.append('price', f.elements.price.value.trim().replace(/[০-৯]/g, function (x) { return '০১২৩৪৫৬৭৮৯'.indexOf(x); }));
        fd.append('lessons', Array.from(f.querySelectorAll('input[type=checkbox]:checked:not(:disabled)')).map(function (x) { return x.value; }).join(','));
        fd.append('__RequestVerificationToken', document.querySelector('input[name="__RequestVerificationToken"]').value);
        b.disabled = true;
        try { d = await (await fetch('/Admin/ReleaseRecording', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); } catch (x) { d = { message: 'সার্ভারে সমস্যা — আবার চেষ্টা করুন।' }; }
        b.disabled = false; m.className = 'lr-m' + (d.success ? '' : ' err'); m.textContent = d.message || '';
        if (d.success) setTimeout(function () { location.reload(); }, 1200);
    });
});
</script>
