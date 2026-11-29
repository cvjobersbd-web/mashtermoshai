<?php
$ViewData['Title'] = 'Tutor Requests';
?>

<style>
    .admin-main-content {
        margin-left: 250px;
        padding: 20px;
        min-height: calc(100vh - 80px);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }

    .stat-box {
        background: white;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        border-left: 4px solid #02B8F5;
    }

        .stat-box.pending {
            border-left-color: #f39c12;
        }

        .stat-box.contacted {
            border-left-color: #3498db;
        }

        .stat-box.completed {
            border-left-color: #2ecc71;
        }

        .stat-box .num {
            font-size: 28px;
            font-weight: 800;
            color: #08224A;
            line-height: 1.2;
        }

        .stat-box .lbl {
            font-size: 13px;
            color: #64748B;
            margin-top: 4px;
        }

    .filter-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .filter-tab {
        padding: 9px 22px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s;
        border: 1.5px solid #DCECF5;
        color: #475569;
        background: white;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

        .filter-tab:hover {
            border-color: #02B8F5;
            color: #08224A;
        }

        .filter-tab.active {
            background: #02B8F5;
            color: #08224A;
            border-color: #02B8F5;
        }

    .req-card {
        background: white;
        border-radius: 14px;
        padding: 20px;
        margin-bottom: 14px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        border: 1px solid rgba(0,0,0,0.04);
        border-left: 5px solid #FFB300;
        transition: all 0.25s;
    }

        .req-card:hover {
            box-shadow: 0 6px 22px rgba(2,184,245,0.08);
        }

        .req-card.status-Pending {
            border-left-color: #f39c12;
        }

        .req-card.status-Contacted {
            border-left-color: #3498db;
        }

        .req-card.status-Completed {
            border-left-color: #2ecc71;
        }

        .req-card.status-Cancelled {
            border-left-color: #e74c3c;
        }

    .req-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 10px;
    }

        .req-type-badge.SpecificTutor {
            background: #CFF2FC;
            color: #08224A;
        }

        .req-type-badge.NeedTutor {
            background: #FFEBB8;
            color: #8a5a00;
        }

        .req-type-badge.AreaTuition {
            background: #E7DCF5;
            color: #5a3fa0;
        }

    .req-card h5 {
        color: #08224A;
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 8px;
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .req-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        font-size: 13px;
        color: #64748B;
        margin-bottom: 10px;
    }

        .req-meta span i {
            color: #028EA5;
            margin-right: 4px;
        }

    .req-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .req-tag {
        background: #F5FBFF;
        color: #08224A;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .req-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid #f0f0f0;
    }

    .btn-action {
        padding: 9px 18px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
        text-decoration: none;
    }

    .btn-whatsapp {
        background: #25D366;
        color: white;
    }

        .btn-whatsapp:hover {
            background: #128C7E;
            color: white;
            transform: translateY(-1px);
        }

    .btn-call {
        background: #3498db;
        color: white;
    }

        .btn-call:hover {
            background: #2980b9;
            color: white;
            transform: translateY(-1px);
        }

    .btn-email {
        background: #6c757d;
        color: white;
    }

        .btn-email:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-1px);
        }

    .btn-status {
        background: #F5FBFF;
        color: #08224A;
    }

        .btn-status:hover {
            background: #DCECF5;
        }

    .btn-delete {
        background: white;
        color: #e74c3c;
        border: 1.5px solid #e74c3c;
    }

        .btn-delete:hover {
            background: #f8d7da;
        }

    .status-pill {
        padding: 4px 14px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }

        .status-pill.Pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-pill.Contacted {
            background: #cfe2ff;
            color: #084298;
        }

        .status-pill.Completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pill.Accepted { background: #d1fae5; color: #065f46; }
        .status-pill.Rejected { background: #fee2e2; color: #991b1b; }
        .req-card.status-Accepted { border-left-color: #10b981; }
        .req-card.status-Rejected { border-left-color: #ef4444; }

        .status-pill.Cancelled {
            background: #f8d7da;
            color: #721c24;
        }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }

        .empty-state i {
            font-size: 56px;
            color: #DCECF5;
            display: block;
            margin-bottom: 16px;
        }

    @media (max-width: 992px) {
        .admin-main-content {
            margin-left: 0;
            padding: 20px 15px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
    .tr-plink { color: inherit; text-decoration: none; } .tr-plink:hover { text-decoration: underline; color: #0369A1; }
</style>

<?php partial('Shared/_AdminSidebar'); ?>

<div class="admin-main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 style="color:#08224A; margin:0;">
                <i class="fas fa-user-plus me-2"></i>Tutor Requests
            </h2>
            <p style="color:#64748B; margin:4px 0 0 0; font-size:14px;">
                Students থেকে আসা সব টিউটর রিকোয়েস্ট দেখুন, WhatsApp এ যোগাযোগ করুন
            </p>
        </div>
        <?php if (($ViewBag->PendingCount ?? 0) > 0): ?>
            <span class="badge bg-warning text-dark" style="font-size:13px; padding:8px 14px;">
                <?= e($ViewBag->PendingCount) ?> Pending
            </span>
        <?php endif; ?>
    </div>

    <?= csrf_field() ?>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-box"><div class="num"><?= e($ViewBag->TotalCount) ?></div><div class="lbl"><i class="fas fa-list"></i> Total</div></div>
        <div class="stat-box pending"><div class="num"><?= e($ViewBag->PendingCount) ?></div><div class="lbl"><i class="fas fa-clock"></i> Pending</div></div>
        <div class="stat-box contacted"><div class="num"><?= e($ViewBag->ContactedCount) ?></div><div class="lbl"><i class="fas fa-phone"></i> Contacted</div></div>
        <div class="stat-box completed"><div class="num"><?= e($ViewBag->CompletedCount) ?></div><div class="lbl"><i class="fas fa-check-circle"></i> Completed</div></div>
    </div>

    <!-- Filters -->
    <div class="filter-tabs">
        <a href="/Admin/TutorRequests?status=all" class="filter-tab <?= $ViewBag->CurrentStatus === 'all' ? 'active' : '' ?>"><i class="fas fa-list"></i> All</a>
        <a href="/Admin/TutorRequests?status=Pending" class="filter-tab <?= $ViewBag->CurrentStatus === 'Pending' ? 'active' : '' ?>"><i class="fas fa-clock"></i> Pending</a>
        <a href="/Admin/TutorRequests?status=Contacted" class="filter-tab <?= $ViewBag->CurrentStatus === 'Contacted' ? 'active' : '' ?>"><i class="fas fa-phone"></i> Contacted</a>
        <a href="/Admin/TutorRequests?status=Completed" class="filter-tab <?= $ViewBag->CurrentStatus === 'Completed' ? 'active' : '' ?>"><i class="fas fa-check"></i> Completed</a>
    </div>

    <!-- Requests List -->
    <?php if ($Model === null || count($Model) === 0): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h5 style="color:#08224A;">No requests found</h5>
            <p style="color:#7A8CA0;">There are no tutor requests matching your filter.</p>
        </div>
    <?php else: ?>
        <?php foreach ($Model as $r):
            $waLink = $r->WhatsAppLink;
            $waNum = !is_blank($r->WhatsAppNumber) ? $r->WhatsAppNumber : $r->PhoneNumber;
        ?>

            <div class="req-card status-<?= e($r->Status) ?>" id="req-<?= e($r->Id) ?>">
                <span class="req-type-badge <?= e($r->RequestType) ?>">
                    <?php if ($r->RequestType === 'SpecificTutor'): ?>
                        <i class="fas fa-user-tie"></i>
                    <?php elseif ($r->RequestType === 'NeedTutor'): ?>

                        <i class="fas fa-hands-helping"></i>
                    <?php else: ?>

                        <i class="fas fa-map-marked-alt"></i>
                    <?php endif; ?>
                    <?= e($r->RequestTypeLabel) ?>
                </span>

                <h5>
                    <i class="fas fa-user-graduate" style="color:#08224A;"></i>
                    <?php if (!empty($r->StudentUserId)): ?><a href="/Profile/Show/<?= (int)$r->StudentUserId ?>" target="_blank" rel="noopener" class="tr-plink" title="প্রোফাইল দেখুন"><?= e($r->StudentName) ?></a><?php else: ?><?= e($r->StudentName) ?><?php endif; ?>
                    <span class="status-pill <?= e($r->Status) ?>"><?= e($r->Status) ?></span>
                </h5>

                <div class="req-meta">
                    <span><i class="fas fa-phone"></i><?= e($r->PhoneNumber) ?></span>
                    <?php if (!is_blank($r->WhatsAppNumber) && $r->WhatsAppNumber !== $r->PhoneNumber): ?>
                        <span><i class="fab fa-whatsapp"></i><?= e($r->WhatsAppNumber) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->Email)): ?>
                        <span><i class="fas fa-envelope"></i><?= e($r->Email) ?></span>
                    <?php endif; ?>
                    <span><i class="fas fa-calendar"></i><?= e(fmt_date($r->CreatedAt, 'd M Y, h:i A')) ?></span>
                </div>

                <div class="req-tags">
                    <?php if (!is_blank($r->TutorName)): ?>
                        <?php if (!empty($r->TeacherUserId)): ?><a class="req-tag tr-plink" href="/Profile/Show/<?= (int)$r->TeacherUserId ?>" target="_blank" rel="noopener" title="টিচারের প্রোফাইল দেখুন"><i class="fas fa-chalkboard-teacher"></i>Tutor: <?= e($r->TutorName) ?></a><?php else: ?><span class="req-tag"><i class="fas fa-chalkboard-teacher"></i>Tutor: <?= e($r->TutorName) ?></span><?php endif; ?>
                        <?php if (!empty($r->TeacherUserId)): ?><?= teacher_profile_open((int)$r->TeacherUserId)
                            ? '<span class="req-tag" style="background:#DCFCE7;color:#166534;"><i class="fas fa-circle-check"></i>টিচারের প্যাকেজ আছে</span>'
                            : '<span class="req-tag" style="background:#FEF3C7;color:#92400E;" title="টিচার রিকোয়েস্টের কথা জানে, কিন্তু প্যাকেজ কিনলে তবেই শিক্ষার্থীর তথ্য দেখবে আর Accept করে চ্যাট করতে পারবে"><i class="fas fa-lock"></i>টিচারের প্যাকেজ নেই — কিনলে দেখবে</span>' ?><?php endif; ?>
                    <?php endif; ?>
                    <?php if (!is_blank($r->TutorId)): ?>
                        <span class="req-tag"><i class="fas fa-id-badge"></i><?= e($r->TutorId) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->StudentClass)): ?>
                        <span class="req-tag"><i class="fas fa-graduation-cap"></i><?= e($r->StudentClass) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->RequiredSubject)): ?>
                        <span class="req-tag"><i class="fas fa-book"></i><?= e($r->RequiredSubject) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->PreferredArea)): ?>
                        <span class="req-tag"><i class="fas fa-map-marker-alt"></i><?= e($r->PreferredArea) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->TeachingMode)): ?>
                        <span class="req-tag"><i class="fas fa-laptop"></i><?= e($r->TeachingMode) ?></span>
                    <?php endif; ?>
                    <?php if (!is_blank($r->MonthlyBudget)): ?>
                        <span class="req-tag"><i class="fas fa-money-bill-wave"></i>৳<?= e($r->MonthlyBudget) ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!is_blank($r->AdditionalNotes)): ?>
                    <div style="margin-top:12px; padding:10px 14px; background:#F5FBFF; border-radius:8px; font-size:13px; color:#475569; border-left:3px solid #FFB300; line-height:1.6;">
                        <strong style="color:#08224A;">Notes:</strong> <?= e($r->AdditionalNotes) ?>
                    </div>
                <?php endif; ?>

                <?php if (!is_blank($r->AdminNote)): ?>
                    <div style="margin-top:8px; padding:10px 14px; background:#CFF2FC; border-radius:8px; font-size:13px; color:#08224A; border-left:3px solid #2ecc71;">
                        <strong>Admin Note:</strong> <?= e($r->AdminNote) ?>
                    </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="req-actions">
                    <?php if (!is_blank($waLink)): ?>
                        <a href="<?= e($waLink) ?>" target="_blank" class="btn-action btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>
                    <?php if (!is_blank($r->PhoneNumber)): ?>
                        <a href="tel:<?= e($r->PhoneNumber) ?>" class="btn-action btn-call">
                            <i class="fas fa-phone"></i> Call
                        </a>
                    <?php endif; ?>
                    <?php if (!is_blank($r->Email)): ?>
                        <a href="mailto:<?= e($r->Email) ?>" class="btn-action btn-email">
                            <i class="fas fa-envelope"></i> Email
                        </a>
                    <?php endif; ?>
                    <button class="btn-action btn-status" onclick="openStatusModal(<?= (int)$r->Id ?>, <?= e(js((string)$r->Status)) ?>)">
                        <i class="fas fa-edit"></i> Update Status
                    </button>
                    <?php $cv = AdminController::tutorRequestToPost($r); ?>
                    <button class="btn-action btn-convert" data-req="<?= (int)$r->Id ?>" data-title="<?= e($cv['title']) ?>" data-body="<?= e($cv['body']) ?>" onclick="openConvert(this)">
                        <i class="fas fa-wand-magic-sparkles"></i> Convert to Post
                    </button>
                    <button class="btn-action btn-delete" onclick="deleteRequest(<?= (int)$r->Id ?>, <?= e(js((string)$r->StudentName)) ?>)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<style>
    .btn-action.btn-convert { background: linear-gradient(135deg, #7C3AED, #6D28D9); color: #fff; border: none; }
    .btn-action.btn-convert:hover { background: linear-gradient(135deg, #6D28D9, #5B21B6); color: #fff; }
    .cv-lbl { font-weight: 700; color: #08224A; font-size: 13px; margin-bottom: 6px; display: block; }
    .cv-in { width: 100%; border-radius: 10px; padding: 11px 14px; border: 1.5px solid #DCECF5; font-size: 14.5px; }
    textarea.cv-in { min-height: 300px; line-height: 1.7; resize: vertical; }
    .cv-tip { font-size: 12.5px; color: #64748B; margin: 6px 0 14px; }
    .cv-btn { border: none; border-radius: 10px; padding: 10px 18px; font-weight: 700; display: inline-flex; align-items: center; gap: 7px; }
    .cv-copy { background: #E0F2FE; color: #075985; } .cv-pub { background: #16A34A; color: #fff; } .cv-pub:hover { background: #15803D; }
    .cv-ok { display: none; background: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; border-radius: 10px; padding: 10px 14px; margin-top: 4px; font-size: 14px; }
</style>
<!-- Convert to Post Modal -->
<div class="modal fade" id="convertModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px; border:none;">
            <div class="modal-header" style="background:#6D28D9; color:white; border-radius:16px 16px 0 0;">
                <h5 class="modal-title"><i class="fas fa-wand-magic-sparkles me-2"></i>Convert to Post</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:22px;">
                <input type="hidden" id="cvReq" />
                <label class="cv-lbl" for="cvTitle">শিরোনাম</label>
                <input type="text" id="cvTitle" class="cv-in" maxlength="300" />
                <div class="cv-tip">দরকার হলে এখানেই এডিট করুন।</div>
                <label class="cv-lbl" for="cvBody">পোস্টের লেখা</label>
                <textarea id="cvBody" class="cv-in" maxlength="4000"></textarea>
                <div class="cv-tip"><i class="fas fa-shield-halved"></i> অভিভাবকের নাম, মোবাইল আর ইমেইল পোস্টে রাখা হয়নি — নোটে নম্বর / লিংক থাকলে ••• দিয়ে ঢাকা।</div>
                <div class="cv-ok" id="cvOk"></div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #f0f0f0; padding:14px 22px; gap:8px;">
                <button type="button" class="cv-btn cv-copy" onclick="copyConvert(this)"><i class="far fa-copy"></i> কপি করুন</button>
                <button type="button" class="cv-btn cv-pub" id="cvPub" onclick="publishConvert()"><i class="fas fa-paper-plane"></i> Publish করুন</button>
            </div>
        </div>
    </div>
</div>

<!-- Status Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px; border:none;">
            <div class="modal-header" style="background:#02B8F5; color:white; border-radius:16px 16px 0 0;">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Status</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding:22px;">
                <input type="hidden" id="statusRequestId" />
                <div class="mb-3">
                    <label style="font-weight:700; color:#08224A; font-size:13px; margin-bottom:6px; display:block;">
                        Status
                    </label>
                    <select id="statusSelect" class="form-control" style="border-radius:10px; padding:11px 14px; border:1.5px solid #DCECF5;">
                        <option value="Pending">Pending</option>
                        <option value="Contacted">Contacted</option>
                        <option value="Completed">Completed</option>
                        <option value="Cancelled">Cancelled</option>
                        <option value="Accepted">Accepted (টিচার গ্রহণ করেছেন)</option>
                        <option value="Rejected">Rejected (টিচার গ্রহণ করেননি)</option>
                    </select>
                </div>
                <div>
                    <label style="font-weight:700; color:#08224A; font-size:13px; margin-bottom:6px; display:block;">
                        Admin Note (Optional)
                    </label>
                    <textarea id="statusNote" class="form-control" rows="3"
                              placeholder="Add a note about this request..."
                              style="border-radius:10px; padding:11px 14px; border:1.5px solid #DCECF5;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #f0f0f0; padding:14px 22px;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius:8px;">Cancel</button>
                <button type="button" class="btn" onclick="submitStatusUpdate()"
                        style="background:#02B8F5; color:white; border-radius:8px; padding:9px 28px; font-weight:600;">
                    <i class="fas fa-save me-1"></i> Update
                </button>
            </div>
        </div>
    </div>
</div>

<?php section_start('Scripts'); ?>
    <script>
        function getToken() {
            const t = document.querySelector('input[name="__RequestVerificationToken"]');
            return t ? t.value : '';
        }

        function openStatusModal(id, currentStatus) {
            document.getElementById('statusRequestId').value = id;
            document.getElementById('statusSelect').value = currentStatus;
            document.getElementById('statusNote').value = '';
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }

        function submitStatusUpdate() {
            const id = document.getElementById('statusRequestId').value;
            const status = document.getElementById('statusSelect').value;
            const note = document.getElementById('statusNote').value;

            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);
            formData.append('adminNote', note);
            formData.append('__RequestVerificationToken', getToken());

            fetch('/Admin/UpdateTutorRequestStatus', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) location.reload();
                })
                .catch(() => alert('Error updating status.'));
        }

        function openConvert(btn) {
            document.getElementById('cvReq').value = btn.dataset.req;
            document.getElementById('cvTitle').value = btn.dataset.title;
            document.getElementById('cvBody').value = btn.dataset.body;
            var ok = document.getElementById('cvOk'); ok.style.display = 'none'; ok.innerHTML = '';
            var pb = document.getElementById('cvPub'); pb.disabled = false; pb.innerHTML = '<i class="fas fa-paper-plane"></i> Publish করুন';
            new bootstrap.Modal(document.getElementById('convertModal')).show();
        }

        function copyConvert(btn) {
            var txt = document.getElementById('cvTitle').value.trim() + '\n\n' + document.getElementById('cvBody').value.trim();
            var done = function () { var h = btn.innerHTML; btn.innerHTML = '<i class="fas fa-check"></i> কপি হয়েছে'; setTimeout(function () { btn.innerHTML = h; }, 1800); };
            if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done, fallback); else fallback();
            function fallback() { var t = document.createElement('textarea'); t.value = txt; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) { alert('কপি করা যায়নি — লেখা সিলেক্ট করে কপি করুন।'); } t.remove(); }
        }

        function publishConvert() {
            var title = document.getElementById('cvTitle').value.trim(), body = document.getElementById('cvBody').value.trim();
            if (!title || !body) { alert('শিরোনাম আর লেখা দুটোই লাগবে।'); return; }
            if (!confirm('পোস্টটা এখনই টিউশন সার্কুলারে Publish করবেন?')) return;
            var pb = document.getElementById('cvPub'); pb.disabled = true; pb.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Publish হচ্ছে...';
            var fd = new FormData();
            fd.append('requestId', document.getElementById('cvReq').value);
            fd.append('title', title); fd.append('body', body);
            fd.append('__RequestVerificationToken', getToken());
            fetch('/Admin/QuickTuitionPost', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.success) { alert(d.message || 'Publish করা যায়নি।'); pb.disabled = false; pb.innerHTML = '<i class="fas fa-paper-plane"></i> Publish করুন'; return; }
                    var ok = document.getElementById('cvOk');
                    ok.innerHTML = '<i class="fas fa-circle-check"></i> ' + d.message + ' <a href="' + d.url + '" target="_blank" style="font-weight:700;">পোস্ট দেখুন →</a>';
                    ok.style.display = 'block'; pb.innerHTML = '<i class="fas fa-check"></i> Publish হয়েছে';
                })
                .catch(function () { alert('Publish করা যায়নি — আবার চেষ্টা করুন।'); pb.disabled = false; pb.innerHTML = '<i class="fas fa-paper-plane"></i> Publish করুন'; });
        }

        function deleteRequest(id, name) {
            if (!confirm(`Delete request from "${name}"?\n\nThis cannot be undone.`)) return;

            const formData = new FormData();
            formData.append('id', id);
            formData.append('__RequestVerificationToken', getToken());

            fetch('/Admin/DeleteTutorRequest', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    alert(data.message);
                    if (data.success) location.reload();
                })
                .catch(() => alert('Error deleting request.'));
        }
    </script>
<?php section_end(); ?>
