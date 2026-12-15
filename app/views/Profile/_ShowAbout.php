<?php
/**
 * প্রোফাইলের "My Profile" অংশ — প্রোফাইল এডিট পেজের সেকশনগুলো (দেখার জন্য)।
 * দরকার: $u, $isOwner, $isTeacher, $ti, $canPrivate, $Model
 */
$val = fn($v) => is_blank($v) ? '' : trim((string)$v);
$link = function ($v) { $v = trim((string)$v); return preg_match('#^https?://#i', $v) ? $v : ''; };
$about = [
    'basic' => ['Basic Information', 'fa-id-card', $val($u->FullName) !== '', [
        ['fa-user', 'Full Name', $val($u->FullName), false],
        ['fa-at', 'Username', '@' . $u->UserName, false],
        ['fa-user-tag', 'Account Type', $isTeacher ? 'Teacher' : role_label($u->Role ?? 'User', (int)$u->Id), false],
        ['fa-envelope', 'Email', $val($u->Email), true],
        ['fa-phone', 'Mobile Number', $val($u->MobileNumber), true],
    ]],
    'additional' => ['Additional Information', 'fa-circle-info', $val($u->Gender) !== '', [
        ['fa-venus-mars', 'Gender', $val($u->Gender), false],
        ['fa-cake-candles', 'Age Range', $val($u->AgeRange), false],
        ['fa-laptop', 'Primary Device', $val($u->PrimaryDeviceType), false],
        ['fa-briefcase', 'Years of Experience', $val($u->YearsOfExperience), false],
        ['fa-city', 'Area Type', $val($u->AreaType), false],
    ]],
    'address' => ['Address', 'fa-location-dot', $val($u->Country) !== '', [
        ['fa-earth-asia', 'Country', $val($u->Country), false],
        ['fa-house', 'Present Address', $val($u->StreetAddress), true],
        ['fa-map-location-dot', 'Permanent Address', $val($u->PermanentAddress), true],
    ]],
    'education' => ['Education', 'fa-graduation-cap', $val($u->EducationLevel) !== '', [
        ['fa-graduation-cap', 'Education Level', $val($u->EducationLevel), false],
        ['fa-book-open-reader', 'Currently Studying', $val($u->CurrentStudyStatus), false],
        ['fa-certificate', 'Degree / Exam', $val($u->ExamDegreeTitle), false],
        ['fa-building-columns', 'Institution', $val($u->InstitutionName), false],
        ['fa-calendar-check', 'Passing Year', $val($u->PassingYear), false],
        ['fa-laptop-code', 'CSE Student', $u->IsCSEStudent === null ? '' : ($u->IsCSEStudent ? 'Yes' : 'No'), false],
    ]],
    'links' => ['Important Links', 'fa-link', $val($u->CvLink) !== '', [
        ['fa-file-lines', 'CV', $link($u->CvLink), false, true],
        ['fa-github', 'GitHub', $link($u->GithubProfile), false, true],
        ['fa-globe', 'Portfolio', $link($u->PortfolioLink), false, true],
        ['fa-linkedin', 'LinkedIn', $link($u->LinkedInProfile), false, true],
    ]],
];
// টিচারের প্রতিষ্ঠান আর লিংক (CV, LinkedIn ...) — সম্পূর্ণ তথ্য, যোগাযোগের অনুমতি থাকলেই দেখায়
if ($isTeacher) {
    foreach ($about['education'][3] as &$__r) if ($__r[1] === 'Institution') $__r[3] = true;
    foreach ($about['links'][3] as &$__r) $__r[3] = true;
    unset($__r);
}
// যাচাই (Verification Approve) না হলে অন্যরা শুধু নাম / ইউজারনেম / অ্যাকাউন্টের ধরন দেখেন — বাকি ডিটেলস না
$__verified = $isTeacher ? has_blue_tick((int)$u->Id) : isset(verified_student_ids()[(int)$u->Id]);
$__hideDetails = !$isOwner && !is_admin() && !$__verified;
if ($__hideDetails) {
    $about = ['basic' => $about['basic']];
    $ti = null;
}
$brands = ['fa-github', 'fa-linkedin'];

// ===== মালিকের জন্য এখানেই এডিট ফর্ম (আলাদা পেজে যেতে হয় না) =====
$opt = function (array $list, $cur, string $ph = 'Select') {
    $o = '<option value="">' . e($ph) . '</option>';
    foreach ($list as $v) $o .= '<option value="' . e($v) . '"' . ((string)$cur === $v ? ' selected' : '') . '>' . e($v) . '</option>';
    return $o;
};
$fi = fn($name, $label, $value, $type = 'text', $extra = '') =>
    '<div class="ab-f"><label>' . $label . '</label><input type="' . $type . '" name="' . $name . '" value="' . e((string)$value) . '" ' . $extra . ' /></div>';
$fs = fn($name, $label, $html) => '<div class="ab-f"><label>' . $label . '</label><select name="' . $name . '">' . $html . '</select></div>';
$forms = !$isOwner ? [] : [
    'basic' => ['/Profile/UpdateBasic',
        $fi('FullName', 'Full Name <b>*</b>', $u->FullName, 'text', 'required maxlength="100"')
        . $fi('Email', 'Email <b>*</b>', $u->Email, 'email', 'required maxlength="200"')
        . $fi('MobileNumber', 'Mobile Number', $u->MobileNumber, 'tel', 'maxlength="20" placeholder="+880 1XXX XXXXXX"')],
    'additional' => ['/Profile/UpdateAdditional',
        $fs('Gender', 'Gender', $opt(['Male', 'Female', 'Other'], $u->Gender, 'Select Gender'))
        . $fs('AgeRange', 'Age Range', $opt(['Under 18', '18-24', '25-34', '35-44', '45-54', '55+'], $u->AgeRange, 'Select Age Range'))
        . $fs('PrimaryDeviceType', 'Primary Device', $opt(['Mobile', 'Tablet', 'Laptop', 'Computer'], $u->PrimaryDeviceType, 'Select Device'))
        . $fs('YearsOfExperience', 'Years of Experience', $opt(['0-1 year', '1-2 years', '3-5 years', '5-10 years', '10+ years'], $u->YearsOfExperience, 'Select Experience'))
        . $fs('AreaType', 'Area Type', $opt(['Village', 'Town', 'City'], $u->AreaType, 'Select Area Type'))],
    'address' => ['/Profile/UpdateAddress',
        $fi('Country', 'Country', $u->Country, 'text', 'maxlength="60" placeholder="Bangladesh"')
        . $fi('StreetAddress', 'Present Address', $u->StreetAddress, 'text', 'maxlength="200" placeholder="House, Road, Area"')
        . $fi('PermanentAddress', 'Permanent Address', $u->PermanentAddress, 'text', 'maxlength="200" placeholder="Village, Upazila, District"')],
    'education' => ['/Profile/UpdateEducation',
        $fs('EducationLevel', 'Education Level', $opt(['JSC/JDC/8 pass', 'Secondary', 'Higher Secondary', 'Diploma', 'Bachelor/Honors', 'Masters', 'PhD'], $u->EducationLevel, 'Select Education Level'))
        . $fs('CurrentStudyStatus', 'Currently Studying', str_replace('<option value="">No</option>', '', $opt(['No', 'Yes'], $u->CurrentStudyStatus ?: 'No', 'No')))
        . $fi('ExamDegreeTitle', 'Degree / Exam', $u->ExamDegreeTitle, 'text', 'maxlength="120" placeholder="e.g. BSc in Mathematics"')
        . $fi('InstitutionName', 'Institution', $u->InstitutionName, 'text', 'maxlength="150" placeholder="Institution name"')
        . $fi('PassingYear', 'Passing Year', $u->PassingYear, 'text', 'maxlength="4" inputmode="numeric" placeholder="2020"')
        . $fs('IsCSEStudent', 'CSE Student', '<option value="false"' . ($u->IsCSEStudent ? '' : ' selected') . '>No</option><option value="true"' . ($u->IsCSEStudent ? ' selected' : '') . '>Yes</option>')],
    'links' => ['/Profile/UpdateLinks',
        $fi('CvLink', 'CV Link', $u->CvLink, 'url', 'maxlength="300" placeholder="https://drive.google.com/..."')
        . $fi('GithubProfile', 'GitHub', $u->GithubProfile, 'url', 'maxlength="300" placeholder="https://github.com/username"')
        . $fi('PortfolioLink', 'Portfolio', $u->PortfolioLink, 'url', 'maxlength="300" placeholder="https://yourportfolio.com"')
        . $fi('LinkedInProfile', 'LinkedIn', $u->LinkedInProfile, 'url', 'maxlength="300" placeholder="https://linkedin.com/in/username"')],
];
?>
            <div class="ab-wrap">
    <nav class="ab-nav">
        <h4>About</h4>
        <?php foreach ($about as $k => [$title, $icon, $done]): ?>
            <a href="#ab-<?= $k ?>" data-ab="<?= $k ?>"><i class="fas <?= $icon ?>"></i> <?= $title ?>
                <?php if ($isOwner): ?><span class="ab-st <?= $done ? 'ok' : 'no' ?>"><?= $done ? 'Complete' : 'Incomplete' ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <?php if ($isTeacher || $isOwner): ?>
            <a href="#ab-tutor" data-ab="tutor"><i class="fas fa-chalkboard-teacher"></i> <?= $isTeacher ? 'Teaching' : 'Become a Tutor' ?>
                <?php if ($isOwner): ?><span class="ab-st <?= $isTeacher ? 'ok' : 'no' ?>"><?= $isTeacher ? 'Teacher' : e($Model->TeacherStatus === 'None' ? 'Check' : $Model->TeacherStatus) ?></span><?php endif; ?></a>
        <?php endif; ?>
    </nav>

    <div class="ab-sections">
        <?php if ($__hideDetails): ?>
            <div class="ab-card" style="display:flex;gap:12px;align-items:flex-start;background:#F5FBFF;border-color:#DCECF5;">
                <i class="fas fa-circle-info" style="color:#1A6FD8;font-size:20px;margin-top:3px;"></i>
                <div><strong style="color:#08224A;"><?= $isTeacher ? 'Teacher' : 'Student' ?> Verification এখনো হয়নি</strong>
                <p style="margin:4px 0 0;color:#64748B;">যাচাই শেষ হলে এই প্রোফাইলের সম্পূর্ণ ডিটেলস আর ব্লু টিক দেখা যাবে।</p></div>
            </div>
        <?php endif; ?>
        <?php foreach ($about as $k => [$title, $icon, $done, $rows]):
            $visible = array_filter($rows, fn($r) => $r[2] !== '' || $isOwner);
        ?>
            <div class="ab-card" id="ab-<?= $k ?>">
                <div class="ab-card-h">
                    <h3><i class="fas <?= $icon ?>"></i> <?= $title ?></h3>
                    <?php if ($isOwner): ?>
                        <span class="ab-st <?= $done ? 'ok' : 'no' ?>"><?= $done ? 'Complete' : 'Incomplete' ?></span>
                        <button type="button" class="ab-edit" data-ab-edit="<?= $k ?>"><i class="fas fa-pen"></i> <?= $done ? 'Edit' : 'Add' ?></button>
                    <?php endif; ?>
                </div>
                <?php if (isset($forms[$k])): ?>
                    <form class="ab-form" data-ab-form="<?= e($forms[$k][0]) ?>" data-sec="<?= $k ?>" autocomplete="off" novalidate>
                        <div class="ab-fgrid"><?= $forms[$k][1] ?></div>
                        <?php if ($k === 'basic' || $k === 'address'): ?><p class="ab-note"><i class="fas fa-lock"></i> <?= $k === 'basic' ? 'ইমেইল ও মোবাইল' : 'বর্তমান ও স্থায়ী ঠিকানা' ?> গোপন থাকে — অন্যরা দেখতে পায় না।</p><?php endif; ?>
                        <div class="ab-factions"><button type="button" class="pf-btn" data-ab-cancel>Cancel</button><button type="submit" class="pf-btn primary"><i class="fas fa-check"></i> Save</button></div>
                    </form>
                <?php endif; ?>
                <?php if (!$visible): ?>
                    <p class="ab-none">কোনো তথ্য দেওয়া নেই।</p>
                <?php else: ?>
                    <div class="ab-rows">
                        <?php foreach ($visible as $r):
                            [$ic, $lb, $v] = $r; $priv = $r[3]; $isLink = $r[4] ?? false;
                            $fa = in_array($ic, $brands, true) ? 'fab' : 'fas';
                        ?>
                            <div class="ab-row">
                                <i class="<?= $fa ?> <?= $ic ?>"></i>
                                <div>
                                    <small><?= e($lb) ?><?php if ($priv && $isOwner): ?> · <i class="fas fa-user-group" title="শুধু আপনি দেখতে পারেন"></i><?php endif; ?></small>
                                    <?php if ($v === ''): ?>
                                        <span class="empty">যোগ করা হয়নি</span>
                                    <?php elseif ($priv && !$canPrivate): ?>
                                        <span class="lock"><i class="fas fa-lock"></i> <?= $isTeacher ? (teacher_profile_open((int)$u->Id) ? 'লক — দেখতে <a href="' . e(student_package_url()) . '">শিক্ষার্থী প্যাকেজ</a> লাগে' : 'লক — এই টিচারের সম্পূর্ণ প্রোফাইল এখন চালু নেই') : 'গোপন — শুধু প্রোফাইলের মালিক দেখতে পারেন' ?></span>
                                    <?php elseif ($isLink): ?>
                                        <a href="<?= e($v) ?>" target="_blank" rel="noopener nofollow"><?= e(preg_replace('#^https?://(www\.)?#i', '', rtrim($v, '/'))) ?></a>
                                    <?php elseif ($lb === 'Email'): ?>
                                        <a href="mailto:<?= e($v) ?>"><?= e($v) ?></a>
                                    <?php elseif ($lb === 'Mobile Number'): ?>
                                        <a href="tel:<?= e($v) ?>"><?= e($v) ?></a>
                                    <?php else: ?>
                                        <span><?= e($v) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($isTeacher || $isOwner): ?>
            <div class="ab-card" id="ab-tutor">
                <div class="ab-card-h">
                    <h3><i class="fas fa-chalkboard-teacher"></i> <?= $isTeacher ? 'Teaching' : 'Become a Tutor' ?></h3>
                </div>
                <?php if ($isTeacher): ?>
                    <?php if ($__verified): ?><div class="ab-tutor"><i class="fas fa-circle-check" style="color:#2ecc71;"></i><div><strong>Verified Teacher</strong><p>অ্যাডমিন যাচাই করে টিচার হিসেবে অনুমোদন দিয়েছেন।</p></div></div>
                    <?php if ($isOwner): ?><a href="/Kyc/Teacher?edit=1" class="ps-btn" style="margin:10px 6px 0 0;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-pen-to-square"></i> Verification তথ্য বদলান</a><?php endif; ?>
                    <?php else: ?><div class="ab-tutor"><i class="fas fa-hourglass-half" style="color:#f39c12;"></i><div><strong>Teacher Verification বাকি</strong><p><?= $isOwner ? 'সম্পূর্ণ ডিটেলস আর ব্লু টিক পেতে Teacher Verification করুন।' : 'যাচাই শেষ হলে ব্লু টিক দেখা যাবে।' ?></p></div></div>
                    <?php if ($isOwner): ?><a href="/Kyc/Teacher" class="ps-btn primary" style="margin-top:10px;"><i class="fas fa-id-card"></i> Teacher Verification করুন</a><?php endif; ?><?php endif; ?>
                    <a href="/Package?for=teacher" class="ps-btn" style="margin-top:10px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-tags"></i> Subscription প্যাকেজ</a>
                    <?php if ($ti): ?>
                        <div class="ab-rows">
                            <?php foreach ([['fa-book', 'Subjects', $ti->SubjectExpertise], ['fa-briefcase', 'Experience', $ti->Experience],
                                            ['fa-person-chalkboard', 'Teaching Style', $ti->TeachingStyle], ['fa-calendar-days', 'Available Days', $ti->AvailableDays],
                                            ['fa-clock', 'Preferred Time', $ti->PreferredTime], ['fa-money-bill-wave', 'Hourly Rate', is_blank($ti->HourlyRate) ? '' : '৳' . $ti->HourlyRate]] as [$ic, $lb, $v]):
                                if (is_blank($v)) continue; ?>
                                <div class="ab-row"><i class="fas <?= $ic ?>"></i><div><small><?= e($lb) ?></small><span><?= e($v) ?></span></div></div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: /* নিজের প্রোফাইল, এখনো টিচার না */ ?>
                    <?php $st = $Model->TeacherStatus; ?>
                    <?php if (account_track((int)$u->Id) === 'student'): ?>
                        <div class="ab-tutor"><i class="fas fa-user-graduate" style="color:#0369A1;"></i><div><strong>এটা শিক্ষার্থী অ্যাকাউন্ট</strong><p>এক অ্যাকাউন্টে শিক্ষার্থী আর টিচার দুটো হওয়া যায় না। টিচার হতে চাইলে লগআউট করে নতুন অ্যাকাউন্ট খুলে সেখান থেকে Become a Tutor ফর্ম পূরণ করুন।</p></div></div>
                    <?php elseif ($st === 'Expired'): ?>
                        <div class="ab-tutor"><i class="fas fa-user-clock" style="color:#e74c3c;"></i><div><strong>টিচার প্যাকেজের মেয়াদ শেষ</strong><p>প্যাকেজ রিনিউ করলেই আবার টিচার হয়ে যাবেন — আপনার আগের সব তথ্য রাখা আছে।</p></div></div>
                        <a href="/Package?for=teacher&amp;apply=1" class="ps-btn primary"><i class="fas fa-rotate"></i> প্যাকেজ রিনিউ করুন</a>
                    <?php elseif ($st === 'AwaitingPayment'): ?>
                        <div class="ab-tutor"><i class="fas fa-credit-card" style="color:#f39c12;"></i><div><strong>ফর্ম জমা হয়েছে — যাচাই চলছে</strong><p>অ্যাডমিন আপনার Teacher Verification Approve করলেই আপনি টিচার (Tutor List এ আসবেন)। টিচার প্যাকেজ কিনলে আপনার ছবি, সম্পূর্ণ তথ্য আর শিক্ষার্থীদের যোগাযোগের সুযোগ খুলবে।</p></div></div>
                        <a href="/Package?for=teacher&amp;apply=1" class="ps-btn primary"><i class="fas fa-tags"></i> টিচার প্যাকেজ বেছে নিন</a>
                        <?php if (db()->KycStatus((int)$u->Id, 'teacher') === 'Pending'): ?><a href="/Kyc/Teacher" class="ps-btn" style="margin:6px 0 0 6px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-pen"></i> ID কার্ডের ছবি / তথ্য এডিট করুন</a><?php endif; ?>
                        <a href="/Teacher/RequestForm?edit=1" class="ps-btn" style="margin:6px 0 0 6px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-pen-to-square"></i> ফর্ম এডিট করুন</a>
                    <?php elseif ($st === 'Pending'): ?>
                        <div class="ab-tutor"><i class="fas fa-hourglass-half" style="color:#f39c12;"></i><div><strong>আবেদন যাচাই হচ্ছে</strong><p>আপনার ফর্ম অ্যাডমিন যাচাই করছেন — Teacher Verification Approve করলে আপনি টিচার হয়ে যাবেন এবং নোটিফিকেশন পাবেন। ভুল ছবি দিয়ে থাকলে Approve এর আগে বদলাতে পারবেন।</p></div></div>
                        <?php if (db()->KycStatus((int)$u->Id, 'teacher') === 'Pending'): ?><a href="/Kyc/Teacher" class="ps-btn" style="margin:6px 0 0 6px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-pen"></i> ID কার্ডের ছবি / তথ্য এডিট করুন</a><?php endif; ?>
                        <a href="/Teacher/RequestForm?edit=1" class="ps-btn" style="margin:6px 0 0 6px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-pen-to-square"></i> ফর্ম এডিট করুন</a>
                    <?php elseif ($st === 'Rejected'): ?>
                        <div class="ab-tutor"><i class="fas fa-circle-xmark" style="color:#e74c3c;"></i><div><strong>আগের আবেদন গ্রহণ হয়নি</strong><p>তথ্য ঠিক করে আবার আবেদন করতে পারেন।</p></div></div>
                        <a href="/Teacher/RequestForm" class="ps-btn primary"><i class="fas fa-paper-plane"></i> আবার আবেদন করুন</a>
                    <?php else: ?>
                        <div class="ab-tutor"><i class="fas fa-chalkboard-teacher" style="color:#03758A;"></i><div><strong>টিচার হতে চান?</strong><p>১) ফর্ম পূরণ করুন (Academic ID Card সহ) → ২) অ্যাডমিন যাচাই করে Approve করলে আপনি টিচার, Tutor List এ আসবেন → ৩) টিচার প্যাকেজ কিনলে আপনার ছবি, সম্পূর্ণ তথ্য আর শিক্ষার্থীদের যোগাযোগের সুযোগ খুলবে।</p></div></div>
                        <a href="/Teacher/RequestForm" class="ps-btn primary"><i class="fas fa-paper-plane"></i> Become a Tutor</a>
                        <a href="/Package?for=teacher" class="ps-btn" style="margin:6px 0 0 6px;background:#fff;border:1.5px solid #DCECF5;color:#1A6FD8;"><i class="fas fa-tags"></i> Subscription প্যাকেজ দেখুন</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>
