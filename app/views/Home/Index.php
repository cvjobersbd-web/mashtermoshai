<?php
$ViewData['Title'] = 'Home';
$ViewData['Description'] = t('বাংলাদেশের বিশ্বস্ত টিউশন মিডিয়া, যাচাই করা হোম টিউটর খুঁজুন, অথবা টিউটর হিসেবে টিউশনে Apply করুন।', 'Bangladesh\'s trusted tuition media, find verified home tutors, or apply for tuitions as a tutor.');
$settings = ($ViewBag->SiteSettings instanceof SiteSettings) ? $ViewBag->SiteSettings : new SiteSettings();
$heroImages = $settings->GetHeroImageList();
if (count($heroImages) == 0)
{
    $heroImages[] = "https://i.ibb.co.com/tMC8kk2L/Teacher-and-Student-Study-Session.png";
}
$heroImages = array_values($heroImages);

// ✅ Tutor Section Image (fallback to default if empty)
$tutorSectionImg = is_blank($settings->TutorSectionImageUrl)
    ? "https://i.ibb.co.com/Hfpwnx46/111.png"
    : $settings->TutorSectionImageUrl;

// ✅ হোম পেইজের জন্য টিউশন পোস্ট
$homeTuitions = is_array($ViewBag->HomeTuitions) ? $ViewBag->HomeTuitions : [];
?>

<?php if (home_section_on('hero')): ?>
<!-- ========================================= -->
<!-- HERO SECTION — লোগো + শিরোনাম + সার্চ + ডান পাশে ইলাস্ট্রেশন -->
<!-- ========================================= -->
<?php
    // লগইন থাকলে Tuition Circular-এ সরাসরি পোস্ট লেখার বক্স খোলে, না থাকলে আগে লগইন
    $heroSlider = count($heroImages) > 1 && $settings->SliderEnabled;
    // ডিফল্ট টিচার-স্টুডেন্ট ছবিটা থাকলে অ্যানিমেটেড সংস্করণ দেখায়; অ্যাডমিন অন্য ছবি দিলে সেটাই স্থির দেখাবে
    $heroAnimated = !$heroSlider && $heroImages[0] === HomeController::HERO_IMAGE;
    $hxA = '/uploads/hero/anim/v1-';
?>
<style>
    /* ✅ ক্লিন হিরো — হালকা ব্যাকগ্রাউন্ড, বাঁয়ে লেখা + সার্চ, ডানে ছবি */
    .hx { position: relative; overflow: hidden; margin-top: -80px; padding-top: 80px; background: #F4F7FB; }
    .hx-in { position: relative; max-width: 1440px; margin: 0 auto; padding: 56px 64px 72px 96px; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 48px; align-items: center; min-height: 480px; }
    .hx h1 { margin: 0; font-family: var(--font-heading); font-weight: 600; font-size: clamp(30px, 2.6vw, 48px); line-height: 1.22; color: #1F2937; letter-spacing: -.3px; }
    .hx h1 .bd { color: #0277B6; }
    .hx-p { margin: 22px 0 0; max-width: 580px; font-size: clamp(15px, 1.05vw, 18px); line-height: 1.6; color: #4B5563; }
    .hx-search { margin-top: 34px; max-width: 600px; display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 12px; padding: 10px;
        box-shadow: 0 8px 28px rgba(15,40,80,.08); }
    .hx-search .fld { position: relative; flex: 1; min-width: 0; display: block; border: 1px solid #E5E7EB; border-radius: 8px; height: 46px; text-decoration: none; transition: border-color .2s; }
    .hx-search .fld:hover { border-color: #00CFFF; }
    .hx-search .hx-btn { display: inline-flex; align-items: center; text-decoration: none; flex-shrink: 0; border: none; border-radius: 8px; background: #00CFFF; color: #08224A; font-weight: 600; font-size: 15px; padding: 0 24px; height: 46px; cursor: pointer;
        font-family: inherit; transition: background .2s; white-space: nowrap; }
    .hx-search .hx-btn:hover { background: #00B5E0; color: #08224A; }
    .hx-art { position: relative; display: flex; align-items: center; justify-content: center; }
    /* ছবির সাদা ব্যাকগ্রাউন্ড হিরোর রঙের সাথে মিশে যায় */
    .hx-art img { display: block; width: 100%; max-width: 560px; height: auto; object-fit: contain; mix-blend-mode: multiply; }
    .hx-art .hero-slide { position: absolute; inset: 0; margin: auto; transition: opacity 1s ease; }
    .hx-art.slider { aspect-ratio: 16 / 12; width: 100%; max-width: 560px; margin: 0 auto; }
    .hx-art.slider .hero-slide { height: 100%; }
    .hx-dotsnav { position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%); display: flex; gap: 8px; z-index: 2; }
    .hx-dotsnav button { width: 9px; height: 9px; border-radius: 50%; border: none; padding: 0; cursor: pointer; background: #C9D6E5; transition: all .3s; }
    .hx-dotsnav button.on { background: #00CFFF; transform: scale(1.3); }
    @media (max-width: 1280px) { .hx-in { padding: 44px 40px 56px 56px; gap: 32px; min-height: 0; } }
    @media (max-width: 1024px) {
        .hx-in { grid-template-columns: minmax(0, 1fr); padding: 36px 28px 48px; }
        .hx-text { min-width: 0; }
        .hx-art { max-width: 520px; margin: 0 auto; width: 100%; }
    }
    @media (max-width: 640px) {
        .hx-in { padding: 24px 16px 36px; gap: 24px; }
        .hx h1 { font-size: 28px; }
        .hx-p { margin-top: 14px; font-size: 15px; }
        .hx-search { margin-top: 22px; padding: 8px; gap: 8px; }
        .hx-search .fld { height: 44px; }
        .hx-search .hx-btn { font-size: 14.5px; padding: 0 16px; height: 44px; }
    }
    /* বক্সের লেখা — স্থির (আগে চলমান marquee ছিল: নজর কাড়ে কিন্তু অর্ধেক লেখা সবসময় লুকিয়ে থাকে) */
    .hx-mq { position: absolute; inset: 0 14px; overflow: hidden; pointer-events: none; display: flex; align-items: center; color: #6B7280; font-size: 15px; transition: opacity .2s; }
    .hx-mq-track { display: block; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    @media (max-width: 640px) { .hx-mq { font-size: 14.5px; } }
    /* ===== অ্যানিমেটেড ছবি: স্যার কথা বলছেন আর হাতে দেখাচ্ছেন, ছাত্র মাথা দুলিয়ে শুনছে আর খাতায় লিখছে ===== */
    .hx-anim { position: relative; width: 100%; max-width: 560px; aspect-ratio: 600 / 429; container-type: inline-size; }
    .hx-anim > img, .hx-anim .ly { position: absolute; display: block; max-width: none; height: auto; mix-blend-mode: normal; user-select: none; pointer-events: none; }
    .hx-anim > img.base { inset: 0; width: 100%; height: 100%; mix-blend-mode: multiply; }
    .hx-anim .ly img { display: block; width: 100%; max-width: none; height: auto; mix-blend-mode: normal; }
    .ly.t-head  { left: 27.417%; top: 26.923%; width: 16.083%; transform-origin: 57.5% 97%; animation: hxTalk 4.2s ease-in-out infinite; }
    .ly.t-arm   { left: 39.084%; top: 54.196%; width: 13.416%; transform-origin: 6.8% 74.8%; animation: hxPoint 3.4s ease-in-out infinite; }
    .ly.s-head  { left: 59.084%; top: 36.247%; width: 16.584%; transform-origin: 47.7% 93%; animation: hxDream 5.6s ease-in-out infinite; }
    .ly.s-hand  { left: 56.917%; top: 62.587%; width: 7.750%;  animation: hxWrite 1.6s linear infinite; }
    .ly.plant   { left: 8.417%;  top: 51.865%; width: 14.916%; transform-origin: 57.5% 98.8%; animation: hxSway 5s ease-in-out infinite; }
    .ly.vine    { left: 76.416%; top: 33.683%; width: 8.250%;  transform-origin: 43.4% 2%; animation: hxSway 4.4s ease-in-out infinite reverse; }
    @keyframes hxTalk  { 0%, 100% { transform: rotate(0); } 18% { transform: rotate(-2.2deg) translateY(-.6%); } 36% { transform: rotate(.8deg); } 55% { transform: rotate(-1.6deg) translateY(-.4%); } 75% { transform: rotate(.6deg); } }
    @keyframes hxPoint { 0%, 100% { transform: rotate(0); } 14% { transform: rotate(-4.5deg); } 28% { transform: rotate(.6deg); } 42% { transform: rotate(-3.5deg); } 56% { transform: rotate(0); } }
    @keyframes hxDream { 0%, 100% { transform: rotate(0); } 35% { transform: rotate(2.4deg); } 50% { transform: rotate(2.4deg); } 80% { transform: rotate(-.8deg); } }
    @keyframes hxWrite { 0%, 100% { transform: translate(0, 0); } 15% { transform: translate(3%, -2%); } 30% { transform: translate(-1%, 1.5%); } 45% { transform: translate(4%, -1%); } 60% { transform: translate(1%, 2%); } 75% { transform: translate(6%, 0); } 90% { transform: translate(2%, 1%); } }
    @keyframes hxSway  { 0%, 100% { transform: rotate(-2.5deg); } 50% { transform: rotate(2.5deg); } }
    /* চোখের পাতা — মাঝে মাঝে পলক */
    .ly .lid { position: absolute; border-radius: 50%; background: #F2B777; transform: scaleY(0); transform-origin: 50% 0; box-shadow: inset 0 -1.5px 0 #3B2B22; animation: hxBlink 4.6s infinite; }
    .t-head .lid { animation-delay: .8s; } .s-head .lid { animation-duration: 5.3s; animation-delay: 2.1s; }
    @keyframes hxBlink { 0%, 93%, 100% { transform: scaleY(0); } 95.5% { transform: scaleY(1); } }
    /* খাতায় লেখার দাগ */
    .hx-ink { position: absolute; left: 63.882%; top: 71.6%; width: 8.775%; overflow: visible; }
    .hx-ink path { fill: none; stroke: #1F2A44; stroke-width: 1.4; stroke-linecap: round; stroke-dasharray: 60; stroke-dashoffset: 60; animation: hxInk 3.2s ease-in-out infinite; opacity: .55; }
    .hx-ink path + path { animation-delay: 1.6s; }
    @keyframes hxInk { 0% { stroke-dashoffset: 60; opacity: .55; } 45% { stroke-dashoffset: 0; } 80% { stroke-dashoffset: 0; opacity: .55; } 100% { stroke-dashoffset: 0; opacity: 0; } }
    /* ল্যাপটপের স্ক্রিনে আলো */
    .hx-glow { position: absolute; inset: 0; clip-path: polygon(77.8% 61.5%, 91.4% 59.7%, 89.6% 76%, 74.6% 77.4%);
        background: linear-gradient(105deg, transparent 40%, rgba(255,255,255,.45) 50%, transparent 60%) no-repeat; background-size: 300% 100%; animation: hxGlowMove 4s ease-in-out infinite; }
    @keyframes hxGlowMove { 0% { background-position: 100% 0; } 60%, 100% { background-position: 0 0; } }
    /* ছোট তারা — ছাত্রের মাথার পাশে */
    .hx-spark { position: absolute; width: 3.042%; aspect-ratio: 1; color: #0277B6; animation: hxTwinkle 2.6s ease-in-out infinite; }
    .hx-spark svg { display: block; width: 100%; height: 100%; }
    .hx-spark.a { left: 76.050%; top: 41%; } .hx-spark.b { left: 57.330%; top: 33%; width: 2.223%; animation-delay: -.9s; } .hx-spark.c { left: 78.975%; top: 52%; width: 1.872%; animation-delay: -1.7s; color: #FFC233; }
    @keyframes hxTwinkle { 0%, 100% { transform: scale(.3) rotate(0); opacity: 0; } 50% { transform: scale(1) rotate(45deg); opacity: 1; } }
    @media (prefers-reduced-motion: reduce) { .hx-anim *, .hx-anim .ly { animation: none !important; } .hx-ink path { stroke-dashoffset: 0; } }
</style>
<?php $hx = hero_texts(); $hxTitle = trim(html_entity_decode(strip_tags(str_replace('<br>', ' ', $hx['hx_title_html'])), ENT_QUOTES, 'UTF-8')); ?>
<?php
// ✅ হিরো: দুটো ব্যানার ছবি (লেখা ছাড়া) — বাঁ পাশে আসল লেখা + বাটন, ৫ সেকেন্ড পরপর বদলায় (uploads/hero)
// [ছবি, বাঁ কিনারার রঙ (উপর→নিচ), শিরোনাম লাইন ১, শিরোনাম লাইন ২ (বড়, গ্রেডিয়েন্ট), ছোট লেখা, ছবির বর্ণনা, বাটনের লেখা, লিংক, আইকন]
// বাংলা লেখায় UN Bangla ফন্ট — uploads/fonts/ এ ফাইল থাকলে তবেই (না থাকলে সাইটের আগের বাংলা ফন্ট)
$hbFontDir = '/uploads/fonts/';
$hbUnReg = is_file(APP_ROOT . $hbFontDir . 'UNBangla-Regular.ttf'); $hbUnBold = is_file(APP_ROOT . $hbFontDir . 'UNBangla-Bold.ttf');
$hbSlides = [
    ['/uploads/hero/hb-teacher', '#e7f7fd,#dff5fd,#d7f4fd,#d5f4fd,#d6f5fd',
        '', t('পড়াতে চান?', 'Want to teach?'),
        t('আপনার প্রোফাইল তৈরি করুন', 'Create your profile'),
        t('টিউশনের সুযোগ পান, নিজের শিক্ষার্থী, ক্লাস ও পেমেন্ট ম্যানেজ করুন।', 'Get tuition opportunities and manage your own students, classes and payments.'),
        t('শিক্ষক ক্লাসরুমে হাসিমুখে দাঁড়িয়ে আছেন', 'A smiling teacher in a bright classroom'),
        'Find Tuition', '/Tuition/Circular', 'fa-briefcase'],
    ['/uploads/hero/hb-student', '#e6f7fd,#d7f4fb,#dbf6fd,#cdf4fd,#c9f5fe',
        t('আপনার পছন্দের টিউটর,', 'Your preferred tutor,'), t('আপনার শর্তে', 'on your terms'),
        '',
        t('বিষয়, ক্লাস, এলাকা আর বাজেট দিয়ে খুঁজে নিন যাচাই করা টিউটর।', 'Find verified tutors by subject, class, area and budget.'),
        t('লাইব্রেরিতে বই হাতে হাসিমুখে শিক্ষার্থী', 'A smiling student holding books in a library'),
        'Find a Tutor', '/FindTutor', 'fa-magnifying-glass'],
];
?>
<style>
    /* ব্যানার পুরো চওড়া, উচ্চতা সর্বোচ্চ ৬৬০px; ছবি কখনো কাটে না — ডানে বসে, বাঁয়ের বাড়তি জায়গা ছবির কিনারার রঙে ভরা।
       লেখা আর বাটন আসল HTML (ছবির অংশ না) — তাই সব স্ক্রিনে পরিষ্কার, Google ও পড়তে পারে */
    .hb { position: relative; width: 100%; background: #EAF6FC; overflow: hidden; }
    .hb-track { position: relative; width: 100%; aspect-ratio: 1828 / 860; max-height: min(660px, 74vh); container-type: size; }
    .hb-slide { position: absolute; inset: 0; opacity: 0; visibility: hidden; transition: opacity .8s ease, visibility 0s linear .8s; }
    .hb-slide.on { opacity: 1; visibility: visible; transition: opacity .8s ease, visibility 0s; }
    .hb-slide img { width: 100%; height: 100%; object-fit: contain; object-position: right center; display: block; }
    /* ছবির বাঁয়ের ফাঁকা অংশ (~৩৬%) + বাড়তি জায়গা = লেখার এলাকা; তার মাঝখানে লেখা */
    .hb-txt { position: absolute; top: 0; bottom: 0; left: 0; width: calc(100cqw - 212.56cqh * .64); display: flex; align-items: center; justify-content: center; padding: 0 3cqh 0 4cqh; }
    .hb-txt > div { max-width: 560px; text-align: center; }
    .hb-l1 { display: block; font-family: var(--font-heading); font-weight: 600; color: #0B1F44; font-size: clamp(20px, 6.2cqh, 46px); line-height: 1.2; }
    .hb-t { margin: 0; font-family: var(--font-heading); font-weight: 800; color: #0A5EA8; font-size: clamp(28px, 9.4cqh, 70px); line-height: 1.1; letter-spacing: -.01em; }
    /* বড় শিরোনামে গ্রেডিয়েন্ট (গাঢ় নীল → সাইটের সায়ান) */
    .hb-g { display: inline-block; padding: .04em .02em .14em; background: linear-gradient(100deg, #0B3F86 0%, #0A6BC2 45%, #00B4E6 100%); -webkit-background-clip: text; background-clip: text; color: transparent; -webkit-text-fill-color: transparent; }
    .hb-sub { margin: 8px 0 0; font-weight: 600; color: #0B1F44; font-size: clamp(16px, 4.4cqh, 32px); line-height: 1.3; }
    .hb-p { margin: clamp(10px, 3.2cqh, 22px) auto 0; color: #334155; font-size: clamp(13.5px, 2.9cqh, 20px); line-height: 1.6; max-width: 30em; }
    .hb-cta { margin-top: clamp(14px, 4cqh, 28px); display: inline-flex; align-items: center; gap: .5em; white-space: nowrap;
        padding: .8em 1.6em; border-radius: 999px; background: #00CFFF; color: #08224A !important; font-weight: 800; font-size: clamp(13.5px, 2.7cqh, 19px); text-decoration: none;
        box-shadow: 0 6px 16px rgba(8,34,74,.14); transition: background .2s ease, box-shadow .2s ease; }
    .hb-cta:hover { background: #00B5E0; box-shadow: 0 8px 20px rgba(8,34,74,.2); }
    .hb-cta .hb-arr { transition: transform .25s cubic-bezier(.22,1,.36,1); }
    .hb-cta:hover .hb-arr { transform: translateX(4px); }
    .hb-dots { position: absolute; left: 50%; bottom: 12px; transform: translateX(-50%); display: flex; gap: 6px; z-index: 2; }
    .hb-dots button { width: 28px; height: 28px; padding: 0; border: none; background: none; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    .hb-dots button::before { content: ''; width: 10px; height: 10px; border-radius: 5px; background: rgba(8,34,74,.28); transition: width .3s ease, background .3s ease; }
    .hb-dots button.on::before { width: 26px; background: #08224A; }
    /* মোবাইল: আগের মতো — পুরো ছবি, তার বাঁ পাশে ছোট করে লেখা আর বাটন (ব্যানারের মাপ অনুযায়ী ছোট হয়) */
    @media (max-width: 640px) {
        .hb-txt { padding: 0 1.5cqh 0 2.5cqh; }
        .hb-l1 { font-size: 6.4cqh; } .hb-t { font-size: 10cqh; } .hb-sub { font-size: 4.8cqh; margin-top: 1cqh; }
        .hb-p { font-size: 3.6cqh; margin-top: 2cqh; line-height: 1.45; }
        .hb-cta { margin-top: 3cqh; font-size: max(9px, 4cqh); padding: .55em 1.05em; box-shadow: 0 3px 8px rgba(8,34,74,.14); }
        .hb-dots { bottom: 0; } .hb-dots button { width: 20px; height: 20px; } .hb-dots button::before { width: 6px; height: 6px; } .hb-dots button.on::before { width: 16px; }
    }
    @media (prefers-reduced-motion: reduce) { .hb-slide, .hb-slide.on { transition: none; } }
</style>
<?php if ($hbUnReg || $hbUnBold): ?>
<style>
    <?php if ($hbUnReg): ?>@font-face { font-family: 'UN Bangla'; font-weight: 400 600; font-display: swap; src: url('<?= $hbFontDir ?>UNBangla-Regular.ttf') format('truetype'); unicode-range: U+0980-09FF, U+200C-200D, U+25CC; }<?php endif; ?>
    <?php if ($hbUnBold): ?>@font-face { font-family: 'UN Bangla'; font-weight: 700 900; font-display: swap; src: url('<?= $hbFontDir ?>UNBangla-Bold.ttf') format('truetype'); unicode-range: U+0980-09FF, U+200C-200D, U+25CC; }<?php endif; ?>
    /* বাংলা অক্ষরে UN Bangla, ইংরেজি অক্ষরে আগের ফন্ট (unicode-range দিয়ে) */
    .hb-txt, .hb-txt .hb-t, .hb-txt .hb-l1 { font-family: 'UN Bangla', var(--font-heading), 'Hind Siliguri', sans-serif; }
    .hb-txt .hb-sub, .hb-txt .hb-p { font-family: 'UN Bangla', Poppins, 'Hind Siliguri', sans-serif; }
</style>
<?php endif; ?>
<section class="hb" aria-roledescription="carousel" aria-label="<?= e($hxTitle) ?>">
    <h1 class="sr-only"><?= e($hxTitle) ?></h1>
    <div class="hb-track">
        <?php foreach ($hbSlides as $i => [$img, $edge, $l1, $title, $sub, $desc, $alt, $btn, $btnHref, $btnIcon]): ?>
            <div class="hb-slide<?= $i === 0 ? ' on' : '' ?>" role="group" aria-roledescription="slide" aria-label="<?= ($i + 1) . ' / ' . count($hbSlides) ?>"<?= $i === 0 ? '' : ' aria-hidden="true"' ?> style="background:linear-gradient(180deg,<?= e($edge) ?>);">
                <img src="<?= $img ?>.webp" srcset="<?= $img ?>-960.webp 960w, <?= $img ?>.webp 1828w" sizes="100vw" width="1828" height="860" alt="<?= e($alt) ?>"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?> />
                <div class="hb-txt"><div>
                    <h2 class="hb-t"><?php if ($l1 !== ''): ?><span class="hb-l1"><?= e($l1) ?></span><?php endif; ?><span class="hb-g"><?= e($title) ?></span></h2>
                    <?php if ($sub !== ''): ?><p class="hb-sub"><?= e($sub) ?></p><?php endif; ?>
                    <p class="hb-p"><?= e($desc) ?></p>
                    <a class="hb-cta" href="<?= e($btnHref) ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= e($btn) ?> <i class="fas fa-arrow-right hb-arr" aria-hidden="true"></i></a>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="hb-dots" role="tablist">
        <?php foreach ($hbSlides as $i => $_): ?><button type="button" role="tab" class="<?= $i === 0 ? 'on' : '' ?>" data-i="<?= $i ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="<?= t('ছবি', 'Slide') . ' ' . ($i + 1) ?>"></button><?php endforeach; ?>
    </div>
</section>
<script>
(function () {
    var box = document.querySelector('.hb'); if (!box) return;
    var slides = box.querySelectorAll('.hb-slide'), dots = box.querySelectorAll('.hb-dots button'), cur = 0, timer = null;
    if (slides.length < 2) return;
    function show(i) {
        slides.forEach(function (s, k) {
            var on = k === i; s.classList.toggle('on', on);
            if (on) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
            s.querySelectorAll('a').forEach(function (a) { if (on) a.removeAttribute('tabindex'); else a.setAttribute('tabindex', '-1'); });
        });
        dots.forEach(function (d, k) { d.classList.toggle('on', k === i); d.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
        cur = i;
    }
    function start() { stop(); timer = setInterval(function () { show((cur + 1) % slides.length); }, 5000); }   // ৫ সেকেন্ড পরপর
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-i')); start(); }); });
    box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', start);
    box.addEventListener('focusin', stop); box.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
    start();
})();
</script>
<?php endif; /* home_section: hero */ ?>

<?php if (home_section_on('how')): ?>
<!-- ========================================= -->
<!-- ✅ সাইটের আসল সংখ্যা — মোট ইউজার / টিচার / শিক্ষার্থী (লগইন পেজের মতো একই হিসাব) -->
<!-- ========================================= -->
<?php
$hcN = ['all' => 0, 'tch' => 0, 'stu' => 0];
try {
    foreach (db()->all("SELECT `Role`, COUNT(*) AS N FROM `Users` GROUP BY `Role`") as $r) {
        $hcN['all'] += (int)$r->N;
        if ($r->Role === 'Teacher') $hcN['tch'] += (int)$r->N;
        elseif ($r->Role !== 'Admin') $hcN['stu'] += (int)$r->N;
    }
} catch (Throwable $e) { }
$hcNum = fn(int $n) => t(bn_num(number_format($n)), number_format($n));
?>
<style>
    /* লগইন পেজের মতো (আইকন + বড় সংখ্যা + লেবেল), কিন্তু হোমের নিজস্ব: সংখ্যার নিচে রঙিন দাগ ভরে ওঠে, মাঝে পাতলা বিভাজক */
    .hc { padding: 56px 0 60px; }
    .hc-in { max-width: 980px; margin: 0 auto; padding: 0 20px; text-align: center; }
    .hc-h { margin: 0 0 34px; font-family: var(--font-heading); font-weight: 700; color: #08224A; font-size: clamp(22px, 2.2vw, 30px); line-height: 1.3; }
    /* বক্স: সাদা ভরাট, বাইরের বর্ডার নেই */
    .hc-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-radius: 14px; background: #fff; }
    .hc-item { padding: 30px 18px 28px; display: flex; flex-direction: column; align-items: center; }
    .hc-item + .hc-item { border-left: 1px solid #021D4C; }
    .hc-item i { width: 72px; height: 72px; display: block; }
    .hc-item i img { width: 100%; height: 100%; display: block; object-fit: contain; }
    .hc-item b { margin-top: 10px; font-size: clamp(40px, 5vw, 64px); font-weight: 800; line-height: 1; color: #0B1F44; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .hc-item .ln { margin-top: 12px; width: 56px; height: 4px; border-radius: 2px; background: var(--c); transform-origin: center; }
    .hc-item > span { margin-top: 10px; font-size: 16px; color: #475569; }
    .hc-item.u { --c: #1769CF; } .hc-item.t { --c: #0E9F6E; } .hc-item.s { --c: #7C3AED; }
    /* ===== অ্যানিমেশন: আইকন নিজে নিজে আঁকা হয় → সংখ্যা গাড়ির মিটারের মতো ঘুরে থামে → রঙিন দাগ ভরে ওঠে ===== */
    .hc.js .hc-item { opacity: 0; transform: translateY(14px); transition: opacity .6s ease, transform .7s cubic-bezier(.22,1,.36,1); }
    .hc.js.in .hc-item { opacity: 1; transform: none; }
    .hc.js.in .hc-item.t { transition-delay: .1s; } .hc.js.in .hc-item.s { transition-delay: .2s; }
    /* আইকন হালকা বাউন্স করে ফুটে ওঠে */
    .hc.js .hc-item i img { transform: scale(.4); opacity: 0; transition: transform .7s cubic-bezier(.34,1.56,.64,1) .15s, opacity .4s ease .15s; }
    .hc.js.in .hc-item i img { transform: none; opacity: 1; }
    .hc.js.in .hc-item.t i img { transition-delay: .3s; } .hc.js.in .hc-item.s i img { transition-delay: .45s; }
    .od { display: inline-flex; align-items: flex-start; }
    .od .dg { display: inline-block; height: 1.12em; overflow: hidden; }
    .od .col { display: flex; flex-direction: column; transform: translateY(0); transition: transform 1.8s cubic-bezier(.16,1,.3,1); }
    .od .col > span, .od .sep { display: block; height: 1.12em; line-height: 1.12em; }
    .hc-item b { line-height: 1.12; }
    .hc.js .hc-item .ln { transform: scaleX(0); transition: transform 1s cubic-bezier(.22,1,.36,1) .9s; }
    .hc.js.in .hc-item .ln { transform: scaleX(1); }
    .hc.js.in .hc-item.t .ln { transition-delay: 1.05s; } .hc.js.in .hc-item.s .ln { transition-delay: 1.2s; }
    /* হাত/মাউস রাখলে আইকন একটু নড়ে ওঠে */
    /* আইকন সারাক্ষণ আলতো ভাসে (একেকটা একেক সময়ে), নিচে ছায়া ছোট-বড় হয়; মাউস রাখলে লাফিয়ে দুলে ওঠে */
    .hc-item i { position: relative; isolation: isolate; }
    .hc-item i::after { content: ""; position: absolute; left: 18%; right: 18%; bottom: -8px; height: 6px; border-radius: 50%; background: rgba(2,29,76,.16); filter: blur(2px); z-index: -1; }
    .hc.in .hc-item i img { animation: hcFloat 3.4s ease-in-out 1.2s infinite; }
    .hc.in .hc-item i::after { animation: hcShadow 3.4s ease-in-out 1.2s infinite; }
    .hc.in .hc-item.t i img, .hc.in .hc-item.t i::after { animation-delay: 1.75s; }
    .hc.in .hc-item.s i img, .hc.in .hc-item.s i::after { animation-delay: 2.3s; }
    .hc.in .hc-item:hover i { animation: hcJump .8s cubic-bezier(.34,1.56,.64,1); }
    @keyframes hcFloat { 0%,100% { transform: translateY(0) rotate(0); } 25% { transform: translateY(-6px) rotate(-2deg); } 50% { transform: translateY(-9px) rotate(0); } 75% { transform: translateY(-5px) rotate(2deg); } }
    @keyframes hcShadow { 0%,100% { transform: scaleX(1); opacity: 1; } 50% { transform: scaleX(.7); opacity: .55; } }
    @keyframes hcJump { 0% { transform: translateY(0); } 30% { transform: translateY(-14px) rotate(-8deg); } 55% { transform: translateY(0) rotate(5deg); } 75% { transform: translateY(-4px) rotate(-2deg); } 100% { transform: translateY(0) rotate(0); } }
    @media (prefers-reduced-motion: reduce) { .hc .hc-item i, .hc .hc-item i img, .hc .hc-item i::after { animation: none !important; } }
    @media (max-width: 560px) {
        .hc { padding: 40px 0 44px; } .hc-h { margin-bottom: 24px; }
        .hc-grid { border-radius: 12px; } .hc-item { padding: 18px 4px 16px; min-width: 0; } .hc-item b { font-size: min(8vw, 40px); letter-spacing: 0; } .hc-item i { width: 52px; height: 52px; } .hc-item .ln { width: 36px; height: 3px; } .hc-item > span { font-size: 13.5px; }
    }
</style>
<section class="hc" id="site-count" style="background-color:<?= e($settings->SecondaryColor) ?>;" aria-labelledby="hcH">
    <div class="hc-in">
        <h2 class="hc-h" id="hcH"><?= t('মাষ্টার মশাই পরিবারে এখন', 'The Mashter Moshai family today') ?></h2>
        <div class="hc-grid">
            <div class="hc-item u"><i aria-hidden="true"><img src="/uploads/stats/users.webp" width="80" height="80" alt="" loading="lazy" decoding="async"></i><b data-n="<?= (int)$hcN['all'] ?>"><?= $hcNum($hcN['all']) ?></b><em class="ln" aria-hidden="true"></em><span><?= t('মোট ইউজার', 'Total users') ?></span></div>
            <div class="hc-item t"><i aria-hidden="true"><img src="/uploads/stats/teachers.webp" width="80" height="80" alt="" loading="lazy" decoding="async"></i><b data-n="<?= (int)$hcN['tch'] ?>"><?= $hcNum($hcN['tch']) ?></b><em class="ln" aria-hidden="true"></em><span><?= t('টিচার', 'Teachers') ?></span></div>
            <div class="hc-item s"><i aria-hidden="true"><img src="/uploads/stats/students.webp" width="80" height="80" alt="" loading="lazy" decoding="async"></i><b data-n="<?= (int)$hcN['stu'] ?>"><?= $hcNum($hcN['stu']) ?></b><em class="ln" aria-hidden="true"></em><span><?= t('শিক্ষার্থী', 'Students') ?></span></div>
        </div>
    </div>
</section>
<script>
(function () {
    var sec = document.getElementById('site-count'); if (!sec || !('IntersectionObserver' in window)) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var bn = <?= js(site_lang() !== 'en') ?>;
    var fmt = function (n) { var s = n.toLocaleString('en-US'); return bn ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s; };
    var D = bn ? '০১২৩৪৫৬৭৮৯' : '0123456789';
    sec.classList.add('js');
    // প্রতিটা অঙ্কের জন্য ০–৯ এর একটা কলাম (দুই পাক), দেখা গেলে ঘুরে আসল অঙ্কে থামে
    sec.querySelectorAll('[data-n]').forEach(function (el) {
        var txt = fmt(+el.getAttribute('data-n')); el.setAttribute('aria-label', txt); el.textContent = '';
        var od = document.createElement('span'); od.className = 'od'; od.setAttribute('aria-hidden', 'true');
        txt.split('').forEach(function (ch) {
            var k = D.indexOf(ch);
            if (k < 0) { var sp = document.createElement('span'); sp.className = 'sep'; sp.textContent = ch; od.appendChild(sp); return; }
            var dg = document.createElement('span'); dg.className = 'dg';
            var col = document.createElement('span'); col.className = 'col'; col.setAttribute('data-k', k);
            for (var r = 0; r < 20; r++) { var c = document.createElement('span'); c.textContent = D[r % 10]; col.appendChild(c); }
            dg.appendChild(col); od.appendChild(dg);
        });
        el.appendChild(od);
    });
    var io = new IntersectionObserver(function (es) {
        if (!es[0].isIntersecting) return; io.disconnect(); sec.classList.add('in');
        sec.querySelectorAll('.od').forEach(function (od, oi) {
            var cols = od.querySelectorAll('.col');
            cols.forEach(function (col, ci) {
                col.style.transitionDelay = (0.25 + oi * 0.12 + (cols.length - 1 - ci) * 0.08) + 's';
                col.style.transform = 'translateY(' + (-(10 + +col.getAttribute('data-k')) * 1.12) + 'em)';
            });
        });
    }, { threshold: .35 });
    io.observe(sec);
})();
</script>
<?php endif; /* home_section: how */ ?>
<?php /* Content Creator প্রোগ্রামের ছোট সেকশন → /Creator */ ?>
<style>
    .hcr { padding: 46px 20px; }
    .hcr-in { max-width: 1100px; margin: 0 auto; position: relative; overflow: hidden; border-radius: 24px; padding: clamp(24px, 4vw, 40px);
        display: grid; grid-template-columns: 1fr auto; gap: 24px; align-items: center; color: #fff;
        background: radial-gradient(120% 140% at 100% 0%, #00B4E6 0%, #0A5FA8 45%, #08224A 100%); box-shadow: 0 20px 50px -26px rgba(8,34,74,.7); }
    .hcr-in::after { content: ""; position: absolute; right: -70px; bottom: -90px; width: 280px; height: 280px; border-radius: 50%; background: rgba(255,216,74,.14); pointer-events: none; }
    .hcr-k { display: inline-flex; gap: 8px; align-items: center; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); padding: 5px 12px; border-radius: 999px; font-weight: 700; font-size: 13px; }
    .hcr h2 { margin: 12px 0 8px; font-family: var(--font-heading); font-weight: 800; font-size: clamp(22px, 3vw, 32px); line-height: 1.2; color: #fff; }
    .hcr p { margin: 0; font-size: 16px; line-height: 1.65; opacity: .95; max-width: 640px; }
    .hcr-ty { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .hcr-ty span { font-size: 13px; font-weight: 700; padding: 4px 11px; border-radius: 999px; background: rgba(255,255,255,.12); }
    .hcr-side { position: relative; z-index: 1; display: grid; gap: 12px; justify-items: center; text-align: center; }
    .hcr-money { background: #FFD84A; color: #3D2A00; border-radius: 18px; padding: 14px 20px; box-shadow: 0 8px 0 -3px rgba(0,0,0,.18); }
    .hcr-money b { display: block; font-size: clamp(24px, 3vw, 32px); line-height: 1.1; } .hcr-money small { display: block; font-weight: 600; font-size: 13px; margin-top: 4px; }
    .hcr-btn { display: inline-flex; align-items: center; gap: 8px; background: #fff; color: #08224A; font-weight: 800; padding: 12px 22px; border-radius: 14px; text-decoration: none; }
    .hcr-btn:hover { background: #E0F7FF; color: #08224A; }
    @media (max-width: 760px) { .hcr { padding: 30px 14px; } .hcr-in { grid-template-columns: 1fr; } .hcr-side { justify-items: start; text-align: left; } }
</style>
<section class="hcr" aria-labelledby="hcrH">
    <div class="hcr-in">
        <div style="position:relative;z-index:1">
            <span class="hcr-k"><i class="fas fa-photo-film"></i> <?= t('সবার জন্য বিশেষ সুযোগ — প্যাকেজ লাগবে না', 'Open to everyone — no package needed') ?></span>
            <h2 id="hcrH">Educational Content Creator Program</h2>
            <p><?= t('আপনার জ্ঞান আর দক্ষতা দিয়ে শিক্ষার্থীদের অনুপ্রাণিত করুন — যেকোনো বিষয়ে নিয়মিত শিক্ষামূলক কনটেন্ট বানিয়ে পান সারপ্রাইজ গিফট আর বিশেষ সম্মানী।', 'Share your knowledge, showcase your expertise and inspire learners — create regular educational content in any subject and earn surprise gifts and a special payment.') ?></p>
            <div class="hcr-ty"><span><i class="fas fa-mobile-screen"></i> Daily Reels</span><span><i class="fas fa-tower-broadcast"></i> 3 Live Classes / week</span><span><i class="fas fa-circle-play"></i> 4 Recorded Classes / week</span></div>
        </div>
        <div class="hcr-side">
            <div class="hcr-money"><b><?= t('৳৩০,০০০ পর্যন্ত', 'Up to ৳30,000') ?></b><small><?= t('৬ মাসের কাজের ভিত্তিতে বিশেষ সম্মানী', 'special payment based on 6 months of work') ?></small></div>
            <a class="hcr-btn" href="/Creator"><?= t('বিস্তারিত ও আবেদন', 'Details & Apply') ?> <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
</section>


<!-- ========================================= -->
<!-- ✅ CATEGORIES (Admin → Categories থেকে) -->
<!-- ========================================= -->
<?php $homeCats = is_array($ViewBag->HomeCategories) ? $ViewBag->HomeCategories : []; ?>
<?php partial('Home/_Styles'); ?>
<?php if ($homeCats && home_section_on('categories')): ?>
<?php partial('Categories/_CardStyles'); ?>
<section class="hs-sec hs-cats" id="home-categories" style="background:#fff;" aria-label="Categories">
    <div class="hs-wrap">
        <?php partial('Home/_SectionHead', ['title' => t('', 'Explore'), 'hl' => t('ক্যাটাগরি দেখুন', 'Categories'), 'sub' => t('Play থেকে HSC, IELTS থেকে Guitar, যে বিষয়ে শিখতে চান, সেই ক্যাটাগরির অভিজ্ঞ টিউটর খুঁজুন।', 'From Play to HSC, IELTS to Guitar, find experienced tutors in the category you want to learn.'), 'href' => '/Categories', 'btn' => t('আরও দেখুন', 'View More')]); ?>
        <div class="cc-grid">
            <?php foreach ($homeCats as $c) partial('Categories/_Card', ['c' => $c]); ?>
        </div>
        <div class="hs-foot"><a class="hs-more" href="/Categories"><?= t('আরও ক্যাটাগরি দেখুন', 'View More Categories') ?> <i class="fas fa-arrow-right"></i></a></div>
    </div>
</section>
<?php endif; ?>

<!-- ========================================= -->
<!-- ✅ FEATURED TUITIONS (Home Page) -->
<!-- ========================================= -->
<?php if (count($homeTuitions) > 0 && home_section_on('tuitions')): ?>
    <section class="py-8 sm:py-10 md:py-12 lg:py-16" style="background-color:<?= e($settings->SecondaryColor) ?>;">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="flex justify-between items-end mb-6 sm:mb-8">
                <div>
                    <h2 class="font-serif text-3xl sm:text-4xl md:text-5xl" style="color:#08224A;">
                        <?= t('সর্বশেষ টিউশন সার্কুলার', 'Latest Tuition Circulars') ?>
                    </h2>
                    <p class="mt-3 text-base sm:text-lg" style="color:<?= e($settings->TextColor) ?>;">
                        <?= t('আপনার জন্য বাছাই করা নতুন টিউশনের সুযোগগুলো দেখুন।', 'Explore the most recent tuition opportunities curated for you.') ?>
                    </p>
                </div>
                <!-- ✅ View More Button -->
                <a href="/Tuition/Circular" class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-full font-semibold transition hover:opacity-90 text-sm shadow-md" style="color:#08224A;background-color:<?= e($settings->PrimaryColor) ?>;">
                    <?= t('আরও টিউশন দেখুন', 'View More Tuitions') ?>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0-4 4m4-4H3" />
                    </svg>
                </a>
            </div>

            <!-- Tuition Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($homeTuitions as $post): ?>
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-black/5 hover:shadow-md transition-shadow flex flex-col h-full">
                        <!-- Header -->
                        <div class="flex justify-between items-start mb-4 gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-[#FFEBB8] text-[#8a5a00]">
                                <i class="fas fa-user-tie"></i> 
                                <?= e((string)$post->TutorGenderPreference === '' ? t('যেকোনো', 'Any Gender') : $post->TutorGenderPreference) ?>
                            </span>
                            <?php if ((string)$post->TuitionCode !== ''): ?>
                                <span class="bg-[#08224A] text-[#FFB300] px-3 py-1 rounded-full text-[11px] font-bold font-mono tracking-wider">
                                    <?= e($post->TuitionCode) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Title -->
                        <h3 class="font-serif text-lg font-bold mb-3 line-clamp-2" style="color:#08224A;">
                            <?= e($post->Title) ?>
                        </h3>

                        <!-- Info Grid -->
                        <div class="grid grid-cols-2 gap-y-2 gap-x-4 mb-4 text-sm text-gray-600">
                            <?php if ((string)$post->StudentClass !== ''): ?>
                                <div class="flex items-start gap-1.5">
                                    <i class="fas fa-graduation-cap mt-1 text-xs" style="color:#03758A;"></i>
                                    <span class="line-clamp-1"><strong><?= t('ক্লাস:', 'Class:') ?></strong> <?= e($post->StudentClass) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ((string)$post->Subjects !== ''): ?>
                                <div class="flex items-start gap-1.5">
                                    <i class="fas fa-book mt-1 text-xs" style="color:#03758A;"></i>
                                    <span class="line-clamp-1"><strong><?= t('বিষয়:', 'Subjects:') ?></strong> <?= e($post->Subjects) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ((string)$post->Area !== ''): ?>
                                <div class="col-span-2 flex items-start gap-1.5">
                                    <i class="fas fa-map-marker-alt mt-1 text-xs" style="color:#03758A;"></i>
                                    <span class="line-clamp-1"><strong><?= t('এলাকা:', 'Area:') ?></strong> <?= e($post->Area) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Salary -->
                        <?php if ((string)$post->Salary !== ''): ?>
                            <div class="mt-auto mb-4 inline-flex items-center gap-2 bg-[#d4edda] text-[#155724] px-4 py-2 rounded-lg font-bold text-sm w-fit">
                                <i class="fas fa-money-bill-wave"></i> ৳<?= e($post->Salary) ?> <?= t('/মাস', '/month') ?>
                            </div>
                        <?php endif; ?>

                        <!-- View Details Button -->
                        <a href="/Tuition/Details/<?= e($post->Id) ?>" class="mt-auto block text-center w-full py-2.5 rounded-xl font-bold text-sm transition hover:opacity-90" style="color:#08224A;background-color:<?= e($settings->PrimaryColor) ?>;">
                            <?= t('বিস্তারিত দেখুন', 'View Details') ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Mobile View More Button -->
            <div class="mt-8 text-center sm:hidden">
                <a href="/Tuition/Circular" class="inline-flex items-center justify-center gap-2 px-6 py-3 w-full rounded-full font-semibold transition hover:opacity-90 text-sm shadow-md" style="color:#08224A;background-color:<?= e($settings->PrimaryColor) ?>;">
                    <?= t('আরও টিউশন দেখুন', 'View More Tuitions') ?>
                </a>
            </div>

        </div>
    </section>
<?php endif; ?>

<?php if (home_section_on('notice')): $homeNotices = []; try { $homeNotices = array_slice(db()->GetAllNotices(), 0, 3); } catch (Throwable $e) { } ?>
<!-- ========================================= -->
<!-- ✅ NOTICE — সর্বশেষ নোটিশ, ক্লিক করলে Notice পেজ -->
<!-- ========================================= -->
<style>
    .hn { padding: 56px 0; background: #fff; }
    .hn-in { max-width: 1152px; margin: 0 auto; padding: 0 20px; }
    .hn-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; flex-wrap: wrap; margin-bottom: 26px; }
    .hn-head h2 { margin: 0; font-family: var(--font-heading); font-size: clamp(28px, 3.2vw, 44px); color: #08224A; display: flex; align-items: center; gap: 12px; }
    .hn-head h2 i { width: 50px; height: 50px; border-radius: 14px; background: #FFF4D6; color: #D97706; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; }
    .hn-head p { margin: 8px 0 0; color: #64748B; font-size: 16px; }
    .hn-all { display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 999px; background: #08224A; color: #fff; font-weight: 700; font-size: 14.5px; text-decoration: none; box-shadow: 0 8px 20px rgba(8,34,74,.18); }
    .hn-all:hover { background: #0A3A6B; color: #fff; }
    .hn-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
    .hn-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #E5EDF5; border-radius: 18px; overflow: hidden; text-decoration: none; color: inherit; box-shadow: 0 6px 22px rgba(15,52,103,.06); transition: transform .2s, box-shadow .2s; min-width: 0; }
    .hn-card:hover {  box-shadow: 0 14px 34px rgba(15,52,103,.12); color: inherit; }
    .hn-img { aspect-ratio: 16 / 8; background: linear-gradient(135deg, #E0F7FE, #FFF4D6); display: flex; align-items: center; justify-content: center; color: #F59E0B; font-size: 38px; overflow: hidden; }
    .hn-img img { width: 100%; height: 100%; object-fit: cover; }
    .hn-body { padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .hn-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12.5px; color: #64748B; }
    .hn-cat { font-weight: 800; font-size: 11.5px; padding: 3px 10px; border-radius: 999px; background: #E0F2FE; color: #0369A1; }
    .hn-cat.ann { background: #FEE2E2; color: #B91C1C; }
    .hn-card h3 { margin: 0; font-size: 17px; font-weight: 800; color: #0F172A; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .hn-card p { margin: 0; color: #475569; font-size: 14px; line-height: 1.55; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .hn-more { margin-top: auto; padding-top: 6px; color: #0EA5E9; font-weight: 700; font-size: 13.5px; }
    .hn-empty { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; background: linear-gradient(120deg, #FFF8E6, #E8F7FE); border: 1px solid #F3E3B5; border-radius: 18px; padding: 22px 26px; text-decoration: none; color: #0F172A; }
    .hn-empty i { font-size: 30px; color: #D97706; } .hn-empty b { font-size: 17px; display: block; } .hn-empty span { flex: 1; min-width: 200px; color: #475569; }
    .hn-mob { display: none; margin-top: 18px; text-align: center; }
    @media (max-width: 900px) { .hn-grid { grid-template-columns: minmax(0, 1fr); } .hn-head .hn-all { display: none; } .hn-mob { display: block; } .hn { padding: 40px 0; } }
</style>
<section class="hn" id="notice">
    <div class="hn-in">
        <div class="hn-head">
            <div><h2><i class="fas fa-bullhorn"></i> <?= t('নোটিশ', 'Notice') ?></h2><p><?= t('মাষ্টার মশাই এর সর্বশেষ নোটিশ, খবর আর ঘোষণা।', 'The latest notices, news and announcements from Mashter Moshai.') ?></p></div>
            <a class="hn-all" href="/Notice">সব নোটিশ দেখুন <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if ($homeNotices): ?>
            <div class="hn-grid">
                <?php foreach ($homeNotices as $n): $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$n->Content), ENT_QUOTES, 'UTF-8'))); ?>
                    <a class="hn-card" href="/Notice/Details/<?= (int)$n->Id ?>">
                        <div class="hn-img"><?php if (!is_blank($n->ImageUrl)): ?><img src="<?= e($n->ImageUrl) ?>" alt="<?= e($n->Title) ?>" loading="lazy" onerror="this.insertAdjacentHTML('afterend','<i class=&quot;fas fa-bullhorn&quot;></i>');this.remove()" /><?php else: ?><i class="fas fa-bullhorn"></i><?php endif; ?></div>
                        <div class="hn-body">
                            <div class="hn-meta"><span class="hn-cat<?= $n->IsAnnouncement ? ' ann' : '' ?>"><?= e($n->IsAnnouncement ? 'Announcement' : ($n->Category ?: 'News')) ?></span><span><i class="far fa-calendar"></i> <?= e(fmt_date($n->PublishedDate ?? $n->CreatedAt ?? null, 'd M Y')) ?></span></div>
                            <h3><?= e($n->Title) ?></h3>
                            <?php if ($plain !== ''): ?><p><?= e(mb_substr($plain, 0, 160)) ?></p><?php endif; ?>
                            <span class="hn-more"><?= t('বিস্তারিত পড়ুন', 'Read more') ?> <i class="fas fa-arrow-right"></i></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <a class="hn-empty" href="/Notice"><i class="fas fa-bullhorn"></i><span><b><?= t('নোটিশ বোর্ড', 'Notice Board') ?></b><?= t('নতুন নোটিশ, খবর আর ঘোষণা এখানে আসবে, দেখতে ক্লিক করুন।', 'New notices, news and announcements will appear here, click to see.') ?></span><b style="color:#0369A1;"><?= t('Notice পেজে যান', 'Go to Notice page') ?> <i class="fas fa-arrow-right"></i></b></a>
        <?php endif; ?>
        <div class="hn-mob"><a class="hn-all" href="/Notice">সব নোটিশ দেখুন <i class="fas fa-arrow-right"></i></a></div>
    </div>
</section>
<?php endif; ?>

<?php if (home_section_on('feed')): ?>
<!-- ========================================= -->
<!-- ✅ EDUCATIONAL FEED — সর্বশেষ Approve হওয়া পোস্ট -->
<!-- ========================================= -->
<?php $homeFeed = is_array($ViewBag->HomeFeed) ? $ViewBag->HomeFeed : []; ?>
<section class="hs-sec" id="home-feed" style="background:#fff;" aria-label="Educational Feed">
    <div class="hs-wrap">
        <?php partial('Home/_SectionHead', ['title' => t('এডুকেশনাল', 'Educational'), 'hl' => t('ফিড', 'Feed'), 'sub' => t('শিক্ষক আর শিক্ষার্থীদের শেয়ার করা নোট, ছবি, ভিডিও আর পড়াশোনার টিপস।', 'Notes, photos, videos and study tips shared by teachers and students.'), 'href' => '/Feed', 'btn' => t('আরও দেখুন', 'View More')]); ?>
        <?php if ($homeFeed): ?>
            <div class="hf-grid">
                <?php foreach ($homeFeed as $fp):
                    $txt = trim(preg_replace('/\s+/u', ' ', $fp->Content)); ?>
                    <a class="hf-card" href="<?= e($fp->Url) ?>">
                        <?php if ($fp->Images): ?>
                            <div class="hf-media"><img src="<?= e($fp->Images[0]) ?>" alt="<?= e($fp->Subject !== '' ? $fp->Subject : $fp->AuthorName) ?>" loading="lazy" /><?php if (count($fp->Images) > 1): ?><span class="cnt"><i class="fas fa-images"></i> <?= count($fp->Images) ?></span><?php endif; ?></div>
                        <?php elseif ($fp->YouTube !== ''): ?>
                            <div class="hf-media"><img src="https://i.ytimg.com/vi/<?= e($fp->YouTube) ?>/hqdefault.jpg" alt="<?= e(t('Edu Feed এর YouTube ভিডিও', 'Edu Feed YouTube video')) ?>" loading="lazy" /><span class="play yt"><i class="fas fa-play"></i></span></div>
                        <?php elseif (($fp->Facebook ?? '') !== ''): ?>
                            <div class="hf-media" style="background:linear-gradient(135deg,#1877F2,#0B4FB3);display:flex;align-items:center;justify-content:center;"><i class="fab fa-facebook" style="font-size:54px;color:rgba(255,255,255,.9);"></i><span class="play"><i class="fas fa-play"></i></span></div>
                        <?php elseif ($fp->Video !== ''): ?>
                            <div class="hf-media"><video src="<?= e($fp->Video) ?>#t=0.5"<?= $fp->Poster !== '' ? ' poster="' . e($fp->Poster) . '" preload="none"' : ' preload="metadata"' ?> muted playsinline></video><span class="play"><i class="fas fa-play"></i></span></div>
                        <?php else: ?>
                            <div class="hf-media txt"><i class="fas fa-quote-right q"></i><p><?= e(mb_substr($txt, 0, 180)) ?></p></div>
                        <?php endif; ?>
                        <div class="hf-body">
                            <div class="hf-who">
                                <span class="hf-av"><?= e($fp->Initials) ?><?php if ($fp->AuthorPhoto !== ''): ?><img src="<?= e($fp->AuthorPhoto) ?>" alt="<?= e($fp->AuthorName) ?>" loading="lazy" onerror="this.remove()" /><?php endif; ?></span>
                                <div style="min-width:0;"><b><?= e($fp->AuthorName) ?><span class="hf-role<?= $fp->AuthorRole === 'Teacher' ? ' t' : '' ?>"><?= e(role_label($fp->AuthorRole, $fp->UserId ?? 0)) ?></span></b>
                                    <small><?= e(time_ago($fp->ApprovedAt ?? $fp->CreatedAt)) ?></small></div>
                            </div>
                            <?php if ($fp->Subject !== ''): ?><span class="hf-subj"><i class="fas fa-book-open"></i><?= e($fp->Subject) ?></span><?php endif; ?>
                            <?php if ($txt !== '' && ($fp->Images || $fp->YouTube !== '' || ($fp->Facebook ?? '') !== '' || $fp->Video !== '')): ?><p class="hf-text"><?= e($txt) ?></p><?php endif; ?>
                            <div class="hf-meta"><span><span><i class="far fa-thumbs-up"></i><?= (int)$fp->LikeCount ?></span><span><i class="far fa-comment"></i><?= (int)$fp->CommentCount ?></span></span><b><?= t('আরও পড়ুন', 'Read more') ?> <i class="fas fa-arrow-right" style="color:inherit;margin:0 0 0 2px;"></i></b></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="hf-empty">
                <span class="ic"><i class="fas fa-graduation-cap"></i></span>
                <div><h3><?= t('আপনার জ্ঞান শেয়ার করুন', 'Share your knowledge') ?></h3><p><?= t('নোট, প্রশ্নের সমাধান, শিক্ষামূলক ভিডিও বা পড়াশোনার টিপস পোস্ট করুন, অ্যাডমিন রিভিউ করার পর সবাই দেখতে পাবে।', 'Post notes, solutions, educational videos or study tips, everyone can see them after the admin reviews.') ?></p></div>
                <a class="hs-more" href="/Feed"><?= t('এডুকেশনাল ফিড', 'Educational Feed') ?> <i class="fas fa-arrow-right"></i></a>
            </div>
        <?php endif; ?>
        <div class="hs-foot"><a class="hs-more" href="/Feed"><?= t('আরও পোস্ট দেখুন', 'View More Posts') ?> <i class="fas fa-arrow-right"></i></a></div>
    </div>
</section>
<?php endif; /* home_section: feed */ ?>

<!-- ========================================= -->
<!-- ✅ BECOME A TUTOR (Teacher Request Form এর সাথে যুক্ত) -->
<!-- ========================================= -->
<?php
    $bt = become_tutor_content();
    $btPerks = array_values(array_filter(array_map('trim', explode("\n", (string)$bt['bt_perks'])), fn($x) => $x !== ''));
    $btLoggedIn = session_get('UserName') !== null;
    $btRole = session_get('UserRole');
    $btStatus = null;
    if ($btLoggedIn && $btRole !== 'Teacher' && current_user_id()) {
        try { $btStatus = db()->GetUserTeacherRequestStatus((int)current_user_id()); } catch (Throwable $e) { $btStatus = null; }
    }
    if (!$btLoggedIn) {
        $btHref = '/Account/Login?returnUrl=' . rawurlencode('/Teacher/RequestForm');
        $btLabel = t('এখনই আবেদন করুন', 'Apply Now'); $btIcon = 'fa-paper-plane'; $btNote = t('নতুন? <a href="/Account/Register">ফ্রি অ্যাকাউন্ট খুলুন</a>', 'New here? <a href="/Account/Register">Create a free account</a>');
    } elseif ($btRole === 'Teacher' || $btStatus === 'Approved') {
        $btHref = '/Teacher/TeacherDashboard';
        $btLabel = t('টিচার ড্যাশবোর্ড', 'Teacher Dashboard'); $btIcon = 'fa-chalkboard-teacher'; $btNote = t('আপনি ইতিমধ্যে একজন টিউটর 🎉', 'You are already a tutor 🎉');
    } elseif ($btStatus === 'Pending') {
        $btHref = '/Profile?section=become-tutor';
        $btLabel = t('আবেদন রিভিউ চলছে', 'Application under review'); $btIcon = 'fa-hourglass-half'; $btNote = t('অ্যাডমিন অনুমোদন দিলে নোটিফিকেশন পাবেন', 'You will get a notification when the admin approves');
    } else {
        $btHref = '/Teacher/RequestForm';
        $btLabel = t('এখনই আবেদন করুন', 'Apply Now'); $btIcon = 'fa-paper-plane'; $btNote = t('মাত্র ২ মিনিটে আবেদন করুন', 'Apply in just 2 minutes');
    }
?>
<style>
    .bt-section { padding: 28px 16px 8px; }
    .bt-card {
        position: relative; overflow: hidden;
        max-width: 1100px; margin: 0 auto;
        display: grid; grid-template-columns: 1.1fr 1px 1.2fr 1px 1fr; align-items: center; gap: 0;
        background: #FFFFFF; border: 1px solid #DCECF5; border-radius: 20px;
        padding: 34px 36px;
    }
    .bt-divider { width: 1px; align-self: stretch; background: linear-gradient(180deg, transparent, #B9D6E6 20%, #B9D6E6 80%, transparent); }

    .bt-col { position: relative; z-index: 1; padding: 0 28px; }
    .bt-kicker { font-size: 20px; color: #334155; font-weight: 500; margin: 0; }
    .bt-big {
        margin: 2px 0 0; font-family: var(--font-heading); font-weight: 800; letter-spacing: 1px; line-height: 1;
        font-size: 64px; color: #08224A;
    }
    .bt-big .hl { color: #0277B6; }
    /* উপরের ছোট "FOR TEACHERS" চিপ (eyebrow) বাদ — শিরোনাম নিজেই যথেষ্ট */
    .bt-badge { display: none !important; }
    .bt-badge-unused {
        display: inline-flex; align-items: center; gap: 6px; margin-bottom: 10px;
        background: #CFF2FC; color: #03758A; font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase;
        padding: 4px 12px; border-radius: 20px;
    }

    .bt-tag { margin: 0; font-size: 22px; line-height: 1.5; color: #08224A; font-weight: 600; }
    .bt-tag .l2 { display: block; padding-left: 70px; color: #03758A; }
    .bt-tag .hl { position: relative; white-space: nowrap; }
    .bt-tag .hl::after { content: ''; position: absolute; left: 0; right: 0; bottom: 2px; height: 8px; background: rgba(255,179,0,0.35); border-radius: 4px; z-index: -1; }
    .bt-perks { list-style: none; padding: 0; margin: 12px 0 0; display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 13px; color: #64748B; }
    .bt-perks i { color: #2ecc71; margin-right: 4px; }

    .bt-cta-col { text-align: center; }
    .bt-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 9px;
        padding: 14px 30px; border-radius: 14px; font-weight: 700; font-size: 16px; text-decoration: none;
        background: #02B8F5; color: #08224A; box-shadow: 0 4px 12px rgba(8,34,74,0.12);
        transition: box-shadow .2s ease, background .2s ease;
    }
    .bt-btn:hover { background: #00A8E0; color: #08224A; box-shadow: 0 6px 16px rgba(8,34,74,0.16); }
    .bt-btn:active { transform: scale(.97); }
    .bt-btn.pending { background: #FFF7E0; color: #8a5a00; box-shadow: none; border: 1px solid #FFB300; }
    .bt-btn.pending:hover { background: #FFEBB8; color: #8a5a00; }
    .bt-btn.teacher, .bt-btn.teacher * { color: #fff; }
    .bt-btn.teacher { background: #134856; box-shadow: 0 10px 24px rgba(19,72,86,0.3); }
    .bt-btn.teacher:hover { background: #08224A; color: #fff; }
    .bt-note { margin: 10px 0 0; font-size: 12.5px; color: #5E6B7D; }
    .bt-note a { color: #03758A; font-weight: 600; text-decoration: none; }
    .bt-note a:hover { text-decoration: underline; }

    @media (max-width: 900px) {
        .bt-card { grid-template-columns: 1fr; padding: 28px 22px; text-align: center; gap: 18px; }
        .bt-divider { width: 60%; height: 1px; justify-self: center; background: linear-gradient(90deg, transparent, #B9D6E6, transparent); }
        .bt-col { padding: 0; }
        .bt-big { font-size: 48px; }
        .bt-tag { font-size: 19px; }
        .bt-tag .l2 { padding-left: 0; }
        .bt-perks { justify-content: center; }
        .bt-btn { width: 100%; max-width: 320px; }
    }
</style>

<?php if ($bt['bt_enabled'] !== '0'): ?>
<section class="bt-section" style="background-color:<?= e($settings->SecondaryColor) ?>;" aria-label="Become a Tutor">
    <div class="bt-card">
        <div class="bt-col">
            <?php if (!is_blank($bt['bt_badge'])): ?>
                <span class="bt-badge"><i class="fas fa-chalkboard-teacher"></i> <?= e($bt['bt_badge']) ?></span>
            <?php endif; ?>
            <p class="bt-kicker"><?= e($bt['bt_kicker']) ?></p>
            <h2 class="bt-big"><?= highlight_brackets($bt['bt_title'], 'hl') ?></h2>
        </div>

        <div class="bt-divider" aria-hidden="true"></div>

        <div class="bt-col">
            <p class="bt-tag">
                <?= highlight_brackets($bt['bt_line1'], 'hl') ?>
                <?php if (!is_blank($bt['bt_line2'])): ?><span class="l2"><?= highlight_brackets($bt['bt_line2'], 'hl') ?></span><?php endif; ?>
            </p>
            <?php if ($btPerks): ?>
                <ul class="bt-perks">
                    <?php foreach ($btPerks as $pk): ?>
                        <li><i class="fas fa-check-circle"></i><?= e($pk) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="bt-divider" aria-hidden="true"></div>

        <div class="bt-col bt-cta-col">
            <a href="<?= e($btHref) ?>" class="bt-btn <?= $btStatus === 'Pending' ? 'pending' : (($btRole === 'Teacher' || $btStatus === 'Approved') ? 'teacher' : '') ?>">
                <i class="fas <?= e($btIcon) ?>"></i> <?= e($btLabel) ?>
            </a>
            <p class="bt-note"><?= $btNote ?></p>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (home_section_on('features')): ?>
<!-- ========================================= -->
<!-- KEY FEATURES -->
<!-- ========================================= -->
<section id="key-features" class="py-8 sm:py-10 md:py-12 lg:py-16" style="background-color:<?= e($settings->SecondaryColor) ?>;">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="text-center">
            <h2 class="font-serif text-3xl sm:text-4xl md:text-5xl" style="color:#08224A;">
                <?= t('মূল সুবিধাগুলো', 'Key Features') ?>
            </h2>
            <p class="mt-3 text-base sm:text-lg" style="color:<?= e($settings->TextColor) ?>;">
                <?= t('সঠিক টিউটর খুঁজতে যা যা লাগে, নিরাপদে, এক জায়গায়', 'Everything you need to find the right tutor, safely, all in one place') ?>
            </p>
        </div>

        <!-- ৬টা ফিচার — লেখা core/helpers.php → key_features_defaults(), ছবি Admin → Settings → Home Page থেকে -->
        <style>
            .kf-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; margin-top: 40px; }
            .kf-card { background: #fff; border: 1px solid #DCECF5; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; transition: border-color .2s ease; }
            .kf-card:hover { border-color: #9FD6EE; }
            /* ছবি পুরোটা দেখায় (কাটা হয় না) — ছবির নিজের মাপে উচ্চতা; ছবি না থাকলে ২:১ আইকন প্যানেল */
            .kf-media { position: relative; background: #EAF7FD; overflow: hidden; aspect-ratio: 2 / 1; }
            .kf-media.has-img { aspect-ratio: auto; background: #F4FAFE; }
            .kf-media img { width: 100%; height: auto; display: block; }
            .kf-body { padding: 22px 22px 24px; }
            /* ছবি না থাকলে আলাদা আইকন-বক্স না — আইকন শিরোনামের পাশে (AI এর চেনা "আইকন টাইল" কার্ড এড়াতে) */
            .kf-body h3 { margin: 0; font-size: 18px; font-weight: 800; color: #08224A; line-height: 1.3; display: flex; align-items: baseline; gap: 10px; }
            .kf-body h3 i { color: #0277B6; font-size: 17px; flex-shrink: 0; }
            .kf-tag { margin: 6px 0 0; font-size: 14px; font-weight: 600; color: #0277B6; }
            .kf-desc { margin: 8px 0 0; font-size: 14px; line-height: 1.6; color: #64748B; }
            @media (max-width: 1023px) { .kf-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; } }
            @media (max-width: 639px) { .kf-grid { grid-template-columns: minmax(0, 1fr); gap: 14px; margin-top: 24px; } .kf-body { padding: 16px 18px 20px; } }
        </style>
        <div class="kf-grid">
            <?php foreach (key_features() as $kfi => $kf): ?>
                <div class="kf-card">
                    <?php if ($kf['image'] !== ''): ?>
                    <div class="kf-media has-img">
                        <img src="<?= e($kf['image']) ?>" alt="<?= e($kf['title']) ?>" loading="lazy" onerror="this.parentNode.remove()" />
                    </div>
                    <?php endif; ?>
                    <div class="kf-body">
                        <h3><?php if ($kf['image'] === ''): ?><i class="fas <?= e($kf['icon']) ?>" aria-hidden="true"></i><?php endif; ?><?= e($kf['title']) ?></h3>
                        <p class="kf-tag"><?= e($kf['tagline']) ?></p>
                        <p class="kf-desc"><?= e($kf['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; /* home_section: features */ ?>

<!-- ========================================= -->
<!-- ✅ PACKAGES — Admin → Packages থেকে -->
<!-- ========================================= -->
<?php
$homePk = is_array($ViewBag->HomePackages) ? $ViewBag->HomePackages : ['Teacher' => [], 'Student' => []];
$hpFree = (bool)$ViewBag->StudentFree;
$hpTab = 'Teacher'; // সবসময় "শিক্ষকদের জন্য" ট্যাব আগে খোলা থাকে
if (!$homePk[$hpTab] && $homePk[$hpTab === 'Teacher' ? 'Student' : 'Teacher']) $hpTab = $hpTab === 'Teacher' ? 'Student' : 'Teacher';
?>
<?php if (($homePk['Teacher'] || $homePk['Student']) && home_section_on('packages')): ?>
<?php partial('Package/_CardStyles'); ?>
<section class="hs-sec" id="home-packages" style="background-color:<?= e($settings->SecondaryColor) ?>;" aria-label="Packages">
    <div class="hs-wrap">
        <?php partial('Home/_SectionHead', ['title' => t('আমাদের', 'Our'), 'hl' => t('প্যাকেজ', 'Packages'), 'sub' => t('শিক্ষকদের জন্য Subscription আর শিক্ষার্থীদের জন্য Tuition Post প্যাকেজ, আপনার প্রয়োজন মতো বেছে নিন।', 'Subscriptions for teachers and Tuition Post packages for students, choose what you need.'), 'href' => '/Package?for=' . strtolower($hpTab), 'btn' => t('আরও দেখুন', 'View More')]); ?>
        <?php if ($homePk['Teacher'] && $homePk['Student']): ?>
            <div style="text-align:center;"><div class="hp-tabs" role="tablist">
                <button type="button" role="tab" data-hp="Teacher" class="<?= $hpTab === 'Teacher' ? 'on' : '' ?>" aria-selected="<?= $hpTab === 'Teacher' ? 'true' : 'false' ?>"><i class="fas fa-chalkboard-user"></i> <?= t('শিক্ষকদের জন্য', 'For Teachers') ?></button>
                <button type="button" role="tab" data-hp="Student" class="<?= $hpTab === 'Student' ? 'on' : '' ?>" aria-selected="<?= $hpTab === 'Student' ? 'true' : 'false' ?>"><i class="fas fa-user-graduate"></i> <?= t('শিক্ষার্থীদের জন্য', 'For Students') ?></button>
            </div></div>
        <?php endif; ?>
        <?php foreach (['Teacher', 'Student'] as $aud): if (!$homePk[$aud]) continue; ?>
            <div class="pk-grid<?= count($homePk[$aud]) < 3 ? ' few' : '' ?>" data-hp-grid="<?= $aud ?>"<?= $aud === $hpTab ? '' : ' hidden' ?>>
                <?php foreach (array_slice($homePk[$aud], 0, 4) as $p) partial('Package/_Card', ['p' => $p, 'cta' => $aud === 'Teacher' ? t('Subscribe করুন', 'Subscribe') : t('পোস্ট প্যাকেজ নিন', 'Get post package'), 'studentFree' => $hpFree]); ?>
            </div>
        <?php endforeach; ?>
        <div class="hs-foot"><a class="hs-more" href="/Package?for=<?= strtolower($hpTab) ?>"><?= t('সব প্যাকেজ দেখুন', 'View All Packages') ?> <i class="fas fa-arrow-right"></i></a></div>
    </div>
</section>
<script>
(function () {
    var tabs = document.querySelectorAll('[data-hp]');
    tabs.forEach(function (b) {
        b.addEventListener('click', function () {
            var a = b.getAttribute('data-hp');
            tabs.forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
            document.querySelectorAll('[data-hp-grid]').forEach(function (g) { g.hidden = g.getAttribute('data-hp-grid') !== a; });
            var m = document.querySelector('#home-packages .hs-head .hs-more'), f = document.querySelector('#home-packages .hs-foot .hs-more');
            [m, f].forEach(function (l) { if (l) l.href = '/Package?for=' + a.toLowerCase(); });
        });
    });
})();
</script>
<?php endif; ?>

<!-- ========================================= -->
<!-- ✅ WHY CHOOSE + FAQ — স্টাইল -->
<!-- ========================================= -->
<style>
    .hm-sec { padding: 64px 16px; }
    .hm-wrap { max-width: 1180px; margin: 0 auto; }
    .hm-h2 { font-family: var(--font-heading); font-weight: 700; color: #08224A; text-align: center; font-size: clamp(26px, 3.4vw, 38px); line-height: 1.25; margin: 0 0 10px; }
    .hm-h2 .hl { color: #0277B6; }
    .hm-sub { text-align: center; color: #64748B; font-size: 16px; line-height: 1.6; margin: 0 auto 36px; max-width: 640px; }

    /* কার্ড + আইকন-টাইল এর বদলে হালকা তালিকা: উপরে একটা দাগ, আইকন শিরোনামের পাশে */
    .hm-why { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px 32px; }
    .hm-why a { display: block; border-top: 2px solid #DCECF5; padding: 20px 0 6px; text-decoration: none; color: inherit; transition: border-color .2s ease; }
    .hm-why a:hover { border-top-color: #0277B6; }
    .hm-why a:hover h3 { color: #0277B6; }
    .hm-why h3 { font-size: 17.5px; font-weight: 700; color: #08224A; margin: 0 0 8px; display: flex; align-items: baseline; gap: 10px; transition: color .2s ease; }
    .hm-why h3 i { font-size: 16px; flex-shrink: 0; }
    .hm-why p { margin: 0; font-size: 14.5px; line-height: 1.65; color: #475569; }
    @media (max-width: 1024px) { .hm-why { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .hm-why { grid-template-columns: 1fr; } }

    .hm-faq { max-width: 860px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
    .hm-faq details { background: #fff; border: 1px solid #DCECF5; border-radius: 16px; box-shadow: 0 2px 10px rgba(8,34,74,.03); transition: border-color .2s, box-shadow .2s; }
    .hm-faq details[open] { border-color: #9FDDF5; box-shadow: 0 10px 26px rgba(2,184,245,.1); }
    .hm-faq summary { list-style: none; cursor: pointer; display: flex; align-items: center; gap: 14px; padding: 18px 20px; font-weight: 700; font-size: 16px; color: #08224A; }
    .hm-faq summary::-webkit-details-marker { display: none; }
    .hm-faq summary h3 { all: unset; flex: 1; }
    .hm-faq summary .q { width: 32px; height: 32px; border-radius: 10px; background: #E3F6FD; color: #03758A; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
    .hm-faq summary .pl { color: #03758A; transition: transform .25s; flex-shrink: 0; }
    .hm-faq details[open] summary .pl { transform: rotate(45deg); }
    .hm-faq details { overflow: hidden; }
    .hm-faq summary .pl { transition: transform .35s cubic-bezier(.22,1,.36,1); }
    .hm-faq .ans { transition: opacity .3s ease, transform .35s cubic-bezier(.22,1,.36,1); }
    .hm-faq details.closing .ans, .hm-faq details.opening-start .ans { opacity: 0; transform: translateY(-6px); }
    .hm-faq details.closing summary .pl { transform: rotate(0deg); }
    .hm-faq .ans { padding: 0 20px 18px 20px; font-size: 15px; line-height: 1.75; color: #475569; margin: 0; white-space: pre-line; }
    @media (max-width: 560px) {
        .hm-sec { padding: 46px 14px; }
        .hm-faq summary { font-size: 15px; padding: 15px 16px; } .hm-faq .ans { padding: 0 16px 16px; }
    }
</style>

<?php if (home_section_on('why')): ?>
<!-- ========================================= -->
<!-- ✅ WHY CHOOSE মাষ্টার মশাই -->
<!-- ========================================= -->
<?php
$why = [
    ['fa-user-shield', '#E3F6FD', '#028EA5', t('যাচাই করা টিউটর প্রোফাইল', 'Verified Tutor Profiles'), t('টিউটরদের শিক্ষাগত যোগ্যতা, অভিজ্ঞতা আর বিষয়ের তথ্যসহ প্রোফাইল দেখুন।', 'Explore tutor profiles with relevant education, experience and subject information.'), '/FindTutor'],
    ['fa-clipboard-list', '#FFF4D6', '#B7791F', t('টিউশনের সুযোগ', 'Tuition Opportunities'), t('টিউশনের চাহিদাগুলো দেখুন আর আপনার বিষয় ও এলাকার সাথে মেলে এমন সুযোগ খুঁজুন।', 'Browse tuition requirements and discover opportunities that match your subject and location.'), '/Tuition/Circular'],
    ['fa-magnifying-glass-location', '#E7F8EF', '#157347', t('সহজে টিউটর খোঁজা', 'Easy Tutor Search'), t('বিষয়, ক্লাস, কারিকুলাম আর এলাকা দেখে মানানসই টিউটর খুঁজুন।', 'Find suitable tutors based on subject, class, curriculum and location.'), '/FindTutor#ftFilters'],
    ['fa-headset', '#F1EAFE', '#6D28D9', t('শিক্ষার্থী ও অভিভাবকদের সহায়তা', 'Student & Parent Support'), t('মানানসই শিক্ষক খুঁজতে সাহায্য লাগলে আমরা পাশে আছি।', 'Get help when you need assistance finding a suitable teacher.'), '/Helpdesk'],
];
?>
<section id="why-choose-us" class="hm-sec" style="background:#fff;">
    <div class="hm-wrap">
        <h2 class="hm-h2"><?php if (site_lang() === 'en'): ?>Why Choose <span class="hl">মাষ্টার মশাই</span> for Tuition?<?php else: ?>টিউশনের জন্য কেন <span class="hl">মাষ্টার মশাই</span>?<?php endif; ?></h2>
        <p class="hm-sub"><?= t('সঠিক টিউটর বা সঠিক টিউশন খুঁজতে যা যা লাগে, সব এক জায়গায়।', 'Everything you need to find the right tutor or the right tuition, in one place.') ?></p>
        <div class="hm-why">
            <?php foreach ($why as [$icon, $bg, $fg, $title, $desc, $href]): ?>
                <a href="<?= e($href) ?>">
                    <h3><i class="fas <?= e($icon) ?>" style="color:<?= $fg ?>;" aria-hidden="true"></i><?= e($title) ?></h3>
                    <p><?= e($desc) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; /* home_section: why */ ?>

<!-- ========================================= -->
<!-- ✅ REVIEWS / TESTIMONIALS (অ্যাডমিন Approve করা রিভিউ) -->
<!-- ========================================= -->
<?php $tsReviews = db()->GetApprovedReviews(12); ?>
<?php if (!empty($tsReviews) && home_section_on('reviews')): ?>
<style>
    .ts-section { padding: 56px 0 50px; overflow: hidden; }
    .ts-head { max-width: 1180px; margin: 0 auto; padding: 0 16px; }
    .ts-title { font-family: var(--font-heading); font-weight: 700; color: #08224A; font-size: 40px; line-height: 1.2; margin: 0 0 8px; }
    .ts-title .hl { color: #0277B6; }
    .ts-sub { color: #64748B; font-size: 15.5px; margin: 0; }

    .ts-viewport { max-width: 1180px; margin: 0 auto; position: relative; }
    .ts-track { position: relative;
        display: flex; gap: 28px; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth;
        padding: 70px 16px 46px; scroll-padding-inline: 16px; scrollbar-width: none; -webkit-overflow-scrolling: touch;
    }
    .ts-track::-webkit-scrollbar { display: none; }

    .ts-card {
        position: relative; flex: 0 0 calc((100% - 28px) / 2); scroll-snap-align: start;
        background: #fff; border-radius: 34px 46px 40px 30px;
        padding: 66px 34px 34px; text-align: center;
        box-shadow: 0 20px 45px rgba(8,34,74,0.08);
        transform: rotate(-1.2deg);
        transition: transform .35s cubic-bezier(.22,1,.36,1), box-shadow .35s;
    }
    .ts-card:nth-child(even) { transform: rotate(1.2deg); }
    .ts-card:hover { transform: rotate(0) translateY(-4px); box-shadow: 0 26px 50px rgba(8,34,74,0.12); }
    /* স্পিচ-বাবলের লেজ */
    .ts-card::after {
        content: ''; position: absolute; left: 70px; bottom: -34px; width: 0; height: 0;
        border-left: 26px solid transparent; border-right: 30px solid transparent; border-top: 36px solid #fff;
        filter: drop-shadow(0 8px 6px rgba(8,34,74,0.05));
    }
    .ts-quote { position: absolute; top: 18px; left: 26px; font-family: var(--font-heading); font-size: 110px; line-height: 1; color: #0277B6; opacity: .9; font-weight: 700; }
    .ts-ava {
        position: absolute; top: -54px; left: 50%; transform: translateX(-50%);
        width: 108px; height: 108px; border-radius: 50%; padding: 4px; background: #fff;
        border: 2px solid #02B8F5; box-shadow: 0 10px 24px rgba(2,184,245,0.2);
    }
    .ts-ava img, .ts-ava span { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #08224A, #134856); color: #fff; font-size: 32px; font-weight: 700; }
    .ts-name { margin: 0; font-size: 22px; font-weight: 700; color: #0277B6; }
    .ts-subt { margin: 2px 0 0; font-size: 14.5px; color: #475569; }
    .ts-role { display: inline-block; margin-top: 6px; font-size: 11px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; padding: 3px 12px; border-radius: 12px; background: #CFF2FC; color: #03758A; }
    .ts-role.Teacher { background: #FFF7E0; color: #8a5a00; }
    .ts-stars { margin: 10px 0 0; color: #FFB300; font-size: 14px; letter-spacing: 2px; }
    .ts-stars .off { color: #DCECF5; }
    .ts-text { margin: 14px auto 0; max-width: 470px; font-size: 15.5px; line-height: 1.75; color: #334155; white-space: pre-line;
        display: -webkit-box; -webkit-line-clamp: 6; -webkit-box-orient: vertical; overflow: hidden; }

    .ts-dots { display: flex; justify-content: center; gap: 10px; margin-top: 4px; }
    .ts-dot { width: 10px; height: 10px; border-radius: 10px; border: none; padding: 0; background: #B9D6E6; cursor: pointer; transition: width .3s, background .3s; }
    .ts-dot.active { width: 28px; background: #02B8F5; }

    @media (max-width: 860px) {
        .ts-card { flex-basis: 100%; }
        .ts-title { font-size: 30px; }
    }
    @media (max-width: 576px) {
        .ts-section { padding: 40px 0 36px; }
        .ts-title { font-size: 26px; }
        .ts-track { gap: 16px; padding: 64px 16px 44px; }
        .ts-card { padding: 60px 20px 26px; border-radius: 26px 32px 30px 24px; transform: none !important; }
        .ts-quote { font-size: 80px; top: 14px; left: 16px; }
        .ts-ava { width: 96px; height: 96px; top: -48px; }
        .ts-name { font-size: 19px; }
        .ts-text { font-size: 14.5px; }
    }
    @media (prefers-reduced-motion: reduce) { .ts-track { scroll-behavior: auto; } .ts-card { transition: none; } }
</style>

<section class="ts-section" id="reviews" style="background-color:<?= e($settings->SecondaryColor) ?>;" aria-label="Reviews">
    <div class="ts-head">
        <h2 class="ts-title"><?php if (site_lang() === 'en'): ?>Stakeholders' <span class="hl">Statements</span> About Us<?php else: ?>আমাদের নিয়ে <span class="hl">সবার কথা</span><?php endif; ?></h2>
        <p class="ts-sub"><?= t('আমাদের স্টুডেন্ট, অভিভাবক ও টিউটররা মাষ্টারমশাই নিয়ে যা বলছেন', 'What our students, parents and tutors say about Mashter Moshai') ?></p>
    </div>
    <div class="ts-viewport">
        <div class="ts-track" id="tsTrack">
            <?php foreach ($tsReviews as $r): ?>
                <article class="ts-card">
                    <span class="ts-quote" aria-hidden="true">&ldquo;</span>
                    <div class="ts-ava">
                        <?php if (!is_blank($r->ProfileImageLink)): ?>
                            <img src="<?= e($r->ProfileImageLink) ?>" alt="<?= e($r->FullName) ?>" loading="lazy" />
                        <?php else: ?>
                            <span><?= e($r->Initials) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="ts-name"><?= e($r->FullName) ?></h3>
                    <?php if (!is_blank($r->Subtitle)): ?><p class="ts-subt"><?= e($r->Subtitle) ?></p><?php endif; ?>
                    <span class="ts-role <?= e($r->Role) ?>"><?= e($r->Role === 'Teacher' ? 'Tutor' : 'Student / Parent') ?></span>
                    <div class="ts-stars" aria-label="<?= e($r->Rating) ?> out of 5">
                        <?php for ($i = 1; $i <= 5; $i++): ?><i class="fas fa-star <?= $i > $r->Rating ? 'off' : '' ?>"></i><?php endfor; ?>
                    </div>
                    <p class="ts-text"><?= e($r->Content) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="ts-dots" id="tsDots"></div>
    </div>
</section>
<script>
    (function () {
        var track = document.getElementById('tsTrack'), dotsBox = document.getElementById('tsDots');
        if (!track) return;
        var cards = track.querySelectorAll('.ts-card'), timer = null, dots = [];

        function perView() { return window.innerWidth <= 860 ? 1 : 2; }
        function pages() { return Math.max(1, Math.ceil(cards.length / perView())); }
        function pad() { return parseFloat(getComputedStyle(track).paddingLeft) || 0; }
        function current() {
            var x = track.scrollLeft + pad(), best = 0, bd = Infinity;
            cards.forEach(function (c, i) { var d = Math.abs(c.offsetLeft - x); if (d < bd) { bd = d; best = i; } });
            return Math.round(best / perView());
        }
        function go(i) {
            var n = pages(); i = (i + n) % n;
            var c = cards[Math.min(i * perView(), cards.length - 1)];
            track.scrollTo({ left: c.offsetLeft - pad(), behavior: 'smooth' });
        }

        function buildDots() {
            dotsBox.innerHTML = ''; dots = [];
            var n = pages();
            if (n < 2) return;
            for (var i = 0; i < n; i++) {
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'ts-dot'; b.setAttribute('aria-label', 'Go to slide ' + (i + 1));
                (function (k) { b.addEventListener('click', function () { go(k); restart(); }); })(i);
                dotsBox.appendChild(b); dots.push(b);
            }
            mark();
        }
        function mark() { var c = current(); dots.forEach(function (d, i) { d.classList.toggle('active', i === c); }); }
        function restart() { clearInterval(timer); if (pages() > 1) timer = setInterval(function () { go(current() + 1); }, 5000); }

        var t; track.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(mark, 60); }, { passive: true });
        track.addEventListener('mouseenter', function () { clearInterval(timer); });
        track.addEventListener('mouseleave', restart);
        track.addEventListener('touchstart', function () { clearInterval(timer); }, { passive: true });
        track.addEventListener('touchend', restart, { passive: true });
        var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { buildDots(); restart(); }, 150); });

        buildDots(); restart();
    })();
</script>
<?php endif; ?>

<?php if (home_section_on('findteacher')): ?>
<!-- ========================================= -->
<!-- FIND YOUR TEACHER (DB Image + Clickable) -->
<!-- ========================================= -->
<section id="need-a-tutor" class="py-8 sm:py-10 md:py-12 lg:py-16" style="background-color:<?= e($settings->SecondaryColor) ?>;">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="relative rounded-2xl overflow-hidden border" style="background-color:#FFFFFF; border-color:#DCECF5;">

            <!-- ✅ Image from DB (or default fallback) -->
            <a href="/FindTutor/Index" class="block group relative" aria-label="Find Your Teacher">
                <img src="<?= e($tutorSectionImg) ?>"
                     alt="<?= e(t('মাষ্টার মশাই, আপনার জন্য সেরা টিচার খুঁজুন', 'Mashter Moshai, find the right teacher for you')) ?>"
                     class="w-full h-auto object-cover transition-transform duration-500 group-hover:scale-[1.02]" />

                <!-- Soft hover overlay -->
                <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"
                     style="background: linear-gradient(135deg, rgba(2,184,245,0.05) 0%, rgba(2,184,245,0.15) 100%);">
                </div>
            </a>

        </div>

    </div>
</section>
<?php endif; /* home_section: findteacher */ ?>

<!-- ========================================= -->
<!-- ✅ FAQ (প্রশ্ন-উত্তর Admin → Settings থেকে বদলানো যায়) -->
<!-- ========================================= -->
<?php $faqs = function_exists('home_faqs') ? home_faqs() : []; ?>
<?php if ($faqs): ?>
<section id="faq" class="hm-sec" style="background-color:<?= e($settings->SecondaryColor) ?>;">
    <div class="hm-wrap">
        <h2 class="hm-h2"><?= t('টিউটর ও টিউশন নিয়ে সাধারণ প্রশ্ন', 'Frequently Asked Questions About Tutors &amp; Tuition') ?></h2>
        <p class="hm-sub"><?= t('শিক্ষার্থী, অভিভাবক আর টিউটরদের জন্য দ্রুত উত্তর।', 'Quick answers for students, parents and tutors.') ?></p>
        <div class="hm-faq">
            <?php foreach ($faqs as $i => [$q, $a]): ?>
                <details>
                    <summary><h3><?= e($q) ?></h3><i class="fas fa-plus pl"></i></summary>
                    <p class="ans"><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script>
    // FAQ — প্রশ্নে ক্লিক করলে উত্তর স্মুথলি খোলে/বন্ধ হয়
    (function () {
        var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        document.querySelectorAll('.hm-faq details').forEach(function (d) {
            var sum = d.querySelector('summary'), anim = null;
            if (!sum || !d.animate || reduce) return;
            function run(from, to, done) {
                if (anim) anim.cancel();
                anim = d.animate({ height: [from + 'px', to + 'px'] }, { duration: 380, easing: 'cubic-bezier(.22,1,.36,1)' });
                anim.onfinish = function () { anim = null; d.style.height = ''; done && done(); };
                anim.oncancel = function () { anim = null; };
            }
            sum.addEventListener('click', function (e) {
                e.preventDefault();
                var start = d.offsetHeight, bw = d.offsetHeight - d.clientHeight;
                if (d.open && !d.classList.contains('closing')) {
                    d.classList.add('closing');
                    run(start, sum.offsetHeight + bw, function () { d.open = false; d.classList.remove('closing'); });
                } else {
                    d.classList.remove('closing');
                    d.classList.add('opening-start');
                    d.open = true;
                    var end = d.scrollHeight + bw;
                    requestAnimationFrame(function () { d.classList.remove('opening-start'); });
                    run(start, end);
                }
            });
        });
    })();
</script>
<?php endif; ?>
