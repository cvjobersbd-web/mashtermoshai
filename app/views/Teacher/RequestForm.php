<?php
$ViewData['Title'] = 'Become a Tutor';
?>
<!-- 📁 Views/Teacher/RequestForm.cshtml -->
<!-- লোকেশন: Tutorbub/Views/Teacher/RequestForm.cshtml -->


<style>
    .teacher-form-container {
        max-width: 980px;
        margin: 0 auto;
        background: white;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    .form-section { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #F5FBFF; }
    .form-section:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
    .form-section-title { font-size: 18px; font-weight: 600; color: #08224A; margin-bottom: 15px; }
    .form-section-title i { margin-right: 10px; color: #03758A; }
    .form-control:focus { border-color: #02B8F5; box-shadow: 0 0 0 0.2rem rgba(2,184,245, 0.25); }
    .btn-submit { background-color: #02B8F5; color: #08224A; padding: 12px 40px; border-radius: 8px; border: none; font-weight: 600; transition: opacity 0.3s; width: 100%; }
    .btn-submit:hover { opacity: 0.8; color: white; }
    .btn-cancel { background-color: #6c757d; color: white; padding: 12px 40px; border-radius: 8px; border: none; font-weight: 600; transition: opacity 0.3s; text-decoration: none; display: inline-block; text-align: center; }
    .btn-cancel:hover { opacity: 0.8; color: white; }
    .required-star { color: #dc3545; margin-left: 3px; }

    /* Success Popup/Modal */
    .success-modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 9999;
        justify-content: center;
        align-items: center;
    }
    .success-modal-overlay.active {
        display: flex;
    }
    .success-modal-content {
        background: white;
        border-radius: 16px;
        padding: 40px 50px;
        max-width: 450px;
        text-align: center;
        animation: popIn 0.5s ease;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }
    @keyframes popIn {
        0% { transform: scale(0.7); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
    .success-modal-content .icon {
        font-size: 72px;
        color: #2ecc71;
        margin-bottom: 15px;
    }
    .success-modal-content h3 {
        color: #08224A;
        margin-bottom: 10px;
        font-size: 24px;
    }
    .success-modal-content p {
        color: #64748B;
        margin-bottom: 25px;
        font-size: 15px;
        line-height: 1.6;
    }
    .success-modal-content .btn-ok {
        background: #02B8F5;
        color: #08224A;
        border: none;
        padding: 12px 50px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 16px;
        cursor: pointer;
        transition: opacity 0.3s;
    }
    .success-modal-content .btn-ok:hover {
        opacity: 0.8;
    }
</style>

<div class="container py-5">
    <div class="teacher-form-container">
        <h2 class="text-center mb-4" style="color:#08224A;">
            <i class="fas fa-chalkboard-teacher me-2"></i>Become a Tutor
        </h2>
        <p class="text-center text-muted mb-4">
            Fill in the details below to apply as a tutor. Your application will be reviewed by our admin team.
        </p>
        <?php if (current_role() === 'User' && account_track((int)current_user_id()) === null): ?><p style="text-align:center;font-size:13px;color:#64748B;margin:-6px 0 14px;"><i class="fas fa-repeat"></i> ভুল বাছাই করেছেন? <a href="/Account/ChooseRole" style="font-weight:700;">শিক্ষার্থী হিসেবে চালিয়ে যান</a></p><?php endif; ?>

        <?php if ($ViewBag->Error !== null): ?>
            <div class="alert alert-danger"><?= e($ViewBag->Error) ?></div>
        <?php endif; ?>
        <?php if ($TempData['Info'] !== null): ?>
            <div class="alert alert-info"><?= e($TempData['Info']) ?></div>
        <?php endif; ?>

        <?php if (!empty($ViewBag->Edit)): ?>
            <div class="alert alert-info" style="display:flex;gap:10px;align-items:flex-start;"><i class="fas fa-pen-to-square" style="margin-top:4px;"></i><div><b>জমা দেওয়া ফর্ম এডিট করছেন।</b> আগের সব তথ্য আর ছবি বসানো আছে — যেটা ভুল হয়েছে শুধু সেটা ঠিক করে নিচে "আপডেট করুন" চাপুন। ছবি না বদলালে আগের ছবিই থাকবে।</div></div>
        <?php endif; ?>
        <?php partial('Kyc/_Autosave', ['form' => 'teacher', 'formId' => 'teacherForm', 'files' => ['kycUniFront' => 'kycUniFront', 'kycUniBack' => 'kycUniBack', 'kycFileFront' => 'kycFileFront', 'kycFileBack' => 'kycFileBack'], 'draftAt' => $ViewBag->Draft ?? null]); ?>
        <form method="post" action="/Teacher/RequestForm" id="teacherForm" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <?php if (!empty($ViewBag->Edit)): ?><input type="hidden" name="edit" value="1" /><?php endif; ?>
            <input type="hidden" name="UserId" id="UserId" value="<?= e($Model->UserId) ?>" />
            <input type="hidden" name="FullName" id="FullName" value="<?= e($Model->FullName) ?>" />
            <input type="hidden" name="Email" id="Email" value="<?= e($Model->Email) ?>" />
            <input type="hidden" name="MobileNumber" id="MobileNumber" value="<?= e($Model->MobileNumber) ?>" />

            <div class="form-section">
                <div class="form-section-title"><i class="fas fa-graduation-cap"></i> Highest Education</div>
                <div class="row">
                    <div class="col-md-12 mb-3"><label for="Education" class="form-label fw-bold">Highest Education <span class="required-star">*</span></label><input type="text" name="Education" id="Education" value="<?= e($Model->Education) ?>" class="form-control" placeholder="e.g. BSc in Computer Science (running)" required /></div>
                </div>
            </div>

            <!-- এই তথ্যগুলো Tutor List → See (ডিটেইলস পেজে) দেখাবে -->
            <?php partial('Teacher/_DetailsForm', ['d' => $ViewBag->Details ?? db()->GetTeacherDetails((int)$Model->UserId)]); ?>

            <?php $kOld = db()->GetKyc((int)$Model->UserId, 'teacher'); $kD = $kOld ? $kOld->D : []; $kReuse = $kOld && $kOld->Status !== 'Approved' && !empty($kD['uniCard']);
                  if (!empty($ViewBag->DraftKyc)) $kD = array_merge($kD, $ViewBag->DraftKyc);   // অর্ধেক পূরণ করা খসড়া ?>
            <div class="form-section kyc-sec">
                <div class="form-section-title"><i class="fas fa-id-card"></i> পরিচয় যাচাই (Teacher Verification)</div>
                <p class="text-muted" style="font-size:13.5px;margin-top:-8px;"><i class="fas fa-lock"></i> ID কার্ডের ছবি শুধু অ্যাডমিন যাচাইয়ের জন্য দেখবেন — সাইটে কোথাও দেখানো হবে না।</p>
                <div class="row">
                    <div class="col-md-4 mb-3"><label for="kycMobile" class="form-label fw-bold">মোবাইল নম্বর <span class="required-star">*</span></label><input type="tel" name="kycMobile" id="kycMobile" class="form-control" maxlength="16" inputmode="numeric" placeholder="01XXXXXXXXX" value="<?= e((string)input_str('kycMobile', $kD['mobile'] ?? $Model->MobileNumber)) ?>" required /></div>
                    <div class="col-md-4 mb-3"><label for="kycWhatsapp" class="form-label fw-bold"><i class="fab fa-whatsapp" style="color:#25D366;"></i> WhatsApp নম্বর <span class="required-star">*</span></label><input type="tel" name="kycWhatsapp" id="kycWhatsapp" class="form-control" maxlength="16" inputmode="numeric" placeholder="01XXXXXXXXX" value="<?= e((string)input_str('kycWhatsapp', $kD['whatsapp'] ?? '')) ?>" required />
                        <label style="font-size:12.5px;margin-top:5px;color:#475569;"><input type="checkbox" id="kycSameWa" /> মোবাইল নম্বরটাই WhatsApp</label></div>
                    <div class="col-md-4 mb-3"><label for="kycUniversity" class="form-label fw-bold">শিক্ষা প্রতিষ্ঠান <span class="required-star">*</span></label><input type="text" name="kycUniversity" id="kycUniversity" class="form-control" maxlength="150" placeholder="বিশ্ববিদ্যালয় / কলেজ / স্কুলের নাম" value="<?= e((string)input_str('kycUniversity', $kD['university'] ?? '')) ?>" required /></div>
                </div>
                <div class="kyc-h"><i class="fas fa-building-columns"></i> Academic ID Card <span class="required-star">*</span> <small>— যে বিশ্ববিদ্যালয় / কলেজ / স্কুলে পড়ছেন বা পড়েছেন</small></div>
                <?php
                $me = (int)$Model->UserId;
                $idType = (string)input_str('kycIdType', $kD['idType'] ?? 'nid') === 'birth' ? 'birth' : 'nid';
                $idLbl = ['nid' => ['FileFront' => 'NID এর সামনের ছবি', 'FileBack' => 'NID এর পেছনের ছবি'], 'birth' => ['FileFront' => 'জন্ম নিবন্ধন সনদের ছবি', 'FileBack' => 'দ্বিতীয় পাতা / অন্য পাশ']];
                ?>
                <div class="row">
                    <?php foreach (['UniFront' => ['front', 'Academic ID Card এর সামনের ছবি'], 'UniBack' => ['back', 'Academic ID Card এর পেছনের ছবি'], 'FileFront' => ['nidfront', $idLbl[$idType]['FileFront']], 'FileBack' => ['nidback', $idLbl[$idType]['FileBack']]] as $nm => [$side, $lbl]):
                        // আগে দেওয়া ছবি: এই ফর্মে ভুলের কারণে ফেরত আসলে খসড়া, নইলে আগের (যাচাই বাকি / বাতিল) আবেদনের ছবি
                        $draft = KycController::draftName($me, 'kyc' . $nm);
                        $oldName = $kReuse ? ($side === 'front' ? $kOld->FileFront : ($side === 'back' ? $kOld->FileBack : ($kD[$side === 'nidfront' ? 'nidFront' : 'nidBack'] ?? null))) : null;
                        $src = $draft ? '/Kyc/Draft?f=kyc' . $nm . '&v=' . substr(md5($draft), 0, 8) : ($oldName && kyc_file_path($oldName) ? '/Kyc/File/' . (int)$kOld->Id . '?side=' . $side : null);
                        $optional = $nm === 'FileBack' && $idType === 'birth'; ?>
                        <?php if ($nm === 'FileFront'): ?></div>
                            <div class="kyc-h" style="margin-top:6px;"><i class="fas fa-id-card"></i> NID কার্ড <span class="required-star">*</span> <small>— জাতীয় পরিচয়পত্রের সামনে ও পেছনের ছবি</small></div>
                            <div class="kyc-idt">
                                <div class="kyc-idt-note"><i class="fas fa-circle-info"></i> <span><b>NID কার্ড নেই?</b> বয়স ১৮ এর কম বা এখনো NID হয়নি — তাহলে নিচে <b>“জন্ম নিবন্ধন সনদ”</b> বাছাই করে আপনার <b>Birth Certificate</b> এর ছবি দিন।</span></div>
                                <label><input type="radio" name="kycIdType" value="nid"<?= $idType === 'nid' ? ' checked' : '' ?> /> NID কার্ড</label>
                                <label><input type="radio" name="kycIdType" value="birth"<?= $idType === 'birth' ? ' checked' : '' ?> /> জন্ম নিবন্ধন সনদ (Birth Certificate)</label>
                            </div>
                            <div class="row"><?php endif; ?>
                        <div class="col-md-6 mb-3" id="kycBox<?= $nm ?>">
                            <label class="form-label fw-bold"><span id="kycLbl<?= $nm ?>"><?= e($lbl) ?></span> <span class="required-star" id="kycStar<?= $nm ?>"<?= $optional ? ' hidden' : '' ?>>*</span><small class="text-muted" id="kycOpt<?= $nm ?>"<?= $optional ? '' : ' hidden' ?>>(ঐচ্ছিক)</small></label>
                            <label class="kyc-drop" for="kyc<?= $nm ?>">
                                <img alt="<?= e($lbl) ?>" id="kycPrev<?= $nm ?>"<?= $src ? ' src="' . e($src) . '"' : ' hidden' ?> />
                                <span id="kycPh<?= $nm ?>"<?= $src ? ' hidden' : '' ?>><i class="fas <?= str_starts_with($nm, 'Uni') ? 'fa-building-columns' : 'fa-id-card' ?>"></i><b>ছবি বাছাই করুন</b><small>JPG / PNG · ৬ MB এর মধ্যে · চার কোণা যেন দেখা যায়</small></span>
                            </label>
                            <input type="file" name="kyc<?= $nm ?>" id="kyc<?= $nm ?>" accept="image/jpeg,image/png,image/webp" hidden data-kyc-has="<?= $src ? '1' : '0' ?>" />
                            <?php if ($src): ?><small class="text-muted"><i class="fas fa-check" style="color:#16A34A;"></i> আগে দেওয়া ছবিটাই থাকবে — বদলাতে চাইলে ছবিতে চাপুন।</small><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="row"><div class="col-md-4 mb-2"><label for="kycNid" class="form-label fw-bold"><span id="kycNidLbl"><?= $idType === 'birth' ? 'জন্ম নিবন্ধন নম্বর' : 'NID নম্বর' ?></span> <span style="color:#6B7280;font-weight:500;">(ঐচ্ছিক)</span></label><input type="text" name="kycNid" id="kycNid" class="form-control" maxlength="20" inputmode="numeric" placeholder="১০ / ১৩ / ১৭ ডিজিট" value="<?= e((string)input_str('kycNid', $kD['nid'] ?? '')) ?>" /></div></div>
            </div>
            <style>
                .kyc-h { font-weight: 800; color: #08224A; font-size: 15px; margin: 4px 0 10px; } .kyc-h i { color: #03758A; margin-right: 6px; } .kyc-h small { font-weight: 500; color: #64748B; font-size: 13px; }
                .kyc-drop { display: flex; align-items: center; justify-content: center; border: 2px dashed #BFE3F2; border-radius: 14px; background: #F5FBFF; min-height: 170px; cursor: pointer; overflow: hidden; text-align: center; padding: 10px; }
                .kyc-drop:hover { border-color: #028EA5; }
                .kyc-drop img { max-width: 100%; max-height: 220px; border-radius: 10px; }
                .kyc-drop span { display: flex; flex-direction: column; align-items: center; gap: 4px; color: #475569; }
                .kyc-drop span i { font-size: 30px; color: #03758A; } .kyc-drop small { color: #6B7280; }
                .kyc-idt { background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 12px; padding: 10px 14px; margin-bottom: 12px; display: flex; flex-wrap: wrap; gap: 8px 18px; align-items: center; }
                .kyc-idt-note { flex-basis: 100%; font-size: 13px; color: #075985; display: flex; gap: 7px; } .kyc-idt-note i { margin-top: 3px; }
                .kyc-idt label { font-weight: 600; font-size: 14px; color: #0F172A; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; margin: 0; }
            </style>
            <script>
            (function () {
                ['UniFront', 'UniBack', 'FileFront', 'FileBack'].forEach(function (s) {
                    var f = document.getElementById('kyc' + s);
                    f.addEventListener('change', function () { var x = f.files[0]; if (!x) return; var i = document.getElementById('kycPrev' + s); i.src = URL.createObjectURL(x); i.hidden = false; document.getElementById('kycPh' + s).hidden = true; });
                });
                var same = document.getElementById('kycSameWa'), m = document.getElementById('kycMobile'), w = document.getElementById('kycWhatsapp');
                same.addEventListener('change', function () { if (same.checked) w.value = m.value; });
                m.addEventListener('input', function () { if (same.checked) w.value = m.value; });
                var uni = document.getElementById('kycUniversity'), tdUni = document.querySelector('input[name="td[university]"]');
                if (tdUni && uni && !uni.value) { uni.value = tdUni.value; tdUni.addEventListener('input', function () { if (!uni.dataset.touched) uni.value = tdUni.value; }); uni.addEventListener('input', function () { uni.dataset.touched = '1'; }); }
                // NID / জন্ম নিবন্ধন — লেখা বদলায়; জন্ম নিবন্ধনে দ্বিতীয় ছবি ঐচ্ছিক
                var LB = { nid: { FileFront: 'NID এর সামনের ছবি', FileBack: 'NID এর পেছনের ছবি', no: 'NID নম্বর' }, birth: { FileFront: 'জন্ম নিবন্ধন সনদের ছবি', FileBack: 'দ্বিতীয় পাতা / অন্য পাশ', no: 'জন্ম নিবন্ধন নম্বর' } };
                function idType() { var r = document.querySelector('input[name="kycIdType"]:checked'); return r ? r.value : 'nid'; }
                function setIdType() {
                    var t = idType(), L = LB[t] || LB.nid;
                    ['FileFront', 'FileBack'].forEach(function (s) { document.getElementById('kycLbl' + s).textContent = L[s]; });
                    document.getElementById('kycStarFileBack').hidden = t === 'birth';
                    document.getElementById('kycOptFileBack').hidden = t !== 'birth';
                    var nl = document.getElementById('kycNidLbl'); if (nl) nl.textContent = L.no;
                }
                document.querySelectorAll('input[name="kycIdType"]').forEach(function (r) { r.addEventListener('change', setIdType); });
                document.getElementById('teacherForm').addEventListener('submit', function (e) {
                    var t = idType(), L = LB[t] || LB.nid;
                    var lbl = { UniFront: 'Academic ID Card এর সামনের ছবি', UniBack: 'Academic ID Card এর পেছনের ছবি', FileFront: L.FileFront, FileBack: L.FileBack };
                    var miss = ['UniFront', 'UniBack', 'FileFront', 'FileBack'].filter(function (s) { var f = document.getElementById('kyc' + s); if (s === 'FileBack' && t === 'birth') return false; return f.dataset.kycHas !== '1' && !f.files.length; });
                    if (miss.length) { e.preventDefault(); alert(miss.map(function (s) { return lbl[s]; }).join(', ') + ' দিন।'); document.querySelector('.kyc-sec').scrollIntoView({ behavior: 'smooth' }); }
                });
            })();
            </script>

            <div class="form-section">
                <div class="form-section-title"><i class="fas fa-link"></i> CV (ঐচ্ছিক)</div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label for="CvLink" class="form-label fw-bold">CV Link</label><input type="text" name="CvLink" id="CvLink" value="<?= e($Model->CvLink) ?>" class="form-control" placeholder="https://drive.google.com/your-cv" /></div>
                    <div class="col-md-6 mb-3"><label for="TeachingStyle" class="form-label fw-bold">Teaching Style</label><input type="text" name="TeachingStyle" id="TeachingStyle" value="<?= e($Model->TeachingStyle) ?>" class="form-control" placeholder="e.g. Interactive, Hands-on" /></div>
                </div>
            </div>

            <div class="d-flex gap-3 mt-4">
                <a href="<?= !empty($ViewBag->Edit) ? '/Profile/Show?tab=profile#ab-tutor' : '/Profile' ?>" class="btn-cancel flex-grow-1">Cancel</a>
                <button type="submit" class="btn-submit flex-grow-1" id="submitBtn">
                    <?php if (!empty($ViewBag->Edit)): ?><i class="fas fa-floppy-disk me-2"></i>আপডেট করুন<?php else: ?><i class="fas fa-paper-plane me-2"></i>Submit Application<?php endif; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===== Success Popup Modal ===== -->
<div class="success-modal-overlay" id="successModal">
    <div class="success-modal-content">
        <div class="icon"><i class="fas fa-check-circle"></i></div>
        <h3>Application Submitted!</h3>
        <p>Your teacher request has been submitted successfully. Please wait for admin approval.</p>
        <button class="btn-ok" onclick="closeSuccessModal()">OK</button>
    </div>
</div>

<script>
    // Check if success message exists and show modal
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($TempData['Success'] !== null): ?>
                document.getElementById('successModal').classList.add('active');
                console.log('Success modal shown');
            <?php else: ?>
                console.log('No success message found');
            <?php endif; ?>
    });

    function closeSuccessModal() {
        document.getElementById('successModal').classList.remove('active');
        window.location.href = '/Profile/Index';
    }

    // Close modal on outside click
    document.getElementById('successModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeSuccessModal();
        }
    });
</script>