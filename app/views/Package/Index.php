<?php
/**
 * প্যাকেজ / Pricing — শিক্ষকের Subscription আর শিক্ষার্থীর Tuition Post প্যাকেজ।
 * প্যাকেজগুলো অ্যাডমিন প্যানেল (Admin → Packages) থেকে সাজানো হয়। পেমেন্ট সিস্টেম পরে যুক্ত হবে।
 */
$ViewData['Title'] = t('প্যাকেজ', 'Packages');
$ViewData['FullTitle'] = t('প্যাকেজ ও দাম — শিক্ষক আর শিক্ষার্থীর প্যাকেজ', 'Packages & Prices for Teachers and Students') . ' | ' . seo_brand();
$ViewData['Description'] = t('শিক্ষক ও শিক্ষার্থীদের প্যাকেজ — দাম, মেয়াদ আর সুবিধা দেখুন, bKash / Nagad দিয়ে সহজে কিনুন।', 'Packages for teachers and students — see prices, duration and benefits, and pay easily with bKash or Nagad.');
$teacherPkAll = $ViewBag->TeacherPackages ?? [];
// নরমাল আর Premium (লাইভ ক্লাস সহ) আলাদা দেখানো
$teacherPk = array_values(array_filter($teacherPkAll, fn($p) => empty($p->IsLive)));
// Premium (লাইভ ক্লাস) প্যাকেজ আর বিক্রি হয় না — লাইভ ক্লাস এখন টিচার ড্যাশবোর্ডের "লাইভ ক্লাসের আবেদন" দিয়ে
$premiumPk = [];
// Premium (লাইভ ক্লাস সহ) কার্ডগুলো একই সারিতে — Special Package (কুপন অফারের প্যাকেজ) এর ঠিক পাশে; না থাকলে শেষে
$teacherCards = [];
$premPlaced = false;
foreach ($teacherPk as $p) {
    $teacherCards[] = $p;
    if (!$premPlaced && $premiumPk && db()->CouponOfferFor($p)) { foreach ($premiumPk as $pp) $teacherCards[] = $pp; $premPlaced = true; }
}
if (!$premPlaced) foreach ($premiumPk as $pp) $teacherCards[] = $pp;
$studentPk = $ViewBag->StudentPackages ?? [];
// Schema.org: প্যাকেজগুলো Product + Offer (দাম টাকায়)
seo_schema(seo_item_list(t('প্যাকেজ', 'Packages'), array_map(fn($p) => ['name' => ($p->Audience === 'Teacher' ? t('শিক্ষকের প্যাকেজ', 'Teacher package') : t('শিক্ষার্থীর প্যাকেজ', 'Student package')) . ' — ' . (string)$p->Name, 'url' => '/Package#pk-' . (int)$p->Id, 'item' => [
    '@type' => 'Product', 'description' => ($p->Audience === 'Teacher' ? t('মাষ্টার মশাই এ টিচার হিসেবে টিউশন পাওয়ার প্যাকেজ', 'Mashter Moshai package for teachers to get tuitions') : t('মাষ্টার মশাই এ টিউটর খোঁজার আর টিউশন পোস্টের প্যাকেজ', 'Mashter Moshai package for students to find tutors and post tuitions')) . ' · ' . (string)$p->DurationLabel,
    'brand' => ['@type' => 'Brand', 'name' => 'Mashter Moshai'],
    'offers' => ['@type' => 'Offer', 'price' => (string)(int)$p->Price, 'priceCurrency' => 'BDT', 'availability' => 'https://schema.org/InStock', 'url' => seo_origin() . '/Package']]], array_merge(is_array($teacherPkAll) ? $teacherPkAll : [], is_array($studentPk) ? $studentPk : []))));
$tab = $ViewBag->Tab === 'student' ? 'student' : 'teacher';
$isLoggedIn = session_get('UserName') != null;
$me = $ViewBag->Me;
$studentFree = (bool)$ViewBag->StudentFree;
$benefits = package_benefits();
$myName = (string)(session_get('UserFullName') ?? '');
$pb = package_banner();
$bannerImg = $pb['pk_banner_enabled'] !== '0' ? trim((string)$pb['pk_banner']) : '';
if ($bannerImg !== '' && !preg_match('#^(https?://|/uploads/)[^\s"\'<>()]+$#i', $bannerImg)) $bannerImg = '';
// ছবির ভিতরেই লেখা থাকলে (ডিফল্ট) ছবিটা পুরোটা দেখাই, উপরে লেখা বসাই না; অ্যাডমিন চাইলে লেখা বসানো চালু করতে পারে
$imgOnly = $bannerImg !== '' && ($pb['pk_banner_text'] ?? '0') !== '1';
$tabsHtml = '<div class="pk-tabs-in" role="tablist">'
    . '<button type="button" class="pk-tab' . ($tab === 'teacher' ? ' on' : '') . '" data-pk-tab="teacher" role="tab" aria-selected="' . ($tab === 'teacher' ? 'true' : 'false') . '"><i class="fas fa-graduation-cap"></i> ' . t('শিক্ষকদের জন্য', 'For Teachers') . '</button>'
    . '<button type="button" class="pk-tab' . ($tab === 'student' ? ' on' : '') . '" data-pk-tab="student" role="tab" aria-selected="' . ($tab === 'student' ? 'true' : 'false') . '"><i class="fas fa-user-group"></i> ' . t('শিক্ষার্থীদের জন্য', 'For Students') . '</button>'
    . '</div>';
$benefitGrid = function (array $list, string $title) { if (!$list) return; ?>
    <div class="pk-ben-h"><h3><?= e($title) ?></h3></div>
    <div class="pk-ben">
        <?php foreach ($list as $b): ?>
            <div class="pk-ben-i"><span class="ic"><?php if (($b['i'] ?? '') === 'fa-certificate'): ?><?= blue_tick_html(t('নীল টিক', 'Blue tick')) ?><?php else: ?><i class="fas <?= e(in_array($b['i'] ?? '', package_benefit_icons(), true) ? $b['i'] : 'fa-check') ?>"></i><?php endif; ?></span>
                <div><b><?= e($b['t']) ?></b><?php if (($b['d'] ?? '') !== ''): ?><p><?= e($b['d']) ?></p><?php endif; ?></div></div>
        <?php endforeach; ?>
    </div>
<?php };

?>
<style>
    .pk-offer { display: flex; gap: 10px; align-items: flex-start; margin: 12px 0 4px; padding: 12px 0 2px; border-radius: 0; background: none; border: none; border-top: 1px dashed #C4B5FD; color: #5B21B6; font-size: 13px; line-height: 1.5; }
    .pk-apply { display: flex; gap: 14px; align-items: center; margin: 18px 0 4px; padding: 16px 18px; border-radius: 16px; background: #fff; border: 1.5px dashed #F59E0B; box-shadow: 0 6px 18px rgba(8,34,74,.05); }
    .pk-apply .ic { width: 48px; height: 48px; border-radius: 14px; background: #FEF3C7; color: #B45309; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; }
    .pk-apply .tx { flex: 1; min-width: 0; } .pk-apply .tx b { display: block; color: #08224A; font-size: 16px; font-weight: 800; }
    .pk-apply .tx span { color: #475569; font-size: 13.5px; line-height: 1.55; } .pk-apply .tx em { display: block; font-style: normal; color: #15803D; font-weight: 700; margin-top: 3px; }
    .pk-apply .pk-btn { margin: 0; width: auto; flex-shrink: 0; white-space: nowrap; }
    @media (max-width: 640px) { .pk-apply { flex-wrap: wrap; } .pk-apply .pk-btn { width: 100%; justify-content: center; } }
    .pk-offer i { font-size: 18px; margin-top: 2px; color: #7C3AED; }
    .pk-offer b { display: block; font-size: 13.5px; } .pk-offer b.p { display: inline; font-size: 16px; color: #15803D; }
    .pk-offer > div { min-width: 0; flex: 1; }
    .pk-until { display: block; margin-top: 4px; font-size: 12.5px; font-weight: 700; color: #6D28D9; }
    .pk-cd { display: flex; gap: 5px; margin-top: 6px; }
    .pk-cd > span { flex: 1; min-width: 0; background: #fff; border: 1px solid #DDD6FE; border-radius: 8px; padding: 4px 2px; text-align: center; line-height: 1.1; }
    .pk-cd b { display: block; font-size: 16px; color: #4C1D95; font-variant-numeric: tabular-nums; }
    .pk-cd small { font-size: 10.5px; color: #7C3AED; font-weight: 600; }
    .pk-cd.done { display: block; font-weight: 700; color: #B91C1C; }
</style>
<?php
// ৳২০ এর "১টা Apply" — প্যাকেজ ছাড়া একটা পোস্টে Apply
$applyStrip = function ($p, string $for) {
    if (!$p) return;
    $left = (int)($GLOBALS['__ViewBag']->ApplyLeft ?? 0); ?>
    <div class="pk-apply" id="apply-<?= e($for) ?>">
        <span class="ic"><i class="fas fa-paper-plane"></i></span>
        <div class="tx">
            <b><?= e($p->Name) ?> — <?= e(taka($p->Price)) ?></b>
            <span><?= $for === 'teacher' ? t('প্যাকেজ না নিয়েও একটা Tuition Circular পোস্টে Apply করতে চান? ৳' . (int)$p->Price . ' দিয়ে ১টা Apply করুন — আবেদন সরাসরি শিক্ষার্থীর কাছে যাবে।', 'Want to apply to one Tuition Circular post without a package? Get one apply for ৳' . (int)$p->Price . '.') : t('প্যাকেজ না নিয়েও একজন টিচারের "পড়াতে চাই" পোস্টে Apply করতে চান? ৳' . (int)$p->Price . ' দিয়ে ১টা Apply করুন।', 'Want to apply to one teacher\'s "Want to Teach" post without a package? Get one apply for ৳' . (int)$p->Price . '.') ?>
            <?php if ($left > 0): ?><em><?= t('আপনার ' . bn_num($left) . 'টা Apply বাকি আছে', 'You have ' . $left . ' apply left') ?></em><?php endif; ?></span>
        </div>
        <a class="pk-btn" href="/Payment/Checkout/<?= (int)$p->Id ?>"><?= t('৳' . (int)$p->Price . ' দিয়ে Apply করুন', 'Get it for ৳' . (int)$p->Price) ?> <i class="fas fa-arrow-right"></i></a>
    </div>
<?php };
$card = function (Obj $p, string $cta) use ($studentFree) { $free = $studentFree && $p->Audience === 'Student';
    $cpo = $free ? null : db()->CouponOfferFor($p);
    $badge = $cpo ? t('স্পেশাল প্যাকেজ', 'Special Package') : (string)$p->Badge; // কুপন অফার থাকলে "জনপ্রিয়"-এর বদলে Special Package ?>
    <div class="pk-card<?= $p->IsFeatured ? ' featured' : '' ?><?= !empty($p->IsLive) ? ' pk-prem' : '' ?>" id="pk-<?= (int)$p->Id ?>" data-pkg="<?= (int)$p->Id ?>">
        <div class="pk-top">
            <div class="pk-name"><?= e($p->Name) ?></div>
            <?php if (!is_blank($badge)): ?><span class="pk-badge"><?= e($badge) ?></span><?php endif; ?>
        </div>
        <?php if (trim($p->Name) !== $p->DurationLabel): ?><div class="pk-dur"><?= e($p->DurationLabel) ?></div><?php endif; ?>
        <div class="pk-price">
            <?php if ($free): ?><b style="color:#15803D;"><?= t('ফ্রি', 'Free') ?></b><s><?= e(taka($p->Price)) ?></s>
            <?php else: ?><?php if ($p->PromoFree): ?><b style="color:#15803D;"><?= t('ফ্রি', 'Free') ?></b><?php else: ?><b><?= e(taka($p->Price)) ?></b><?php endif; ?>
            <?php if ($p->RegularPrice): ?><s><?= e(taka($p->RegularPrice)) ?></s><?php endif; ?><?php endif; ?>
        </div>
        <?php if ($free): ?><span class="pk-pill green"><i class="fas fa-gift" style="margin-right:6px;"></i> <?= t('এখন সম্পূর্ণ ফ্রি', 'Completely free now') ?></span>
        <?php elseif ($p->PerMonth): ?><span class="pk-pill"><?= t('প্রতি মাসে মাত্র', 'Only') ?> <?= e(taka($p->PerMonth)) ?><?= t('', ' per month') ?></span>
        <?php elseif ($p->Audience === 'Teacher'): ?><span class="pk-pill green"><?= t('মাত্র', 'Only') ?> <?= e(taka($p->Price)) ?></span>
        <?php elseif ($p->PostLimit > 1 && $p->Price > 0): ?><span class="pk-pill"><?= t('প্রতি পোস্ট মাত্র', 'Only') ?> <?= e(taka((int)round($p->Price / $p->PostLimit))) ?><?= t('', ' per post') ?></span>
        <?php else: ?><span class="pk-pill green"><?= e($p->DurationLabel) ?></span><?php endif; ?>
        <?php if ($p->PromoEnds && !$free): $pe = (int)$p->PromoEnds; ?>
            <div class="pk-offer"><?php partial('Package/_OfferIcon', ['size' => 24]); ?><div><b><?= t('New Year Offer · নতুন বছরের অফার', 'New Year Offer') ?></b><?php if ($p->PromoFree): ?><?= t('৬ মাসের প্যাকেজ এখন সম্পূর্ণ', '6-month package now completely') ?> <b class="p"><?= t('ফ্রি', 'free') ?></b><?php else: ?><?= t('৬ মাসের প্যাকেজ এখন মাত্র', '6-month package now only') ?> <b class="p"><?= e(taka($p->Price)) ?></b><?php endif; ?>
                <span class="pk-until"><i class="far fa-calendar"></i> <?= t(bn_num((int)date('j', $pe)) . ' জানুয়ারি ' . bn_num((int)date('Y', $pe)) . ' পর্যন্ত', 'Until ' . date('j F Y', $pe)) ?></span>
                <span class="pk-cd" data-end="<?= $pe * 1000 ?>" aria-label="<?= e(t('অফার শেষ হতে বাকি', 'Offer ends in')) ?>"><span><b>--</b><small><?= t('দিন', 'days') ?></small></span><span><b>--</b><small><?= t('ঘণ্টা', 'hrs') ?></small></span><span><b>--</b><small><?= t('মিনিট', 'min') ?></small></span><span><b>--</b><small><?= t('সেকেন্ড', 'sec') ?></small></span></span></div></div>
        <?php endif; ?>
        <?php if ($cpo): ?>
            <?php $cpEnd = $cpo->EndsAt ? strtotime((string)$cpo->EndsAt) : 0; ?>
            <div class="pk-offer"><i class="fas fa-ticket"></i><div><b><?= t('স্পেশাল অফার · সীমিত সময়', 'Special offer · limited time') ?></b><?= t('কুপন কোড দিলে মাত্র', 'With a coupon code, only') ?> <b class="p"><?= e(taka((int)$cpo->Price)) ?></b>
                <?php if ($cpEnd): ?>
                    <span class="pk-until"><i class="far fa-calendar"></i> <?= t(bn_num((int)date('j', $cpEnd)) . ' ' . ['', 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'][(int)date('n', $cpEnd)] . ' ' . bn_num((int)date('Y', $cpEnd)) . ' পর্যন্ত', 'Until ' . date('j F Y', $cpEnd)) ?></span>
                    <span class="pk-cd" data-end="<?= $cpEnd * 1000 ?>" aria-label="<?= e(t('অফার শেষ হতে বাকি', 'Offer ends in')) ?>"><span><b>--</b><small><?= t('দিন', 'days') ?></small></span><span><b>--</b><small><?= t('ঘণ্টা', 'hrs') ?></small></span><span><b>--</b><small><?= t('মিনিট', 'min') ?></small></span><span><b>--</b><small><?= t('সেকেন্ড', 'sec') ?></small></span></span>
                <?php endif; ?></div></div>
        <?php endif; ?>
        <?php if ($p->FeatureList): ?>
            <ul class="pk-feat">
                <?php foreach ($p->FeatureList as $f): ?><li><i class="fas fa-check"></i><span><?= e($f) ?></span></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($free): ?><a class="pk-btn" href="/Tuition/Circular">ফ্রিতে পোস্ট করুন <i class="fas fa-arrow-right"></i></a>
        <?php else: ?><a class="pk-btn" href="/Payment/Checkout/<?= (int)$p->Id ?>"><?= e($p->PromoFree ? t('ফ্রিতে নিন', 'Get it free') : $cta) ?> <i class="fas fa-arrow-right"></i></a><?php endif; ?>
    </div>
<?php };
?>
<style>
    .pk-page { background: #F5F9FD; padding-bottom: 56px; }
    .pk-wrap { max-width: 1180px; margin: 0 auto; padding: 0 16px; }
    .pk-hero { position: relative; overflow: hidden; color: #fff; min-height: 300px; display: flex; align-items: center;
        background: linear-gradient(90deg, #0E4A5E 0%, #0E4A5E 34%, rgba(14,74,94,.82) 46%, rgba(14,74,94,0) 64%), var(--pk-img, none) right center / cover no-repeat, linear-gradient(120deg, #0E4A5E, #1B6A80); }
    .pk-hero.noimg { background: #0E4A5E; }
    .pk-hero-in { position: relative; z-index: 1; width: 100%; max-width: 1180px; margin: 0 auto; padding: 42px 16px; display: flex; align-items: center; justify-content: space-between; gap: 30px; }
    .pk-hero-art { position: relative; flex-shrink: 0; width: 380px; display: flex; flex-direction: column; align-items: flex-end; gap: 16px; }
    .pk-bubble { position: relative; background: #fff; color: #1D4ED8; font-weight: 800; font-size: 19px; line-height: 1.45; padding: 14px 22px; border-radius: 20px; box-shadow: 0 12px 30px rgba(0,0,0,.18); }
    .pk-bubble::after { content: ''; position: absolute; left: 30px; bottom: -10px; width: 20px; height: 20px; background: #fff; transform: rotate(45deg); border-radius: 3px; }
    .pk-checks { list-style: none; margin: 0; padding: 16px 20px; background: #fff; border-radius: 18px; box-shadow: 0 12px 30px rgba(0,0,0,.18); display: flex; flex-direction: column; gap: 10px; }
    .pk-checks li { display: flex; align-items: center; gap: 10px; color: #0F2A55; font-weight: 700; font-size: 16px; }
    .pk-checks i { width: 24px; height: 24px; border-radius: 50%; background: #22C55E; color: #fff; font-size: 11px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .pk-art-cap, .pk-art-bulb, .pk-art-book { position: absolute; color: rgba(255,255,255,.18); }
    .pk-art-cap { font-size: 64px; left: -40px; top: -6px; transform: rotate(-14deg); }
    .pk-art-bulb { font-size: 44px; left: 0; bottom: 0; color: rgba(255,216,77,.55); }
    .pk-art-book { font-size: 40px; right: -14px; top: -30px; transform: rotate(12deg); }
    .pk-hero-art [hidden] { display: none; }
    @media (max-width: 900px) { .pk-hero-art { display: none; } }
    .pk-free-note { max-width: 760px; margin: 0 auto 20px; display: flex; gap: 12px; align-items: center; padding: 14px 18px; border-radius: 16px; background: linear-gradient(135deg, #DCFCE7, #F0FDF4); border: 1px solid #86EFAC; color: #14532D; font-size: 14.5px; }
    .pk-free-note i { font-size: 22px; color: #16A34A; }
    .pk-free-note a { margin-left: auto; white-space: nowrap; font-weight: 800; color: #fff; background: #16A34A; padding: 8px 14px; border-radius: 10px; text-decoration: none; }
    .pk-hero-txt { max-width: 520px; }
    .pk-hero small { display: inline-flex; align-items: center; gap: 7px; font-size: 12.5px; font-weight: 700; padding: 6px 14px; border-radius: 20px; background: rgba(255,255,255,.16); color: #fff; }
    .pk-hero h1 { margin: 0 0 10px; font-size: clamp(28px, 4.2vw, 44px); font-weight: 800; color: #fff; line-height: 1.2; }
    .pk-hero p { margin: 0; font-size: 16px; line-height: 1.7; color: rgba(255,255,255,.92); }

    .pk-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .pk-banner { max-width: 1180px; margin: 22px auto 0; padding: 0 16px; }
    .pk-banner img { display: block; width: 100%; height: auto; border-radius: 22px; box-shadow: 0 10px 30px rgba(8,34,74,.12); background: #DCEBF5; }
    .pk-tabbar { position: relative; z-index: 2; display: flex; justify-content: center; margin-top: -30px; padding: 0 16px; }
    .pk-tabbar .pk-tabs-in { margin-top: 0; box-shadow: 0 12px 30px rgba(8,34,74,.18); }
    .pk-tabs-in { display: inline-flex; gap: 6px; padding: 6px; margin-top: 22px; background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.18); }
    .pk-tab { border: none; background: none; padding: 12px 22px; border-radius: 12px; font-weight: 700; font-size: 14.5px; color: #1E293B; cursor: pointer; display: inline-flex; align-items: center; gap: 9px; transition: background .2s, color .2s; }
    .pk-tab.on { background: linear-gradient(135deg, #1A6FD8, #1F72D6); color: #fff; box-shadow: 0 6px 16px rgba(29,127,229,.35); }

    .pk-me { max-width: 760px; margin: 26px auto 0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 16px; border-radius: 14px; background: #fff; border: 1px solid #DCECF5; font-size: 14px; color: #334155; }
    .pk-me > i { color: #1A6FD8; font-size: 18px; }
    .pk-me > div { flex: 1; min-width: 200px; }
    .pk-me b { color: #08224A; }
    .pk-me-p { display: inline-flex; gap: 5px; align-items: center; margin-left: 8px; font-size: 12px; font-weight: 700; padding: 2px 9px; border-radius: 12px; background: #FEF3C7; color: #92400E; }
    .pk-me a { font-weight: 700; color: #1A6FD8; text-decoration: none; font-size: 13.5px; }
    .pk-sec { margin-top: 30px; }
    .pk-ben-h { text-align: center; margin: 38px 0 16px; }
    .pk-ben-h h3 { font-size: 20px; font-weight: 800; color: #08224A; margin: 0; }
    .pk-ben { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
    .pk-ben-i { display: flex; gap: 14px; align-items: flex-start; background: #fff; border: 1px solid #DCECF5; border-radius: 16px; padding: 16px; }
    .pk-ben-i .ic { width: 44px; height: 44px; border-radius: 13px; background: #E3F2FF; color: #1A6FD8; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
    .pk-ben-i .ic .blue-tick { width: 26px; height: 26px; margin: 0; }
    .pk-ben-i b { display: block; color: #08224A; font-size: 15px; font-weight: 800; }
    .pk-ben-i p { margin: 4px 0 0; color: #475569; font-size: 13.5px; line-height: 1.6; }
    .pk-tick-demo { margin: 26px auto 0; max-width: 760px; display: flex; gap: 18px; align-items: center; padding: 16px 18px; border-radius: 18px; background: linear-gradient(135deg, #EFF8FF, #fff); border: 1px solid #CFE6FB; }
    .pk-tick-card { display: flex; gap: 12px; align-items: center; background: #fff; border-radius: 14px; padding: 10px 16px 10px 10px; box-shadow: 0 6px 18px rgba(8,34,74,.08); flex-shrink: 0; }
    .pk-tick-card .av { width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #08224A, #134856); color: #fff; font-weight: 800; display: flex; align-items: center; justify-content: center; }
    .pk-tick-card b { display: flex; align-items: center; font-size: 16px; color: #08224A; }
    .pk-tick-card small { display: block; color: #64748B; font-size: 12px; }
    .pk-tick-demo p { margin: 0; font-size: 14px; color: #334155; line-height: 1.65; }
    .pk-tick-demo p b { color: #08224A; }
    @media (max-width: 640px) { .pk-tick-demo { flex-direction: column; align-items: stretch; text-align: center; } .pk-tick-card { justify-content: center; } }
    .pk-sec[hidden] { display: none; }
    .pk-sec-h { text-align: center; margin-bottom: 22px; }
    .pk-sec-h h2 { font-size: clamp(22px, 3vw, 30px); font-weight: 800; color: #08224A; margin: 0 0 6px; }
    .pk-sec-h p { margin: 0 auto; max-width: 620px; color: #64748B; font-size: 14.5px; line-height: 1.7; }

    .pk-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; align-items: stretch; }
    .pk-card.pk-prem { border: 2px solid #C4B5FD; background: linear-gradient(180deg, #FAF5FF, #fff 40%); }
    .pk-card.pk-prem .pk-badge { background: #7C3AED !important; color: #fff !important; }
    .pk-grid.few { grid-template-columns: repeat(auto-fit, minmax(260px, 320px)); justify-content: center; }
    .pk-card { position: relative; display: flex; flex-direction: column; align-items: flex-start; background: #fff; border: 1.5px solid #E3ECF5; border-radius: 18px; padding: 22px 20px 20px;
        box-shadow: 0 6px 22px rgba(8,34,74,.06); transition: transform .2s, box-shadow .2s; }
    .pk-card:hover {  box-shadow: 0 16px 36px rgba(8,34,74,.10); }
    .pk-card.featured { border: 2px solid #1A6FD8; box-shadow: 0 16px 38px rgba(29,127,229,.20); }
    .pk-top { width: 100%; display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; min-height: 30px; }
    .pk-name { font-size: 18px; font-weight: 800; color: #08224A; padding-top: 3px; }
    .pk-badge { font-size: 12.5px; font-weight: 800; padding: 5px 13px; border-radius: 20px; background: #FFD84D; color: #4A3200; white-space: nowrap; }
    .pk-card.featured .pk-badge { background: #1A6FD8; color: #fff; }
    .pk-dur { margin-top: 2px; font-size: 13px; color: #64748B; }
    .pk-price { margin-top: 14px; display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap; }
    .pk-price b { font-size: 40px; font-weight: 800; color: #08224A; line-height: 1; font-family: var(--font-heading); letter-spacing: -.5px; }
    .pk-price s { font-size: 17px; color: #6B7280; font-weight: 600; }
    .pk-pill { display: inline-flex; align-items: center; margin-top: 12px; font-size: 13px; font-weight: 700; padding: 5px 12px; border-radius: 8px; background: #EEF2F6; color: #334155; }
    .pk-pill.green { background: #DDF6E6; color: #12733B; }
    .pk-feat { list-style: none; margin: 18px 0 0; padding: 0; display: flex; flex-direction: column; gap: 11px; flex: 1; width: 100%; }
    .pk-feat li { display: flex; gap: 10px; font-size: 14px; color: #1E293B; line-height: 1.5; }
    .pk-feat i { flex-shrink: 0; width: 19px; height: 19px; border-radius: 50%; background: #22C55E; color: #fff; font-size: 10px; display: inline-flex; align-items: center; justify-content: center; margin-top: 2px; }
    .pk-btn { margin-top: 22px; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; border: 1.5px solid #1A6FD8; background: #fff; color: #1A6FD8 !important; font-weight: 700; font-size: 15px;
        padding: 12px; border-radius: 12px; cursor: pointer; text-decoration: none; transition: background .2s, color .2s, box-shadow .2s; }
    .pk-btn i { font-size: 13px; }
    .pk-btn:hover, .pk-card.featured .pk-btn { background: linear-gradient(135deg, #1A6FD8, #1F72D6); color: #fff !important; border-color: transparent; box-shadow: 0 8px 20px rgba(29,127,229,.3); }

    .pk-free { display: flex; flex-direction: column; background: linear-gradient(160deg, #F0FAFF 0%, #fff 60%); }
    .pk-free .pk-price b { color: #157347; }
    .pk-free .pk-btn { border-color: #157347; color: #157347 !important; }
    .pk-free .pk-btn:hover { background: #157347; color: #fff !important; box-shadow: none; }

    .pk-note { margin: 22px auto 0; max-width: 760px; display: flex; gap: 10px; align-items: flex-start; padding: 13px 16px; border-radius: 14px; background: #FFF8E6; border: 1px solid #F8E1A5; color: #7A4B00; font-size: 13.5px; line-height: 1.6; }
    .pk-goal { margin-top: 40px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
    .pk-goal > div { background: #fff; border: 1px solid #DCECF5; border-radius: 18px; padding: 20px; display: flex; gap: 14px; align-items: flex-start; }
    .pk-goal i.big { flex-shrink: 0; width: 46px; height: 46px; border-radius: 14px; display: inline-flex; align-items: center; justify-content: center; font-size: 19px; background: #E3F2FF; color: #1A6FD8; }
    .pk-goal h3 { margin: 0 0 4px; font-size: 16px; font-weight: 800; color: #08224A; }
    .pk-goal p { margin: 0; font-size: 13.5px; color: #475569; line-height: 1.65; }
    .pk-empty { text-align: center; padding: 40px 16px; border: 2px dashed #DCECF5; border-radius: 18px; color: #64748B; background: #fff; }


    @media (max-width: 640px) {
        .pk-hero { min-height: 0; background: linear-gradient(180deg, rgba(14,74,94,.80) 0%, rgba(14,74,94,.94) 100%), var(--pk-img, none) right center / cover no-repeat, linear-gradient(120deg, #0E4A5E, #1B6A80); }
        .pk-hero.noimg { background: linear-gradient(120deg, #0E4A5E, #1B6A80); }
        .pk-hero-in { padding: 28px 16px 26px; }
        .pk-hero p { font-size: 14.5px; }
        .pk-tabs-in { display: flex; width: 100%; }
        .pk-banner { margin-top: 14px; padding: 0 12px; }
        .pk-banner img { border-radius: 14px; }
        .pk-tabbar { margin-top: 12px; }
        .pk-tab { flex: 1; justify-content: center; padding: 11px 8px; font-size: 13.5px; }
        .pk-goal { grid-template-columns: 1fr; }
    }
</style>

<div class="pk-page">
    <?php if (input_str('apply', '') === '1' || !empty($TempData['Success']) || !empty($TempData['Info'])): ?>
        <!-- টিচার হওয়ার ধাপ ২: প্যাকেজ বাছাই -->
        <div style="max-width:1100px; margin:18px auto 0; padding:0 16px;">
            <div style="background:#E6F9FF; border:1.5px solid #00CFFF; border-radius:14px; padding:14px 18px; display:flex; gap:12px; align-items:flex-start; color:#0F172A;">
                <i class="fas fa-circle-check" style="color:#00B5E0; font-size:22px; margin-top:2px;"></i>
                <div><b style="font-size:15.5px;"><?= e($TempData['Success'] ?? $TempData['Info'] ?? t('ধাপ ২: টিচার প্যাকেজ বেছে নিন', 'Step 2: Choose a teacher package')) ?></b>
                    <div style="font-size:13.5px; color:#334155; margin-top:3px;"><?php if (site_lang() === 'en'): ?>1) Form filled ✅ → 2) When the admin approves your verification you become a teacher (you appear in the Tutor List) → <b>3) Buy a "For Teachers" package below to unlock your photo, full information and student contact.</b><?php else: ?>১) ফর্ম পূরণ ✅ → ২) অ্যাডমিন Verification Approve করলে আপনি টিচার (Tutor List এ আসবেন) → <b>৩) নিচ থেকে "শিক্ষকদের জন্য" প্যাকেজ কিনলে আপনার ছবি, সম্পূর্ণ তথ্য আর শিক্ষার্থীদের যোগাযোগের সুযোগ খুলবে।</b><?php endif; ?></div></div>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($imgOnly): ?>
    <h1 class="pk-sr"><?= t('মাষ্টার মশাই প্যাকেজ', 'Mashter Moshai Packages') ?></h1>
    <section class="pk-banner"><img src="<?= e($bannerImg) ?>" alt="<?= t('মাষ্টার মশাই প্যাকেজ — শিক্ষক ও শিক্ষার্থীদের জন্য আলাদা সুবিধা', 'Mashter Moshai packages — separate benefits for teachers and students') ?>" /></section>
    <div class="pk-tabbar"><?= $tabsHtml ?></div>
    <?php else: ?>
    <section class="pk-hero<?= $bannerImg === '' ? ' noimg' : '' ?>"<?= $bannerImg !== '' ? ' style="--pk-img:url(\'' . e($bannerImg) . '\')"' : '' ?>>
        <div class="pk-hero-in">
            <div class="pk-hero-txt">
                <h1><?= t('মাষ্টার মশাই প্যাকেজ', 'Mashter Moshai Packages') ?></h1>
                <p><?= t('শিক্ষক ও শিক্ষার্থীদের জন্য আলাদা সুবিধা — নিরাপদ ও সহজভাবে টিউশন শিখে-শিখাতে যুক্ত হোন মাষ্টার মশাইয়ের সাথে।', 'Separate benefits for teachers and students — join Mashter Moshai to learn and teach safely and easily.') ?></p>
                <?= $tabsHtml ?>
            </div>
            <?php if ($bannerImg === ''): ?>
            <div class="pk-hero-art" aria-hidden="true">
                <div class="pk-bubble" data-art="teacher"<?= $tab === 'teacher' ? '' : ' hidden' ?>><?= t('আপনার জ্ঞান পৌঁছে যাক<br>আরও শিক্ষার্থীদের কাছে', 'Let your knowledge reach<br>more students') ?></div>
                <ul class="pk-checks" data-art="teacher"<?= $tab === 'teacher' ? '' : ' hidden' ?>>
                    <li><i class="fas fa-check"></i> <?= t('বেশি শিক্ষার্থী পান', 'Get more students') ?></li>
                    <li><i class="fas fa-check"></i> <?= t('আপনার প্রোফাইল জনপ্রিয় করুন', 'Make your profile popular') ?></li>
                    <li><i class="fas fa-check"></i> <?= t('টিউশন সুযোগ বাড়ান', 'Increase tuition opportunities') ?></li>
                </ul>
                <div class="pk-bubble" data-art="student"<?= $tab === 'student' ? '' : ' hidden' ?>><?= t('সঠিক শিক্ষক খুঁজে নিন<br>সহজে ও নিরাপদে', 'Find the right teacher<br>easily and safely') ?></div>
                <ul class="pk-checks" data-art="student"<?= $tab === 'student' ? '' : ' hidden' ?>>
                    <li><i class="fas fa-check"></i> <?= t('যাচাইকৃত শিক্ষক', 'Verified teachers') ?></li>
                    <li><i class="fas fa-check"></i> <?= t('সরাসরি যোগাযোগ', 'Direct contact') ?></li>
                    <li><i class="fas fa-check"></i> <?= t('পছন্দমতো বাজেট', 'Budget of your choice') ?></li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

<div class="pk-wrap">
    <?php if ($me): ?>
        <div class="pk-me">
            <i class="fas fa-user-check"></i>
            <div>
                <?php if ($me['role'] === 'Teacher'): ?>
                    <b><?= t('আপনার Subscription:', 'Your subscription:') ?></b> <?= $me['sub'] ? t('চালু — ', 'Active — until ') . e(date('d M Y', strtotime($me['sub']->EndsAt))) . t(' পর্যন্ত', '') : t('চালু নেই', 'Not active') ?>
                <?php else: ?>
                    <?php if ($studentFree): ?><b><?= t('শিক্ষার্থী প্যাকেজ:', 'Student package:') ?></b> <?= t('এখন সম্পূর্ণ ফ্রি 🎉', 'Completely free now 🎉') ?><?php else: $pkEnd = db()->GetStudentPackageEnd((int)current_user_id()); ?><b><?= t('আপনার প্যাকেজ:', 'Your package:') ?></b> <?= $me['credits'] === 0 ? t('চালু নেই', 'Not active') : ($pkEnd ? t('চালু — ', 'Active — until ') . e(date('d M Y', strtotime($pkEnd))) . t(' পর্যন্ত', '') : ($me['credits'] === -1 ? t('চালু', 'Active') : t('চালু — ', 'Active — ') . e(t(bn_num($me['credits']), (string)$me['credits'])) . t('টি পোস্ট বাকি', ' posts left'))) ?><?php endif; ?>
                <?php endif; ?>
                <?php if ($me['pending'] > 0): ?><span class="pk-me-p"><i class="fas fa-hourglass-half"></i> <?= e(t(bn_num($me['pending']), (string)$me['pending'])) ?><?= t('টি পেমেন্ট যাচাই হচ্ছে', ' payment(s) being verified') ?></span><?php endif; ?>
            </div>
            <a href="/Payment/My"><?= t('আমার পেমেন্ট', 'My Payments') ?> <i class="fas fa-arrow-right"></i></a>
        </div>
    <?php endif; ?>

    <!-- ===== শিক্ষক ===== -->
    <section class="pk-sec" id="pk-teacher"<?= $tab === 'teacher' ? '' : ' hidden' ?>>
        <div class="pk-sec-h">
            <h2><?= t('শিক্ষকদের জন্য Subscription', 'Subscription for Teachers') ?></h2>
            <p><?= t('আপনার প্রোফাইল সক্রিয় করুন এবং শিক্ষার্থীদের সাথে সহজেই যুক্ত হোন', 'Activate your profile and connect with students easily') ?></p>
        </div>
        <div class="pk-grid<?= count($teacherCards) + 1 < 3 ? ' few' : '' ?>">
            <div class="pk-card pk-free">
                <div class="pk-top"><div class="pk-name"><?= t('ফ্রি টিচার', 'Free Teacher') ?></div><span class="pk-badge" style="background:#DDF6E6;color:#12733B;"><?= t('সবসময় ফ্রি', 'Always free') ?></span></div>
                <div class="pk-price"><b>৳0</b></div>
                <span class="pk-pill green"><?= t('কোনো খরচ নেই · আজীবন', 'No cost · lifetime') ?></span>
                <ul class="pk-feat">
                    <li><i class="fas fa-check"></i><span><?= t('বিনামূল্যে Become a Tutor ফর্ম পূরণ করুন', 'Fill the Become a Tutor form for free') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Verification Approve হলে টিচার — নীল টিক ও Teacher Dashboard', 'Become a teacher once verified — blue tick and Teacher Dashboard') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Tutor List এ আপনার নাম ও বেসিক তথ্য', 'Your name and basic info in the Tutor List') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Edu Feed দেখুন, পোস্ট ও লাইক করুন', 'View, post and like on the Edu Feed') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Notice, Helpdesk ব্যবহার করুন', 'Use Notice and Helpdesk') ?></span></li>
                </ul>
                <?php if (($me['role'] ?? '') === 'Teacher'): ?>
                    <a class="pk-btn" href="/Teacher/TeacherDashboard"><?= t('টিচার ড্যাশবোর্ড', 'Teacher Dashboard') ?> <i class="fas fa-arrow-right"></i></a>
                <?php elseif ($isLoggedIn): ?>
                    <a class="pk-btn" href="/Teacher/RequestForm"><?= t('টিউটর হোন', 'Become a Tutor') ?> <i class="fas fa-arrow-right"></i></a>
                <?php else: ?>
                    <a class="pk-btn" href="/Account/Register"><?= t('ফ্রি Account খুলুন', 'Create a free account') ?> <i class="fas fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>
            <?php foreach ($teacherCards as $p) $card($p, !empty($p->IsLive) ? t('Premium নিন', 'Get Premium') : t('Subscribe করুন', 'Subscribe')); ?>
        </div>
        <?php $applyStrip($ViewBag->ApplyT ?? null, 'teacher'); ?>
        
        <div class="pk-tick-demo">
            <div class="pk-tick-card">
                <span class="av"><?= e(initials($myName !== '' && ($me['role'] ?? '') === 'Teacher' ? $myName : 'Your Name')) ?></span>
                <div><b><?= e($myName !== '' && ($me['role'] ?? '') === 'Teacher' ? $myName : t('আপনার নাম', 'Your Name')) ?><?= blue_tick_html() ?></b><small><?= t('Verified Teacher · ফর্ম Approve হয়েছে', 'Verified Teacher · form approved') ?></small></div>
            </div>
            <p><b><?= t('নীল টিক কীভাবে পাবেন?', 'How to get the blue tick?') ?></b> <?= t('Become a Tutor ফর্ম (Academic ID Card সহ) পূরণ করে অ্যাডমিন যাচাই করে Approve করলে প্রোফাইল আর Find Tutor কার্ডে নামের পাশে নীল টিক দেখাবে। শুধু প্যাকেজ কিনলে নীল টিক আসে না।', 'Fill the Become a Tutor form (with Academic ID Card); once the admin verifies and approves it, a blue tick appears next to your name on your profile and Find Tutor card. Buying a package alone does not give a blue tick.') ?></p>
        </div>
        <?php $benefitGrid($benefits['Teacher'], t('Subscription নিলে যা যা পাবেন', 'What you get with a subscription')); ?>
    </section>

    <!-- ===== শিক্ষার্থী ===== -->
    <section class="pk-sec" id="pk-student"<?= $tab === 'student' ? '' : ' hidden' ?>>
        <div class="pk-sec-h">
            <h2><?= t('শিক্ষার্থীদের জন্য', 'For Students') ?></h2>
            <p><?= t('Account খোলা, Edu Feed দেখা আর টিচারদের প্রোফাইল দেখা ফ্রি। টিচারের ছবি ও যোগাযোগের তথ্য দেখতে, Direct Request পাঠাতে আর Tuition Circular এ পোস্ট করতে প্যাকেজ নিন —', 'Creating an account, viewing the Edu Feed and teacher profiles is free. Get a package to see teachers\' photos and contact info, send Direct Requests and post on the Tuition Circular —') ?> <?= e(package_price_hint('Student')) ?><?= t('।', '.') ?></p>
        </div>
        <?php if ($studentFree): ?>
            <div class="pk-free-note"><i class="fas fa-gift"></i><div><b><?= t('সুখবর! এখন Tuition পোস্ট করা সম্পূর্ণ ফ্রি।', 'Good news! Posting tuitions is now completely free.') ?></b><br><?= t('কোনো প্যাকেজ বা পেমেন্ট লাগবে না — সরাসরি পোস্ট করুন।', 'No package or payment needed — post directly.') ?></div><a href="/Tuition/Circular"><?= t('পোস্ট করুন', 'Post now') ?></a></div>
        <?php endif; ?>
        <div class="pk-grid<?= count($studentPk) + 1 < 3 ? ' few' : '' ?>">
            <div class="pk-card pk-free">
                <div class="pk-top"><div class="pk-name"><?= t('ফ্রি অ্যাকাউন্ট', 'Free Account') ?></div><span class="pk-badge" style="background:#DDF6E6;color:#12733B;"><?= t('সবসময় ফ্রি', 'Always free') ?></span></div>
                <div class="pk-price"><b>৳0</b></div>
                <span class="pk-pill green"><?= t('কোনো খরচ নেই · আজীবন', 'No cost · lifetime') ?></span>
                <ul class="pk-feat">
                    <li><i class="fas fa-check"></i><span><?= t('বিনামূল্যে Account খুলুন', 'Create an account for free') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Edu Feed দেখুন, পোস্ট ও লাইক করুন', 'View, post and like on the Edu Feed') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('টিচারদের তথ্য, প্রোফাইল ও রিভিউ দেখুন', 'See teachers\' info, profiles and reviews') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Tuition Circular এ ফ্রিতে টিউশন পোস্ট করুন', 'Post tuitions on the Tuition Circular for free') ?></span></li>
                    <li><i class="fas fa-check"></i><span><?= t('Notice, Helpdesk ব্যবহার করুন', 'Use Notice and Helpdesk') ?></span></li>
                </ul>
                <?php if ($isLoggedIn): ?>
                    <a class="pk-btn" href="/FindTutor"><?= t('টিউটর খুঁজুন', 'Find a Tutor') ?> <i class="fas fa-arrow-right"></i></a>
                <?php else: ?>
                    <a class="pk-btn" href="/Account/Register"><?= t('ফ্রি Account খুলুন', 'Create a free account') ?> <i class="fas fa-arrow-right"></i></a>
                <?php endif; ?>
            </div>
            <?php foreach ($studentPk as $p) $card($p, t('প্যাকেজ নিন', 'Get package')); ?>
        </div>
        <?php if (!$studentFree) $applyStrip($ViewBag->ApplyS ?? null, 'student'); ?>
        <div class="pk-note"><i class="fas fa-info-circle" style="margin-top:3px;"></i>
            <span><?= t('পেমেন্ট অ্যাডমিন Accept করলেই প্যাকেজ চালু হবে — মেয়াদের মধ্যে টিচারদের ছবি ও যোগাযোগের তথ্য দেখতে, Direct Request পাঠাতে আর Tuition Circular এ যত খুশি পোস্ট করতে পারবেন।', 'The package starts as soon as the admin accepts your payment — during the package period you can see teachers\' photos and contact info, send Direct Requests and post on the Tuition Circular as much as you like.') ?></span></div>
        <?php $benefitGrid($benefits['Student'], t('প্যাকেজ নিলে যা যা পাবেন', 'What you get with a package')); ?>
    </section>

    <section class="pk-goal">
        <div><i class="fas fa-search big"></i><div><h3><?= t('শিক্ষার্থীর জন্য', 'For students') ?></h3><p><?= t('সহজে প্রয়োজনীয় শিক্ষক খুঁজে পাওয়া — বিষয়, ক্লাস, এলাকা আর বাজেট মিলিয়ে।', 'Easily find the teacher you need — matching subject, class, area and budget.') ?></p></div></div>
        <div><i class="fas fa-handshake big" style="background:#E8F8EF;color:#157347;"></i><div><h3><?= t('শিক্ষকের জন্য', 'For teachers') ?></h3><p><?= t('নিজের যোগ্যতা অনুযায়ী উপযুক্ত শিক্ষার্থীর কাছে পৌঁছানো এবং নিয়মিত টিউশন পাওয়া।', 'Reach the right students for your skills and get regular tuitions.') ?></p></div></div>
    </section>
</div>
</div>

<?php section_start('Scripts'); ?>
<script>
(function () {
    document.querySelectorAll('[data-pk-tab]').forEach(function (b) {
        b.addEventListener('click', function () {
            var k = b.getAttribute('data-pk-tab');
            document.querySelectorAll('[data-pk-tab]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
            document.getElementById('pk-teacher').hidden = k !== 'teacher';
            document.getElementById('pk-student').hidden = k !== 'student';
            document.querySelectorAll('[data-art]').forEach(function (x) { x.hidden = x.getAttribute('data-art') !== k; });
            try { history.replaceState(null, '', '/Package?for=' + k); } catch (e) { }
        });
    });
})();
</script>
<?php section_end(); ?>
<script>
// স্পেশাল অফারের কাউন্টডাউন (কুপনের শেষ তারিখ পর্যন্ত)
(function () {
    var els = document.querySelectorAll('.pk-cd[data-end]'); if (!els.length) return;
    var BN = <?= site_lang() === 'en' ? 'false' : 'true' ?>, dg = '০১২৩৪৫৬৭৮৯';
    var f = function (n) { var s = String(n).padStart(2, '0'); return BN ? s.replace(/\d/g, function (d) { return dg[d]; }) : s; };
    function tick() {
        var now = Date.now();
        els.forEach(function (el) {
            var left = Math.floor((+el.dataset.end - now) / 1000);
            if (left <= 0) { el.classList.add('done'); el.textContent = <?= js(t('অফার শেষ হয়ে গেছে', 'This offer has ended')) ?>; return; }
            var b = el.querySelectorAll('b');
            b[0].textContent = f(Math.floor(left / 86400)); b[1].textContent = f(Math.floor(left % 86400 / 3600));
            b[2].textContent = f(Math.floor(left % 3600 / 60)); b[3].textContent = f(left % 60);
        });
    }
    tick(); setInterval(tick, 1000);
})();
</script>
