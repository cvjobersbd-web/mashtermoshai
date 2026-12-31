<?php
/**
 * বিশেষ দিনের পপআপ — নতুন বছর: ১ জানুয়ারি ২০২৭, রাত ১২টা থেকে রাত ১১:৫৯ পর্যন্ত (বাংলাদেশ সময়)।
 * সময় পার হলে নিজে থেকেই আর দেখায় না। একই ব্রাউজারে একবার বন্ধ করলে সেদিন আর আসে না।
 */
$__tz = new DateTimeZone('Asia/Dhaka');
$__now = new DateTime('now', $__tz);
if ($__now < new DateTime('2027-01-01 00:00:00', $__tz) || $__now > new DateTime('2027-01-01 23:59:59', $__tz)) return;
?>
<div class="mm-dpop" id="mmDayPop" role="dialog" aria-modal="true" aria-label="<?= e(t('নতুন বছরের শুভেচ্ছা', 'Happy New Year')) ?>" hidden>
    <div class="mm-dpop-box">
        <button type="button" class="mm-dpop-x" aria-label="<?= e(t('বন্ধ করুন', 'Close')) ?>">&times;</button>
        <img src="/Home/DayPopupImg?v=ny2027" width="1080" height="1080" alt="<?= e(t('পুরোনোটা মুছে নতুন করে লিখি — মাষ্টার মশাই পরিবারের পক্ষ থেকে নতুন বছর ২০২৭ এর শুভেচ্ছা', 'Happy New Year 2027 from the Mashter Moshai family')) ?>">
    </div>
</div>
<style>
    .mm-dpop { position: fixed; inset: 0; z-index: 100000; display: grid; place-items: center; padding: 16px; background: rgba(2, 12, 30, .72); }
    .mm-dpop[hidden] { display: none; }
    .mm-dpop-box { position: relative; width: min(520px, 100%, 82vh); animation: mmDpIn .35s cubic-bezier(.22,1,.36,1); }
    .mm-dpop-box img { display: block; width: 100%; height: auto; border-radius: 16px; box-shadow: 0 24px 60px rgba(0,0,0,.45); }
    .mm-dpop-x { position: absolute; top: -14px; right: -14px; width: 40px; height: 40px; border-radius: 50%; border: 0; background: #fff; color: #08224A;
        font-size: 26px; line-height: 1; font-weight: 700; cursor: pointer; box-shadow: 0 6px 18px rgba(0,0,0,.3); display: grid; place-items: center; }
    @media (max-width: 480px) { .mm-dpop-x { top: -10px; right: -6px; width: 36px; height: 36px; } }
    @keyframes mmDpIn { from { opacity: 0; transform: scale(.92); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .mm-dpop-box { animation: none; } }
</style>
<script>
(function () {
    var K = 'mm_daypop_newyear2027', pop = document.getElementById('mmDayPop');
    try { if (localStorage.getItem(K)) return; } catch (e) {}
    var close = function () { pop.hidden = true; document.removeEventListener('keydown', esc); try { localStorage.setItem(K, '1'); } catch (e) {} };
    var esc = function (e) { if (e.key === 'Escape') close(); };
    pop.querySelector('.mm-dpop-x').addEventListener('click', close);
    pop.addEventListener('click', function (e) { if (e.target === pop) close(); });
    document.addEventListener('keydown', esc);
    // ফোনে পেজ স্ক্রিনের চেয়ে চওড়া হলেও পপআপ স্ক্রিনের মাঝে থাকে
    var fit = function () { pop.style.right = 'auto'; pop.style.width = document.documentElement.clientWidth + 'px'; };
    window.addEventListener('resize', fit);
    setTimeout(function () { fit(); pop.hidden = false; pop.querySelector('.mm-dpop-x').focus(); }, 600);
})();
</script>
