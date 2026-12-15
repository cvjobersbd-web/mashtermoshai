<?php
/**
 * Admin → পেমেন্টের "ডিটেলস" — পেমেন্টের পর ইউজার কী কী করেছেন (AdminController::PaymentActivity)
 * @var Obj $p পেমেন্ট  @var ?Obj $sub সাবস্ক্রিপশন  @var array $ev [time, kind, icon, color, title, detail, link, thisApply?]
 */
$d = fn($t) => date('d M Y, h:i A', strtotime((string)$t));
$isTeacherPkg = in_array($p->Audience, ['Teacher', 'TApply'], true);
?>
<div class="pa-top">
    <div class="pa-who">
        <b><?= e($p->FullName ?: 'Deleted user') ?></b>
        <span><?= e($p->PackageName) ?> · <?= e(taka($p->Amount)) ?> · <?= e($p->Status === 'Approved' ? 'সফল · চালু' : $p->Status) ?></span>
    </div>
    <div class="pa-range"><i class="far fa-calendar"></i> <?= e($d($from)) ?> <i class="fas fa-arrow-right"></i> <?= strtotime($to) >= time() - 60 ? 'এখন পর্যন্ত' : e($d($to)) . ' (মেয়াদ শেষ)' ?></div>
</div>
<?php if ($sub): ?>
    <div class="pa-sub">
        <?php if ($isApply): ?>
            <i class="fas fa-ticket"></i> Apply: মোট <b><?= (int)$sub->PostsTotal ?></b>টা · ব্যবহার হয়েছে <b><?= (int)$sub->PostsUsed ?></b>টা · বাকি <b><?= max(0, (int)$sub->PostsTotal - (int)$sub->PostsUsed) ?></b>টা
        <?php else: ?>
            <i class="fas fa-box"></i> প্যাকেজ: <?= e($d($sub->StartsAt)) ?> থেকে <?= $sub->EndsAt ? e($d($sub->EndsAt)) : 'মেয়াদ ছাড়া' ?>
            <?php if (!$isTeacherPkg && (int)$sub->PostsTotal > 0): ?> · পোস্ট: <?= (int)$sub->PostsUsed ?>/<?= (int)$sub->PostsTotal ?><?php endif; ?>
            <?php if ($sub->EndsAt && strtotime((string)$sub->EndsAt) > time()): ?> · <b><?= (int)ceil((strtotime((string)$sub->EndsAt) - time()) / 86400) ?> দিন বাকি</b><?php endif; ?>
        <?php endif; ?>
    </div>
<?php elseif ($p->Status === 'Approved'): ?>
    <div class="pa-sub muted"><i class="fas fa-circle-info"></i> এই পেমেন্টের সাবস্ক্রিপশন রেকর্ড পাওয়া যায়নি — পেমেন্টের সময় থেকে আজ পর্যন্ত কাজ দেখানো হচ্ছে।</div>
<?php endif; ?>

<div class="pa-stats">
    <div><b><?= $cnt['apply'] ?></b><span><?= $isTeacherPkg ? 'টিউশনে Apply' : 'টিচারকে রিকোয়েস্ট' ?></span></div>
    <div><b><?= $cnt['chat'] ?></b><span>নতুন চ্যাট</span></div>
    <div><b><?= (int)$msgs ?></b><span>মেসেজ পাঠিয়েছেন</span></div>
    <div><b><?= $cnt['post'] ?></b><span>পোস্ট</span></div>
    <?php if ($isTeacherPkg): ?><div><b><?= $cnt['class'] ?></b><span>ক্লাস / স্টুডেন্ট</span></div><div><b><?= (int)$seenBy ?></b><span>জন প্রোফাইল দেখেছেন</span></div>
    <?php else: ?><div><b><?= $cnt['view'] ?></b><span>টিচারের প্রোফাইল দেখেছেন</span></div><?php endif; ?>
</div>

<?php if (!$ev): ?>
    <div class="pa-empty"><i class="fas fa-hourglass"></i> পেমেন্টের পর এখনো কোনো কাজ করেননি।</div>
<?php else: ?>
    <ol class="pa-tl">
        <?php foreach ($ev as $x): ?>
            <li<?= !empty($x[7]) ? ' class="this"' : '' ?>>
                <span class="ic" style="--c:<?= e($x[3]) ?>"><i class="fas <?= e($x[2]) ?>"></i></span>
                <div class="bd">
                    <div class="tt"><?= e($x[4]) ?><?php if (!empty($x[7])): ?> <em class="tag">এই <?= e(taka($p->Amount)) ?> এর Apply দিয়ে</em><?php endif; ?></div>
                    <?php if ($x[5] !== ''): ?><div class="dt"><?php if ($x[6] !== ''): ?><a href="<?= e($x[6]) ?>" target="_blank" rel="noopener"><?= e($x[5]) ?></a><?php else: ?><?= e($x[5]) ?><?php endif; ?></div><?php endif; ?>
                    <time><?= e($d($x[0])) ?></time>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
