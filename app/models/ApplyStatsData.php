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
            $rows = $this->all("SELECT a.`PostId`, a.`TeacherId` AS `Uid`, a.`ViaSubId`, a.`CreatedAt`, a.`Status`, u.`FullName`, u.`UserName`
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
            $rows = $this->all("SELECT r.`TeachPostId` AS `PostId`, r.`StudentUserId` AS `Uid`, r.`ViaSubId`, r.`CreatedAt`, r.`Status`, COALESCE(u.`FullName`, r.`StudentName`) AS `FullName`, u.`UserName`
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
}
