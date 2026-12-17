<?php
/** Admin → জেলাভিত্তিক শিক্ষার্থী: কোন জেলা থেকে কত জন শিক্ষার্থী (শিক্ষার্থীর দেওয়া ঠিকানা থেকে) */
$who = (string)($ViewBag->Who ?? 'student'); $isT = $who === 'teacher';
$ViewData['Title'] = $isT ? 'জেলাভিত্তিক টিচার' : 'জেলাভিত্তিক শিক্ষার্থী';
$list = is_array($Model) ? $Model : [];
$by = (string)$ViewBag->By; $C = (array)($ViewBag->Counts ?? []); $sel = (string)$ViewBag->Sel;
$total = (int)$ViewBag->Total; $known = (int)$ViewBag->Known; $unknown = max(0, $total - $known);
$bnN = fn($n) => bn_num(number_format((int)$n));
$dBn = fn($d) => bd_district_bn($d) ?: $d;
$url = fn($d, $b = null, $w = null) => '/Admin/StudentDistricts?' . (($w ?? $who) === 'teacher' ? 'who=teacher' : 'by=' . urlencode($b ?? $by)) . ($d !== '' ? '&d=' . urlencode($d) : '');
$canUsers = admin_can(admin_action_rule('UserOverview'));
$profile = fn($s) => $isT ? '/Tutors/Profile/' . (int)$s->Id : ($canUsers ? '/Admin/UserOverview?id=' . (int)$s->Id : '/Profile/Show/' . (int)$s->Id);
?>
<style>
    .admin-main-content { margin-left: 250px; padding: 22px 22px 90px; min-height: calc(100vh - 80px); }
    .sd h2 { color: #08224A; margin: 0; font-size: 25px; }
    .sd .sub { color: #64748B; margin: 4px 0 16px; font-size: 14px; max-width: 900px; line-height: 1.6; }
    .sd-tabs { display: inline-flex; gap: 4px; background: #fff; padding: 4px; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,23,42,.05); margin-bottom: 14px; }
    .sd-tabs a { padding: 8px 16px; border-radius: 10px; color: #475569; font-weight: 700; font-size: 14px; text-decoration: none; }
    .sd-tabs a.on { background: #00B4E6; color: #fff; }
    .sd-chips { position: relative; background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); padding: 10px 52px; margin-bottom: 16px; }
    .sd-row { display: flex; gap: 12px; overflow-x: auto; scroll-behavior: smooth; scrollbar-width: none; padding: 2px; }
    .sd-row::-webkit-scrollbar { display: none; }
    .sd-row a { flex: none; min-width: 170px; padding: 11px 18px; border-radius: 12px; background: #F1F5F9; color: #0F172A; text-decoration: none; text-align: center; font-weight: 800; font-size: 14px; letter-spacing: .3px; white-space: nowrap; border: 2px solid transparent; }
    .sd-row a small { display: block; font-weight: 600; font-size: 12px; color: #64748B; letter-spacing: 0; margin-top: 1px; }
    .sd-row a:hover { background: #E0F2FE; }
    .sd-row a.on { background: #E0F7FF; border-color: #00B4E6; color: #0369A1; }
    .sd-arw { position: absolute; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border-radius: 50%; border: 0; background: #475569; color: #fff; display: grid; place-items: center; cursor: pointer; }
    .sd-arw.l { left: 10px; } .sd-arw.r { right: 10px; }
    .sd-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 18px; }
    .sd-st { background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); padding: 20px 22px; display: flex; gap: 16px; align-items: center; }
    .sd-st i.ic { width: 58px; height: 58px; border-radius: 14px; display: grid; place-items: center; font-size: 24px; color: #fff; background: #00B4E6; flex: none; }
    .sd-st.k i.ic { background: #16A34A; } .sd-st.u i.ic { background: #94A3B8; }
    .sd-st b { display: block; font-size: 30px; color: #0F172A; line-height: 1.1; }
    .sd-st span { color: #64748B; font-size: 14px; }
    .sd-box { background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); padding: 18px 20px; }
    .sd-box h3 { margin: 0 0 4px; color: #08224A; font-size: 19px; }
    .sd-box .hint { color: #64748B; font-size: 13px; margin-bottom: 12px; }
    .sd-find { width: 100%; max-width: 360px; padding: 9px 14px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 14px; margin-bottom: 12px; }
    .sd-tbl { width: 100%; border-collapse: collapse; font-size: 14px; }
    .sd-tbl th { text-align: left; color: #64748B; font-weight: 700; font-size: 12.5px; padding: 8px 10px; border-bottom: 1px solid #E2E8F0; white-space: nowrap; }
    .sd-tbl td { padding: 10px; border-bottom: 1px solid #F1F5F9; vertical-align: top; }
    .sd-tbl a.nm { font-weight: 800; color: #08224A; text-decoration: none; } .sd-tbl a.nm:hover { text-decoration: underline; }
    .sd-tbl small { color: #64748B; }
    .sd-tag { display: inline-block; font-size: 11.5px; font-weight: 700; border-radius: 999px; padding: 2px 8px; background: #F1F5F9; color: #475569; white-space: nowrap; }
    .sd-tag.ok { background: #DCFCE7; color: #166534; } .sd-tag.off { background: #FEE2E2; color: #991B1B; }
    .sd-empty { text-align: center; color: #64748B; padding: 30px 10px; }
    @media (max-width: 992px) { .admin-main-content { margin-left: 0; padding: 14px 14px 80px; } }
    @media (max-width: 700px) { .sd-stats { grid-template-columns: 1fr; } .sd-chips { padding: 10px 44px; } .sd-row a { min-width: 140px; }
        .sd-tbl thead { display: none; } .sd-tbl tr { display: block; border-bottom: 1px solid #E2E8F0; padding: 8px 0; } .sd-tbl td { display: block; border: 0; padding: 3px 4px; } }
</style>
<?php partial('Shared/_AdminSidebar'); ?>
<div class="admin-main-content sd">
    <h2><i class="fas fa-map-location-dot" style="color:#00B4E6"></i> জেলাভিত্তিক <?= $isT ? 'টিচার' : 'শিক্ষার্থী' ?></h2>
    <p class="sub"><?php if ($isT): ?>Find Tutor তালিকার টিচাররা প্রোফাইলে যে শহর / এলাকা দিয়েছেন, সেখান থেকে জেলা বের করা হয়েছে। নামে চাপলে টিচারের প্রোফাইল খুলবে। মোট টিচার <?= $bnN($total) ?> জন, জেলা জানা <?= $bnN($known) ?> জনের।<?php else: ?>শিক্ষার্থীরা যাচাই ফর্ম, প্রোফাইল, টিউটর রিকোয়েস্ট বা টিউশন পোস্টে যে ঠিকানা/এলাকা দিয়েছে, সেখান থেকে জেলা বের করা হয়েছে। যারা কোথাও ঠিকানা দেয়নি তারা এখানে নেই।<?php endif; ?></p>

    <div class="sd-tabs" style="margin-right:8px">
        <a href="<?= e($url('', 'now', 'student')) ?>" class="<?= !$isT ? 'on' : '' ?>"><i class="fas fa-user-graduate"></i> শিক্ষার্থী</a>
        <a href="<?= e($url('', null, 'teacher')) ?>" class="<?= $isT ? 'on' : '' ?>"><i class="fas fa-chalkboard-user"></i> টিচার</a>
    </div>
    <?php if (!$isT): ?>
    <div class="sd-tabs">
        <a href="<?= e($url($sel, 'now')) ?>" class="<?= $by === 'now' ? 'on' : '' ?>"><i class="fas fa-location-dot"></i> বর্তমান জেলা</a>
        <a href="<?= e($url($sel, 'home')) ?>" class="<?= $by === 'home' ? 'on' : '' ?>"><i class="fas fa-house"></i> গ্রামের বাড়ি</a>
    </div>
    <?php endif; ?>

    <?php if ($C): ?>
    <div class="sd-chips">
        <button type="button" class="sd-arw l" aria-label="আগের জেলা" data-go="-1"><i class="fas fa-chevron-left"></i></button>
        <div class="sd-row" id="sdRow">
            <?php foreach ($C as $d => $n): ?>
                <a href="<?= e($url($d)) ?>" class="<?= $d === $sel ? 'on' : '' ?>"><?= e(mb_strtoupper($d)) ?> (<?= (int)$n ?>)<small><?= e($dBn($d)) ?></small></a>
            <?php endforeach; ?>
        </div>
        <button type="button" class="sd-arw r" aria-label="পরের জেলা" data-go="1"><i class="fas fa-chevron-right"></i></button>
    </div>
    <?php endif; ?>

    <div class="sd-box">
        <?php if ($sel === ''): ?>
            <div class="sd-empty"><i class="fas fa-map" style="font-size:30px;color:#CBD5E1"></i><br>এখনো কোনো <?= $isT ? 'টিচারের' : 'শিক্ষার্থীর' ?> জেলা পাওয়া যায়নি।</div>
        <?php else: ?>
            <h3><?= e($dBn($sel)) ?> (<?= e($sel) ?>) — <?= $bnN(count($list)) ?> জন <?= $isT ? 'টিচার' : 'শিক্ষার্থী' ?></h3>
            <div class="hint"><?= $isT ? 'প্রোফাইলের শহর / এলাকা এই জেলায়' : ($by === 'now' ? 'যারা এখন এই জেলায় থাকে' : 'যাদের গ্রামের বাড়ি / স্থায়ী ঠিকানা এই জেলায়') ?> · নামে চাপ দিলে প্রোফাইল খুলবে</div>
            <input type="search" class="sd-find" id="sdFind" placeholder="নাম, ID বা এলাকা দিয়ে খুঁজুন…" />
            <table class="sd-tbl" id="sdTbl">
                <thead><tr><th><?= $isT ? 'টিচার' : 'শিক্ষার্থী' ?></th><th>ঠিকানা / এলাকা</th><th>কোথা থেকে</th><th>যোগদান</th></tr></thead>
                <tbody>
                <?php foreach ($list as $s): ?>
                    <tr>
                        <td><a class="nm" href="<?= e($profile($s)) ?>" target="_blank"><?= e($s->Name ?: $s->UserName) ?></a><br>
                            <small>ID <?= (int)$s->Id ?><?= $s->UserName !== '' ? ' · @' . e($s->UserName) : '' ?></small>
                            <?php if ($s->Kyc === 'Approved'): ?> <span class="sd-tag ok">যাচাই করা</span><?php endif; ?><?php if (!empty($s->Premium)): ?> <span class="sd-tag" style="background:#FEF3C7;color:#92400E">Premium</span><?php endif; ?>
                            <?php if (!$s->Active): ?> <span class="sd-tag off">বন্ধ</span><?php endif; ?></td>
                        <td><?= e(mb_strimwidth($s->Text, 0, 120, '…')) ?></td>
                        <td><span class="sd-tag"><?= e($s->From) ?></span></td>
                        <td><small><?= $s->Joined ? e(date('d M Y', strtotime($s->Joined))) : '' ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    var row = document.getElementById('sdRow');
    if (row) {
        document.querySelectorAll('.sd-arw').forEach(function (b) { b.addEventListener('click', function () { row.scrollBy({ left: (+b.getAttribute('data-go')) * row.clientWidth * .8 }); }); });
        var on = row.querySelector('a.on'); if (on) row.scrollLeft = Math.max(0, on.offsetLeft - row.clientWidth / 2 + on.offsetWidth / 2);
    }
    var f = document.getElementById('sdFind');
    if (f) f.addEventListener('input', function () {
        var q = f.value.trim().toLowerCase();
        document.querySelectorAll('#sdTbl tbody tr').forEach(function (tr) { tr.style.display = !q || tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
    });
})();
</script>
