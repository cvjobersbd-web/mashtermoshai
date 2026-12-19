<?php
/**
 * পোস্টের Apply হিসাব — শুধু Super Admin দেখে (কার্ডের নিচে খোলা-বন্ধ করা যায়)।
 * $rows = Obj[] (GetCircularApplyStats / GetTeachPostApplyStats), $who = 'টিচার' | 'শিক্ষার্থী', $note = খালি হলে দেখানোর লেখা
 */
$rows = $rows ?? []; $who = $who ?? 'টিচার';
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
</style>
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
                    <span class="aps-b <?= $cls ?>"><?= e($lbl) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</details>
