<?php
/**
 * নিজের প্রোফাইলে Content Creator এর "Live Classes" কার্ড — লাইভ কোর্সের আবেদন আর সপ্তাহের হিসাব (Creator/Live)।
 * @var int $uid
 */
if (!can_post_reel($uid)) return;
try { $lw = db()->CreatorLiveWeek($uid); } catch (Throwable $e) { error_log('[creator live box] ' . $e->getMessage()); return; }
?>
<div class="rb" id="live">
    <div class="rb-h"><i class="fas fa-tower-broadcast" style="background:#E5392B"></i>
        <div><h3>Live Classes</h3><p>সপ্তাহে ৩টা লাইভ ক্লাস · যে বিষয়ে আপনি ভালো</p></div>
        <span class="rb-day<?= $lw >= 3 ? ' ok' : '' ?>">৭ দিনে <?= e(bn_num($lw)) ?>/৩</span>
    </div>
    <p style="margin:14px 0 0;"><a href="/Creator/Live" style="display:inline-flex;gap:8px;align-items:center;background:#E5392B;color:#fff;font-weight:700;border-radius:10px;padding:11px 20px;text-decoration:none;"><i class="fas fa-chalkboard-user"></i> লাইভ কোর্সের আবেদন ও ক্লাস</a></p>
</div>
