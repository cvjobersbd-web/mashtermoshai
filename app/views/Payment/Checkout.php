<?php
/**
 * পেমেন্ট পেজ: ১) মেথড বাছাই (Bank Transfer / bKash / Nagad / Rocket / Other)
 *              ২) QR স্ক্যান করে / অ্যাকাউন্টে টাকা পাঠানো
 *              ৩) Payment details — Transaction ID, তারিখ, রিসিট, নোট → জমা
 */
$pkg = $Model;
$ViewData['Title'] = 'Payment';
$methods = $ViewBag->Methods ?? [];
$block = $ViewBag->BlockReason;
$pending = (int)($ViewBag->PendingCount ?? 0);
$today = date('Y-m-d');
$promoFree = !empty($pkg->PromoFree);   // অফারে ফ্রি — শুধু একটা বাটন, পেমেন্টের ধাপ নেই
// EPS অনলাইন পেমেন্ট — config এ চালু থাকলেই দেখায়
$epsOn = (function () { try { require_once APP_ROOT . '/app/core/Eps.php'; return Eps::availableFor(current_user_id() === null ? null : (int)current_user_id()); } catch (Throwable $e) { return false; } })();
// EPS চালু থাকলে শুধু EPS — নিজে টাকা পাঠিয়ে রিসিট জমা দেওয়ার মেথড (bKash / Nagad / Rocket / Upay এজেন্ট, Bank Transfer) দেখায় না।
// EPS বন্ধ থাকলে (বা এই ইউজারের জন্য চালু না থাকলে) আগের মতো এগুলো দেখায়, যাতে পেমেন্ট আটকে না যায়।
if ($epsOn) $methods = [];
$jsMethods = array_map(function ($m) {
    return ['id' => $m->Id, 'name' => $m->Name, 'kind' => $m->Kind, 'txnRequired' => $m->TxnRequired, 'instructions' => (string)$m->Instructions,
        'logo' => (string)($m->LogoUrl ?? ''), 'color' => (string)$m->Color,
        'accounts' => array_map(fn($a) => ['id' => $a->Id, 'title' => $a->Title, 'accountName' => (string)$a->AccountName, 'accountNumber' => (string)$a->AccountNumber, 'mobile' => (string)($a->MobileNumber ?? ''),
            'bankName' => (string)$a->BankName, 'branch' => (string)$a->Branch, 'routing' => (string)$a->RoutingNumber, 'accountType' => (string)$a->AccountType,
            'qr' => (string)$a->QrImageUrl], $m->Accounts)];
}, $methods);
?>
<?= payment_logo_css() ?>
<style>
    .co-wrap { max-width: 1100px; margin: 0 auto; padding: 22px 16px 60px; }
    .co-back { display: inline-flex; align-items: center; gap: 7px; font-size: 13.5px; font-weight: 600; color: #475569; text-decoration: none; margin-bottom: 14px; }
    .co-back:hover { color: #1A6FD8; }
    .co-h1 { font-size: clamp(22px, 3vw, 28px); font-weight: 800; color: #08224A; margin: 0 0 4px; }
    .co-lead { color: #64748B; font-size: 14.5px; margin: 0 0 20px; }
    .co-grid { display: grid; grid-template-columns: minmax(0, 1fr) 330px; gap: 20px; align-items: start; }
    .co-card { background: #fff; border: 1px solid #DCECF5; border-radius: 18px; padding: 20px; box-shadow: 0 4px 18px rgba(8,34,74,.05); }
    .co-card + .co-card { margin-top: 16px; }
    .co-cp { border: 2px dashed #8B5CF6; background: linear-gradient(135deg, #F5F3FF, #FAF5FF); }
    .co-cp-h { display: block; margin: 0 0 8px; font-weight: 800; color: #5B21B6; font-size: 15px; cursor: pointer; }
    .co-cp-h small { display: block; font-weight: 600; color: #7C3AED; font-size: 12.5px; margin-top: 2px; }
    .co-cp-row { display: flex; gap: 8px; }
    .co-cp-row input { flex: 1; min-width: 0; height: 44px; border: 1.5px solid #C4B5FD; border-radius: 10px; padding: 0 12px; font-size: 15px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; background: #fff; outline: none; font-family: inherit; }
    .co-cp-row button { height: 44px; border: none; border-radius: 10px; background: #7C3AED; color: #fff; font-weight: 800; padding: 0 18px; cursor: pointer; font-family: inherit; }
    .co-cp-msg { margin-top: 8px; font-size: 13.5px; font-weight: 700; min-height: 1px; }
    .co-cp.ok { border-style: solid; border-color: #22C55E; background: #F0FDF4; }
    .co-bal { border: 2px dashed #F59E0B; background: linear-gradient(135deg, #FFFBEB, #FFF7D6); }
    .co-bal-h { display: flex; align-items: center; gap: 12px; cursor: pointer; margin: 0; font-weight: 800; color: #92400E; font-size: 15.5px; }
    .co-bal-h input { width: 22px; height: 22px; accent-color: #F59E0B; flex-shrink: 0; }
    .co-bal-h small { display: block; font-weight: 600; color: #B45309; font-size: 12.5px; margin-top: 2px; }
    .co-bal-b { margin-top: 14px; }
    .co-bal-b label { font-size: 13px; font-weight: 700; color: #334155; }
    .co-bal-row { display: flex; gap: 8px; align-items: center; margin-top: 6px; }
    .co-bal-row span { font-weight: 800; color: #92400E; font-size: 18px; }
    .co-bal-row input { width: 130px; height: 42px; border: 1.5px solid #F59E0B; border-radius: 10px; padding: 0 12px; font-size: 16px; font-weight: 700; background: #fff; outline: none; }
    .co-bal-row button { height: 42px; border: none; border-radius: 10px; background: #F59E0B; color: #fff; font-weight: 800; padding: 0 14px; cursor: pointer; font-family: inherit; }
    .co-bal-res { margin-top: 10px; font-size: 14px; color: #0F172A; font-weight: 600; }
    .co-bal-res b { color: #15803D; font-size: 16px; }
    .co-step { display: flex; align-items: center; gap: 10px; margin: 0 0 14px; font-size: 16.5px; font-weight: 800; color: #08224A; }
    .co-step b { width: 28px; height: 28px; border-radius: 50%; background: linear-gradient(135deg, #1A6FD8, #02B8F5); color: #fff; font-size: 13.5px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }

    .co-methods { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .co-m { position: relative; border: 2px solid #E2E8F0; background: #fff; border-radius: 14px; padding: 14px 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; min-height: 70px; transition: border-color .2s, box-shadow .2s, transform .15s; }
    .co-m:hover { border-color: #9EC2FA; }
    .co-m.on { border-color: #1A6FD8; box-shadow: 0 0 0 4px rgba(29,127,229,.12); }
    .co-m.on::after { content: '\f00c'; font-family: 'Font Awesome 6 Free', 'Font Awesome 5 Free'; font-weight: 900; position: absolute; top: -8px; right: -8px; width: 22px; height: 22px; border-radius: 50%; background: #1A6FD8; color: #fff; font-size: 11px; display: flex; align-items: center; justify-content: center; }

    /* এজেন্ট নম্বর (Cash Out) ওয়ালেট */
    .co-methods.has-agent { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .co-m.agent { flex-direction: column; align-items: flex-start; justify-content: flex-start; gap: 8px; padding: 14px 14px 12px; min-height: 118px; text-align: left; }
    .co-m.agent .lg { height: 34px; display: flex; align-items: center; }
    .co-m.agent .lg img { height: 100%; width: auto; max-width: 130px; object-fit: contain; }
    .co-m.agent .num { font-size: 15.5px; font-weight: 800; color: #0F172A; letter-spacing: .3px; font-family: var(--font-heading); }
    .co-m.agent small { font-size: 12px; color: #64748B; margin-top: -6px; }
    .co-m.agent.on { border-color: var(--wc, #1A6FD8); background: color-mix(in srgb, var(--wc, #1A6FD8) 7%, #fff); box-shadow: 0 0 0 4px color-mix(in srgb, var(--wc, #1A6FD8) 14%, transparent); }
    .co-m.agent.on::after { background: var(--wc, #1A6FD8); }
    .co-m.plain { grid-column: span 2; min-height: 64px; }
    .co-agent { border-radius: 16px; padding: 18px; background: #FBF7F3; border: 1px solid #EFE3D6; }
    .co-agent .lg img { height: 34px; width: auto; max-width: 150px; object-fit: contain; display: block; }
    .co-agent .lbl { margin-top: 10px; font-size: 13.5px; font-weight: 700; color: #334155; }
    .co-agent .big { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 4px 0 14px; }
    .co-agent .big b { font-size: clamp(24px, 4vw, 30px); font-weight: 800; color: #0F172A; letter-spacing: .5px; font-family: var(--font-heading); }
    .co-agent .big .co-copy { background: #fff; border: 1px solid #E2E8F0; padding: 7px 12px; }
    .co-agent ol { margin: 0; padding-left: 24px; list-style: decimal; display: flex; flex-direction: column; gap: 8px; color: #334155; font-size: 14px; line-height: 1.6; }
    .co-agent ol li { display: list-item; padding-left: 4px; }
    .co-agent ol li::marker { font-weight: 800; color: #0F172A; }
    .co-agent ol b { color: #0F172A; }
    .co-pay { display: grid; grid-template-columns: 230px minmax(0, 1fr); gap: 20px; align-items: start; }
    .co-qr { text-align: center; }
    .co-qr-img { display: block; width: 100%; aspect-ratio: 1; border-radius: 16px; border: 1px solid #DCECF5; background: #fff; padding: 8px; cursor: zoom-in; overflow: hidden; }
    .co-qr-img img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .co-qr-acts { display: flex; gap: 8px; justify-content: center; margin-top: 10px; }
    .co-qr-acts a, .co-qr-acts button { font-size: 12.5px; font-weight: 700; color: #1A6FD8; background: #EFF6FF; border: none; border-radius: 9px; padding: 7px 12px; text-decoration: none; cursor: pointer; display: inline-flex; gap: 6px; align-items: center; }
    .co-noqr { padding: 30px 12px; border: 2px dashed #DCECF5; border-radius: 16px; color: #6B7280; font-size: 13px; }
    .co-accsel { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
    .co-accsel button { border: 1.5px solid #DCECF5; background: #fff; border-radius: 30px; padding: 7px 14px; font-size: 13px; font-weight: 600; color: #475569; cursor: pointer; }
    .co-accsel button.on { border-color: #1A6FD8; background: #EFF6FF; color: #1A6FD8; }
    .co-amount { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border-radius: 14px; background: linear-gradient(135deg, #08224A, #134856); color: #fff; margin-bottom: 12px; }
    .co-amount small { display: block; font-size: 12px; color: #CFF2FC; }
    .co-amount b { font-size: 26px; font-weight: 800; font-family: var(--font-heading); }
    .co-rows { border: 1px solid #E2E8F0; border-radius: 14px; overflow: hidden; }
    .co-row { display: flex; align-items: center; gap: 10px; padding: 10px 14px; font-size: 13.5px; border-top: 1px solid #EEF2F7; }
    .co-row:first-child { border-top: none; }
    .co-row span { color: #64748B; min-width: 110px; }
    .co-row b { color: #08224A; font-weight: 700; word-break: break-all; flex: 1; }
    .co-copy { border: none; background: #F1F5F9; color: #475569; border-radius: 8px; padding: 5px 10px; font-size: 12px; font-weight: 700; cursor: pointer; flex-shrink: 0; }
    .co-copy.done { background: #DCFCE7; color: #15803D; }
    .co-ins { margin-top: 12px; padding: 12px 14px; border-radius: 12px; background: #F0F9FF; border: 1px solid #CFE8FA; color: #0C4A6E; font-size: 13.5px; line-height: 1.65; display: flex; gap: 9px; }
    .co-ins i { margin-top: 3px; color: #0284C7; }

    .co-f { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .co-f .full { grid-column: 1 / -1; }
    .co-f label { display: block; font-size: 13.5px; font-weight: 700; color: #1E293B; margin-bottom: 6px; }
    .co-f label .req { color: #DC2626; }
    .co-f input[type=text], .co-f input[type=date], .co-f textarea { width: 100%; border: 1.5px solid #DCECF5; border-radius: 12px; padding: 11px 14px; font-size: 14.5px; outline: none; background: #F8FBFE; font-family: inherit; }
    .co-f .co-sel { width: 100%; border: 1.5px solid #DCECF5; border-radius: 12px; padding: 11px 14px; font-size: 14.5px; outline: none; background: #F8FBFE; font-family: inherit; cursor: pointer; }
    .co-f .co-sel:focus { border-color: #1A6FD8; background: #fff; }
    .co-f .bad .co-sel { border-color: #DC2626 !important; }
    .co-f input[hidden] { display: none; }
    .co-f input:focus, .co-f textarea:focus { border-color: #1A6FD8; background: #fff; box-shadow: 0 0 0 3px rgba(29,127,229,.10); }
    .co-f .bad input, .co-f .bad .co-drop { border-color: #DC2626 !important; }
    .co-f textarea { min-height: 80px; resize: vertical; }
    .co-hint { margin-top: 6px; font-size: 12.5px; color: #64748B; line-height: 1.55; }
    .co-hint.warn { color: #9A5B00; background: #FFF8E6; border-radius: 9px; padding: 7px 10px; }
    .co-f .co-drop { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 130px; border: 2px dashed #B9D6E6; border-radius: 14px; background: #F8FBFE; cursor: pointer; text-align: center; padding: 14px; transition: border-color .2s, background .2s; }
    .co-drop:hover, .co-drop.drag { border-color: #1A6FD8; background: #EFF6FF; }
    .co-drop i.big { font-size: 28px; color: #1A6FD8; }
    .co-drop b { font-size: 14px; color: #08224A; }
    .co-drop small { color: #64748B; font-size: 12.5px; }
    .co-drop input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
    .co-prev { display: flex; align-items: center; gap: 12px; padding: 10px; border: 1.5px solid #DCECF5; border-radius: 14px; background: #fff; }
    .co-prev[hidden], .co-f .co-drop[hidden], .co-accsel[hidden], .co-ins[hidden], .co-hint[hidden] { display: none; }
    .co-prev img { width: 70px; height: 70px; object-fit: cover; border-radius: 10px; border: 1px solid #E2E8F0; }
    .co-prev .pdf { width: 70px; height: 70px; border-radius: 10px; background: #FEF2F2; color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 28px; }
    .co-prev div { flex: 1; min-width: 0; font-size: 13px; color: #334155; word-break: break-all; }
    .co-prev button { border: none; background: #FEF2F2; color: #DC2626; border-radius: 9px; padding: 7px 11px; cursor: pointer; font-weight: 700; font-size: 12.5px; }
    .co-err { display: none; margin-top: 14px; padding: 10px 14px; border-radius: 12px; background: #FEF2F2; color: #B91C1C; font-size: 13.5px; font-weight: 600; }
    .co-err.show { display: block; }
    .co-submit { margin-top: 18px; width: 100%; border: none; border-radius: 14px; padding: 14px; font-size: 16px; font-weight: 800; color: #fff; background: linear-gradient(135deg, #1A6FD8, #02B8F5); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 9px; box-shadow: 0 10px 24px rgba(29,127,229,.25); }
    .co-submit:disabled { opacity: .65; cursor: default; }
    .co-agree { margin: 10px 0 0; text-align: center; font-size: 12.5px; color: #64748B; } .co-agree a { color: #0284C7; font-weight: 700; }

    .co-sum { position: sticky; top: 96px; }
    .co-sum h3 { font-size: 15px; font-weight: 800; color: #08224A; margin: 0 0 12px; }
    .co-pkg { padding: 14px; border-radius: 14px; background: #F5F9FF; border: 1px solid #DCE9FB; }
    .co-pkg .aud { font-size: 11.5px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; color: #1A6FD8; }
    .co-pkg .nm { font-size: 19px; font-weight: 800; color: #08224A; margin-top: 2px; }
    .co-pkg .du { font-size: 13px; color: #64748B; margin-top: 2px; }
    .co-line { display: flex; justify-content: space-between; font-size: 14px; color: #475569; padding: 10px 0; border-bottom: 1px dashed #E2E8F0; }
    .co-line.tot { border: none; font-size: 16px; color: #08224A; font-weight: 800; }
    .co-line s { color: #6B7280; }
    .co-how { list-style: none; padding: 0; margin: 14px 0 0; display: flex; flex-direction: column; gap: 10px; }
    .co-how li { display: flex; gap: 10px; font-size: 13px; color: #475569; line-height: 1.5; }
    .co-how li i { color: #1A6FD8; width: 16px; margin-top: 3px; }
    .co-alert { padding: 14px 16px; border-radius: 14px; font-size: 14px; line-height: 1.6; display: flex; gap: 10px; margin-bottom: 16px; }
    .co-alert.warn { background: #FFF8E6; border: 1px solid #F8E1A5; color: #7A4B00; }
    .co-alert.info { background: #EFF6FF; border: 1px solid #CFE0FB; color: #1E3A8A; }
    .co-alert a { font-weight: 700; }

    .co-eps { display: block; width: 100%; border: 2px solid #E2E8F0; background: #fff; border-radius: 16px; padding: 12px 14px 12px; cursor: pointer; text-align: left; position: relative; font-family: inherit; transition: border-color .2s, box-shadow .2s; }
    .co-eps:hover { border-color: #9EC2FA; }
    .co-eps.on { border-color: #15803D; box-shadow: 0 0 0 4px rgba(21,128,61,.12); }
    .co-eps.on::after { content: '\f00c'; font-family: 'Font Awesome 6 Free', 'Font Awesome 5 Free'; font-weight: 900; position: absolute; top: -8px; right: -8px; width: 22px; height: 22px; border-radius: 50%; background: #15803D; color: #fff; font-size: 11px; display: flex; align-items: center; justify-content: center; }
    .co-eps img { display: block; width: 100%; max-width: 520px; height: auto; }
    .co-eps span { display: block; margin-top: 8px; font-size: 13px; color: #334155; font-weight: 600; line-height: 1.5; }
    .co-eps span b { color: #15803D; }
    .co-or { display: flex; align-items: center; gap: 10px; margin: 16px 0 12px; color: #6B7280; font-size: 12.5px; font-weight: 700; }
    .co-or::before, .co-or::after { content: ''; flex: 1; height: 1px; background: #E2E8F0; }
    .co-how[hidden] { display: none; }
    .co-lb { position: fixed; inset: 0; z-index: 3000; background: rgba(2,6,23,.82); display: flex; align-items: center; justify-content: center; padding: 18px; cursor: zoom-out; }
    .co-lb[hidden] { display: none; }
    .co-lb img { max-width: min(520px, 100%); max-height: 90vh; border-radius: 16px; background: #fff; padding: 10px; }

    @media (max-width: 900px) {
        .co-grid { grid-template-columns: 1fr; }
        .co-sum { position: static; order: -1; }
    }
    @media (max-width: 640px) {
        .co-pay { grid-template-columns: 1fr; }
        .co-qr { max-width: 260px; margin: 0 auto; width: 100%; }
        .co-f { grid-template-columns: 1fr; }
        .co-row span { min-width: 90px; }
        .co-methods, .co-methods.has-agent { grid-template-columns: repeat(2, 1fr); }
        .co-agent { padding: 14px; }
    }
</style>

<div class="co-wrap">
    <?php if ($pkg->Audience === 'Publish'): ?><a class="co-back" href="/Course/Build/<?= (int)$pkg->CourseId ?>"><i class="fas fa-arrow-left"></i> ফিরে যান</a>
    <?php elseif ($pkg->Audience === 'LiveAccess'): ?><a class="co-back" href="/Chat"><i class="fas fa-arrow-left"></i> চ্যাটে ফিরে যান</a>
    <?php elseif ($pkg->Audience === 'Course'): ?><a class="co-back" href="/Course/Details/<?= (int)$pkg->CourseId ?>"><i class="fas fa-arrow-left"></i> কোর্সে ফিরে যান</a>
    <?php else: ?><a class="co-back" href="/Package?for=<?= in_array($pkg->Audience, ['Student', 'SApply'], true) ? 'student' : 'teacher' ?>"><i class="fas fa-arrow-left"></i> সব প্যাকেজ</a><?php endif; ?>
    <?php if ($promoFree): ?>
    <h1 class="co-h1">ফ্রি প্যাকেজ নিন</h1>
    <p class="co-lead">New Year Offer এ এই প্যাকেজ সম্পূর্ণ ফ্রি। কোনো টাকা বা রিসিট লাগবে না।</p>
    <?php else: ?>
    <h1 class="co-h1">পেমেন্ট করুন</h1>
    <p class="co-lead">bKash, Nagad, Rocket বা Upay এর এজেন্ট নম্বরে Cash Out করুন অথবা Bank Transfer এর QR স্ক্যান করুন — তারপর রসিদ জমা দিন। অ্যাডমিন যাচাই করে Accept করলেই প্যাকেজ চালু হবে।</p>
    <?php endif; ?>

    <?php if ($block): ?>
        <div class="co-alert warn"><i class="fas fa-exclamation-triangle" style="margin-top:3px;"></i><span><?= e($block) ?>
            <?php if ($pkg->Audience === 'Course'): ?> <a href="/Course/My">আমার কোর্স</a><?php elseif ($pkg->Audience === 'Teacher'): ?> <a href="/Teacher/RequestForm">Become a Tutor ফর্ম</a><?php elseif (str_contains((string)$block, 'Student Verification')): ?> <a href="/Kyc/Student?next=<?= rawurlencode('/Payment/Checkout/' . (int)$pkg->Id) ?>"><b>Student Verification ফর্মে যান →</b></a><?php else: ?> <a href="/Tuition/Circular">Tuition Circular-এ যান</a><?php endif; ?></span></div>
    <?php endif; ?>
    <?php if ($pending > 0): ?>
        <div class="co-alert info"><i class="fas fa-hourglass-half" style="margin-top:3px;"></i><span>আপনার <?= e(bn_num($pending)) ?>টি পেমেন্ট যাচাইয়ের অপেক্ষায় আছে। <a href="/Payment/My">আমার পেমেন্ট দেখুন</a></span></div>
    <?php endif; ?>

    <div class="co-grid">
        <div>
            <?php if ($promoFree): ?>
                <form id="coFree" class="co-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="packageId" value="<?= (int)$pkg->Id ?>" />
                    <h2 class="co-step"><?php partial('Package/_OfferIcon', ['size' => 24]); ?> New Year Offer</h2>
                    <p style="margin:0 0 14px;color:#475569;line-height:1.7;">নিচের বাটনে চাপলেই আপনার <?= e($pkg->Name) ?> এর প্যাকেজ সাথে সাথে চালু হয়ে যাবে। আগের প্যাকেজ চালু থাকলে তার মেয়াদের সাথে যোগ হবে। একজন একবারই নিতে পারবেন।</p>
                    <div class="co-err" id="coFreeErr" role="alert"></div>
                    <button type="submit" class="co-submit"<?= $block ? ' disabled' : '' ?>><i class="fas fa-circle-check"></i> ফ্রিতে চালু করুন</button>
                </form>
            <?php elseif (!$methods && !$epsOn): ?>
                <div class="co-card" style="text-align:center;color:#64748B;"><i class="fas fa-wallet fa-2x"></i><p style="margin:10px 0 0;">এখনো কোনো পেমেন্ট মেথড যোগ করা হয়নি। Helpdesk-এ যোগাযোগ করুন।</p></div>
            <?php else: ?>
            <form id="coForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="packageId" value="<?= (int)$pkg->Id ?>" />
                <?php if ($pkg->Audience === 'Course'): ?><input type="hidden" name="courseId" value="<?= (int)$pkg->CourseId ?>" /><?php endif; ?>
                <?php if ($pkg->Audience === 'Publish'): ?><input type="hidden" name="publishId" value="<?= (int)$pkg->CourseId ?>" /><?php endif; ?>
                <?php if ($pkg->Audience === 'LiveAccess'): ?><input type="hidden" name="liveReqId" value="<?= (int)$pkg->LiveReqId ?>" /><?php endif; ?>
                <input type="hidden" name="methodId" id="coMethodId" />
                <input type="hidden" name="accountId" id="coAccountId" />
                <input type="hidden" name="useBalance" id="coUseBalance" value="0" />
                <input type="hidden" name="couponCode" id="coCouponCode" value="" />
                <?php if (!in_array($pkg->Audience, ['Course', 'Publish'], true) && empty($pkg->IsLive) && empty($pkg->IsApply)): $preCp = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)input_str('coupon', ''))); ?>
                <div class="co-card co-cp" id="coCpCard" data-f="couponCode">
                    <label for="coCpIn" class="co-cp-h"><i class="fas fa-ticket"></i> কুপন কোড আছে? <small>স্পেশাল অফারের কোড দিলে দাম কমে যাবে</small></label>
                    <div class="co-cp-row"><input type="text" id="coCpIn" maxlength="30" autocomplete="off" placeholder="কুপন কোড লিখুন" value="<?= e($preCp) ?>" /><button type="button" id="coCpBtn">Apply</button></div>
                    <div class="co-cp-msg" id="coCpMsg"></div>
                </div>
                <?php endif; ?>
                <?php $rfBal = 0; try { if (db()->ReferralSettings()['enabled'] && (int)$pkg->Price > 0) $rfBal = min((int)db()->GetReferralSummary((int)current_user_id())['balance'], (int)$pkg->Price); } catch (Throwable $e) { } ?>
                <?php if ($rfBal > 0): ?>
                <div class="co-card co-bal" id="coBalCard">
                    <label class="co-bal-h"><input type="checkbox" id="coBalOn" /> <span><i class="fas fa-gift"></i> রেফারেল ব্যালেন্স দিয়ে ছাড় নিন <small>আপনার ব্যালেন্সে আছে <b><?= e(taka((int)db()->GetReferralSummary((int)current_user_id())['balance'])) ?></b></small></span></label>
                    <div class="co-bal-b" id="coBalBody" hidden>
                        <label for="coBalAmt">কত টাকা ছাড় নেবেন?</label>
                        <div class="co-bal-row"><span>৳</span><input type="number" id="coBalAmt" min="1" max="<?= $rfBal ?>" value="<?= $rfBal ?>" inputmode="numeric" data-bal="<?= (int)db()->GetReferralSummary((int)current_user_id())['balance'] ?>" /><button type="button" id="coBalMax">সব</button></div>
                        <div class="co-bal-res" id="coBalRes"></div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="co-card">
                    <h2 class="co-step"><b>1</b> পেমেন্ট মেথড বাছাই করুন</h2>
                    <?php if ($epsOn): ?>
                    <button type="button" class="co-eps" id="coEpsBtn" role="radio" aria-checked="false">
                        <img src="/uploads/eps/pay-with-eps.png" alt="Pay with EPS — Visa, Mastercard, American Express, bKash, Nagad, Rocket ও আরও" width="900" height="155" />
                        <span>কার্ড, bKash, Nagad, Rocket সহ অনলাইনে পেমেন্ট — <b>সাথে সাথে যাচাই, রিসিট বা Transaction ID লাগবে না</b></span>
                    </button>
                    <?php if ($methods): ?><div class="co-or">অথবা নিজে টাকা পাঠিয়ে রিসিট জমা দিন</div><?php endif; ?>
                    <?php endif; ?>
                    <?php if ($methods): ?>
                    <?php $hasAgent = (bool)array_filter($methods, fn($m) => $m->Kind === 'agent'); ?>
                    <div class="co-methods<?= $hasAgent ? ' has-agent' : '' ?>" role="radiogroup" aria-label="Payment method">
                        <?php foreach ($methods as $i => $m): $acc0 = $m->Accounts[0] ?? null; ?>
                            <?php if ($m->Kind === 'agent'): ?>
                                <button type="button" class="co-m agent" style="--wc:<?= e($m->Color) ?>;" role="radio" aria-checked="false" data-method="<?= (int)$m->Id ?>" title="<?= e($m->Name) ?>">
                                    <span class="lg"><?php if (!is_blank($m->LogoUrl ?? null)): ?><img src="<?= e($m->LogoUrl) ?>" alt="<?= e($m->Name) ?>" loading="lazy" onerror="this.parentNode.innerHTML='<?= e(addslashes(strip_tags($m->Name))) ?>'" /><?php else: ?><?= payment_logo_html($m, 30) ?><?php endif; ?></span>
                                    <span class="num"><?= e((string)($acc0->AccountNumber ?? '')) ?></span><small>এজেন্ট নম্বর</small>
                                </button>
                            <?php else: ?>
                                <button type="button" class="co-m<?= $hasAgent ? ' plain' : '' ?>" role="radio" aria-checked="false" data-method="<?= (int)$m->Id ?>" title="<?= e($m->Name) ?>"><?= payment_logo_html($m, 36) ?><?= $hasAgent && $m->Kind === 'bank' ? '<small style="margin-left:10px;color:#64748B;font-size:12.5px;">QR স্ক্যান করে</small>' : '' ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="co-card" id="coPayCard" hidden>
                    <h2 class="co-step"><b>2</b> <span id="coPayTitle">QR স্ক্যান করে টাকা পাঠান</span></h2>
                    <div class="co-accsel" id="coAccSel" hidden></div>
                    <div class="co-agent" id="coAgent" hidden></div>
                    <div class="co-pay" id="coPayQr">
                        <div class="co-qr" id="coQr"></div>
                        <div>
                            <div class="co-amount"><div><small>এই পরিমাণ টাকা পাঠান</small><b id="coAmtB"><?= e(taka($pkg->Price)) ?></b></div>
                                <button type="button" class="co-copy" id="coAmtCopy" data-copy="<?= (int)$pkg->Price ?>"><i class="far fa-copy"></i> Copy</button></div>
                            <div class="co-rows" id="coRows"></div>
                            <div class="co-ins" id="coIns" hidden><i class="fas fa-info-circle"></i><span></span></div>
                        </div>
                    </div>
                </div>

                <div class="co-card" id="coDetails" hidden>
                    <h2 class="co-step"><b id="coDetNum">3</b> Payment details</h2>
                    <div class="co-f">
                        <div class="full" data-f="txnId">
                            <label for="coTxn">Transaction ID<span class="req" id="coTxnReq">*</span></label>
                            <input type="text" id="coTxn" name="txnId" maxlength="40" autocomplete="off" placeholder="যেমন: DJU8RDNST8" />
                            <div class="co-hint warn" id="coTxnBank" hidden><i class="fas fa-info-circle"></i> Bank Transfer-এ Transaction ID না থাকলে খালি রাখতে পারেন — deposit slip / receipt অবশ্যই upload করুন।</div>
                        </div>
                        <div class="full" data-f="sender" id="coSenderBox" hidden>
                            <label for="coSender">যে নম্বর থেকে পাঠিয়েছেন<span class="req">*</span></label>
                            <input type="text" id="coSender" name="senderNumber" maxlength="14" inputmode="numeric" autocomplete="tel" placeholder="01XXXXXXXXX" />
                        </div>
                        <div data-f="payDate">
                            <label for="coDate">Payment date<span class="req">*</span></label>
                            <input type="date" id="coDate" name="payDate" value="<?= e($today) ?>" max="<?= e($today) ?>" />
                        </div>
                        <div class="full" data-f="receipt">
                            <label>Payment receipt<span class="req">*</span></label>
                            <label class="co-drop" id="coDrop" for="coFile">
                                <i class="fas fa-cloud-arrow-up big"></i>
                                <b>Tap to add a screenshot or PDF</b>
                                <small>JPG, PNG, WEBP বা PDF · সর্বোচ্চ ৫ MB</small>
                                <input type="file" id="coFile" name="receipt" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" />
                            </label>
                            <div class="co-prev" id="coPrev" hidden></div>
                            <div class="co-hint"><i class="fas fa-eye"></i> Transaction amount ও ID যেন পরিষ্কার দেখা যায়।</div>
                        </div>
                        <?php $refOpts = $ViewBag->RefOptions ?? []; [$rk, $rn] = $ViewBag->RefSel ?? ['', '']; if (!isset($refOpts[$rk])) { $rk = ''; $rn = ''; } ?>
                        <?php if ($refOpts): ?>
                        <div class="full" data-f="reference">
                            <label for="coRef">কোথা থেকে জেনে কিনছেন? <span style="font-weight:500;color:#6B7280;">(ঐচ্ছিক)</span></label>
                            <select id="coRef" name="reference" class="co-sel">
                                <option value="">— বাছাই করুন (ঐচ্ছিক) —</option>
                                <?php foreach ($refOpts as $k => $o): ?><option value="<?= e($k) ?>"<?= $rk === $k ? ' selected' : '' ?>><?= e($o['label']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <?php $rfOn = false; try { $rfOn = db()->ReferralSettings()['enabled'] && (int)$pkg->Price > 0 && empty($pkg->IsApply); } catch (Throwable $e) { } ?>
                        <?php if ($rfOn): $preCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)input_str('code', ''))); ?>
                        <div class="full" data-f="refCode">
                            <label for="coRefCode"><i class="fas fa-gift" style="color:#F59E0B;"></i> রেফারেল কোড <span style="font-weight:500;color:#6B7280;">(ঐচ্ছিক)</span></label>
                            <input type="text" id="coRefCode" name="refCode" maxlength="14" autocomplete="off" placeholder="কেউ কোড দিয়ে থাকলে লিখুন — যেমন MM7K2QXA" value="<?= e($preCode) ?>" style="text-transform:uppercase;letter-spacing:.5px;" />
                            <div class="co-hint" id="coRefMsg"><i class="fas fa-info-circle"></i> যে আপনাকে কোড দিয়েছে, পেমেন্ট Accept হলে সে বোনাস পাবে। আপনার দামে কোনো পরিবর্তন হবে না।</div>
                        </div>
                        <?php endif; ?>
                        <div class="full">
                            <label for="coNote">Note</label>
                            <textarea id="coNote" name="note" maxlength="500" placeholder="যে নম্বর/অ্যাকাউন্ট থেকে টাকা পাঠিয়েছেন বা অন্য কিছু জানাতে চাইলে লিখুন (ঐচ্ছিক)"></textarea>
                        </div>
                    </div>
                    <div class="co-err" id="coErr" role="alert"></div>
                    <button type="submit" class="co-submit" id="coSubmit"<?= $block ? ' disabled' : '' ?>><i class="fas fa-paper-plane"></i> Submit payment request</button>
                    <p class="co-agree"><?= t('পেমেন্ট করে আপনি আমাদের <a href="/Home/Terms" target="_blank">শর্তাবলি</a> আর <a href="/Home/Refund" target="_blank">রিফান্ড নীতি</a> মেনে নিচ্ছেন।', 'By paying you agree to the <a href="/Home/Terms" target="_blank">Terms</a> and the <a href="/Home/Refund" target="_blank">Refund Policy</a>.') ?></p>
                </div>
            </form>
            <?php endif; ?>
        </div>

        <aside class="co-card co-sum">
            <h3>অর্ডার সারাংশ</h3>
            <div class="co-pkg">
                <div class="aud"><?= $pkg->Audience === 'LiveAccess' ? 'লাইভ ক্লাস' : ($pkg->Audience === 'Publish' ? (!empty($pkg->Course) && $pkg->Course->AppStatus !== '' ? 'প্লাটফর্ম ফি' : 'প্রকাশ ফি') : ($pkg->Audience === 'Course' ? ((db()->CourseKindMap()[(int)($pkg->CourseId ?? 0)] ?? '') === 'live' ? 'লাইভ ক্লাস' : 'কোর্স') : ($pkg->Audience === 'TApply' ? 'টিচার — ১টা Apply' : ($pkg->Audience === 'SApply' ? 'শিক্ষার্থী — ১টা Apply' : ($pkg->Audience === 'Teacher' ? 'শিক্ষক Subscription' : 'শিক্ষার্থী প্যাকেজ'))))) ?></div>
                <div class="nm"><?= e($pkg->Name) ?></div>
                <div class="du"><i class="far fa-clock"></i> <?= e($pkg->DurationLabel) ?></div>
            </div>
            <?php if ($pkg->RegularPrice): ?>
                <div class="co-line"><span>নিয়মিত মূল্য</span><s><?= e(taka($pkg->RegularPrice)) ?></s></div>
                <div class="co-line"><span><?php if (!empty($pkg->PromoEnds)): partial('Package/_OfferIcon', ['size' => 18]); ?> <b>New Year Offer</b> <?php endif; ?>ছাড় (<?= e(bn_num($pkg->Discount)) ?>%)</span><span style="color:#157347;">−<?= e(taka($pkg->RegularPrice - $pkg->Price)) ?></span></div>
            <?php endif; ?>
            <div class="co-line" id="coSumCp" hidden><span><i class="fas fa-ticket" style="color:#7C3AED;"></i> কুপন <b id="coSumCpC"></b></span><span style="color:#157347;" id="coSumCpV"></span></div>
            <div class="co-line" id="coSumDisc" hidden><span><i class="fas fa-gift" style="color:#F59E0B;"></i> রেফারেল ব্যালেন্স থেকে ছাড়</span><span style="color:#157347;" id="coSumDiscV"></span></div>
            <div class="co-line tot"><span id="coSumTotL">মোট</span><span id="coSumTot"><?= $promoFree ? 'ফ্রি' : e(taka($pkg->Price)) ?></span></div>
            <?php if ($epsOn): ?>
            <ul class="co-how" id="coHowEps" hidden>
                <li><i class="fas fa-lock"></i><span>“Pay with EPS” চাপলে EPS এর নিরাপদ পেমেন্ট পেজ খুলবে</span></li>
                <li><i class="fas fa-credit-card"></i><span>কার্ড, bKash, Nagad, Rocket বা অন্য যেকোনো মাধ্যমে পরিশোধ করুন</span></li>
                <li><i class="fas fa-circle-check"></i><span>পেমেন্ট সাথে সাথে যাচাই হয় — অ্যাডমিন Accept করলেই চালু, নোটিফিকেশন পাবেন</span></li>
            </ul>
            <?php endif; ?>
            <ul class="co-how" id="coHowManual"<?= $promoFree ? ' hidden' : '' ?>>
                <li><i class="fas fa-mobile-screen-button"></i><span>এজেন্ট নম্বরে Cash Out করে (বা Bank QR স্ক্যান করে) ঠিক <span id="coHowAmt"><?= e(taka($pkg->Price)) ?></span> পাঠান</span></li>
                <li><i class="fas fa-camera"></i><span>পেমেন্ট সফল হওয়ার স্ক্রিনশট নিন</span></li>
                <li><i class="fas fa-file-arrow-up"></i><span>যে নম্বর থেকে পাঠিয়েছেন আর স্ক্রিনশট জমা দিন</span></li>
                <li><i class="fas fa-circle-check"></i><span>অ্যাডমিন যাচাই করে Accept করলে নোটিফিকেশন পাবেন</span></li>
            </ul>
        </aside>
    </div>
</div>

<div class="co-lb" id="coLb" hidden><img alt="পেমেন্টের QR কোড" /></div>

<?php section_start('Scripts'); ?>
<script>
(function () {
    // New Year Offer — ফ্রি প্যাকেজ
    var ff = document.getElementById('coFree'); if (!ff) return;
    ff.addEventListener('submit', async function (e) {
        e.preventDefault();
        var b = ff.querySelector('.co-submit'), er = document.getElementById('coFreeErr'), h = b.innerHTML, bad = function (m) { er.textContent = m; er.classList.add('show'); b.disabled = false; b.innerHTML = h; };
        er.classList.remove('show'); b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> চালু হচ্ছে...';
        try {
            var d = await (await fetch('/Payment/ClaimFree', { method: 'POST', body: new FormData(ff), headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            if (d.success) location.href = d.redirect; else bad(d.message || 'প্যাকেজ চালু করা যায়নি।');
        } catch (x) { bad('ইন্টারনেট সমস্যা — আবার চেষ্টা করুন।'); }
    });
})();
(function () {
    var form = document.getElementById('coForm'); if (!form) return;
    var METHODS = <?= js($jsMethods) ?>;
    var EPS = <?= $epsOn ? 'true' : 'false' ?>, epsMode = false, epsBtn = document.getElementById('coEpsBtn'), subBtn = document.getElementById('coSubmit'), subHtml = subBtn.innerHTML;
    var cur = null, curAcc = null, file = null, AMOUNT = <?= js(taka($pkg->Price)) ?>, PRICE = <?= (int)$pkg->Price ?>, FULL = false;
    function toBn(s) { return String(s).replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }); }
    function esc(t) { return String(t == null ? '' : t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

    // EPS বাছাই করলে: টাকা পাঠানোর ধাপ, Transaction ID, তারিখ, রিসিট লাগে না
    function applyMode() {
        var hide = FULL || epsMode;
        ['txnId', 'sender', 'payDate', 'receipt'].forEach(function (f) { var x = form.querySelector('[data-f="' + f + '"]'); if (x) x.style.display = hide ? 'none' : ''; });
        var dn = document.getElementById('coDetNum'); if (dn) dn.textContent = hide ? '2' : '3';
        if (epsBtn) { epsBtn.classList.toggle('on', epsMode); epsBtn.setAttribute('aria-checked', epsMode ? 'true' : 'false'); }
        var he = document.getElementById('coHowEps'), hm = document.getElementById('coHowManual');
        if (he) { he.hidden = !(epsMode && !FULL); hm.hidden = epsMode && !FULL; }
        if (!subBtn.disabled) subBtn.innerHTML = epsMode && !FULL ? '<i class="fas fa-lock"></i> Pay with EPS — ' + esc(AMOUNT) : subHtml;
    }
    function pickEps() {
        epsMode = true; cur = null; curAcc = null;
        document.querySelectorAll('.co-m').forEach(function (b) { b.classList.remove('on'); b.setAttribute('aria-checked', 'false'); });
        document.getElementById('coMethodId').value = ''; document.getElementById('coAccountId').value = '';
        document.getElementById('coPayCard').hidden = true; document.getElementById('coDetails').hidden = false;
        applyMode();
    }
    if (epsBtn) epsBtn.addEventListener('click', pickEps);

    function pickMethod(id) {
        cur = METHODS.find(function (m) { return m.id === id; }); if (!cur) return;
        epsMode = false;
        document.querySelectorAll('.co-m').forEach(function (b) { var on = +b.getAttribute('data-method') === id; b.classList.toggle('on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
        document.getElementById('coMethodId').value = id;
        var sel = document.getElementById('coAccSel');
        sel.hidden = cur.accounts.length < 2;
        sel.innerHTML = cur.accounts.map(function (a, i) { return '<button type="button" data-acc="' + a.id + '">' + esc(a.title) + '</button>'; }).join('');
        pickAccount(cur.accounts[0].id);
        var agent = cur.kind === 'agent';
        var ins = document.getElementById('coIns');
        ins.hidden = agent || !cur.instructions; ins.querySelector('span').textContent = cur.instructions;
        document.getElementById('coPayTitle').textContent = agent ? 'আমাদের এজেন্ট নম্বরে Cash Out করুন' : cur.name + ' দিয়ে টাকা পাঠান';
        var bank = cur.kind === 'bank';
        document.getElementById('coTxnReq').hidden = !cur.txnRequired;
        document.getElementById('coTxnBank').hidden = !bank;
        document.getElementById('coSenderBox').hidden = !agent;
        document.querySelector('label[for="coTxn"]').firstChild.textContent = agent ? 'Transaction ID (ঐচ্ছিক)' : 'Transaction ID';
        document.getElementById('coPayCard').hidden = false; document.getElementById('coDetails').hidden = false;
        applyMode();
    }
    function row(label, val) {
        if (!val) return '';
        return '<div class="co-row"><span>' + label + '</span><b>' + esc(val) + '</b><button type="button" class="co-copy" data-copy="' + esc(val) + '"><i class="far fa-copy"></i> Copy</button></div>';
    }
    function pickAccount(id) {
        curAcc = cur.accounts.find(function (a) { return a.id === id; });
        document.getElementById('coAccountId').value = id;
        document.querySelectorAll('#coAccSel [data-acc]').forEach(function (b) { b.classList.toggle('on', +b.getAttribute('data-acc') === id); });
        var agentBox = document.getElementById('coAgent'), qrBox = document.getElementById('coPayQr');
        if (cur.kind === 'agent') {
            // এজেন্ট নম্বর + ধাপগুলো (অ্যাডমিনের লেখা নিয়ম, প্রতি লাইন একটা ধাপ)
            var num = curAcc.accountNumber || '', bnNum = num;
            var steps = (cur.instructions || '').split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
            agentBox.innerHTML = '<div class="lg">' + (cur.logo ? '<img src="' + esc(cur.logo) + '" alt="' + esc(cur.name) + '" />' : '<b>' + esc(cur.name) + '</b>') + '</div>'
                + '<div class="lbl">' + esc(cur.name) + ' এজেন্ট নম্বর</div>'
                + '<div class="big"><b>' + esc(bnNum) + '</b><button type="button" class="co-copy" data-copy="' + esc(num) + '"><i class="far fa-copy"></i> নম্বর কপি</button></div>'
                + (steps.length ? '<ol>' + steps.map(function (s) {
                    return '<li>' + esc(s).replace(/\{number\}/g, '<b>' + esc(bnNum) + '</b>').replace(/\{amount\}/g, '<b>' + esc(AMOUNT) + '</b>') + '</li>';
                }).join('') + '</ol>' : '');
            agentBox.hidden = false; qrBox.hidden = true;
            return;
        }
        agentBox.hidden = true; qrBox.hidden = false;
        var q = document.getElementById('coQr');
        q.innerHTML = curAcc.qr
            ? '<a class="co-qr-img" href="' + esc(curAcc.qr) + '" data-zoom><img src="' + esc(curAcc.qr) + '" alt="স্ক্যান করে পেমেন্ট করুন — QR কোড" /></a>'
              + '<div class="co-qr-acts"><button type="button" data-zoom-btn><i class="fas fa-expand"></i> বড় করুন</button><a href="' + esc(curAcc.qr) + '" download target="_blank" rel="noopener"><i class="fas fa-download"></i> Download</a></div>'
            : '<div class="co-noqr"><i class="fas fa-qrcode fa-2x"></i><br>এই অ্যাকাউন্টের QR নেই — নিচের তথ্যে টাকা পাঠান</div>';
        var bankish = cur.kind === 'bank';
        document.getElementById('coRows').innerHTML = [
            '<div class="co-row"><span>অ্যাকাউন্ট</span><b>' + esc(curAcc.title) + '</b></div>',
            row(bankish ? 'Bank' : 'প্রতিষ্ঠান', curAcc.bankName), row(bankish ? 'Account Name' : 'নাম', curAcc.accountName),
            row(bankish ? 'Account No' : 'নম্বর', curAcc.accountNumber), row('মোবাইল', curAcc.mobile), row('Branch', curAcc.branch), row('Routing', curAcc.routing), row('ধরন', curAcc.accountType)
        ].join('');
    }
    document.querySelectorAll('.co-m').forEach(function (b) { b.addEventListener('click', function () { pickMethod(+b.getAttribute('data-method')); }); });
    document.getElementById('coAccSel').addEventListener('click', function (e) { var b = e.target.closest('[data-acc]'); if (b) pickAccount(+b.getAttribute('data-acc')); });

    // QR বড় করে দেখা + কপি
    var lb = document.getElementById('coLb');
    document.addEventListener('click', function (e) {
        var z = e.target.closest('[data-zoom], [data-zoom-btn]');
        if (z && curAcc && curAcc.qr) { e.preventDefault(); lb.querySelector('img').src = curAcc.qr; lb.hidden = false; return; }
        if (e.target.closest('#coLb')) { lb.hidden = true; return; }
        var c = e.target.closest('[data-copy]');
        if (c) {
            var v = c.getAttribute('data-copy'), done = function () { var h = c.innerHTML; c.classList.add('done'); c.innerHTML = '<i class="fas fa-check"></i> Copied'; setTimeout(function () { c.classList.remove('done'); c.innerHTML = h; }, 1400); };
            if (navigator.clipboard) navigator.clipboard.writeText(v).then(done, done); else done();
        }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') lb.hidden = true; });

    // রিসিট
    var inp = document.getElementById('coFile'), prev = document.getElementById('coPrev'), drop = document.getElementById('coDrop');
    function setFile(f) {
        file = f || null; markBad(null);
        if (!file) { prev.hidden = true; prev.innerHTML = ''; drop.hidden = false; inp.value = ''; return; }
        var isPdf = /pdf$/i.test(file.type) || /\.pdf$/i.test(file.name);
        var size = (file.size / 1024 / 1024).toFixed(2) + ' MB';
        prev.innerHTML = (isPdf ? '<span class="pdf"><i class="fas fa-file-pdf"></i></span>' : '<img alt="' + esc('পেমেন্টের রসিদ — ' + file.name) + '" />')
            + '<div><b>' + esc(file.name) + '</b><br><small>' + size + '</small></div><button type="button" data-rm><i class="fas fa-times"></i> Remove</button>';
        if (!isPdf) { var r = new FileReader(); r.onload = function () { prev.querySelector('img').src = r.result; }; r.readAsDataURL(file); }
        prev.hidden = false; drop.hidden = true;
    }
    inp.addEventListener('change', function () { setFile(inp.files[0]); });
    prev.addEventListener('click', function (e) { if (e.target.closest('[data-rm]')) setFile(null); });
    ['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.remove('drag'); }); });
    drop.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) setFile(e.dataTransfer.files[0]); });

    var err = document.getElementById('coErr');
    function markBad(f) { document.querySelectorAll('.co-f [data-f]').forEach(function (x) { x.classList.toggle('bad', x.getAttribute('data-f') === f); }); }
    function showErr(msg, f) { err.textContent = msg; err.classList.add('show'); markBad(f || null); var el = f && document.querySelector('[data-f="' + f + '"]'); (el || err).scrollIntoView({ behavior: 'smooth', block: 'center' }); }

    // রেফারেল ব্যালেন্স থেকে ছাড়
    var bOn = document.getElementById('coBalOn');
    function balApply() {
        var on = bOn && bOn.checked, amtIn = document.getElementById('coBalAmt');
        if (amtIn) { amtIn.max = Math.min(+amtIn.getAttribute('data-bal') || 0, PRICE); if (+amtIn.value > +amtIn.max) amtIn.value = amtIn.max; }
        var max = amtIn ? +amtIn.max : 0, d = on ? Math.max(0, Math.min(max, parseInt(amtIn.value, 10) || 0)) : 0;
        var pay = PRICE - d; FULL = on && d > 0 && pay === 0;
        document.getElementById('coUseBalance').value = d;
        if (bOn) {
            document.getElementById('coBalBody').hidden = !on;
            document.getElementById('coBalRes').innerHTML = d > 0 ? (pay === 0 ? '🎉 পুরো দাম ব্যালেন্স থেকে — কোনো টাকা পাঠাতে হবে না, শুধু নিচে Submit করুন।' : 'ছাড়ের পর পাঠাতে হবে: <b>৳' + pay + '</b>') : 'কত টাকা ছাড় নেবেন লিখুন।';
        }
        AMOUNT = '৳' + toBn(pay);
        document.getElementById('coAmtB').textContent = AMOUNT; var ha = document.getElementById('coHowAmt'); if (ha) ha.textContent = AMOUNT; document.getElementById('coAmtCopy').setAttribute('data-copy', pay);
        document.getElementById('coSumDisc').hidden = !(d > 0); document.getElementById('coSumDiscV').textContent = '−৳' + toBn(d);
        document.getElementById('coSumTot').textContent = AMOUNT; document.getElementById('coSumTotL').textContent = d > 0 ? 'পাঠাতে হবে' : 'মোট';
        var first = form.querySelector('.co-card:not(#coBalCard):not(#coCpCard)');
        if (first) first.hidden = FULL;
        applyMode();
        if (FULL) { document.getElementById('coPayCard').hidden = true; document.getElementById('coDetails').hidden = false; }
        else if (epsMode) { document.getElementById('coPayCard').hidden = true; document.getElementById('coDetails').hidden = false; }
        else if (cur) { document.getElementById('coPayCard').hidden = false; pickAccount(curAcc ? curAcc.id : cur.accounts[0].id); }
        else document.getElementById('coDetails').hidden = true;
    }
    // কুপন কোড
    var BASE = PRICE, cpIn = document.getElementById('coCpIn'), cpMsg = document.getElementById('coCpMsg'), cpCard = document.getElementById('coCpCard'), cpHid = document.getElementById('coCouponCode');
    function cpSet(code, price) {
        PRICE = price; cpHid.value = code; cpCard.classList.toggle('ok', !!code);
        document.getElementById('coSumCp').hidden = !code;
        if (code) { document.getElementById('coSumCpC').textContent = code; document.getElementById('coSumCpV').textContent = '−৳' + toBn(BASE - price); }
        balApply();
    }
    async function cpApply() {
        var v = cpIn.value.replace(/\s+/g, '').toUpperCase(); cpIn.value = v;
        if (!v) { cpSet('', BASE); cpMsg.textContent = ''; return; }
        var fd = new FormData(); fd.append('code', v); fd.append('packageId', <?= (int)$pkg->Id ?>); fd.append('__RequestVerificationToken', document.querySelector('input[name="__RequestVerificationToken"]').value);
        cpMsg.style.color = '#64748B'; cpMsg.textContent = 'যাচাই হচ্ছে...';
        try {
            var d = await (await fetch('/Payment/CheckCoupon', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
            cpMsg.textContent = d.message || ''; cpMsg.style.color = d.success ? '#15803D' : '#DC2626';
            cpSet(d.success ? d.code : '', d.success ? +d.price : BASE);
        } catch (x) { cpMsg.style.color = '#DC2626'; cpMsg.textContent = 'যাচাই করা যায়নি — আবার চেষ্টা করুন।'; }
    }
    if (cpIn) {
        document.getElementById('coCpBtn').addEventListener('click', cpApply);
        cpIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); cpApply(); } });
        cpIn.addEventListener('input', function () { if (cpHid.value && cpIn.value.replace(/\s+/g, '').toUpperCase() !== cpHid.value) { cpSet('', BASE); cpMsg.textContent = ''; } });
        if (cpIn.value) cpApply();
    }

    if (bOn) {
        bOn.addEventListener('change', balApply);
        document.getElementById('coBalAmt').addEventListener('input', balApply);
        document.getElementById('coBalMax').addEventListener('click', function () { var a = document.getElementById('coBalAmt'); a.value = Math.min(+a.getAttribute('data-bal') || 0, PRICE); balApply(); });
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault(); err.classList.remove('show');
        if (FULL) {
            var fd0 = new FormData(form); fd0.delete('receipt');
            var b0 = document.getElementById('coSubmit'); b0.disabled = true; var h0 = b0.innerHTML; b0.innerHTML = '<i class="fas fa-spinner fa-spin"></i> জমা হচ্ছে...';
            try { var d0 = await (await fetch('/Payment/Submit', { method: 'POST', body: fd0, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
                if (!d0.success) { showErr(d0.message || 'জমা দেওয়া যায়নি।', d0.field); b0.disabled = false; b0.innerHTML = h0; return; } location.href = d0.redirect;
            } catch (x) { showErr('ইন্টারনেট সমস্যা — আবার চেষ্টা করুন।'); b0.disabled = false; b0.innerHTML = h0; }
            return;
        }
        if (epsMode) {
            var fe = new FormData(form); fe.delete('receipt');
            var be = document.getElementById('coSubmit'); be.disabled = true; var hE = be.innerHTML; be.innerHTML = '<i class="fas fa-spinner fa-spin"></i> EPS পেজে নেওয়া হচ্ছে...';
            try { var de = await (await fetch('/Payment/EpsStart', { method: 'POST', body: fe, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
                if (!de.success) { showErr(de.message || 'পেমেন্ট শুরু করা যায়নি।', de.field); be.disabled = false; be.innerHTML = hE; return; }
                location.href = de.redirect;
            } catch (x) { showErr('ইন্টারনেট সমস্যা — আবার চেষ্টা করুন।'); be.disabled = false; be.innerHTML = hE; }
            return;
        }
        if (!cur) return showErr('পেমেন্ট মেথড বাছাই করুন।');
        var txn = form.txnId.value.trim();
        if (cur.txnRequired && !txn) return showErr('Transaction ID দিন।', 'txnId');
        if (cur.kind === 'agent' && !/^01[3-9]\d{8}$/.test(form.senderNumber.value.replace(/[^0-9]/g, ''))) return showErr('যে নম্বর থেকে টাকা পাঠিয়েছেন সেটি দিন (যেমন 01712345678)।', 'sender');
        if (!form.payDate.value) return showErr('পেমেন্টের তারিখ দিন।', 'payDate');
        if (!file) return showErr('পেমেন্টের রিসিট / স্ক্রিনশট আপলোড করুন।', 'receipt');
        if (file.size > 5 * 1024 * 1024) return showErr('রিসিট ৫ MB এর কম হতে হবে।', 'receipt');
        var fd = new FormData(form); fd.set('receipt', file);
        var btn = document.getElementById('coSubmit'); btn.disabled = true; var h = btn.innerHTML; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> জমা হচ্ছে...';
        try {
            var r = await fetch('/Payment/Submit', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            var d = await r.json();
            if (!d.success) { showErr(d.message || 'জমা দেওয়া যায়নি।', d.field); btn.disabled = false; btn.innerHTML = h; return; }
            location.href = d.redirect;
        } catch (x) { showErr('ইন্টারনেট সমস্যা — আবার চেষ্টা করুন।'); btn.disabled = false; btn.innerHTML = h; }
    });
    // রেফারেল কোড — লেখার সাথে সাথে যাচাই
    var rc = document.getElementById('coRefCode'), rcMsg = document.getElementById('coRefMsg'), rcT = null, rcDef = rcMsg ? rcMsg.innerHTML : '';
    function rcCheck() {
        var v = rc.value.replace(/\s+/g, '').toUpperCase();
        if (v === '') { rcMsg.innerHTML = rcDef; rcMsg.style.color = ''; markBad(null); return; }
        if (v.length < 6) return;
        var fd = new FormData(); fd.append('code', v); fd.append('__RequestVerificationToken', document.querySelector('input[name="__RequestVerificationToken"]').value);
        fetch('/Payment/CheckRefCode', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.json(); }).then(function (d) {
            if (rc.value.replace(/\s+/g, '').toUpperCase() !== v) return;
            rcMsg.textContent = d.message || ''; rcMsg.style.color = d.success ? '#15803D' : '#DC2626';
            if (d.success) markBad(null);
        }).catch(function () {});
    }
    if (rc) { rc.addEventListener('input', function () { clearTimeout(rcT); rcT = setTimeout(rcCheck, 450); }); if (rc.value) rcCheck(); }
    var coRef = document.getElementById('coRef');
    if (coRef) coRef.addEventListener('change', function () { markBad(null); });
    if (EPS) pickEps(); else if (METHODS.length) pickMethod(METHODS[0].id);
})();
</script>
<?php section_end(); ?>
