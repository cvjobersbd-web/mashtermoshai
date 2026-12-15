<?php
/**
 * চ্যাট থেকে লাইভ ক্লাসের অনুমতি (টিচার) — Db ক্লাসে trait হিসেবে যুক্ত।
 *  টিচার চ্যাটে "লাইভ ক্লাস" চাপে → কারণ আর কত ঘণ্টা লিখে রিকোয়েস্ট → অ্যাডমিন প্লাটফর্ম ফি পাঠান
 *  → টিচার EPS এ দেন → চালু: যত ঘণ্টা চেয়েছিলেন তত সময়ের লাইভ ক্লাস চ্যাট থেকে নিতে পারেন
 *  (প্রতিটা ক্লাস সেট করলে তার মিনিট কাটা যায়; বাতিল করলে ফেরত)।
 *  LiveAccessRequests: Status = Pending → FeeSent → Active → (মিনিট শেষ) · অথবা Rejected
 *  PaymentRequests.LiveReqId : এই ফি এর পেমেন্ট (Audience = 'LiveAccess')
 */
trait LiveAccessData
{
    private bool $laReady = false;

    public function EnsureLiveAccessTable(): void
    {
        if ($this->laReady) return;
        $this->laReady = true;
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS "LiveAccessRequests" ("Id" INTEGER PRIMARY KEY AUTOINCREMENT, "TeacherId" INTEGER NOT NULL, "Reason" TEXT NOT NULL,
                "Hours" INTEGER NOT NULL, "Status" TEXT NOT NULL DEFAULT \'Pending\', "Fee" INTEGER NULL, "MinutesUsed" INTEGER NOT NULL DEFAULT 0, "AdminNote" TEXT NULL,
                "PaymentId" INTEGER NULL, "CreatedAt" TEXT NOT NULL, "PaidAt" TEXT NULL, "UpdatedAt" TEXT NULL)');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS `LiveAccessRequests` (`Id` INT NOT NULL AUTO_INCREMENT, `TeacherId` INT NOT NULL, `Reason` TEXT NOT NULL,
                `Hours` INT NOT NULL, `Status` VARCHAR(12) NOT NULL DEFAULT \'Pending\', `Fee` INT NULL, `MinutesUsed` INT NOT NULL DEFAULT 0, `AdminNote` VARCHAR(300) NULL,
                `PaymentId` INT NULL, `CreatedAt` DATETIME NOT NULL, `PaidAt` DATETIME NULL, `UpdatedAt` DATETIME NULL,
                PRIMARY KEY (`Id`), KEY `IX_LAR_Teacher` (`TeacherId`, `Status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
        $this->EnsurePaymentTables();
        try { $this->pdo->query('SELECT `LiveReqId` FROM `PaymentRequests` LIMIT 1'); }
        catch (Throwable $e) { try { $this->pdo->exec('ALTER TABLE `PaymentRequests` ADD COLUMN `LiveReqId` INT NULL'); } catch (Throwable $e2) { error_log('[LiveReqId] ' . $e2->getMessage()); } }
    }

    /** চ্যাটের ক্লাসে কোন রিকোয়েস্টের কত মিনিট গেছে — বাতিল হলে ফেরত দিতে */
    public function SetChatClassLiveUse(int $classId, array $used): void
    {
        try { $this->pdo->query('SELECT `LiveUse` FROM `ChatClasses` LIMIT 1'); }
        catch (Throwable $e) { try { $this->pdo->exec('ALTER TABLE `ChatClasses` ADD COLUMN `LiveUse` VARCHAR(200) NULL'); } catch (Throwable $e2) { error_log('[LiveUse] ' . $e2->getMessage()); return; } }
        $this->exec('UPDATE `ChatClasses` SET `LiveUse` = :u WHERE `Id` = :i', ['u' => json_encode($used), 'i' => $classId]);
    }

    /** বাতিল হওয়া ক্লাসের মিনিট ফেরত (একবারই) */
    public function RefundChatClassMinutes(int $classId): void
    {
        try { $v = (string)$this->scalar('SELECT `LiveUse` FROM `ChatClasses` WHERE `Id` = :i', ['i' => $classId]); } catch (Throwable $e) { return; }
        $used = json_decode($v, true);
        if (!is_array($used) || !$used) return;
        $this->RefundLiveMinutes($used);
        $this->exec('UPDATE `ChatClasses` SET `LiveUse` = NULL WHERE `Id` = :i', ['i' => $classId]);
    }

    private function mapLiveReq(Obj $r): Obj
    {
        foreach (['Id', 'TeacherId', 'Hours', 'MinutesUsed'] as $k) $r->$k = (int)($r->$k ?? 0);
        $r->Fee = isset($r->Fee) && $r->Fee !== null && $r->Fee !== '' ? (int)$r->Fee : null;
        $r->AdminNote = (string)($r->AdminNote ?? '');
        $r->MinutesLeft = max(0, $r->Hours * 60 - $r->MinutesUsed);
        return $r;
    }

    public function GetLiveReq(int $id): ?Obj
    {
        $this->EnsureLiveAccessTable();
        $r = $this->one('SELECT * FROM `LiveAccessRequests` WHERE `Id` = :i', ['i' => $id]);
        return $r ? $this->mapLiveReq($r) : null;
    }

    /** টিচারের সর্বশেষ রিকোয়েস্ট (চলমান থাকলে সেটা) */
    public function GetMyLiveReqs(int $teacherId): array
    {
        $this->EnsureLiveAccessTable();
        return array_map(fn($r) => $this->mapLiveReq($r), $this->all('SELECT * FROM `LiveAccessRequests` WHERE `TeacherId` = :t ORDER BY `Id` DESC LIMIT 20', ['t' => $teacherId]));
    }

    /** যাচাই / ফি বাকি থাকা রিকোয়েস্ট (একসাথে একটাই) */
    public function GetOpenLiveReq(int $teacherId): ?Obj
    {
        $this->EnsureLiveAccessTable();
        $r = $this->one("SELECT * FROM `LiveAccessRequests` WHERE `TeacherId` = :t AND `Status` IN ('Pending', 'FeeSent') ORDER BY `Id` DESC LIMIT 1", ['t' => $teacherId]);
        return $r ? $this->mapLiveReq($r) : null;
    }

    /** চালু অনুমতিতে কত মিনিট বাকি (সব চালু রিকোয়েস্ট মিলিয়ে) */
    public function LiveMinutesLeft(int $teacherId): int
    {
        try {
            $this->EnsureLiveAccessTable();
            return max(0, (int)$this->scalar("SELECT COALESCE(SUM(`Hours` * 60 - `MinutesUsed`), 0) FROM `LiveAccessRequests` WHERE `TeacherId` = :t AND `Status` = 'Active' AND `Hours` * 60 > `MinutesUsed`", ['t' => $teacherId]));
        } catch (Throwable $e) { return 0; }
    }

    public function CreateLiveReq(int $teacherId, string $reason, int $hours): int
    {
        $this->EnsureLiveAccessTable();
        return (int)$this->insert('INSERT INTO `LiveAccessRequests` (`TeacherId`, `Reason`, `Hours`, `Status`, `CreatedAt`) VALUES (:t, :r, :h, \'Pending\', :c)',
            ['t' => $teacherId, 'r' => $reason, 'h' => $hours, 'c' => now()]);
    }

    /** অ্যাডমিন: সব রিকোয়েস্ট — টিচারের নাম, ইউজারনেম, ছবি, মোবাইল, ইমেইল */
    public function GetLiveReqsAdmin(string $status = ''): array
    {
        $this->EnsureLiveAccessTable();
        $w = '1 = 1'; $p = [];
        if ($status !== '') { $w = 'r.`Status` = :s'; $p['s'] = $status; }
        $rows = $this->all("SELECT r.*, u.`FullName` AS TeacherName, u.`UserName` AS TeacherUser, u.`ProfileImageLink` AS TeacherPhoto, u.`Email` AS TeacherEmail, u.`MobileNumber` AS TeacherMobile
            FROM `LiveAccessRequests` r LEFT JOIN `Users` u ON u.`Id` = r.`TeacherId` WHERE $w ORDER BY r.`Id` DESC LIMIT 300", $p);
        return array_map(fn($r) => $this->mapLiveReq($r), $rows);
    }

    public function CountLiveReqs(): array
    {
        $this->EnsureLiveAccessTable();
        $out = ['Pending' => 0, 'FeeSent' => 0, 'Active' => 0, 'Rejected' => 0];
        foreach ($this->all('SELECT `Status` AS S, COUNT(*) AS N FROM `LiveAccessRequests` GROUP BY `Status`') as $r) $out[(string)$r->S] = (int)$r->N;
        return $out;
    }

    /** অ্যাডমিন ফি পাঠান — ০ হলে সাথে সাথে চালু */
    public function SetLiveReqFee(int $id, int $fee): void
    {
        $this->EnsureLiveAccessTable();
        if ($fee > 0) $this->exec("UPDATE `LiveAccessRequests` SET `Fee` = :f, `Status` = 'FeeSent', `UpdatedAt` = :u WHERE `Id` = :i AND `Status` IN ('Pending', 'FeeSent')", ['f' => $fee, 'u' => now(), 'i' => $id]);
        else $this->exec("UPDATE `LiveAccessRequests` SET `Fee` = 0, `Status` = 'Active', `PaidAt` = :u, `UpdatedAt` = :u2 WHERE `Id` = :i AND `Status` IN ('Pending', 'FeeSent')", ['u' => now(), 'u2' => now(), 'i' => $id]);
    }

    public function RejectLiveReq(int $id, string $note): void
    {
        $this->EnsureLiveAccessTable();
        $this->exec("UPDATE `LiveAccessRequests` SET `Status` = 'Rejected', `AdminNote` = :n, `UpdatedAt` = :u WHERE `Id` = :i AND `Status` IN ('Pending', 'FeeSent')", ['n' => $note ?: null, 'u' => now(), 'i' => $id]);
    }

    /** ফি এর পেমেন্ট Accept (EPS বা অ্যাডমিন) — অনুমতি চালু */
    public function ActivateLiveReq(int $id, int $paymentId): bool
    {
        $this->EnsureLiveAccessTable();
        return $this->exec("UPDATE `LiveAccessRequests` SET `Status` = 'Active', `PaymentId` = :p, `PaidAt` = :t, `UpdatedAt` = :t2 WHERE `Id` = :i AND `Status` = 'FeeSent'",
            ['p' => $paymentId, 't' => now(), 't2' => now(), 'i' => $id]) > 0;
    }

    /** ক্লাস সেট করলে মিনিট কাটা (পুরোনো চালু রিকোয়েস্ট থেকে আগে) — পর্যাপ্ত না থাকলে false; [reqId => মিনিট] ফেরত দেয় */
    public function UseLiveMinutes(int $teacherId, int $minutes): ?array
    {
        $this->EnsureLiveAccessTable();
        if ($this->LiveMinutesLeft($teacherId) < $minutes) return null;
        $left = $minutes; $used = [];
        foreach ($this->all("SELECT * FROM `LiveAccessRequests` WHERE `TeacherId` = :t AND `Status` = 'Active' AND `Hours` * 60 > `MinutesUsed` ORDER BY `Id`", ['t' => $teacherId]) as $r) {
            if ($left <= 0) break;
            $can = min($left, (int)$r->Hours * 60 - (int)$r->MinutesUsed);
            $this->exec('UPDATE `LiveAccessRequests` SET `MinutesUsed` = `MinutesUsed` + :m, `UpdatedAt` = :u WHERE `Id` = :i', ['m' => $can, 'u' => now(), 'i' => (int)$r->Id]);
            $used[(int)$r->Id] = $can; $left -= $can;
        }
        return $used;
    }

    /** ক্লাস বাতিল হলে মিনিট ফেরত */
    public function RefundLiveMinutes(array $used): void
    {
        $this->EnsureLiveAccessTable();
        foreach ($used as $rid => $m) $this->exec('UPDATE `LiveAccessRequests` SET `MinutesUsed` = CASE WHEN `MinutesUsed` > :m THEN `MinutesUsed` - :m2 ELSE 0 END WHERE `Id` = :i', ['m' => (int)$m, 'm2' => (int)$m, 'i' => (int)$rid]);
    }
}
