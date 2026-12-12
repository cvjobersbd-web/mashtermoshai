<?php
/**
 * টিচারের বিস্তারিত তথ্যের ফর্ম (td[...]) — "Become a Tutor" আবেদন আর "Tutor Details এডিট" দুই জায়গায় একই।
 * এই তথ্যগুলো Tutor List → See (/Tutors/Profile/{id}) পেজে দেখায়।
 * @var array $d  Db::GetTeacherDetails() — খালি হলে নতুন
 */
$opts = tuition_options();
$dists = array_keys($opts['locations']);
$chk = function (string $name, array $list, array $sel, string $cls = '') {
    $out = '';
    foreach ($list as $v) {
        $on = in_array($v, $sel, true);
        $out .= '<label class="td-chip' . ($on ? ' on' : '') . $cls . '"><input type="checkbox" name="td[' . $name . '][]" value="' . e($v) . '"' . ($on ? ' checked' : '') . ' /> ' . e($v) . '</label>';
    }
    return $out;
};
$sel = function (string $name, array $list, string $cur, string $ph) {
    $o = '<select name="td[' . $name . ']" class="form-control"><option value="">' . e($ph) . '</option>';
    foreach ($list as $v) $o .= '<option value="' . e($v) . '"' . ($v === $cur ? ' selected' : '') . '>' . e($v) . '</option>';
    return $o . '</select>';
};
$req = '<span class="required-star">*</span>';
// SSC / HSC এর বোর্ড আর গ্রুপ — টাইপ না করে তালিকা থেকে বাছাই (আগের লেখা মান তালিকায় না থাকলেও রাখা হয়)
$eduBoards = ['Dhaka', 'Rajshahi', 'Cumilla', 'Jashore', 'Chattogram', 'Barishal', 'Sylhet', 'Dinajpur', 'Mymensingh', 'Madrasah', 'Technical', 'Cambridge / Edexcel (O/A Level)'];
$eduGroups = ['Science', 'Arts', 'Commerce'];
// HSC এর জায়গায় Diploma (SSC এর পর ৪ বছরের ডিপ্লোমা — কারিগরি বোর্ড, রেজাল্ট CGPA ৪ এর মধ্যে, গ্রুপের বদলে টেকনোলজি)
$hscTitles = ['HSC', 'A Level', 'Alim', 'Diploma'];
$dipGroups = ['Civil', 'Electrical', 'Mechanical', 'Computer', 'Electronics', 'Power', 'Architecture', 'Automobile', 'Chemical', 'Textile', 'Food',
    'Refrigeration & Air Conditioning', 'Telecommunication', 'Agriculture', 'Fisheries', 'Livestock', 'Medical Technology', 'Other'];
$isDip = (bool)preg_match('/diploma|ডিপ্লোমা/i', (string)$d['hscTitle']);
$eduSel = function (string $name, array $list, string $cur, string $ph) {
    $o = '<select name="td[' . $name . ']" class="form-select" style="min-width:130px;font-size:14px;color:#334155;"><option value="">' . e($ph) . '</option>';
    foreach ($list as $v) $o .= '<option value="' . e($v) . '"' . (strcasecmp($v, $cur) === 0 ? ' selected' : '') . '>' . e($v) . '</option>';
    if ($cur !== '' && !in_array(strtolower($cur), array_map('strtolower', $list), true)) $o .= '<option value="' . e($cur) . '" selected>' . e($cur) . '</option>';
    return $o . '</select>';
};
// আগে বাছাই করা কিন্তু তালিকায় নেই এমন বিষয় / ক্লাস (পুরোনো তথ্য) হারিয়ে না যায়
$classList = array_values(array_unique(array_merge($opts['classes'], $d['classes'])));
// মিডিয়াম অনুযায়ী বিষয়ের গ্রুপ — যে মিডিয়াম বাছাই করবে শুধু তার বিষয় দেখায়; সাধারণ (+ অ্যাডমিনের যোগ করা / আগের বাছাই করা অন্য বিষয়) সবসময়
$medList = array_values(array_unique(array_merge(Db::TD_MEDIUMS, $d['mediums'])));
$sGroups = td_subject_groups();
$inGroup = [];
foreach ($sGroups as $list) foreach ($list as $x) $inGroup[mb_strtolower($x)] = true;
$hons = [];   // অনার্স / মাস্টার্সের বিষয় (অনুষদ অনুযায়ী)
foreach (honours_subjects() as [$hn, $hl]) foreach ($hl as $x => $_) { $hons[] = $x; $inGroup[mb_strtolower($x)] = true; }
$sOther = $sGroups['common'];
foreach (array_merge($opts['subjects'], $d['subjects']) as $x) if (!isset($inGroup[mb_strtolower($x)])) { $sOther[] = $x; $inGroup[mb_strtolower($x)] = true; }
$selSub = array_map('mb_strtolower', $d['subjects']);
$medBn = ['Bangla Medium' => 'বাংলা মিডিয়ামের বিষয়', 'English Medium' => 'ইংলিশ মিডিয়ামের বিষয়', 'British Curriculum' => 'British Curriculum (O / A Level) এর বিষয়', 'Madrasa' => 'মাদ্রাসার বিষয়'];
$subChips = function (array $list) use ($selSub) {
    $o = '';
    foreach ($list as $v) {
        $on = in_array(mb_strtolower($v), $selSub, true);
        $o .= '<label class="td-chip' . ($on ? ' on' : '') . '"><input type="checkbox" name="td[subjects][]" value="' . e($v) . '"' . ($on ? ' checked' : '') . ' /> ' . e($v) . '</label>';
    }
    return $o;
};
?>
<style>
    .la-box { border: 1.5px solid #DCE7F0; border-radius: 14px; padding: 12px; background: #FBFDFF; }
    .la-tags { display: flex; flex-wrap: wrap; gap: 6px; min-height: 34px; align-items: center; padding-bottom: 10px; border-bottom: 1px dashed #E2E8F0; margin-bottom: 10px; }
    .la-tags .la-empty { color: #6B7280; font-size: 13px; font-style: normal; }
    .la-tags .la-tag ~ .la-empty { display: none; }
    .la-tag { display: inline-flex; align-items: center; gap: 6px; background: #00B5E0; color: #08224A; border-radius: 999px; padding: 5px 6px 5px 12px; font-size: 13px; font-weight: 600; }
    .la-tag button { border: none; background: rgba(255,255,255,.25); color: #fff; width: 20px; height: 20px; border-radius: 50%; font-size: 11px; line-height: 1; cursor: pointer; padding: 0; }
    .la-ctl { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px; }
    .la-chips { display: flex; flex-wrap: wrap; gap: 6px; max-height: 210px; overflow-y: auto; padding: 2px; }
    .la-chip { border: 1.5px solid #DCEFF7; background: #fff; color: #1E293B; border-radius: 999px; padding: 6px 12px; font-size: 13px; font-weight: 600; cursor: pointer; }
    .la-chip small { color: #64748B; font-weight: 500; margin-left: 3px; }
    .la-chip.on { background: #E0F7FF; border-color: #00B5E0; color: #075985; }
    .la-chip.on::before { content: '✓ '; }
    .la-add { display: flex; gap: 8px; margin-top: 10px; }
    .la-add input { flex: 1; }
    .la-note { font-size: 12px; color: #64748B; margin-top: 8px; }
    @media (max-width: 576px) { .la-ctl { grid-template-columns: 1fr; } }
    .td-sec { margin-bottom: 26px; padding-bottom: 22px; border-bottom: 2px solid #F1F7FC; }
    .td-sec:last-of-type { border-bottom: none; }
    .td-sec h4 { font-size: 17px; font-weight: 700; color: #08224A; margin: 0 0 4px; display: flex; align-items: center; gap: 9px; }
    .td-sec h4 i { color: #0277B6; }
    .td-sec .hint { font-size: 12.5px; color: #64748B; margin: 0 0 14px; }
    .td-sec label.form-label { font-weight: 600; font-size: 13.5px; color: #334155; margin-bottom: 5px; }
    .td-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .td-chips.scroll { max-height: 210px; overflow-y: auto; padding: 4px; border: 1px solid #E5ECF3; border-radius: 10px; }
    .td-chip { display: inline-flex; align-items: center; gap: 6px; border: 1.5px solid #DCE5EF; border-radius: 999px; padding: 6px 13px; font-size: 13px; cursor: pointer; margin: 0; user-select: none; background: #fff; color: #334155; }
    .td-chip input { width: 14px; height: 14px; accent-color: #00CFFF; margin: 0; }
    .td-chip.on { border-color: #00CFFF; background: #E6F9FF; color: #0369A1; font-weight: 600; }
    .td-edu { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
    .td-edu th { font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; padding: 0 6px; white-space: nowrap; }
    .td-edu td { padding: 0 4px; vertical-align: middle; }
    .td-edu td:first-child { font-weight: 700; font-size: 13px; color: #08224A; white-space: nowrap; padding-right: 10px; }
    .td-edu input { font-size: 13px; padding: 7px 9px; }
    .td-edu tr.edu-off td { opacity: .45; } .td-edu .edu-na { display: none; font-weight: 600; color: #6B7280; font-size: 11px; margin-left: 6px; }
    .td-edu tr.edu-off .edu-na { display: inline; }
    .td-subs { border: 1px solid #E5ECF3; border-radius: 12px; padding: 10px 12px; max-height: 420px; overflow-y: auto; }
    .td-subs-hint { font-size: 12.5px; color: #64748B; margin: 0 0 8px; }
    .td-sg + .td-sg { margin-top: 12px; padding-top: 10px; border-top: 1px dashed #E2E8F0; }
    .td-sg-h { font-size: 12.5px; font-weight: 700; color: #0369A1; margin-bottom: 7px; }
    .td-sg[hidden] { display: none; }
    .td-dob { display: grid; grid-template-columns: 70px 84px 1fr; gap: 6px; }
    .td-dob .form-select { padding-right: 22px; background-position: right 6px center; }
    .td-private { font-size: 12.5px; color: #92400E; background: #FEF3C7; border-radius: 8px; padding: 8px 12px; margin-bottom: 12px; }
    @media (max-width: 760px) {
        .td-edu, .td-edu tbody, .td-edu tr, .td-edu td { display: block; width: 100%; }
        .td-edu thead { display: none; }
        .td-edu tr { border: 1px solid #E5ECF3; border-radius: 10px; padding: 10px; margin-bottom: 10px; }
        .td-edu td { padding: 3px 0; }
        .td-edu td[data-l]::before { content: attr(data-l); display: block; font-size: 11.5px; color: #64748B; font-weight: 600; }
    }
</style>

<div class="td-sec">
    <h4><i class="fas fa-user-pen"></i> নিজের সম্পর্কে (Preface)</h4>
    <p class="hint">স্টুডেন্ট আর অভিভাবকরা আপনার ডিটেইলস পেজে এগুলো প্রথমে দেখবে।</p>
    <div class="mb-3"><label class="form-label">Preface — নিজের পরিচয় ও কেন আপনাকে নেবে <span style="color:#6B7280;font-weight:400;">(ঐচ্ছিক)</span></label><textarea name="td[preface]" class="form-control" rows="5" maxlength="3000" placeholder="যেমন: আমি ঢাকা বিশ্ববিদ্যালয়ে পদার্থবিজ্ঞানে পড়ছি। ধৈর্য নিয়ে বেসিক থেকে বুঝিয়ে পড়াই, নিয়মিত পরীক্ষা নিই..."><?= e(td_preface($d)) ?></textarea></div>
    <div><label class="form-label">Tuition Job Experience — পড়ানোর অভিজ্ঞতা</label><textarea name="td[tuitionExperience]" class="form-control" rows="3" maxlength="1500" placeholder="কোন ক্লাস, কত বছর, কেমন ফলাফল..."><?= e($d['tuitionExperience']) ?></textarea></div>
</div>

<div class="td-sec">
    <h4><i class="fas fa-building-columns"></i> বর্তমান প্রতিষ্ঠান</h4>
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">University / College <?= $req ?></label><input name="td[university]" class="form-control" maxlength="150" value="<?= e($d['university']) ?>" required placeholder="যেমন: University of Dhaka" /></div>
        <div class="col-md-6 mb-3"><label class="form-label">Department</label><input name="td[department]" class="form-control" maxlength="120" value="<?= e($d['department']) ?>" placeholder="যেমন: Computer Science & Engineering" /></div>
    </div>
</div>

<div class="td-sec">
    <h4><i class="fas fa-chalkboard-user"></i> Tutoring Information</h4>
    <div class="row">
        <div class="col-md-4 mb-3"><label class="form-label">Living Country</label><input name="td[livingCountry]" class="form-control" maxlength="60" value="<?= e($d['livingCountry'] !== '' ? $d['livingCountry'] : 'Bangladesh') ?>" /></div>
<?php
        // জেলা আর এলাকা — টাইপ না করে তালিকা থেকে বাছাই (৬৪ জেলা, শহরের এলাকা + সব উপজেলা)
        $bdD = bd_districts();
        $curCity = bd_match_district((string)$d['livingCity']);
        $areaMap = [];
        foreach ($bdD as $x) $areaMap[$x] = array_map(fn($a) => [$a['v'], $a['bn']], bd_district_areas($x));
        $dLabel = fn($x) => $x . (bd_district_bn($x) !== '' ? ' — ' . bd_district_bn($x) : '');
        ?>
        <div class="col-md-4 mb-3"><label class="form-label">Living City (জেলা) <?= $req ?></label>
            <select name="td[livingCity]" id="tdCity" class="form-select" required>
                <option value="">— জেলা বাছাই করুন —</option>
                <?php foreach ($bdD as $x): ?><option value="<?= e($x) ?>"<?= $x === $curCity ? ' selected' : '' ?>><?= e($dLabel($x)) ?></option><?php endforeach; ?>
                <?php if ($curCity === '' && trim($d['livingCity']) !== ''): ?><option value="<?= e($d['livingCity']) ?>" selected><?= e($d['livingCity']) ?></option><?php endif; ?>
            </select></div>
        <div class="col-md-4 mb-3"><label class="form-label">Living Location (এলাকা)</label>
            <select id="tdAreaSel" class="form-select"><option value="">— আগে জেলা বাছাই করুন —</option></select>
            <input name="td[livingArea]" id="tdArea" class="form-control mt-2" maxlength="80" value="<?= e($d['livingArea']) ?>" placeholder="এলাকার নাম লিখুন" style="display:none;" /></div>
        <div class="col-12 mb-3"><label class="form-label">Preferred Tutoring Locations <span style="color:#6B7280; font-weight:400;">(যেসব এলাকায় পড়াতে পারবেন — একাধিক বাছাই করুন)</span></label>
            <div class="la-box" id="laBox">
                <div class="la-tags" id="laTags"><?php foreach ($d['preferredAreas'] as $pa): ?><span class="la-tag"><?= e($pa) ?><input type="hidden" name="td[preferredAreas][]" value="<?= e($pa) ?>" /><button type="button" aria-label="সরান">✕</button></span><?php endforeach; ?><em class="la-empty">এখনো কোনো এলাকা বাছাই করা হয়নি</em></div>
                <div class="la-ctl">
                    <select id="laDist" class="form-select"><?php foreach ($bdD as $x): ?><option value="<?= e($x) ?>"<?= $x === ($curCity ?: 'Dhaka') ? ' selected' : '' ?>><?= e($dLabel($x)) ?></option><?php endforeach; ?></select>
                    <input type="search" id="laFind" class="form-control" placeholder="এলাকা খুঁজুন..." autocomplete="off" />
                </div>
                <div class="la-chips" id="laChips"></div>
                <div class="la-add"><input type="text" id="laOwn" class="form-control" maxlength="60" placeholder="তালিকায় নেই? এলাকার নাম লিখুন" /><button type="button" id="laOwnBtn" class="btn btn-outline-secondary btn-sm">যোগ করুন</button></div>
                <div class="la-note">জেলা বদলে অন্য জেলার এলাকাও যোগ করা যায় · সর্বোচ্চ ৩০টা</div>
            </div></div>
        <script>window.TD_AREAS = <?= json_encode($areaMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    </div>
    <div class="mb-3"><label class="form-label d-block">Preferred Tutoring Category (Medium)</label><div class="td-chips" id="tdMeds"><?= $chk('mediums', $medList, $d['mediums']) ?></div></div>
    <div class="mb-3"><label class="form-label d-block">Preferred Classes & Courses <?= $req ?></label><div class="td-chips scroll"><?= $chk('classes', $classList, $d['classes']) ?></div></div>
    <div class="mb-3"><label class="form-label d-block">Preferred Subjects <?= $req ?></label>
        <div class="td-subs" id="tdSubs">
            <p class="td-subs-hint" id="tdSubHint"><i class="fas fa-circle-info"></i> উপরে Medium বাছাই করলে শুধু সেই মিডিয়ামের বিষয় দেখাবে।</p>
            <?php foreach (Db::TD_MEDIUMS as $m): if (empty($sGroups[$m])) continue; ?>
                <div class="td-sg" data-med="<?= e($m) ?>"><div class="td-sg-h"><?= e($medBn[$m] ?? $m) ?></div><div class="td-chips"><?= $subChips($sGroups[$m]) ?></div></div>
            <?php endforeach; ?>
            <div class="td-sg" data-uni="1"><div class="td-sg-h">অনার্স / মাস্টার্সের বিষয় <span style="font-weight:500;color:#64748B;">— Classes এ University (Honours) / Masters / Diploma বাছাই করলে দেখাবে</span></div><div class="td-chips"><?= $subChips($hons) ?></div></div>
            <div class="td-sg" data-med=""><div class="td-sg-h">সাধারণ / অন্যান্য</div><div class="td-chips"><?= $subChips($sOther) ?></div></div>
        </div></div>
    <div class="mb-3"><label class="form-label d-block">Preferred Tutoring Method <?= $req ?></label><div class="td-chips"><?= $chk('methods', Db::TD_METHODS, $d['methods']) ?></div></div>
    <div class="mb-3"><label class="form-label d-block">Availability Days <?= $req ?></label><div class="td-chips"><?= $chk('days', Db::TD_DAYS, $d['days']) ?></div></div>
    <div class="row">
        <div class="col-6 col-md-3 mb-3"><label class="form-label">Available From</label><input type="time" name="td[timeFrom]" class="form-control" value="<?= e($d['timeFrom']) ?>" /></div>
        <div class="col-6 col-md-3 mb-3"><label class="form-label">Available To</label><input type="time" name="td[timeTo]" class="form-control" value="<?= e($d['timeTo']) ?>" /></div>
        <div class="col-6 col-md-3 mb-3"><label class="form-label">Tutoring Experience <?= $req ?></label><?= $sel('experienceYears', ['Fresher', '1 Year', '2 Years', '3 Years', '4 Years', '5 Years', '6-10 Years', '10+ Years'], $d['experienceYears'], 'বাছাই করুন') ?></div>
        <div class="col-6 col-md-3 mb-3"><label class="form-label">Expected Salary (৳/মাস) <?= $req ?></label><input name="td[expectedSalary]" class="form-control" inputmode="numeric" maxlength="20" value="<?= e($d['expectedSalary']) ?>" required placeholder="যেমন: 5000" /></div>
    </div>
</div>

<div class="td-sec">
    <h4><i class="fas fa-graduation-cap"></i> Educational Information</h4>
    <p class="hint"><b>বাধ্যতামূলক</b> — SSC থেকে শুরু করে যতটুকু পড়েছেন। এখনো শেষ না হলে সালের ঘরে <b>Running</b> দিন: SSC পড়ছেন → SSC তে Running · HSC পড়ছেন → SSC এর রেজাল্ট + HSC তে Running · SSC এর পর ডিপ্লোমা পড়েছেন / পড়ছেন → দ্বিতীয় সারিতে Exam Title এ <b>Diploma</b> বাছাই করুন · অনার্স / ডিগ্রি / ডিপ্লোমা পড়ছেন → SSC, HSC এর রেজাল্ট + Graduation এ Running (বা কত বর্ষ)। Graduation আর Masters ঐচ্ছিক — না থাকলে খালি রাখুন।</p>
    <div style="overflow-x:auto;">
        <table class="td-edu">
            <thead><tr><th></th><th>Exam Title</th><th>Institute</th><th>Board</th><th>Group</th><th>Year</th><th>GPA</th></tr></thead>
            <tbody>
                <?php foreach (['ssc' => ['SSC / O Level / Dakhil', 'SSC'], 'hsc' => ['HSC / A Level / Alim / Diploma', 'HSC']] as $k => [$lbl, $ph]): $dip = $k === 'hsc' && $isDip; ?>
                    <tr data-edu="<?= $k ?>">
                        <td><?= e($lbl) ?><?= $k !== 'post' ? ' <span style="color:#e74c3c">*</span>' : '' ?><small class="edu-na">প্রযোজ্য নয়</small></td>
                        <td data-l="Exam Title"><?php if ($k === 'hsc'): ?><?= str_replace('<select ', '<select id="tdHscTitle" ', $eduSel('hscTitle', $hscTitles, (string)$d['hscTitle'], '— বাছাই —')) ?><?php else: ?><input name="td[<?= $k ?>Title]" class="form-control" maxlength="40" value="<?= e($d[$k . 'Title']) ?>" placeholder="<?= $ph ?>" /><?php endif; ?></td>
                        <td data-l="Institute"><input name="td[<?= $k ?>Institute]" class="form-control" maxlength="150" value="<?= e($d[$k . 'Institute']) ?>" /></td>
                        <td data-l="Board"><?= $eduSel($k . 'Board', $eduBoards, (string)$d[$k . 'Board'], '— বোর্ড —') ?></td>
                        <td data-l="<?= $dip ? 'Technology' : 'Group' ?>"><?= $eduSel($k . 'Group', $dip ? $dipGroups : $eduGroups, (string)$d[$k . 'Group'], $dip ? '— টেকনোলজি —' : '— গ্রুপ —') ?></td>
                        <td data-l="Year"><?php $yv = (string)$d[$k . 'Year']; $run = strcasecmp($yv, 'Running') === 0; ?>
                            <select name="td[<?= $k ?>Year]" class="form-select td-year" data-res="td[<?= $k ?>Result]" data-study="0" style="width:140px;font-size:14px;color:#334155;">
                                <option value="">— সাল —</option>
                                <option value="Running"<?= $run ? ' selected' : '' ?>>Running (পড়ছি)</option>
                                <?php for ($y = (int)date('Y') + 1; $y >= 1975; $y--): ?><option<?= $yv === (string)$y ? ' selected' : '' ?>><?= $y ?></option><?php endfor; ?>
                                <?php if ($yv !== '' && !$run && !ctype_digit($yv)): ?><option selected><?= e($yv) ?></option><?php endif; ?>
                            </select></td>
                        <td data-l="GPA"><input name="td[<?= $k ?>Result]" class="form-control" maxlength="10" inputmode="decimal" value="<?= e($run ? '' : $d[$k . 'Result']) ?>" placeholder="<?= $run ? 'Running' : ($dip ? '4.00' : '5.00') ?>" style="width:72px;"<?= $run ? ' disabled' : '' ?> /></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <table class="td-edu mt-2">
            <thead><tr><th></th><th>Exam Title</th><th>Institute</th><th>Study Type</th><th>Department</th><th>Year</th><th>CGPA</th></tr></thead>
            <tbody>
                <?php foreach (['grad' => ['Graduation / Diploma', 'BSc / BA / Diploma'], 'post' => ['Postgraduate / Masters', 'MSc / MA']] as $k => [$lbl, $ph]): ?>
                    <tr data-edu="<?= $k ?>">
                        <td><?= e($lbl) ?><small class="edu-na">প্রযোজ্য নয়</small></td>
                        <td data-l="Exam Title"><input name="td[<?= $k ?>Title]" class="form-control" maxlength="40" value="<?= e($d[$k . 'Title']) ?>" placeholder="<?= $ph ?>" /></td>
                        <td data-l="Institute"><input name="td[<?= $k ?>Institute]" class="form-control" maxlength="150" value="<?= e($d[$k . 'Institute']) ?>" /></td>
                        <td data-l="Study Type"><input name="td[<?= $k ?>StudyType]" class="form-control" maxlength="40" value="<?= e($d[$k . 'StudyType']) ?>" placeholder="Engineering" /></td>
                        <td data-l="Department"><input name="td[<?= $k ?>Department]" class="form-control" maxlength="120" value="<?= e($d[$k . 'Department']) ?>" /></td>
                        <td data-l="Year"><?php $gv = (string)$d[$k . 'Year']; $gOpts = ['Running' => 'Running (পড়ছি)', '1st Year' => '1st Year', '2nd Year' => '2nd Year', '3rd Year' => '3rd Year', '4th Year' => '4th Year', 'Final Year' => 'Final Year']; ?>
                            <select name="td[<?= $k ?>Year]" class="form-select td-year" data-res="td[<?= $k ?>Result]" data-study="1" style="width:140px;font-size:14px;color:#334155;">
                                <option value="">— সাল / বর্ষ —</option>
                                <optgroup label="এখনো পড়ছি"><?php foreach ($gOpts as $gk => $gl): ?><option value="<?= $gk ?>"<?= strcasecmp($gv, $gk) === 0 ? ' selected' : '' ?>><?= $gl ?></option><?php endforeach; ?></optgroup>
                                <optgroup label="পাস করেছি (সাল)"><?php for ($y = (int)date('Y') + 1; $y >= 1975; $y--): ?><option<?= $gv === (string)$y ? ' selected' : '' ?>><?= $y ?></option><?php endfor; ?></optgroup>
                                <?php if ($gv !== '' && !isset($gOpts[$gv]) && !ctype_digit($gv) && strcasecmp($gv, 'Running') !== 0): ?><option selected><?= e($gv) ?></option><?php endif; ?>
                            </select></td>
                        <td data-l="CGPA"><input name="td[<?= $k ?>Result]" class="form-control" maxlength="10" inputmode="decimal" value="<?= e($d[$k . 'Result']) ?>" placeholder="3.50" style="width:72px;" /></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <script>
        (function () {
            var ORDER = ['ssc', 'hsc', 'grad', 'post'];
            function row(k) { return document.querySelector('tr[data-edu="' + k + '"]'); }
            function state(k) {   // '' | running | passed
                var sel = row(k).querySelector('select.td-year'), v = sel.value;
                if (v === '') return '';
                if (v === 'Running' || (sel.dataset.study === '1' && !/^\d{4}$/.test(v))) return 'running';
                return 'passed';
            }
            function refresh() {
                var blocked = false;
                ORDER.forEach(function (k) {
                    var r = row(k); if (!r) return;
                    r.classList.toggle('edu-off', blocked);
                    r.querySelectorAll('input, select').forEach(function (x) { x.disabled = blocked; });
                    if (blocked) return;
                    var st = state(k), res = r.querySelector('input[name$="Result]"]');
                    res.disabled = st === 'running'; if (st === 'running') res.value = '';
                    res.placeholder = st === 'running' ? 'Running' : (k === 'grad' || k === 'post' ? '3.50' : (k === 'hsc' && isDip() ? '4.00' : '5.00'));
                    if (st !== 'passed') blocked = true;   // পড়া শেষ হয়নি / খালি → পরের ধাপ প্রযোজ্য নয়
                });
            }
            document.querySelectorAll('select.td-year').forEach(function (s) { s.addEventListener('change', refresh); });
            // Diploma: বোর্ড = Technical, গ্রুপের বদলে টেকনোলজি, রেজাল্ট CGPA ৪ এর মধ্যে
            var GRP = <?= json_encode($eduGroups) ?>, DIP = <?= json_encode($dipGroups) ?>, ttl = document.getElementById('tdHscTitle');
            function isDip() { return !!ttl && /diploma|ডিপ্লোমা/i.test(ttl.value); }
            function fillGroups() {
                var r = row('hsc'), g = r.querySelector('select[name="td[hscGroup]"]'), b = r.querySelector('select[name="td[hscBoard]"]');
                if (!g) return;
                var dip = isDip(), list = dip ? DIP : GRP, cur = g.value, keep = list.some(function (x) { return x.toLowerCase() === cur.toLowerCase(); });
                g.innerHTML = '';
                g.add(new Option(dip ? '— টেকনোলজি —' : '— গ্রুপ —', ''));
                list.forEach(function (x) { g.add(new Option(x, x, false, keep && x.toLowerCase() === cur.toLowerCase())); });
                g.closest('td').setAttribute('data-l', dip ? 'Technology' : 'Group');
                if (dip && b) b.value = 'Technical';
                refresh();
            }
            if (ttl) ttl.addEventListener('change', fillGroups);
            refresh();
        })();
        </script>
    </div>
</div>

<div class="td-sec">
    <h4><i class="fas fa-id-card"></i> Personal Information</h4>
    <div class="row">
        <div class="col-6 col-md-4 mb-3"><label class="form-label">Gender <?= $req ?></label><?= $sel('gender', ['Male', 'Female'], $d['gender'], 'বাছাই করুন') ?></div>
        <div class="col-6 col-md-4 mb-3"><label class="form-label">Blood Group</label><?= $sel('bloodGroup', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], $d['bloodGroup'], 'বাছাই করুন') ?></div>
        <div class="col-6 col-md-4 mb-3"><label class="form-label">Religion</label><?= $sel('religion', ['Islam', 'Hinduism', 'Christianity', 'Buddhism', 'Other'], $d['religion'], 'বাছাই করুন') ?></div>
        <div class="col-6 col-md-4 mb-3"><label class="form-label">Nationality</label><input name="td[nationality]" class="form-control" maxlength="40" value="<?= e($d['nationality'] !== '' ? $d['nationality'] : 'Bangladeshi') ?>" /></div>
        <?php [$dbY, $dbM, $dbD] = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string)$d['dob'], $dm) ? [$dm[1], (int)$dm[2], (int)$dm[3]] : ['', 0, 0]; ?>
        <div class="col-12 col-md-4 mb-3"><label class="form-label">Date of Birth <span style="color:#6B7280;font-weight:400;">(দিন / মাস / সাল)</span></label>
            <div class="td-dob">
                <select name="td[dobD]" class="form-select" aria-label="দিন"><option value="">দিন</option><?php for ($i = 1; $i <= 31; $i++): ?><option value="<?= $i ?>"<?= $i === $dbD ? ' selected' : '' ?>><?= $i ?></option><?php endfor; ?></select>
                <select name="td[dobM]" class="form-select" aria-label="মাস"><option value="">মাস</option><?php foreach (['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'] as $i => $mn): ?><option value="<?= $i + 1 ?>"<?= $i + 1 === $dbM ? ' selected' : '' ?>><?= $mn ?></option><?php endforeach; ?></select>
                <input name="td[dobY]" class="form-control" inputmode="numeric" maxlength="4" pattern="(19|20)[0-9]{2}" placeholder="সাল (যেমন 2001)" value="<?= e($dbY) ?>" aria-label="সাল" />
            </div></div>
    </div>
    <div class="td-private"><i class="fas fa-lock"></i> নিচের ঠিকানা শুধু আপনি আর অ্যাডমিন দেখতে পাবেন — অন্যরা ডিটেইলস পেজে দেখবে না।</div>
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Present Full Address</label><input name="td[presentAddress]" class="form-control" maxlength="250" value="<?= e($d['presentAddress']) ?>" /></div>
        <div class="col-md-6 mb-3"><label class="form-label">Permanent Full Address</label><input name="td[permanentAddress]" class="form-control" maxlength="250" value="<?= e($d['permanentAddress']) ?>" /></div>
    </div>
</div>

<script>
(function () {
    // ===== জেলা → নিজের এলাকা =====
    var A = window.TD_AREAS || {}, city = document.getElementById('tdCity'), aSel = document.getElementById('tdAreaSel'), aIn = document.getElementById('tdArea');
    if (city && aSel && aIn) {
        var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
        function fillArea(keep) {
            var list = A[city.value] || [], cur = keep ? aIn.value.trim() : '', found = false, h = '<option value="">— এলাকা বাছাই করুন —</option>';
            list.forEach(function (x) { var on = cur !== '' && x[0].toLowerCase() === cur.toLowerCase(); if (on) found = true; h += '<option value="' + esc(x[0]) + '"' + (on ? ' selected' : '') + '>' + esc(x[0]) + (x[1] ? ' (' + esc(x[1]) + ')' : '') + '</option>'; });
            h += '<option value="__other"' + (cur !== '' && !found ? ' selected' : '') + '>অন্য এলাকা (নিজে লিখুন)</option>';
            aSel.innerHTML = city.value ? h : '<option value="">— আগে জেলা বাছাই করুন —</option>';
            aIn.style.display = cur !== '' && !found ? '' : 'none';
            if (!keep) aIn.value = '';
        }
        aSel.addEventListener('change', function () { if (aSel.value === '__other') { aIn.style.display = ''; aIn.value = ''; aIn.focus(); } else { aIn.style.display = 'none'; aIn.value = aSel.value; } });
        city.addEventListener('change', function () { fillArea(false); var ld = document.getElementById('laDist'); if (ld && A[city.value]) { ld.value = city.value; drawChips(); } });
        fillArea(true);
    }

    // ===== পড়াতে চাওয়া এলাকা — জেলা বাছাই করে চিপে চাপ =====
    var tags = document.getElementById('laTags'), dist = document.getElementById('laDist'), chips = document.getElementById('laChips'), find = document.getElementById('laFind');
    if (!tags || !dist) return;
    var MAX = 30;
    function chosen() { return Array.prototype.map.call(tags.querySelectorAll('input'), function (i) { return i.value; }); }
    function has(v) { return chosen().some(function (x) { return x.toLowerCase() === v.toLowerCase(); }); }
    function addTag(v) {
        v = v.trim(); if (!v || has(v)) return;
        if (chosen().length >= MAX) { alert('সর্বোচ্চ ' + MAX + 'টা এলাকা বাছাই করা যায়।'); return; }
        var s = document.createElement('span'); s.className = 'la-tag';
        s.appendChild(document.createTextNode(v));
        var h = document.createElement('input'); h.type = 'hidden'; h.name = 'td[preferredAreas][]'; h.value = v; s.appendChild(h);
        var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'সরান'); b.textContent = '✕'; s.appendChild(b);
        tags.insertBefore(s, tags.querySelector('.la-empty'));
    }
    function removeTag(v) { tags.querySelectorAll('.la-tag').forEach(function (t) { if (t.querySelector('input').value.toLowerCase() === v.toLowerCase()) t.remove(); }); }
    function drawChips() {
        var q = (find.value || '').trim().toLowerCase(), h = '';
        (A[dist.value] || []).forEach(function (x) {
            if (q && x[0].toLowerCase().indexOf(q) === -1 && (x[1] || '').indexOf(q) === -1) return;
            h += '<button type="button" class="la-chip' + (has(x[0]) ? ' on' : '') + '" data-v="' + esc(x[0]) + '">' + esc(x[0]) + (x[1] ? '<small>' + esc(x[1]) + '</small>' : '') + '</button>';
        });
        chips.innerHTML = h || '<span style="color:#6B7280;font-size:13px;">এই নামে কোনো এলাকা নেই — নিচে নিজে লিখে যোগ করুন</span>';
    }
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    chips.addEventListener('click', function (e) { var b = e.target.closest('.la-chip'); if (!b) return; var v = b.getAttribute('data-v'); if (has(v)) removeTag(v); else addTag(v); drawChips(); });
    tags.addEventListener('click', function (e) { var b = e.target.closest('.la-tag button'); if (!b) return; b.parentNode.remove(); drawChips(); });
    dist.addEventListener('change', function () { find.value = ''; drawChips(); });
    find.addEventListener('input', drawChips);
    var own = document.getElementById('laOwn');
    function addOwn() { var v = own.value.replace(/,/g, ' ').trim(); if (v) { addTag(v); own.value = ''; drawChips(); } }
    document.getElementById('laOwnBtn').addEventListener('click', addOwn);
    own.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addOwn(); } });
    drawChips();
})();
    // চিপ চেক করলে রং বদলায়
    document.querySelectorAll('.td-chip input').forEach(function (i) { i.addEventListener('change', function () { i.parentNode.classList.toggle('on', i.checked); }); });
    // ===== মিডিয়াম অনুযায়ী বিষয় =====
    (function () {
        var meds = document.getElementById('tdMeds'), box = document.getElementById('tdSubs');
        if (!meds || !box) return;
        var groups = box.querySelectorAll('.td-sg[data-med]:not([data-med=""])'), hint = document.getElementById('tdSubHint');
        function chosen() { return Array.prototype.filter.call(meds.querySelectorAll('input'), function (i) { return i.checked; }).map(function (i) { return i.value === 'English Version' ? 'Bangla Medium' : i.value; }); }
        function same(v) { return box.querySelectorAll('input[value="' + v.replace(/"/g, '\\"') + '"]'); }
        var uniG = box.querySelector('.td-sg[data-uni]'), UNI = ['University (Honours)', 'Masters', 'Diploma'];
        function uniOn() { return Array.prototype.some.call(document.querySelectorAll('input[name="td[classes][]"]'), function (i) { return i.checked && UNI.indexOf(i.value) !== -1; }); }
        function show() {
            var c = chosen();
            groups.forEach(function (g) { g.hidden = c.length > 0 && c.indexOf(g.dataset.med) === -1; });
            hint.hidden = c.length > 0;
            // অনার্স / মাস্টার্স: Classes এ University (Honours) / Masters / Diploma বাছাই করলে
            if (uniG) uniG.hidden = !uniOn();
        }
        document.querySelectorAll('input[name="td[classes][]"]').forEach(function (i) { i.addEventListener('change', show); });
        // একই বিষয় দুই মিডিয়ামে থাকলে একসাথে চেক / আনচেক
        box.addEventListener('change', function (e) {
            var i = e.target; if (!i.matches('input')) return;
            same(i.value).forEach(function (x) { x.checked = i.checked; x.parentNode.classList.toggle('on', i.checked); });
        });
        // মিডিয়াম বাদ দিলে শুধু ওই মিডিয়ামের বিষয়গুলো আনচেক (অন্য দেখানো গ্রুপেও থাকলে থাকে)
        meds.addEventListener('change', function () {
            var was = Array.prototype.map.call(groups, function (g) { return g.hidden; });
            show();
            groups.forEach(function (g, n) {
                if (was[n] || !g.hidden) return;   // এইমাত্র লুকানো গ্রুপ
                g.querySelectorAll('input:checked').forEach(function (i) {
                    var keep = Array.prototype.some.call(same(i.value), function (x) { return !x.closest('.td-sg').hidden; });
                    if (!keep) same(i.value).forEach(function (x) { x.checked = false; x.parentNode.classList.remove('on'); });
                });
            });
        });
        show();
    })();
</script>
