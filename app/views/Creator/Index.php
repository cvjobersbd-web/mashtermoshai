<?php
/** Content Creator প্রোগ্রাম — অফার + আবেদন ফর্ম (শুধু সাবস্ক্রাইবাররা আবেদন করতে পারে) */
$ViewData['Title'] = 'Content Creator';
$ViewData['FullTitle'] = 'Mashter Moshai – Educational Content Creator Program';
$ViewData['Description'] = 'Mashter Moshai subscribers can join the Educational Content Creator Program — daily reels, 3 live classes and 4 recorded classes a week — and earn surprise gifts and up to ৳30,000.';
$app = $Model instanceof Obj ? $Model : null;
$logged = (bool)$ViewBag->LoggedIn; $sub = (bool)$ViewBag->Subscriber;
$canApply = $logged && $sub && (!$app || $app->Status === 'Rejected');
?>
<style>
    .cr { max-width: 1100px; margin: 0 auto; padding: 26px 16px 70px; color: #0F172A; }
    .cr-hero { position: relative; overflow: hidden; border-radius: 26px; padding: clamp(28px, 5vw, 54px); color: #fff;
        background: radial-gradient(120% 140% at 100% 0%, #00B4E6 0%, #0A5FA8 45%, #08224A 100%); box-shadow: 0 24px 60px -28px rgba(8,34,74,.7); }
    .cr-hero::after { content: ""; position: absolute; right: -60px; bottom: -80px; width: 320px; height: 320px; border-radius: 50%; background: rgba(255,216,74,.14); }
    .cr-kick { display: inline-flex; gap: 8px; align-items: center; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); padding: 6px 14px; border-radius: 999px; font-weight: 700; font-size: 14px; }
    .cr-hero h1 { margin: 16px 0 10px; font-size: clamp(28px, 4.6vw, 46px); line-height: 1.15; font-weight: 800; max-width: 780px; }
    .cr-hero p { margin: 0; font-size: clamp(16px, 2vw, 19px); line-height: 1.7; max-width: 720px; opacity: .95; }
    .cr-money { position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 14px; margin-top: 24px; background: #FFD84A; color: #3D2A00; border-radius: 18px; padding: 14px 20px; box-shadow: 0 10px 0 -4px rgba(0,0,0,.18); }
    .cr-money b { display: block; font-size: clamp(24px, 3.4vw, 34px); line-height: 1.1; margin-bottom: 4px; } .cr-money span { display: block; font-weight: 600; font-size: 14px; line-height: 1.4; }
    .cr-cta { position: relative; z-index: 1; display: flex; flex-wrap: wrap; gap: 12px; margin-top: 22px; }
    .cr-btn { display: inline-flex; align-items: center; gap: 8px; padding: 13px 22px; border-radius: 14px; font-weight: 800; font-size: 16px; text-decoration: none; border: 0; cursor: pointer; }
    .cr-btn.pri { background: #fff; color: #08224A; } .cr-btn.pri:hover { background: #E0F7FF; }
    .cr-btn.gh { background: transparent; color: #fff; border: 2px solid rgba(255,255,255,.6); }
    .cr h2 { font-size: clamp(22px, 3vw, 28px); margin: 44px 0 16px; color: #08224A; }
    .cr-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
    .cr-card { background: #fff; border-radius: 20px; padding: 22px; box-shadow: 0 6px 24px rgba(15,23,42,.06); border: 1px solid #EEF2F7; }
    .cr-card i.ic { width: 50px; height: 50px; border-radius: 14px; display: grid; place-items: center; font-size: 21px; color: #fff; margin-bottom: 12px; }
    .cr-card h3 { margin: 0 0 6px; font-size: 18px; color: #08224A; }
    .cr-ul { margin: 0; padding-left: 18px; color: #475569; line-height: 1.6; font-size: 15px; } .cr-ul li { margin: 2px 0; } .cr-card p { margin: 0; color: #475569; line-height: 1.6; font-size: 15px; }
    .cr-rew { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; }
    .cr-rew .cr-card { display: flex; gap: 16px; align-items: flex-start; } .cr-rew .cr-card i.ic { flex: none; margin: 0; }
    .cr-tag { text-align: center; margin: 40px 0 0; font-size: clamp(18px, 2.6vw, 24px); font-weight: 800; color: #0A5FA8; }
    .cr-tag small { display: block; font-size: 15px; color: #64748B; font-weight: 600; margin-top: 4px; }
    .cr-note { margin-top: 14px; font-size: 13.5px; color: #64748B; text-align: center; font-style: italic; }
    .cr-box { background: #fff; border-radius: 22px; padding: clamp(20px, 3vw, 30px); box-shadow: 0 10px 34px rgba(15,23,42,.08); border: 1px solid #E2E8F0; margin-top: 18px; }
    .cr-f { display: grid; gap: 16px; } .cr-f label.l { display: block; font-weight: 700; margin-bottom: 6px; color: #0F172A; }
    .cr-f input[type=text], .cr-f input[type=url], .cr-f textarea, .cr-f select { width: 100%; padding: 12px 14px; border: 1px solid #CBD5E1; border-radius: 12px; font: inherit; font-size: 15px; background: #fff; }
    .cr-f textarea { min-height: 110px; resize: vertical; }
    .cr-chk { display: flex; flex-wrap: wrap; gap: 10px; } .cr-chk label { display: inline-flex; align-items: center; gap: 8px; padding: 9px 14px; border: 1px solid #CBD5E1; border-radius: 12px; cursor: pointer; font-weight: 600; }
    .cr-chk label:has(input:checked) { border-color: #00B4E6; background: #E0F7FF; color: #0369A1; }
    .cr-rule { background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 12px; padding: 12px 14px; color: #0C4A6E; line-height: 1.6; font-size: 14.5px; }
    .cr-agree { display: flex; gap: 8px; align-items: center; margin-top: 8px; font-weight: 700; color: #0F172A; cursor: pointer; } .cr-agree input { width: 18px; height: 18px; }
    .cr-f .hint { font-size: 13px; color: #64748B; margin-top: 4px; }
    .cr-msg { padding: 12px 14px; border-radius: 12px; font-weight: 600; } .cr-msg.err { background: #FEE2E2; color: #991B1B; } .cr-msg.ok { background: #DCFCE7; color: #166534; }
    .cr-state { display: flex; gap: 16px; align-items: flex-start; } .cr-state i.ic { width: 54px; height: 54px; border-radius: 16px; display: grid; place-items: center; font-size: 22px; color: #fff; flex: none; }
    .cr-state h3 { margin: 0 0 6px; font-size: 20px; color: #08224A; } .cr-state p { margin: 0 0 10px; color: #475569; line-height: 1.6; }
    .cr-btn.blue { background: #00B4E6; color: #fff; } .cr-btn.blue:hover { background: #0099C4; }
    .cr-btn[disabled] { opacity: .6; cursor: wait; }
</style>

<div class="cr">
    <section class="cr-hero">
        <span class="cr-kick"><i class="fas fa-photo-film"></i> সাবস্ক্রাইবারদের জন্য বিশেষ সুযোগ</span>
        <h1>Mashter Moshai – Educational Content Creator Program</h1>
        <p>Share your knowledge, showcase your expertise and inspire learners through Mashter Moshai! Subscribers from any academic or professional subject can participate in this program by creating regular educational content.</p>
        <div class="cr-money"><i class="fas fa-gift" style="font-size:26px"></i><div><b>Up to ৳30,000</b><span>special payment after 6 months<br>+ Surprise Gifts</span></div></div>
        <div class="cr-cta">
            <a class="cr-btn pri" href="#apply"><i class="fas fa-pen-to-square"></i> আবেদন করুন</a>
            <?php if (!$sub): ?><a class="cr-btn gh" href="/Package"><i class="fas fa-tags"></i> প্যাকেজ দেখুন</a><?php endif; ?>
        </div>
    </section>

    <h2>Weekly Content Requirements</h2>
    <div class="cr-grid">
        <div class="cr-card"><i class="ic fas fa-mobile-screen" style="background:#F59E0B"></i><h3>1. Daily Reels</h3><ul class="cr-ul"><li>1 educational reel every day.</li><li>Any subject or study-related topic.</li><li>Short, informative and engaging content.</li></ul></div>
        <div class="cr-card"><i class="ic fas fa-tower-broadcast" style="background:#E5392B"></i><h3>2. Live Classes</h3><ul class="cr-ul"><li>3 live classes per week.</li><li>Classes can be conducted on any subject according to your expertise.</li></ul></div>
        <div class="cr-card"><i class="ic fas fa-circle-play" style="background:#7C3AED"></i><h3>3. Recorded Classes</h3><ul class="cr-ul"><li>4 recorded classes per week.</li><li>Any subject, academic topic or skill-based lesson.</li></ul></div>
    </div>

    <h2>Special Rewards &amp; Benefits</h2>
    <div class="cr-rew">
        <div class="cr-card"><i class="ic fas fa-gift" style="background:#16A34A"></i><div><h3>Surprise Gifts</h3><p>Surprise gifts for consistent and quality content contributions.</p></div></div>
        <div class="cr-card"><i class="ic fas fa-sack-dollar" style="background:#0A5FA8"></i><div><h3>Up to ৳30,000</h3><p>After 6 months of successful participation, creators will be eligible for a special payment of <b>up to ৳30,000</b>.</p></div></div>
        <div class="cr-card"><i class="ic fas fa-chart-line" style="background:#00B4E6"></i><div><h3>Performance Evaluation</h3><p>Performance will be evaluated based on consistency, content quality and audience engagement.</p></div></div>
    </div>

    <p class="cr-tag">Your Knowledge. Your Expertise. Your Opportunity!<small>Join Mashter Moshai and Grow as an Educator!</small></p>

    <h2 id="apply">আবেদন করুন</h2>
    <div class="cr-box">
        <?php if (!$logged): ?>
            <div class="cr-state"><i class="ic fas fa-right-to-bracket" style="background:#00B4E6"></i><div>
                <h3>আবেদন করতে লগইন করুন</h3><p>এই সুযোগ মাষ্টার মশাইয়ের সাবস্ক্রাইবারদের জন্য। লগইন করে এই পেজে ফিরে আসুন।</p>
                <a class="cr-btn blue" href="/Account/Login?returnUrl=<?= rawurlencode('/Creator#apply') ?>">লগইন করুন</a></div></div>
        <?php elseif ($app && $app->Status === 'Pending'): ?>
            <div class="cr-state"><i class="ic fas fa-hourglass-half" style="background:#F59E0B"></i><div>
                <h3>আপনার আবেদন যাচাইয়ের অপেক্ষায়</h3><p>বিষয়: <b><?= e($app->Subject) ?></b> · জমা: <?= e(date('d M Y', strtotime((string)$app->CreatedAt))) ?>। যাচাই হলে নোটিফিকেশনে জানানো হবে।</p></div></div>
        <?php elseif ($app && $app->Status === 'Approved'): ?>
            <div class="cr-state"><i class="ic fas fa-circle-check" style="background:#16A34A"></i><div>
                <h3>অভিনন্দন! আপনি এখন Content Creator</h3><p>নিয়মিত মানসম্মত কনটেন্ট বানাতে থাকুন। <?= $app->AdminNote ? e($app->AdminNote) : '' ?></p>
                <a class="cr-btn blue" href="/Feed"><i class="fas fa-plus"></i> Edu Feed এ পোস্ট করুন</a></div></div>
        <?php elseif (!$sub): ?>
            <div class="cr-state"><i class="ic fas fa-lock" style="background:#64748B"></i><div>
                <h3>এই সুযোগ শুধু সাবস্ক্রাইবারদের জন্য</h3><p>একটা প্যাকেজ নিলেই Content Creator হতে আবেদন করতে পারবেন।</p>
                <a class="cr-btn blue" href="/Package"><i class="fas fa-tags"></i> প্যাকেজ দেখুন</a></div></div>
        <?php endif; ?>

        <?php if ($canApply): ?>
            <?php if ($app && $app->Status === 'Rejected'): ?><div class="cr-msg err" style="margin-bottom:14px">আগের আবেদনটি গ্রহণ করা হয়নি<?= $app->AdminNote ? ': ' . e($app->AdminNote) : '' ?>। চাইলে আবার আবেদন করতে পারেন।</div><?php endif; ?>
            <form class="cr-f" id="crForm" novalidate>
                <?= csrf_field() ?>
                <div><label class="l" for="crSub">কোন বিষয়ে কনটেন্ট বানাবেন? *</label>
                    <input type="text" id="crSub" name="subject" maxlength="150" placeholder="যেমন: HSC Physics, Spoken English, Programming" required></div>
                <div><label class="l" for="crLink">আগের কোনো কাজের লিংক (ঐচ্ছিক)</label>
                    <input type="url" id="crLink" name="link" maxlength="300" placeholder="https://youtube.com/…">
                    <div class="hint">YouTube, Facebook বা অন্য কোথাও আগে কনটেন্ট বানিয়ে থাকলে দিন।</div></div>
                <div><label class="l" for="crAbout">নিজের সম্পর্কে লিখুন *</label>
                    <textarea id="crAbout" name="about" maxlength="1000" placeholder="আপনার পড়াশোনা, অভিজ্ঞতা আর কেন কনটেন্ট বানাতে চান — কয়েক লাইনে"></textarea></div>
                <div class="cr-rule"><b>প্রতি সপ্তাহে যা দিতে হবে:</b> প্রতিদিন ১টা রিল · সপ্তাহে ৩টা লাইভ ক্লাস · সপ্তাহে ৪টা রেকর্ডেড ক্লাস
                    <label class="cr-agree"><input type="checkbox" name="agree" value="1"> আমি এই নিয়ম মেনে নিয়মিত কনটেন্ট দিতে পারব</label></div>
                <div id="crMsg" hidden></div>
                <div><button type="submit" class="cr-btn blue" id="crBtn"><i class="fas fa-paper-plane"></i> আবেদন জমা দিন</button></div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php if ($canApply): ?>
<script>
(function () {
    var f = document.getElementById('crForm'), b = document.getElementById('crBtn'), m = document.getElementById('crMsg');
    f.addEventListener('submit', async function (e) {
        e.preventDefault(); b.disabled = true; m.hidden = true;
        var r; try { r = await (await fetch('/Creator/Apply', { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); }
        catch (x) { r = { success: false, message: 'সার্ভারে সমস্যা — একটু পরে আবার চেষ্টা করুন।' }; }
        m.hidden = false; m.className = 'cr-msg ' + (r.success ? 'ok' : 'err'); m.textContent = r.message || '';
        if (r.success) { f.querySelectorAll('input,select,textarea,button').forEach(function (x) { x.disabled = true; }); setTimeout(function () { location.reload(); }, 1600); }
        else b.disabled = false;
    });
})();
</script>
<?php endif; ?>
