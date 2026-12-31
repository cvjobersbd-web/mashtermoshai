<?php
/**
 * নিজের প্রোফাইলে Content Creator এর "Daily Reels" বক্স — ভিডিও টুকরায় টুকরায় আপলোড হয়, তারপর Edu Feed এ পোস্ট হয়।
 * @var int $uid
 */
if (!can_post_reel($uid)) return;
$rs = db()->ReelStats($uid);
?>
<style>
    .rb { background: #fff; border: 1px solid #E3E9F1; border-radius: 16px; padding: 18px; margin-bottom: 16px; box-shadow: 0 2px 12px rgba(15,27,45,.05); scroll-margin-top: 100px; }
    .rb-h { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
    .rb-h > i { width: 44px; height: 44px; border-radius: 12px; background: #F59E0B; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 19px; }
    .rb-h h3 { margin: 0; font-size: 18px; color: #08224A; } .rb-h p { margin: 2px 0 0; font-size: 13.5px; color: #64748B; }
    .rb-day { margin-left: auto; font-size: 13px; font-weight: 700; padding: 5px 12px; border-radius: 999px; background: #FEF3C7; color: #92400E; } .rb-day.ok { background: #DCFCE7; color: #166534; }
    .rb-drop { display: flex; flex-direction: column; align-items: center; gap: 5px; margin: 14px 0 0; padding: 22px 14px; border: 2px dashed #BFD7EA; border-radius: 14px; background: #F8FBFE; cursor: pointer; text-align: center; color: #08224A; font-weight: 700; }
    .rb-drop:hover, .rb-drop.over { border-color: #00B4E6; background: #EEF9FE; } .rb-drop i { font-size: 26px; color: #00B4E6; } .rb-drop small { font-weight: 500; color: #64748B; }
    .rb-drop:focus-within { outline: 2px solid #00B4E6; outline-offset: 2px; }
    .rb-drop input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .rb-f { margin-top: 14px; display: grid; gap: 10px; } .rb-f[hidden], .rb [hidden] { display: none !important; }
    .rb-f video { width: 100%; max-height: 320px; border-radius: 12px; background: #000; }
    .rb-f input, .rb-f textarea { width: 100%; box-sizing: border-box; border: 1px solid #DCE5EF; border-radius: 10px; padding: 10px 12px; font: inherit; font-size: 15px; color: #0F172A; } .rb-f textarea { min-height: 70px; resize: vertical; }
    .rb-bar { height: 10px; border-radius: 6px; background: #E2E8F0; overflow: hidden; } .rb-bar span { display: block; height: 100%; width: 0; background: linear-gradient(90deg, #1A6FD8, #02B8F5); transition: width .2s; }
    .rb-msg { font-size: 14px; color: #334155; } .rb-msg.err { color: #B91C1C; font-weight: 600; } .rb-msg.ok { color: #166534; font-weight: 600; }
    .rb-btns { display: flex; gap: 8px; flex-wrap: wrap; } .rb-btns button { border: 0; border-radius: 10px; padding: 11px 20px; font: inherit; font-weight: 700; cursor: pointer; }
    .rb-go { background: linear-gradient(135deg, #1A6FD8, #02B8F5); color: #fff; } .rb-go:disabled { opacity: .6; cursor: default; } .rb-x { background: #F1F5F9; color: #475569; }
    .rb-foot { margin: 12px 0 0; font-size: 13px; color: #64748B; }
    #rbLim.hit { color: #B91C1C; font-weight: 700; }
</style>
<div class="rb" id="reel">
    <div class="rb-h"><i class="fas fa-mobile-screen"></i>
        <div><h3>Daily Reels</h3><p>প্রতিদিন ১টা শিক্ষামূলক রিল · যেকোনো বিষয় · ছোট, তথ্যপূর্ণ আর আকর্ষণীয়</p></div>
        <span class="rb-day<?= $rs['today'] ? ' ok' : '' ?>"><?= $rs['today'] ? '✓ আজকের রিল দিয়েছেন' : 'আজকের রিল বাকি' ?> · ৭ দিনে <?= bn_num($rs['days']) ?>/৭</span>
    </div>
    <label class="rb-drop" id="rbDrop"><i class="fas fa-cloud-arrow-up"></i>ভিডিও বেছে নিন<small>MP4 বা MOV · <span id="rbLim">সর্বোচ্চ ১০ মিনিট</span> · কোনো লিংক লাগবে না</small>
        <input type="file" id="rbFile" accept="video/mp4,video/quicktime,.mp4,.mov,.m4v"></label>
    <form class="rb-f" id="rbForm" hidden autocomplete="off">
        <?= csrf_field() ?>
        <video id="rbPrev" controls muted playsinline></video>
        <input name="subject" maxlength="60" placeholder="বিষয় — যেমন: Physics, English" aria-label="বিষয়">
        <textarea name="content" maxlength="5000" placeholder="রিলে কী শেখালেন? কয়েক শব্দে লিখুন (ঐচ্ছিক)" aria-label="বর্ণনা"></textarea>
        <div class="rb-bar" id="rbBar" hidden><span></span></div>
        <div class="rb-btns"><button type="submit" class="rb-go" id="rbGo"><i class="fas fa-paper-plane"></i> রিল পোস্ট করুন</button><button type="button" class="rb-x" id="rbX">বাতিল</button></div>
    </form>
    <div class="rb-msg" id="rbMsg" role="status" style="margin-top:10px" hidden></div>
    <p class="rb-foot">রিল <?= is_admin() || is_instructor($uid) ? 'সরাসরি' : 'অ্যাডমিন Approve করলে' ?> <a href="/Feed">Edu Feed</a> এ দেখাবে · <a href="/Feed?tab=mine">আমার রিলগুলো দেখুন</a></p>
</div>
<script>
(function () {
    var $ = function (i) { return document.getElementById(i); };
    var inp = $('rbFile'), drop = $('rbDrop'), form = $('rbForm'), prev = $('rbPrev'), bar = $('rbBar'), go = $('rbGo'), msg = $('rbMsg');
    var MAX = <?= REEL_MAX_SIZE ?>, CHUNK = <?= REEL_CHUNK ?>, file = null, url = '', busy = false, stop = false, xhr = null, id = '', poster = null;
    function say(t, c) { msg.hidden = !t; msg.textContent = t || ''; msg.className = 'rb-msg ' + (c || ''); }
    function reset() { file = null; id = ''; poster = null; if (url) URL.revokeObjectURL(url); url = ''; prev.removeAttribute('src'); prev.load(); form.reset(); form.hidden = true; drop.hidden = false; bar.hidden = true; inp.value = ''; }
    function pick(f) {
        if (!f || busy) return;
        if (!/\.(mp4|mov|m4v)$/i.test(f.name) && !/^video\/(mp4|quicktime)$/.test(f.type)) return say('শুধু MP4 বা MOV ভিডিও দেওয়া যাবে।', 'err');
        if (f.size > MAX) return say('ভিডিও ১ GB এর বেশি বড়।', 'err');
        reset(); file = f; url = URL.createObjectURL(f); prev.src = url; drop.hidden = true; form.hidden = false; say('');
    }
    prev.addEventListener('loadedmetadata', function () {
        if (!file || busy) return;
        if (isFinite(prev.duration) && prev.duration > <?= REEL_MAX_SECONDS ?>) { reset(); $('rbLim').classList.add('hit'); setTimeout(function () { $('rbLim').classList.remove('hit'); }, 5000); return; }
        prev.currentTime = Math.min(1, prev.duration / 2 || 0);
    });
    // ভিডিওর একটা দৃশ্য থেকে কভার ছবি
    prev.addEventListener('seeked', function () {
        if (!file || poster || !prev.videoWidth) return;
        var c = document.createElement('canvas'), k = Math.min(1, 720 / prev.videoWidth);
        c.width = Math.round(prev.videoWidth * k); c.height = Math.round(prev.videoHeight * k);
        try { c.getContext('2d').drawImage(prev, 0, 0, c.width, c.height); c.toBlob(function (b) { poster = b; }, 'image/jpeg', .8); } catch (e) { }
    });
    inp.addEventListener('change', function () { pick(inp.files[0]); });
    ['dragover', 'dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.toggle('over', n === 'dragover'); if (n === 'drop') pick(e.dataTransfer.files[0]); }); });
    $('rbX').addEventListener('click', function () { stop = true; if (xhr) xhr.abort(); reset(); say(''); });
    window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });

    function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
    // একটা টুকরা পাঠানো (off ছাড়া: কত বাইট এসেছে জানা) — নেট সমস্যায় status 0
    function send(off) {
        return new Promise(function (ok) {
            var fd = new FormData(), x = xhr = new XMLHttpRequest(); x.open('POST', '/Feed/ReelChunk'); x.timeout = 300000;
            x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            fd.append('__RequestVerificationToken', form.querySelector('[name=__RequestVerificationToken]').value); fd.append('id', id);
            if (off !== undefined) {
                fd.append('off', off); fd.append('chunk', file.slice(off, off + CHUNK), 'c.bin');
                x.upload.onprogress = function (e) { if (!stop) show(Math.min(file.size, off + e.loaded)); };
            }
            x.onloadend = function () { var j = null; try { j = JSON.parse(x.responseText); } catch (e) { } ok(x.status === 200 && j ? j : { net: true }); };
            x.send(fd);
        });
    }
    async function site(path, data) {
        var fd = new FormData(form); for (var k in data) fd.append(k, data[k]);
        try { return await (await fetch(path, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json(); }
        catch (e) { return { success: false, net: true, message: 'নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।' }; }
    }
    function show(n) { var p = Math.min(100, Math.floor(n / file.size * 100)); bar.firstElementChild.style.width = p + '%'; say('আপলোড হচ্ছে… ' + p + '% (' + (n / 1048576).toFixed(0) + ' / ' + (file.size / 1048576).toFixed(0) + ' MB) — পেজ বন্ধ করবেন না'); }

    async function upload() {
        var r = await send(), off = r.have || 0, bad = 0;
        while (off < file.size) {
            if (stop) return '';
            r = await send(off);
            if (stop) return '';
            if (r.success && r.have > off) { off = r.have; bad = 0; show(off); continue; }
            if (r.gone) id = '';
            if (!r.net && !r.success) return r.message || 'আপলোড হয়নি — আবার চেষ্টা করুন।';
            if (++bad > 8) return 'নেট সংযোগ বারবার কেটে যাচ্ছে — "রিল পোস্ট করুন" চাপলে যেখানে থেমেছে সেখান থেকে শুরু হবে।';
            say('নেট সমস্যা — আবার চেষ্টা হচ্ছে…'); await wait(Math.min(15000, 1000 * Math.pow(2, bad)));
            r = await send(); if (r.success) off = r.have;
        }
        return '';
    }
    form.addEventListener('submit', async function (e) {
        e.preventDefault(); if (busy || !file) return;
        busy = true; stop = false; go.disabled = true; bar.hidden = false; say('শুরু হচ্ছে…');
        var err = '', r;
        if (!id) { r = await site('/Feed/ReelStart', { size: file.size }); if (r.success) id = r.id; else err = r.message || 'শুরু করা যায়নি।'; }
        if (!err && !stop) err = await upload();
        if (!err && !stop) {
            say('পোস্ট করা হচ্ছে…');
            r = await site('/Feed/Create', poster ? { reel: id, poster: poster } : { reel: id });
            if (r.success) { reset(); say(r.message, 'ok'); } else { err = r.message || 'পোস্ট করা যায়নি।'; if (r.message && !r.net) id = ''; }
        }
        busy = false; go.disabled = false;
        if (stop) say(''); else if (err) say(err, 'err');
    });
})();
</script>
