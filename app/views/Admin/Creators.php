<?php
/** Admin → Content Creator আবেদন: দেখা, Approve / Reject */
$ViewData['Title'] = 'Content Creator আবেদন';
$list = is_array($Model) ? $Model : [];
$S = (string)$ViewBag->S; $C = (array)$ViewBag->Counts;
$types = CREATOR_TYPES; $freq = CREATOR_FREQ;
$stBn = ['Pending' => 'অপেক্ষায়', 'Approved' => 'Approved', 'Rejected' => 'Rejected'];
$roleBn = ['Teacher' => 'টিচার', 'User' => 'শিক্ষার্থী', 'Admin' => 'অ্যাডমিন'];
// tel: লিংকে শুধু সংখ্যা আর + থাকবে (বাংলা সংখ্যাও চলে)
$tel = fn(string $v): string => preg_replace('/[^\d+]/', '', strtr($v, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']));
?>
<style>
    .admin-main-content { margin-left: 250px; padding: 22px 22px 90px; min-height: calc(100vh - 80px); }
    .ca h2 { color: #08224A; margin: 0 0 4px; font-size: 25px; } .ca .sub { color: #64748B; margin: 0 0 16px; font-size: 14px; }
    .ca-tabs { display: inline-flex; flex-wrap: wrap; gap: 4px; background: #fff; padding: 4px; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,23,42,.05); margin-bottom: 16px; }
    .ca-tabs a { padding: 8px 14px; border-radius: 10px; color: #475569; font-weight: 700; font-size: 14px; text-decoration: none; }
    .ca-tabs a.on { background: #00B4E6; color: #fff; } .ca-tabs b { font-weight: 800; }
    .ca-list { display: grid; gap: 14px; }
    .ca-c { background: #fff; border-radius: 18px; box-shadow: 0 4px 18px rgba(15,23,42,.06); padding: 18px 20px; border-left: 5px solid #F59E0B; }
    .ca-c.Approved { border-left-color: #16A34A; } .ca-c.Rejected { border-left-color: #DC2626; }
    .ca-top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; align-items: flex-start; }
    .ca-top a.nm { font-weight: 800; color: #08224A; font-size: 17px; text-decoration: none; } .ca-top small { color: #64748B; }
    .ca-top a.ca-call { display: inline-flex; align-items: center; gap: 7px; margin-top: 8px; padding: 7px 14px; border-radius: 999px; background: #DCFCE7; border: 1px solid #86EFAC; color: #166534; font-weight: 700; font-size: 14px; text-decoration: none; }
    .ca-top a.ca-call span { font-weight: 800; font-size: 15px; letter-spacing: .3px; } .ca-top a.ca-call:hover { background: #16A34A; border-color: #16A34A; color: #fff; }
    .ca-st { font-size: 12px; font-weight: 800; padding: 3px 10px; border-radius: 999px; background: #FEF3C7; color: #92400E; }
    .ca-st.Approved { background: #DCFCE7; color: #166534; } .ca-st.Rejected { background: #FEE2E2; color: #991B1B; }
    .ca-row { margin-top: 10px; display: grid; grid-template-columns: 170px 1fr; gap: 6px 12px; font-size: 14px; }
    .ca-row dt { color: #64748B; font-weight: 600; } .ca-row dd { margin: 0; color: #0F172A; white-space: pre-wrap; word-break: break-word; }
    .ca-tag { display: inline-block; background: #E0F7FF; color: #0369A1; font-weight: 700; font-size: 12.5px; padding: 2px 9px; border-radius: 999px; margin: 0 4px 4px 0; }
    .ca-act { margin-top: 12px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .ca-act input { flex: 1; min-width: 200px; padding: 8px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-size: 14px; }
    .ca-act button { border: 0; border-radius: 10px; padding: 9px 14px; font-weight: 700; cursor: pointer; color: #fff; }
    .ca-ok { background: #16A34A; } .ca-no { background: #DC2626; } .ca-re { background: #64748B; }
    .ca-empty { background: #fff; border-radius: 18px; padding: 40px 20px; text-align: center; color: #64748B; }
    @media (max-width: 992px) { .admin-main-content { margin-left: 0; padding: 14px 14px 80px; } }
    @media (max-width: 600px) { .ca-row { grid-template-columns: 1fr; } .ca-row dt { margin-top: 4px; } }
</style>
<?php partial('Shared/_AdminSidebar'); ?>
<div class="admin-main-content ca">
    <?= csrf_field() ?>
    <h2><i class="fas fa-photo-film" style="color:#00B4E6"></i> Content Creator আবেদন</h2>
    <p class="sub">ইউজাররা (প্যাকেজ ছাড়াও) <a href="/Creator" target="_blank">/Creator</a> পেজ থেকে আবেদন করেন। Approve বা Reject করলে আবেদনকারী নোটিফিকেশন পাবেন (নোট লিখলে সেটাও যাবে)।</p>
    <div class="ca-tabs">
        <?php foreach (['' => 'সব', 'Pending' => 'অপেক্ষায়', 'Approved' => 'Approved', 'Rejected' => 'Rejected'] as $k => $v):
            $n = $k === '' ? array_sum($C) : (int)($C[$k] ?? 0); ?>
            <a href="/Admin/Creators<?= $k !== '' ? '?s=' . $k : '' ?>" class="<?= $S === $k ? 'on' : '' ?>"><?= e($v) ?> <b>(<?= $n ?>)</b></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$list): ?>
        <div class="ca-empty"><i class="fas fa-inbox" style="font-size:32px;color:#CBD5E1"></i><br>কোনো আবেদন নেই।</div>
    <?php else: ?>
    <div class="ca-list">
        <?php foreach ($list as $a): $st = (string)$a->Status; $mob = trim((string)$a->MobileNumber); ?>
        <div class="ca-c <?= e($st) ?>" data-id="<?= (int)$a->Id ?>">
            <div class="ca-top">
                <div><a class="nm" href="/Admin/UserOverview?id=<?= (int)$a->UserId ?>"><?= e($a->FullName ?: ($a->UserName ?: ('User #' . $a->UserId))) ?></a><br>
                    <small>ID <?= (int)$a->UserId ?> · <?= e($roleBn[(string)$a->Role] ?? (string)$a->Role) ?><?= $a->Email ? ' · ' . e($a->Email) : '' ?></small>
                    <?php if ($mob !== ''): ?><br><a class="ca-call" href="tel:<?= e($tel($mob)) ?>" title="কল করুন"><i class="fas fa-phone"></i> কল করুন <span><?= e($mob) ?></span></a><?php endif; ?></div>
                <div style="text-align:right"><span class="ca-st <?= e($st) ?>"><?= e($stBn[$st] ?? $st) ?></span><br><small><?= e(date('d M Y, h:i A', strtotime((string)$a->CreatedAt))) ?></small></div>
            </div>
            <dl class="ca-row">
                <dt>বিষয়</dt><dd><b><?= e($a->Subject) ?></b></dd>
                <dt>কনটেন্টের ধরন</dt><dd><?php foreach (array_filter(explode(',', (string)$a->Types)) as $t): ?><span class="ca-tag"><?= e($types[$t] ?? $t) ?></span><?php endforeach; ?></dd>
                <dt>সপ্তাহে কয়টা</dt><dd><?= e($freq[(string)$a->Frequency] ?? (string)$a->Frequency) ?></dd>
                <?php if ($a->SampleLink): ?><dt>আগের কাজ</dt><dd><a href="<?= e($a->SampleLink) ?>" target="_blank" rel="noopener nofollow"><?= e($a->SampleLink) ?></a></dd><?php endif; ?>
                <dt>নিজের সম্পর্কে</dt><dd><?= e($a->About) ?></dd>
                <?php if ($a->AdminNote): ?><dt>অ্যাডমিন নোট</dt><dd><?= e($a->AdminNote) ?></dd><?php endif; ?>
            </dl>
            <div class="ca-act">
                <input type="text" maxlength="300" placeholder="নোট (ঐচ্ছিক) — আবেদনকারী দেখতে পাবেন" value="<?= e((string)$a->AdminNote) ?>">
                <?php if ($st !== 'Approved'): ?><button type="button" class="ca-ok" data-st="Approved"><i class="fas fa-check"></i> Approve</button><?php endif; ?>
                <?php if ($st !== 'Rejected'): ?><button type="button" class="ca-no" data-st="Rejected"><i class="fas fa-xmark"></i> Reject</button><?php endif; ?>
                <?php if ($st !== 'Pending'): ?><button type="button" class="ca-re" data-st="Pending"><i class="fas fa-rotate-left"></i> আবার অপেক্ষায়</button><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<script>
(function () {
    var tok = document.querySelector('input[name="__RequestVerificationToken"]').value;
    document.querySelectorAll('.ca-act button').forEach(function (b) {
        b.addEventListener('click', async function () {
            var c = b.closest('.ca-c'), st = b.getAttribute('data-st');
            if (st === 'Rejected' && !window.confirm('আবেদনটি Reject করবেন?')) return;
            b.disabled = true;
            var fd = new FormData(); fd.append('id', c.getAttribute('data-id')); fd.append('status', st); fd.append('note', c.querySelector('.ca-act input').value); fd.append('__RequestVerificationToken', tok);
            var r; try { r = await (await fetch('/Admin/CreatorStatus', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); } catch (e) { r = { success: false, message: 'সার্ভারে সমস্যা' }; }
            if (r.success) location.reload(); else { b.disabled = false; window.alert(r.message || 'হয়নি'); }
        });
    });
})();
</script>
