<?php
$ViewData['Title'] = 'Admin Dashboard';

$pendingTeacherCount = 0;

try {
    $requests = db()->GetAllTeacherRequests();
    $pendingTeacherCount = count(array_filter($requests, fn($r) => $r->Status === 'Pending'));
} catch (Throwable $ex) { }

$ViewBag->PendingCount = $pendingTeacherCount;
?>

<style>
    /* ===== Main Content Layout (uses _AdminSidebar) ===== */
    .admin-main-content {
        margin-left: 250px;
        padding: 20px;
        min-height: calc(100vh - 80px);
    }

    /* ===== Stats Cards ===== */
    .stats-card {
        transition: transform 0.2s;
    }

        .stats-card:hover {
            transform: translateY(-5px);
        }

    /* ===== Table ===== */
    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, .02);
    }

    .badge {
        padding: 0.5em 0.75em;
        font-weight: 600;
    }

    .card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, .07);
    }

    .card-header {
        border-radius: 12px 12px 0 0 !important;
    }

    .table th {
        font-weight: 600;
        color: #08224A;
    }

    .btn-sm {
        margin: 2px;
    }

    /* ===== User Detail Modal ===== */
    .user-detail-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #02B8F5;
    }

    .detail-section {
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f0f0f0;
    }

        .detail-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

    .detail-section-title {
        font-weight: 600;
        color: #08224A;
        font-size: 14px;
        margin-bottom: 8px;
        padding: 5px 10px;
        background-color: #F5FBFF;
        border-radius: 5px;
    }

        .detail-section-title i {
            margin-right: 8px;
            color: #028EA5;
        }

    .detail-row {
        display: flex;
        padding: 6px 10px;
        font-size: 13px;
        border-bottom: 1px solid #f8f8f8;
    }

        .detail-row:last-child {
            border-bottom: none;
        }

    .detail-label {
        width: 140px;
        color: #64748B;
        flex-shrink: 0;
        font-weight: 500;
    }

    .detail-value {
        color: #08224A;
        word-break: break-all;
    }

        .detail-value a {
            color: #08224A;
            text-decoration: underline;
        }

    /* ===== Modals ===== */
    .modal-content {
        background-color: #ffffff !important;
        border-radius: 16px !important;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15) !important;
    }

    .modal-header {
        background-color: #134856 !important;
        color: white !important;
        border-radius: 16px 16px 0 0 !important;
        padding: 15px 20px !important;
    }

        .modal-header .btn-close {
            filter: brightness(0) invert(1) !important;
        }

    .modal-body {
        padding: 20px !important;
        max-height: 70vh !important;
        overflow-y: auto !important;
        background-color: #ffffff !important;
    }

        .modal-body::-webkit-scrollbar {
            width: 6px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: #02B8F5;
            border-radius: 10px;
        }

            .modal-body::-webkit-scrollbar-thumb:hover {
                background: #0099D6;
            }

    .modal-footer {
        border-top: 1px solid #f0f0f0 !important;
        padding: 12px 20px !important;
        border-radius: 0 0 16px 16px !important;
        background-color: #fafafa !important;
    }

    .modal-backdrop {
        background-color: rgba(0, 0, 0, 0.4) !important;
    }

        .modal-backdrop.show {
            opacity: 1 !important;
        }

    .modal.fade .modal-dialog {
        transition: transform 0.3s ease-out;
        transform: scale(0.95);
    }

    .modal.show .modal-dialog {
        transform: scale(1);
    }

    /* ===== Responsive ===== */
    @media (max-width: 992px) {
        .admin-main-content {
            margin-left: 0;
            padding: 20px 15px;
        }
    }

    @media (max-width: 576px) {
        .detail-row {
            flex-direction: column;
            padding: 8px 10px;
        }

        .detail-label {
            width: 100%;
            font-weight: 600;
        }

        .detail-section-title {
            font-size: 13px;
        }

        .modal-body {
            max-height: 60vh !important;
            padding: 15px !important;
        }

        .user-detail-avatar {
            width: 60px;
            height: 60px;
        }
    }

    /* ===== All Users টেবিল — এক লাইনে পরিষ্কার ===== */
    .admin-cards-table { margin-bottom: 0; }
    .admin-cards-table th { font-size: 12px; text-transform: uppercase; letter-spacing: .3px; color: #64748B; white-space: nowrap; vertical-align: middle; }
    .admin-cards-table td { vertical-align: middle; }
    .admin-cards-table .au-id { color: #94A3B8; font-weight: 700; width: 44px; }
    .admin-cards-table .au-user { min-width: 220px; }
    .admin-cards-table .au-user b { display: block; color: #0F172A; font-size: 14.5px; line-height: 1.3; }
    .admin-cards-table .au-user small { display: block; color: #64748B; font-size: 12.5px; line-height: 1.4; }
    .admin-cards-table .au-user small.em { word-break: break-all; }
    .admin-cards-table .au-dt { white-space: nowrap; font-size: 13.5px; }
    .admin-cards-table .au-dt small { display: block; color: #94A3B8; font-size: 12px; }
    .admin-cards-table td .badge { white-space: nowrap; }
    .admin-cards-table .jv-badge { max-width: 170px; overflow: hidden; text-overflow: ellipsis; }
    .au-plink { color: inherit; text-decoration: none; } .au-plink:hover { text-decoration: underline; color: #0369A1; }
    .jv-stack { display: flex; flex-direction: column; gap: 4px; align-items: flex-start; }
    .jv-how { font-size: 12px; color: #475569; font-weight: 600; white-space: nowrap; max-width: 170px; overflow: hidden; text-overflow: ellipsis; }
    @media (max-width: 992px) { .jv-stack { align-items: flex-end; } }
    .au-acts { display: flex; gap: 6px; flex-wrap: nowrap; justify-content: flex-end; }
    .au-acts .btn { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; flex-shrink: 0; }
    @media (max-width: 992px) { .au-acts { flex-wrap: wrap; justify-content: flex-start; } .admin-cards-table .au-user { min-width: 0; } .au-u { text-align: right; min-width: 0; max-width: 70%; } }

    /* ===== Suspend ===== */
    .susp-badge { background: #08224A; color: #fff; margin-left: 4px; }
    .susp-until { display: block; font-size: 11px; color: #e74c3c; margin-top: 3px; white-space: nowrap; }
    .susp-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .susp-chips label { cursor: pointer; margin: 0; }
    .susp-chips input { position: absolute; opacity: 0; pointer-events: none; }
    .susp-chips span { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 20px; border: 1.5px solid #DCECF5; background: #fff; font-size: 13.5px; font-weight: 600; color: #334155; transition: all .15s; }
    .susp-chips input:checked + span { background: #02B8F5; border-color: #02B8F5; color: #08224A; }
    .susp-chips .perm input:checked + span { background: #e74c3c; border-color: #e74c3c; }
    .susp-chips input:focus-visible + span { outline: 2px solid #08224A; outline-offset: 2px; }
    .susp-summary { margin-top: 14px; padding: 10px 12px; border-radius: 10px; background: #FFF5F4; border: 1px solid #F5C6C0; color: #8B1E15; font-size: 13px; }
</style>

<!-- ===== Admin Sidebar (Partial) ===== -->
<?php partial('Shared/_AdminSidebar'); ?>

<!-- ===== Main Content ===== -->
<div class="admin-main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 style="color:#08224A;"><i class="fas fa-chart-pie me-2"></i>Dashboard</h2>
        <div>
            <span class="me-3" style="color:#08224A;">
                <i class="fas fa-user-circle me-1"></i> <?= e(session_get('UserFullName')) ?>
            </span>
            <span class="badge bg-success"><?= e(session_get('UserRole')) ?></span>
        </div>
    </div>

    <!-- ===== Stats Cards ===== -->
    <div class="row mb-4 admin-dash-stats">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card stats-card text-white" style="background: linear-gradient(135deg, #08224A, #134856);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6><i class="fas fa-users me-2"></i>Total Users</h6>
                            <h2 class="fw-bold"><?= e(count($Model)) ?></h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;"><i class="fas fa-users"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card stats-card text-white" style="background: linear-gradient(135deg, #2d7d46, #3a9e5a);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6><i class="fas fa-user-check me-2"></i>Active Users</h6>
                            <?php
                                $activeCount = 0;
                                foreach ($Model as $u) { if ($u->IsActive) $activeCount++; }
                            ?>
                            <h2 class="fw-bold"><?= e($activeCount) ?></h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;"><i class="fas fa-user-check"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card stats-card text-white" style="background: linear-gradient(135deg, #b8860b, #daa520);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6><i class="fas fa-user-cog me-2"></i>Admins</h6>
                            <?php
                                $adminCount = 0;
                                foreach ($Model as $u) { if ($u->Role === 'Admin') $adminCount++; }
                            ?>
                            <h2 class="fw-bold"><?= e($adminCount) ?></h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;"><i class="fas fa-user-cog"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card stats-card text-white" style="background: linear-gradient(135deg, #6f42c1, #8e63d9);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6><i class="fas fa-chalkboard-teacher me-2"></i>Pending Teachers</h6>
                            <h2 class="fw-bold"><?= e($ViewBag->PendingCount ?? 0) ?></h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;"><i class="fas fa-chalkboard-teacher"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== All Users ===== -->
    <div class="card shadow">
        <div class="card-header" style="background-color:#134856; color:white;">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Users</h5>
        </div>
        <div class="card-body">
            <?php $refMap = $ViewBag->RefMap ?? []; $refCount = count(array_filter($Model, fn($u) => isset($refMap[(int)$u->Id])));
                $howMap = $ViewBag->HowMap ?? []; $isSuperAdm = admin_is_super();
                $ptMap = $ViewBag->PartnerMap ?? []; $ptCount = count(array_filter($Model, fn($u) => isset($ptMap[(int)$u->Id]) && !isset($refMap[(int)$u->Id])));
                echo joined_via_css(); ?>
            <style>
                .au-search { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
                .au-search .box { flex: 1; min-width: 240px; display: flex; align-items: center; gap: 10px; border: 1.5px solid #CFE3EA; border-radius: 12px; padding: 0 14px; background: #fff; }
                .au-search .box:focus-within { border-color: #134856; box-shadow: 0 0 0 3px rgba(19,72,86,.1); }
                .au-search .box i { color: #94A3B8; }
                .au-search input { border: none; outline: none; height: 46px; flex: 1; min-width: 0; font-size: 15px; font-family: inherit; background: transparent; }
                .au-search select { height: 48px; border: 1.5px solid #CFE3EA; border-radius: 12px; padding: 0 12px; font-weight: 700; font-family: inherit; color: #134856; background: #fff; cursor: pointer; }
                .au-count { font-size: 13px; color: #64748B; margin: -4px 0 10px; font-weight: 600; }
            </style>
            <div class="au-search">
                <div class="box"><i class="fas fa-magnifying-glass"></i><input type="search" id="auQ" placeholder="নাম, ইমেইল, ইউজারনেম, মোবাইল বা ID দিয়ে খুঁজুন" autocomplete="off" /></div>
                <select id="auRole" aria-label="ধরন">
                    <option value="">সব ধরন</option><option value="user">User</option><option value="student">Student</option><option value="teacher">Teacher</option><option value="admin">Admin</option>
                </select>
            </div>
            <div class="au-count" id="auCount" hidden></div>
            <div class="jv-filter" id="jvFilter">
                <button type="button" class="on" data-jv="all">সব (<?= count($Model) ?>)</button>
                <button type="button" data-jv="ref"><i class="fas fa-gift"></i> রেফারেলে এসেছে (<?= (int)$refCount ?>)</button>
                <?php if ($ptMap): ?><button type="button" data-jv="partner"><i class="fas fa-handshake"></i> এজেন্সি লিংক / কোড থেকে (<?= count(array_filter($Model, fn($u) => isset($ptMap[(int)$u->Id]))) ?>)</button><?php endif; ?>
                <button type="button" data-jv="direct"><i class="fas fa-user-plus"></i> ডাইরেক্ট সাইনআপ (<?= count($Model) - (int)$refCount - (int)$ptCount ?>)</button>
            </div>
            <div class="table-responsive">
                <table class="table table-striped table-hover admin-cards-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined via</th>
                            <th>Created</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($Model as $user): $jvRef = $refMap[(int)$user->Id] ?? null; $jvPt = $ptMap[(int)$user->Id] ?? null; ?>
                            <tr data-jv="<?= trim(($jvRef ? 'ref ' : '') . ($jvPt ? 'partner' : '')) ?: 'direct' ?>" data-role="<?= e(strtolower(role_label((string)$user->Role, (int)$user->Id))) ?>"
                                data-s="<?= e(mb_strtolower(implode(' ', [(string)$user->Id, '#' . $user->Id, (string)$user->FullName, (string)$user->UserName, '@' . $user->UserName, (string)$user->Email, (string)($user->MobileNumber ?? '')]))) ?>">
                                <td data-label="ID" class="au-id"><?= e($user->Id) ?></td>
                                <td data-label="User" class="au-user"><div class="au-u"><b><a href="/Profile/Show/<?= (int)$user->Id ?>" target="_blank" rel="noopener" class="au-plink" title="প্রোফাইল দেখুন"><?= e(!is_blank($user->FullName) ? $user->FullName : $user->UserName) ?></a></b><small>@<?= e($user->UserName) ?></small><small class="em"><?= e($user->Email) ?></small></div></td>
                                <td data-label="Role">
                                    <?php
                                        $roleClass = $user->Role === 'Admin' ? 'bg-warning' : ($user->Role === 'Teacher' ? 'bg-info' : 'bg-secondary');
                                    ?>
                                    <?php $rl = role_label((string)$user->Role, (int)$user->Id); if ($rl === 'Student') $roleClass = 'bg-primary'; ?>
                                    <span class="badge <?= e($roleClass) ?>"><?= e($rl) ?></span>
                                </td>
                                <td data-label="Status">
                                    <?php
                                        $statusClass = $user->IsActive ? 'bg-success' : 'bg-danger';
                                        $statusText = $user->IsActive ? 'Active' : 'Inactive';
                                    ?>
                                    <span class="badge <?= e($statusClass) ?>"><?= e($statusText) ?></span>
                                    <?php $sp = $ViewBag->Suspensions[$user->Id] ?? null; ?>
                                    <?php if ($sp): ?>
                                        <span class="badge susp-badge" title="<?= e($sp->IsPermanent ? 'Permanent' : 'Until ' . fmt_date($sp->SuspendedUntil, 'd M Y, h:i A')) ?><?= !is_blank($sp->Reason) ? ' — ' . e($sp->Reason) : '' ?>">
                                            <i class="fas fa-user-slash"></i> Suspended
                                        </span>
                                        <small class="susp-until"><?= $sp->IsPermanent ? 'Permanent' : 'till ' . e(fmt_date($sp->SuspendedUntil, 'd M, h:i A')) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Joined via"><div class="jv-stack"><?= $jvPt && !$jvRef ? partner_badge_html($jvPt) : joined_via_html($jvRef) . partner_badge_html($jvPt) ?><?php $hw = $howMap[(int)$user->Id] ?? null; if ($hw): $ho = db()->ReferenceInfo((string)$hw->HowHeard); ?><span class="jv-how" title="<?= e('সাইনআপে বেছেছে: ' . $ho['label'] . ($hw->HowHeardNote ? ' — ' . $hw->HowHeardNote : '')) ?>"><i class="<?= e($ho['icon']) ?>" style="color:<?= e($ho['color']) ?>;"></i> <?= e($hw->HowHeard === 'other' && $hw->HowHeardNote ? $hw->HowHeardNote : $ho['label']) ?></span><?php endif; ?></div></td>
                                <td data-label="Created" class="au-dt"><?= e(fmt_date($user->CreatedAt, 'd M Y')) ?></td>
                                <td data-label="Last Login" class="au-dt"><?php if ($user->LastLoginAt): ?><div class="au-u"><?= e(fmt_date($user->LastLoginAt, 'd M Y')) ?><small><?= e(fmt_date($user->LastLoginAt, 'h:i A')) ?></small></div><?php else: ?><span style="color:#94A3B8;">Never</span><?php endif; ?></td>
                                <td class="td-actions"><div class="au-acts">
                                    <button class="btn btn-sm btn-info text-white" onclick="viewUser(<?= (int)$user->Id ?>)" title="View Full Profile">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning" onclick="changePassword(<?= (int)$user->Id ?>)" title="Change Password">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <?php
                                        $toggleClass = $user->IsActive ? 'btn-secondary' : 'btn-success';
                                        $toggleIcon = $user->IsActive ? 'fa-pause' : 'fa-play';
                                        $toggleTitle = $user->IsActive ? 'Disable' : 'Enable';
                                    ?>
                                    <button class="btn btn-sm <?= e($toggleClass) ?>"
                                            onclick="toggleStatus(<?= (int)$user->Id ?>, <?= $user->IsActive ? 'false' : 'true' ?>)"
                                            title="<?= e($toggleTitle) ?>">
                                        <i class="fas <?= e($toggleIcon) ?>"></i>
                                    </button>
                                    <?php if ($user->Role !== 'Admin'): ?>
                                        <?php if ($sp): ?>
                                            <button class="btn btn-sm btn-outline-success" onclick="unsuspendUser(<?= (int)$user->Id ?>, <?= e(js($user->FullName ?: $user->UserName)) ?>)" title="Unsuspend">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-dark" onclick="openSuspend(<?= (int)$user->Id ?>, <?= e(js($user->FullName ?: $user->UserName)) ?>)" title="Suspend">
                                                <i class="fas fa-user-slash"></i>
                                            </button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($user->UserName !== 'admin' && $isSuperAdm && (int)$user->Id !== (int)current_user_id()): ?>
                                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?= (int)$user->Id ?>, <?= e(js($user->FullName ?: $user->UserName)) ?>)" title="পুরোপুরি মুছুন (শুধু Super Admin)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ===== ✅ Suspend Modal ===== -->
<div class="modal fade" id="suspendModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#08224A; color:#fff;">
                <h5 class="modal-title" style="color:#fff;"><i class="fas fa-user-slash me-2"></i>Suspend User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="suspUserId" />
                <p style="margin:0 0 12px; color:#334155;">ইউজার: <strong id="suspUserName"></strong></p>

                <label class="form-label fw-semibold">কতদিনের জন্য Suspend?</label>
                <div class="susp-chips">
                    <label><input type="radio" name="suspDur" value="1h" /> <span>১ ঘণ্টা</span></label>
                    <label><input type="radio" name="suspDur" value="1d" checked /> <span>১ দিন</span></label>
                    <label><input type="radio" name="suspDur" value="2d" /> <span>২ দিন</span></label>
                    <label><input type="radio" name="suspDur" value="3d" /> <span>৩ দিন</span></label>
                    <label><input type="radio" name="suspDur" value="7d" /> <span>৭ দিন</span></label>
                    <label><input type="radio" name="suspDur" value="30d" /> <span>৩০ দিন</span></label>
                    <label><input type="radio" name="suspDur" value="custom" /> <span><i class="far fa-calendar-alt"></i> নিজে সেট করুন</span></label>
                    <label class="perm"><input type="radio" name="suspDur" value="permanent" /> <span><i class="fas fa-ban"></i> পারমানেন্ট</span></label>
                </div>

                <div id="suspCustomBox" style="display:none;" class="mt-3">
                    <label class="form-label fw-semibold" for="suspUntil">কখন পর্যন্ত?</label>
                    <input type="datetime-local" class="form-control" id="suspUntil" />
                </div>

                <div class="mt-3">
                    <label class="form-label fw-semibold" for="suspReason">কারণ <span style="font-weight:400; color:#7A8CA0;">(ঐচ্ছিক — ইউজার লগইন পেজে দেখতে পাবে)</span></label>
                    <textarea class="form-control" id="suspReason" rows="3" maxlength="500" placeholder="যেমন: ভুয়া টিউশন পোস্ট / অশোভন কমেন্ট"></textarea>
                </div>

                <div class="susp-summary" id="suspSummary"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="suspSubmit" onclick="submitSuspend()"><i class="fas fa-user-slash me-1"></i> Suspend</button>
            </div>
        </div>
    </div>
</div>

<!-- ===== User Details Modal ===== -->
<div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user me-2"></i>User Full Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="userDetails">
                <div class="text-center py-5">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading user profile...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ===== Password Modal ===== -->
<div class="modal fade" id="passwordModal" tabindex="-1" aria-labelledby="passwordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background-color:#02B8F5; color:white;">
                <h5 class="modal-title" id="passwordModalLabel">
                    <i class="fas fa-key me-2"></i>Change Password
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="padding: 25px;">
                <input type="hidden" id="passwordUserId" />
                <div class="text-center mb-4">
                    <i class="fas fa-lock" style="font-size: 48px; color: #08224A; opacity: 0.3;"></i>
                    <p class="text-muted mt-2">Enter new password for the user</p>
                </div>
                <div class="mb-3">
                    <label for="newPassword" class="form-label fw-bold" style="color: #08224A;">
                        <i class="fas fa-key me-1"></i> New Password
                    </label>
                    <input type="password" id="newPassword" class="form-control" placeholder="Min 6 characters" style="border-radius: 8px; padding: 12px 15px;" />
                    <small class="text-muted" style="display: block; margin-top: 5px;">
                        <i class="fas fa-info-circle me-1"></i> Password must be at least 6 characters
                    </small>
                </div>
                <div class="mb-3">
                    <label for="confirmNewPassword" class="form-label fw-bold" style="color: #08224A;">
                        <i class="fas fa-check-double me-1"></i> Confirm Password
                    </label>
                    <input type="password" id="confirmNewPassword" class="form-control" placeholder="Confirm new password" style="border-radius: 8px; padding: 12px 15px;" />
                </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #eee; padding: 15px 25px;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 8px;">
                    <i class="fas fa-times me-1"></i> Cancel
                </button>
                <button type="button" class="btn btn-success" onclick="submitPassword()" style="background-color: #02B8F5; border-color: #02B8F5; border-radius: 8px; padding: 10px 25px;">
                    <i class="fas fa-save me-1"></i> Update Password
                </button>
            </div>
        </div>
    </div>
</div>

<?php section_start('Scripts'); ?>
    <script>
        // ===== Change Admin Password (from Sidebar) =====
        function changeAdminPassword() {
            var currentUserId = <?= js((string)session_get('UserId')) ?>;
            if (currentUserId) { changePassword(parseInt(currentUserId)); }
            else { alert('User ID not found. Please login again.'); }
        }

        var userId = 0;

        function changePassword(id) {
            userId = id;
            document.getElementById('passwordUserId').value = id;
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmNewPassword').value = '';
            var modal = new bootstrap.Modal(document.getElementById('passwordModal'));
            modal.show();
        }

        function submitPassword() {
            var password = document.getElementById('newPassword').value;
            var confirmPassword = document.getElementById('confirmNewPassword').value;

            if (password.length < 6) { alert('Password must be at least 6 characters'); return; }
            if (password !== confirmPassword) { alert('Passwords do not match'); return; }

            var id = document.getElementById('passwordUserId').value;
            if (!id) { alert('User ID not found'); return; }

            var formData = new FormData();
            formData.append('id', id);
            formData.append('newPassword', password);

            var token = document.querySelector('input[name="__RequestVerificationToken"]');
            var headers = {};
            if (token) { headers['RequestVerificationToken'] = token.value; }

            var btn = document.querySelector('#passwordModal .btn-success');
            var originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Updating...';
            btn.disabled = true;

            fetch('/Admin/UpdatePassword', {
                method: 'POST',
                body: formData,
                headers: headers
            })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    alert(data.message);
                    if (data.success) {
                        var modal = bootstrap.Modal.getInstance(document.getElementById('passwordModal'));
                        if (modal) { modal.hide(); }
                        location.reload();
                    }
                })
                .catch(function (error) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    alert('Error updating password: ' + error.message);
                });
        }

        // ===== View User Details =====
        function viewUser(id) {
            var detailsDiv = document.getElementById('userDetails');
            detailsDiv.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-success" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2 text-muted">Loading user profile...</p></div>';

            fetch('/Admin/UserDetails?id=' + id)
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data.success) {
                        var u = data.user;
                        var profileImage = u.profileImageLink || 'https://i.ibb.co/fd9s88Y/IMG-6916-1.png';
                        var roleBadge = u.role == 'Admin' ? 'bg-warning' : (u.role == 'Teacher' ? 'bg-info' : 'bg-secondary');
                        var statusBadge = u.isActive ? 'bg-success' : 'bg-danger';
                        var statusText = u.isActive ? 'Active' : 'Inactive';
                        var notProvided = 'Not provided';

                        var html = '';
                        html += '<div class="text-center mb-3">';
                        html += '<img src="' + profileImage + '" alt="ইউজারের প্রোফাইল ছবি" class="user-detail-avatar" />';
                        html += '<h5 class="mt-2" style="color:#08224A;">' + u.fullName + '</h5>';
                        html += '<div><span class="badge ' + roleBadge + '">' + u.role + '</span><span class="badge ' + statusBadge + ' ms-1">' + statusText + '</span></div>';
                        html += '<p class="text-muted small mt-1">' + u.userName + ' • ' + u.email + '</p>';
                        html += '</div>';

                        html += '<div class="detail-section">';
                        html += '<div class="detail-section-title"><i class="fas fa-id-card"></i>Basic Information</div>';
                        html += '<div class="detail-row"><span class="detail-label">ID</span><span class="detail-value">' + u.id + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Username</span><span class="detail-value"><strong>' + u.userName + '</strong></span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Full Name</span><span class="detail-value">' + u.fullName + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Email</span><span class="detail-value">' + u.email + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Mobile Number</span><span class="detail-value">' + (u.mobileNumber || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Joined via</span><span class="detail-value">' + (u.joinedVia || '') + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Created At</span><span class="detail-value">' + u.createdAt + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Last Login</span><span class="detail-value">' + u.lastLoginAt + '</span></div>';
                        html += '</div>';

                        html += '<div class="detail-section">';
                        html += '<div class="detail-section-title"><i class="fas fa-info-circle"></i>Additional Information</div>';
                        html += '<div class="detail-row"><span class="detail-label">Gender</span><span class="detail-value">' + (u.gender || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Age Range</span><span class="detail-value">' + (u.ageRange || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Primary Device</span><span class="detail-value">' + (u.primaryDeviceType || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Years of Experience</span><span class="detail-value">' + (u.yearsOfExperience || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Area Type</span><span class="detail-value">' + (u.areaType || notProvided) + '</span></div>';
                        html += '</div>';

                        html += '<div class="detail-section">';
                        html += '<div class="detail-section-title"><i class="fas fa-map-marker-alt"></i>Address</div>';
                        html += '<div class="detail-row"><span class="detail-label">Country</span><span class="detail-value">' + (u.country || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Street Address</span><span class="detail-value">' + (u.streetAddress || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Permanent Address</span><span class="detail-value">' + (u.permanentAddress || notProvided) + '</span></div>';
                        html += '</div>';

                        html += '<div class="detail-section">';
                        html += '<div class="detail-section-title"><i class="fas fa-graduation-cap"></i>Education</div>';
                        html += '<div class="detail-row"><span class="detail-label">Education Level</span><span class="detail-value">' + (u.educationLevel || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Currently Studying</span><span class="detail-value">' + (u.currentStudyStatus || 'No') + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Exam/Degree Title</span><span class="detail-value">' + (u.examDegreeTitle || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Institution Name</span><span class="detail-value">' + (u.institutionName || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Passing Year</span><span class="detail-value">' + (u.passingYear || notProvided) + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">CSE/CS Student</span><span class="detail-value">' + (u.isCSEStudent ? 'Yes' : 'No') + '</span></div>';
                        html += '</div>';

                        html += '<div class="detail-section">';
                        html += '<div class="detail-section-title"><i class="fas fa-link"></i>Important Links</div>';
                        var cvLink = u.cvLink ? '<a href="' + u.cvLink + '" target="_blank">View CV <i class="fas fa-external-link-alt"></i></a>' : notProvided;
                        var githubLink = u.githubProfile ? '<a href="' + u.githubProfile + '" target="_blank">View Github <i class="fas fa-external-link-alt"></i></a>' : notProvided;
                        var portfolioLink = u.portfolioLink ? '<a href="' + u.portfolioLink + '" target="_blank">View Portfolio <i class="fas fa-external-link-alt"></i></a>' : notProvided;
                        var linkedinLink = u.linkedInProfile ? '<a href="' + u.linkedInProfile + '" target="_blank">View LinkedIn <i class="fas fa-external-link-alt"></i></a>' : notProvided;
                        var profileImageLink = u.profileImageLink ? '<a href="' + u.profileImageLink + '" target="_blank">View Image <i class="fas fa-external-link-alt"></i></a>' : notProvided;
                        html += '<div class="detail-row"><span class="detail-label">CV Link</span><span class="detail-value">' + cvLink + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Github Profile</span><span class="detail-value">' + githubLink + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Portfolio Link</span><span class="detail-value">' + portfolioLink + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">LinkedIn Profile</span><span class="detail-value">' + linkedinLink + '</span></div>';
                        html += '<div class="detail-row"><span class="detail-label">Profile Image</span><span class="detail-value">' + profileImageLink + '</span></div>';
                        html += '</div>';

                        detailsDiv.innerHTML = html;
                        var modal = new bootstrap.Modal(document.getElementById('userModal'));
                        modal.show();
                    } else {
                        detailsDiv.innerHTML = '<div class="alert alert-danger text-center">User not found</div>';
                    }
                })
                .catch(function (error) {
                    detailsDiv.innerHTML = '<div class="alert alert-danger text-center">Error loading user details</div>';
                });
        }

        // ===== Toggle User Status =====
        function toggleStatus(id, isActive) {
            var action = isActive ? 'activate' : 'deactivate';
            if (!confirm('Are you sure you want to ' + action + ' this user?')) { return; }

            var formData = new FormData();
            formData.append('id', id);
            formData.append('isActive', isActive);

            var token = document.querySelector('input[name="__RequestVerificationToken"]');
            var headers = {};
            if (token) { headers['RequestVerificationToken'] = token.value; }

            fetch('/Admin/ToggleUserStatus', { method: 'POST', body: formData, headers: headers })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    alert(data.message);
                    if (data.success) { location.reload(); }
                })
                .catch(function () { alert('Error toggling user status'); });
        }

        // ============================================================
        // ===== ✅ SUSPEND / UNSUSPEND =====
        // ============================================================
        function suspToken() { var t = document.querySelector('input[name="__RequestVerificationToken"]'); return t ? t.value : ''; }
        function suspDur() { var r = document.querySelector('input[name="suspDur"]:checked'); return r ? r.value : ''; }
        function pad2(n) { return (n < 10 ? '0' : '') + n; }
        function toLocalInput(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()) + 'T' + pad2(d.getHours()) + ':' + pad2(d.getMinutes()); }

        function suspUpdateSummary() {
            var d = suspDur(), box = document.getElementById('suspSummary');
            document.getElementById('suspCustomBox').style.display = d === 'custom' ? 'block' : 'none';
            var add = { '1h': 3600e3, '1d': 864e5, '2d': 2 * 864e5, '3d': 3 * 864e5, '7d': 7 * 864e5, '30d': 30 * 864e5 }[d];
            var until = null;
            if (add) until = new Date(Date.now() + add);
            if (d === 'custom') { var v = document.getElementById('suspUntil').value; until = v ? new Date(v) : null; }
            if (d === 'permanent') box.innerHTML = '<i class="fas fa-ban"></i> ইউজার <b>স্থায়ীভাবে</b> লগইন করতে পারবে না (আপনি Unsuspend না করা পর্যন্ত)।';
            else if (until) box.innerHTML = '<i class="far fa-clock"></i> Suspend থাকবে <b>' + until.toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }) + '</b> পর্যন্ত।';
            else box.innerHTML = '<i class="far fa-clock"></i> তারিখ ও সময় দিন।';
        }

        function openSuspend(id, name) {
            document.getElementById('suspUserId').value = id;
            document.getElementById('suspUserName').textContent = name;
            document.getElementById('suspReason').value = '';
            document.querySelector('input[name="suspDur"][value="1d"]').checked = true;
            var min = new Date(Date.now() + 5 * 60e3);
            var u = document.getElementById('suspUntil');
            u.min = toLocalInput(min); u.value = toLocalInput(new Date(Date.now() + 864e5));
            suspUpdateSummary();
            new bootstrap.Modal(document.getElementById('suspendModal')).show();
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('input[name="suspDur"]').forEach(function (r) { r.addEventListener('change', suspUpdateSummary); });
            var u = document.getElementById('suspUntil'); if (u) u.addEventListener('input', suspUpdateSummary);
        });

        function submitSuspend() {
            var d = suspDur();
            var fd = new FormData();
            fd.append('id', document.getElementById('suspUserId').value);
            fd.append('duration', d);
            fd.append('reason', document.getElementById('suspReason').value.trim());
            if (d === 'custom') {
                var v = document.getElementById('suspUntil').value;
                if (!v) { alert('তারিখ ও সময় দিন।'); return; }
                // ব্রাউজারের লোকাল সময় → সার্ভার (Asia/Dhaka) এর জন্য "Y-m-d H:i"
                fd.append('until', v.replace('T', ' '));
            }
            fd.append('__RequestVerificationToken', suspToken());
            var btn = document.getElementById('suspSubmit'); btn.disabled = true;
            fetch('/Admin/SuspendUser', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (data) { alert(data.message); if (data.success) location.reload(); else btn.disabled = false; })
                .catch(function () { alert('Error suspending user'); btn.disabled = false; });
        }

        function unsuspendUser(id, name) {
            if (!confirm(name + ' — Suspend তুলে নেবেন? ইউজার আবার লগইন করতে পারবে।')) return;
            var fd = new FormData();
            fd.append('id', id); fd.append('__RequestVerificationToken', suspToken());
            fetch('/Admin/UnsuspendUser', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (data) { alert(data.message); if (data.success) location.reload(); })
                .catch(function () { alert('Error'); });
        }

        // ===== Delete User =====
        function deleteUser(id, name) {
            if (!confirm('⚠️ "' + (name || 'এই ইউজার') + '" কে পুরোপুরি মুছে ফেলবেন?\n\nতার অ্যাকাউন্ট, পোস্ট, কমেন্ট, পেমেন্ট ও রিসিট, প্যাকেজ, চ্যাট, রেফারেল, উইথড্র, নোটিফিকেশন — সব ডাটা চিরতরে মুছে যাবে। আর ফেরত আনা যাবে না।')) { return; }
            var typed = prompt('নিশ্চিত করতে DELETE লিখুন:', '');
            if (typed === null || typed.trim().toUpperCase() !== 'DELETE') { alert('মোছা হয়নি।'); return; }

            var formData = new FormData();
            formData.append('id', id);
            var token = document.querySelector('input[name="__RequestVerificationToken"]');
            var headers = {};
            if (token) { headers['RequestVerificationToken'] = token.value; }

            fetch('/Admin/DeleteUser', { method: 'POST', body: formData, headers: headers })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    alert(data.message);
                    if (data.success) { location.reload(); }
                })
                .catch(function () { alert('Error deleting user'); });
        }

        // ===== Enter Key Handling in Password Modal =====
        document.addEventListener('DOMContentLoaded', function () {
            var passwordField = document.getElementById('newPassword');
            var confirmField = document.getElementById('confirmNewPassword');
            if (passwordField) {
                passwordField.addEventListener('keypress', function (e) { if (e.key === 'Enter') confirmField.focus(); });
            }
            if (confirmField) {
                confirmField.addEventListener('keypress', function (e) { if (e.key === 'Enter') submitPassword(); });
            }
        });
    </script>
<?php section_end(); ?>
<script>
    // All Users: খোঁজা (নাম / ইমেইল / ইউজারনেম / মোবাইল / ID) + ধরন + রেফারেল / ডাইরেক্ট ফিল্টার — সব একসাথে
    (function () {
        var box = document.getElementById('jvFilter'), q = document.getElementById('auQ'), role = document.getElementById('auRole'), cnt = document.getElementById('auCount');
        var jv = 'all';
        function apply() {
            var v = q ? q.value.trim().toLowerCase().replace(/\s+/g, ' ') : '', r = role ? role.value : '', n = 0, total = 0;
            var words = v ? v.split(' ') : [];
            document.querySelectorAll('tr[data-jv]').forEach(function (tr) {
                total++;
                var s = tr.getAttribute('data-s') || '';
                var ok = (jv === 'all' || tr.getAttribute('data-jv').split(' ').indexOf(jv) !== -1)
                    && (!r || tr.getAttribute('data-role') === r)
                    && words.every(function (w) { return s.indexOf(w) !== -1; });
                tr.style.display = ok ? '' : 'none'; if (ok) n++;
            });
            if (cnt) { cnt.hidden = !(v || r || jv !== 'all'); cnt.textContent = n ? n + ' জন পাওয়া গেছে (মোট ' + total + ')' : 'কাউকে পাওয়া যায়নি — বানান মিলিয়ে দেখুন।'; cnt.style.color = n ? '' : '#DC2626'; }
        }
        if (box) box.addEventListener('click', function (e) {
            var b = e.target.closest('button[data-jv]'); if (!b) return;
            box.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
            jv = b.getAttribute('data-jv'); apply();
        });
        if (q) q.addEventListener('input', apply);
        if (role) role.addEventListener('change', apply);
    })();
</script>
