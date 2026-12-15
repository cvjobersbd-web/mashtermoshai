<?php
/**
 * পুশ নোটিফিকেশনের ডিভাইস (Web Push subscription) — Db ক্লাসে trait হিসেবে যুক্ত।
 * PushSubs: একজন ইউজারের একাধিক ডিভাইস (ফোন, কম্পিউটার) থাকতে পারে
 */
trait PushData
{
    private bool $pushReady = false;

    public function EnsurePushTable(): void
    {
        if ($this->pushReady) return;
        $this->pushReady = true;
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS "PushSubs" ("Id" INTEGER PRIMARY KEY AUTOINCREMENT, "UserId" INTEGER NOT NULL, "EndpointHash" TEXT NOT NULL UNIQUE,
                "Endpoint" TEXT NOT NULL, "P256dh" TEXT NOT NULL, "Auth" TEXT NOT NULL, "Device" TEXT NULL, "CreatedAt" TEXT NOT NULL, "LastOkAt" TEXT NULL)');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS `PushSubs` (`Id` INT NOT NULL AUTO_INCREMENT, `UserId` INT NOT NULL, `EndpointHash` CHAR(64) NOT NULL,
                `Endpoint` TEXT NOT NULL, `P256dh` VARCHAR(200) NOT NULL, `Auth` VARCHAR(100) NOT NULL, `Device` VARCHAR(120) NULL, `CreatedAt` DATETIME NOT NULL, `LastOkAt` DATETIME NULL,
                PRIMARY KEY (`Id`), UNIQUE KEY `UX_Push_Endpoint` (`EndpointHash`), KEY `IX_Push_User` (`UserId`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
    }

    /** ডিভাইস সেভ — একই ডিভাইস অন্য অ্যাকাউন্টে লগইন করলে নতুন ইউজারের নামে চলে যায় */
    public function SavePushSub(int $userId, string $endpoint, string $p256dh, string $auth, string $device): void
    {
        $this->EnsurePushTable();
        $h = hash('sha256', $endpoint);
        $this->exec('DELETE FROM `PushSubs` WHERE `EndpointHash` = :h', ['h' => $h]);
        $this->exec('INSERT INTO `PushSubs` (`UserId`, `EndpointHash`, `Endpoint`, `P256dh`, `Auth`, `Device`, `CreatedAt`) VALUES (:u, :h, :e, :p, :a, :d, :c)',
            ['u' => $userId, 'h' => $h, 'e' => $endpoint, 'p' => $p256dh, 'a' => $auth, 'd' => mb_substr($device, 0, 120), 'c' => now()]);
        // একজনের সর্বোচ্চ ১০টা ডিভাইস — পুরোনো গুলো বাদ
        $ids = array_map(fn($r) => (int)$r->Id, $this->all('SELECT `Id` FROM `PushSubs` WHERE `UserId` = :u ORDER BY `Id` DESC', ['u' => $userId]));
        foreach (array_slice($ids, 10) as $id) $this->DeletePushSubId($id);
    }

    public function DeletePushSub(string $endpoint, ?int $userId = null): void
    {
        $this->EnsurePushTable();
        $p = ['h' => hash('sha256', $endpoint)];
        $w = '`EndpointHash` = :h';
        if ($userId !== null) { $w .= ' AND `UserId` = :u'; $p['u'] = $userId; }
        $this->exec("DELETE FROM `PushSubs` WHERE $w", $p);
    }

    public function DeletePushSubId(int $id): void
    {
        $this->EnsurePushTable();
        $this->exec('DELETE FROM `PushSubs` WHERE `Id` = :i', ['i' => $id]);
    }

    public function DeleteUserPushSubs(int $userId): void
    {
        $this->EnsurePushTable();
        $this->exec('DELETE FROM `PushSubs` WHERE `UserId` = :u', ['u' => $userId]);
    }

    public function GetPushSubs(int $userId): array
    {
        try { $this->EnsurePushTable(); return $this->all('SELECT * FROM `PushSubs` WHERE `UserId` = :u ORDER BY `Id` DESC LIMIT 10', ['u' => $userId]); }
        catch (Throwable $e) { return []; }
    }

    public function HasPushSub(int $userId, string $endpoint): bool
    {
        $this->EnsurePushTable();
        return (int)$this->scalar('SELECT COUNT(*) FROM `PushSubs` WHERE `UserId` = :u AND `EndpointHash` = :h', ['u' => $userId, 'h' => hash('sha256', $endpoint)]) > 0;
    }

    public function TouchPushSub(int $id): void
    {
        try { $this->exec('UPDATE `PushSubs` SET `LastOkAt` = :t WHERE `Id` = :i', ['t' => now(), 'i' => $id]); } catch (Throwable $e) { }
    }
}
