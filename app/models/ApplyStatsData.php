<?php
/**
 * পোস্টের Apply হিসাব — শুধু Super Admin দেখে (Tuition Circular আর Want to Teach পোস্টে)।
 *  - কে Apply করেছে, কবে, আর কোন প্যাকেজ (কত টাকার) দিয়ে
 *  - নতুন কলাম নিজে থেকে যোগ হয়: TuitionCircularApplications.ViaSubId,
 *    TutorRequests.TeachPostId + ViaSubId  (আগের কোনো ডাটা বদলায় না)
 *  - পুরনো Apply-তে ViaSubId নেই → Apply-এর সময় কোন প্যাকেজ চালু ছিল দেখে বের করা হয়
 */
trait ApplyStatsData
{
    private bool $applyStatsReady = false;

    public function EnsureApplyStatsCols(): void
    {
        if ($this->applyStatsReady) return;
        $this->applyStatsReady = true;
        try { $this->EnsureCircularApplicationsTable(); } catch (Throwable $e) { }
        try { $this->EnsureTutorRequestUserColumns(); } catch (Throwable $e) { }
        $add = function (string $table, string $col) {
            try { $this->pdo->query("SELECT `$col` FROM `$table` LIMIT 1"); }
            catch (Throwable $e) { try { $this->pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` INT NULL"); } catch (Throwable $e2) { error_log('[apply stats col] ' . $e2->getMessage()); } }
        };
        $add('TuitionCircularApplications', 'ViaSubId');
        $add('TutorRequests', 'TeachPostId');
        $add('TutorRequests', 'ViaSubId');
    }

    /** এই মুহূর্তে ইউজারের কোন প্যাকেজ Apply করার সুযোগ দিচ্ছে ($aud = Teacher | Student) — পেইড প্যাকেজ আগে */
    public function CurrentAccessSubId(int $userId, string $aud): ?int
    {
        try {
            $this->EnsurePaymentTables();
            $v = $this->scalar('SELECT `Id` FROM `UserSubscriptions` WHERE `UserId` = :u AND `Audience` = :a AND (`EndsAt` IS NULL OR `EndsAt` > :n)'
                . ($aud === 'Student' ? ' AND (`PostsTotal` = 0 OR `PostsUsed` < `PostsTotal`)' : '')
                . ' ORDER BY (COALESCE(`PaymentId`, 0) = 0), `EndsAt` DESC, `Id` DESC LIMIT 1', ['u' => $userId, 'a' => $aud, 'n' => now()]);
            return $v ? (int)$v : null;
        } catch (Throwable $e) { return null; }
    }

    public function SetCircularApplyVia(int $postId, int $teacherId, ?int $subId): void
    {
        if (!$subId) return;
        try {
            $this->EnsureApplyStatsCols();
            $this->exec('UPDATE `TuitionCircularApplications` SET `ViaSubId` = :s WHERE `PostId` = :p AND `TeacherId` = :t', ['s' => $subId, 'p' => $postId, 't' => $teacherId]);
        } catch (Throwable $e) { error_log('[apply via] ' . $e->getMessage()); }
    }

    public function SetTeachPostApply(int $reqId, int $teachPostId, ?int $subId): void
    {
        try {
            $this->EnsureApplyStatsCols();
            $this->exec('UPDATE `TutorRequests` SET `TeachPostId` = :p, `ViaSubId` = :s WHERE `Id` = :i', ['p' => $teachPostId ?: null, 's' => $subId, 'i' => $reqId]);
        } catch (Throwable $e) { error_log('[teach apply] ' . $e->getMessage()); }
    }

    /** @return array<int, Obj[]> postId => Apply-এর তালিকা (নতুন আগে) */
    public function GetCircularApplyStats(array $postIds): array
    {
        $postIds = array_values(array_unique(array_filter(array_map('intval', $postIds))));
        if (!$postIds) return [];
        try {
            $this->EnsureApplyStatsCols();
            $in = implode(',', $postIds);
            $rows = $this->all("SELECT a.`Id` AS `AppId`, a.`PostId`, a.`TeacherId` AS `Uid`, a.`ViaSubId`, a.`CreatedAt`, a.`Status`, u.`FullName`, u.`UserName`
                FROM `TuitionCircularApplications` a LEFT JOIN `Users` u ON u.`Id` = a.`TeacherId`
                WHERE a.`PostId` IN ($in) ORDER BY a.`CreatedAt` DESC, a.`Id` DESC");
            return $this->decorateApplyRows($rows, 'Teacher', 'TApply');
        } catch (Throwable $e) { error_log('[circular apply stats] ' . $e->getMessage()); return []; }
    }

    /** @return array<int, Obj[]> teachPostId => শিক্ষার্থীদের Apply */
    public function GetTeachPostApplyStats(array $postIds): array
    {
        $postIds = array_values(array_unique(array_filter(array_map('intval', $postIds))));
        if (!$postIds) return [];
        try {
            $this->EnsureApplyStatsCols();
            $in = implode(',', $postIds);
            $rows = $this->all("SELECT r.`Id` AS `AppId`, r.`TeachPostId` AS `PostId`, r.`StudentUserId` AS `Uid`, r.`ViaSubId`, r.`CreatedAt`, r.`Status`, COALESCE(u.`FullName`, r.`StudentName`) AS `FullName`, u.`UserName`
                FROM `TutorRequests` r LEFT JOIN `Users` u ON u.`Id` = r.`StudentUserId`
                WHERE r.`TeachPostId` IN ($in) ORDER BY r.`CreatedAt` DESC, r.`Id` DESC");
            return $this->decorateApplyRows($rows, 'Student', 'SApply');
        } catch (Throwable $e) { error_log('[teach apply stats] ' . $e->getMessage()); return []; }
    }

    /** প্রতিটা Apply-এ Via (কোন প্যাকেজ, কত টাকা) বসায় */
    private function decorateApplyRows(array $rows, string $mainAud, string $applyAud): array
    {
        $uids = array_values(array_unique(array_filter(array_map(fn($r) => (int)$r->Uid, $rows))));
        $subs = [];
        if ($uids) {
            $this->EnsurePaymentTables();
            foreach ($this->all('SELECT s.`Id`, s.`UserId`, s.`PaymentId`, s.`PackageName`, s.`Audience`, s.`EndsAt`, s.`PostsUsed`, s.`CreatedAt`, p.`Amount`
                FROM `UserSubscriptions` s LEFT JOIN `PaymentRequests` p ON p.`Id` = s.`PaymentId`
                WHERE s.`UserId` IN (' . implode(',', $uids) . ') AND s.`Audience` IN (:a, :b) ORDER BY s.`Id`', ['a' => $mainAud, 'b' => $applyAud]) as $s) {
                $subs[(int)$s->UserId][] = $s;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $mine = $subs[(int)$r->Uid] ?? [];
            $sub = null;
            if ($r->ViaSubId) foreach ($mine as $s) if ((int)$s->Id === (int)$r->ViaSubId) { $sub = $s; break; }
            if (!$sub) {
                // Apply-এর সময় চালু প্যাকেজ (পেইড আগে)
                $at = (string)$r->CreatedAt; $best = null;
                foreach ($mine as $s) {
                    if ($s->Audience !== $mainAud || (string)$s->CreatedAt > $at || ($s->EndsAt !== null && (string)$s->EndsAt <= $at)) continue;
                    if (!$best || (empty($best->PaymentId) && !empty($s->PaymentId))) $best = $s;
                }
                if (!$best) foreach ($mine as $s) {
                    if ($s->Audience === $applyAud && (string)$s->CreatedAt <= $at && (int)$s->PostsUsed > 0) { $best = $s; break; }
                }
                $sub = $best;
            }
            $r->IsApply = $sub && $sub->Audience === $applyAud;
            $r->IsFree = $sub && empty($sub->PaymentId);
            $r->Amount = $sub && !empty($sub->PaymentId) ? (int)$sub->Amount : 0;
            $r->ViaName = $sub ? ($r->IsApply ? '১টা Apply' : (trim((string)$sub->PackageName) ?: 'প্যাকেজ')) : '';
            $out[(int)$r->PostId][] = $r;
        }
        return $out;
    }

    /**
     * একটা Apply এর পুরো বিস্তারিত (Super Admin): স্ট্যাটাস, পোস্টদাতার প্যাকেজ, নোটিফিকেশন, চ্যাট।
     * $kind = 'c' (Tuition Circular এ টিচারের Apply) | 't' (Want to Teach এ শিক্ষার্থীর Apply)
     */
    public function GetApplyDetail(string $kind, int $id): ?array
    {
        try {
            $this->EnsureApplyStatsCols(); $this->EnsureChatTables(); $this->EnsurePaymentTables();
            if ($kind === 'c') {
                $a = $this->one('SELECT a.`Id`, a.`PostId`, a.`TeacherId`, a.`Status`, a.`CreatedAt`, a.`UpdatedAt`, p.`UserId` AS `OwnerId`
                    FROM `TuitionCircularApplications` a INNER JOIN `TuitionCircularPosts` p ON p.`Id` = a.`PostId` WHERE a.`Id` = :i', ['i' => $id]);
                if (!$a) return null;
                $applicant = (int)$a->TeacherId; $poster = (int)$a->OwnerId; $teacher = $applicant; $student = $poster;
                $posterAud = 'Student'; $chatKind = 'app';
                $nPoster = ['New Teacher Application', 'আপনি টিচারের রিকোয়েস্ট পেয়েছেন'];
                $nApplicant = ['Application Accepted 🎉', 'Application Not Selected'];
            } else {
                $a = $this->one('SELECT r.`Id`, r.`TeachPostId` AS `PostId`, r.`StudentUserId`, r.`TeacherUserId`, r.`StudentName`, r.`Status`, r.`CreatedAt`, r.`UpdatedAt`
                    FROM `TutorRequests` r WHERE r.`Id` = :i', ['i' => $id]);
                if (!$a) return null;
                $applicant = (int)$a->StudentUserId; $poster = (int)$a->TeacherUserId; $teacher = $poster; $student = $applicant;
                $posterAud = 'Teacher'; $chatKind = 'req';
                $nPoster = ['📩 New Tutor Request!', '📩 আপনি টিউশন রিকোয়েস্ট পেয়েছেন'];
                $nApplicant = ['Request Accepted 🎉', 'Request Not Accepted'];
            }
            $users = [];
            foreach ([$applicant, $poster] as $u) if ($u) { $x = $this->one('SELECT `Id`, `FullName`, `UserName` FROM `Users` WHERE `Id` = :i', ['i' => $u]); if ($x) $users[$u] = trim((string)$x->FullName) ?: (string)$x->UserName; }
            $nm = fn($u) => $users[$u] ?? ($u ? 'ID ' . $u : (string)($a->StudentName ?? 'অতিথি'));

            // পোস্টদাতার প্যাকেজ (নতুনটা আগে)
            $pkgs = [];
            if ($poster) foreach ($this->all('SELECT s.`PackageName`, s.`Audience`, s.`EndsAt`, s.`PaymentId`, s.`PostsTotal`, s.`PostsUsed`, s.`CreatedAt`, p.`Amount`
                FROM `UserSubscriptions` s LEFT JOIN `PaymentRequests` p ON p.`Id` = s.`PaymentId`
                WHERE s.`UserId` = :u AND s.`Audience` IN (:a, :b) ORDER BY s.`Id` DESC LIMIT 10', ['u' => $poster, 'a' => $posterAud, 'b' => $posterAud === 'Student' ? 'SApply' : 'TApply']) as $s) {
                $apply = $s->Audience !== $posterAud;
                $active = $apply ? ((int)$s->PostsUsed < (int)$s->PostsTotal) : ($s->EndsAt === null || (string)$s->EndsAt > now());
                $pkgs[] = ['name' => $apply ? '১টা Apply' : (trim((string)$s->PackageName) ?: 'প্যাকেজ'), 'amount' => empty($s->PaymentId) ? null : (int)$s->Amount,
                    'ends' => $s->EndsAt ? fmt_date($s->EndsAt, 'd M Y') : null, 'active' => $active, 'bought' => fmt_date($s->CreatedAt, 'd M Y'),
                    'used' => $apply ? ((int)$s->PostsUsed >= (int)$s->PostsTotal) : null];
            }

            // নোটিফিকেশন — Apply এর সময় পোস্টদাতার কাছে, Accept/Reject এর সময় আবেদনকারীর কাছে (সময় দেখে মেলানো)
            $notifs = [];
            $win = fn($t, $sec) => [date('Y-m-d H:i:s', strtotime((string)$t) - $sec), date('Y-m-d H:i:s', strtotime((string)$t) + $sec)];
            $grab = function (int $uid, array $titles, string $from, string $to) use (&$notifs, $nm) {
                if (!$uid) return;
                $ph = []; $pr = ['u' => $uid, 'f' => $from, 't' => $to];
                foreach ($titles as $i => $t) { $ph[] = ':n' . $i; $pr['n' . $i] = $t; }
                foreach ($this->all('SELECT `Title`, `Message`, `IsRead`, `CreatedAt` FROM `Notifications` WHERE `UserId` = :u AND `CreatedAt` BETWEEN :f AND :t AND `Title` IN (' . implode(',', $ph) . ') ORDER BY `Id` LIMIT 5', $pr) as $n)
                    $notifs[] = ['to' => $nm($uid), 'title' => (string)$n->Title, 'msg' => (string)$n->Message, 'read' => (bool)$n->IsRead, 'at' => (string)$n->CreatedAt];
            };
            [$f, $t] = $win($a->CreatedAt, 120); $grab($poster, $nPoster, $f, $t);
            if ($a->UpdatedAt && $a->Status !== 'Pending') { [$f, $t] = $win($a->UpdatedAt, 120); $grab($applicant, $nApplicant, $f, $t); }
            usort($notifs, fn($x, $y) => strcmp($x['at'], $y['at']));
            foreach ($notifs as &$n) $n['at'] = fmt_date($n['at'], 'd M Y, h:i A'); unset($n);

            // চ্যাট — এই Apply এর চ্যাট + দুজনের সরাসরি চ্যাট (থাকলে)
            $threads = [[$chatKind, (int)$a->Id, $kind === 'c' ? 'Apply Accept এর পর চ্যাট' : 'রিকোয়েস্ট Accept এর পর চ্যাট']];
            if ($student && $teacher) { $d = $this->FindDirectChat($student, $teacher); if ($d) $threads[] = ['dir', (int)substr($d, 1), 'সরাসরি চ্যাট']; }
            $chats = [];
            foreach ($threads as [$k, $aid, $label]) {
                $msgs = [];
                foreach ($this->all('SELECT `SenderId`, `Body`, `CreatedAt`, `ReadAt` FROM `ChatMessages` WHERE `Kind` = :k AND `AppId` = :a ORDER BY `Id` DESC LIMIT 300', ['k' => $k, 'a' => $aid]) as $m)
                    $msgs[] = ['from' => $nm((int)$m->SenderId), 'mine' => (int)$m->SenderId === $teacher, 'body' => (string)$m->Body, 'at' => fmt_date($m->CreatedAt, 'd M, h:i A'), 'read' => $m->ReadAt !== null];
                $chats[] = ['label' => $label, 'msgs' => array_reverse($msgs)];
            }

            $st = (string)$a->Status;
            return [
                'kind' => $kind,
                'applicant' => $nm($applicant), 'applicantId' => $applicant, 'poster' => $nm($poster), 'posterId' => $poster,
                'teacherName' => $nm($teacher),
                'status' => $st, 'statusAt' => $a->UpdatedAt && $st !== 'Pending' ? fmt_date($a->UpdatedAt, 'd M Y, h:i A') : null,
                'appliedAt' => fmt_date($a->CreatedAt, 'd M Y, h:i A'),
                'posterAud' => $posterAud, 'packages' => $pkgs, 'notifs' => $notifs, 'chats' => $chats,
            ];
        } catch (Throwable $e) { error_log('[apply detail] ' . $e->getMessage()); return null; }
    }
}
