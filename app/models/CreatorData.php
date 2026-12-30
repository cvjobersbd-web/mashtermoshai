<?php
/**
 * Content Creator প্রোগ্রাম — যেকোনো ইউজার আবেদন করে (প্যাকেজ লাগে না), অ্যাডমিন দেখে Approve / Reject করে।
 * CreatorApplications: Status = Pending → Approved | Rejected  (টেবিল নিজে থেকেই তৈরি হয়, SQL import লাগে না)
 */
const CREATOR_TYPES = ['video' => 'নিয়মিত ভিডিও পোস্ট', 'live' => 'লাইভ ক্লাস', 'recorded' => 'রেকর্ডেড ক্লাস', 'reels' => 'ডেইলি রিলস'];
const CREATOR_FREQ = ['rule' => 'নিয়ম মানবে: প্রতিদিন ১ রিল · সপ্তাহে ৩ লাইভ · ৪ রেকর্ডেড', '1-2' => 'সপ্তাহে ১–২টা', '3-4' => 'সপ্তাহে ৩–৪টা', '5+' => 'সপ্তাহে ৫টা বা বেশি'];

trait CreatorData
{
    private bool $crReady = false;

    public function EnsureCreatorTable(): void
    {
        if ($this->crReady) return;
        $this->crReady = true;
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS "CreatorApplications" ("Id" INTEGER PRIMARY KEY AUTOINCREMENT, "UserId" INTEGER NOT NULL, "Subject" TEXT NOT NULL,
                "Types" TEXT NOT NULL, "Frequency" TEXT NULL, "SampleLink" TEXT NULL, "About" TEXT NOT NULL, "Status" TEXT NOT NULL DEFAULT \'Pending\',
                "AdminNote" TEXT NULL, "CreatedAt" TEXT NOT NULL, "UpdatedAt" TEXT NULL)');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS `CreatorApplications` (`Id` INT NOT NULL AUTO_INCREMENT, `UserId` INT NOT NULL, `Subject` VARCHAR(150) NOT NULL,
                `Types` VARCHAR(100) NOT NULL, `Frequency` VARCHAR(20) NULL, `SampleLink` VARCHAR(300) NULL, `About` TEXT NOT NULL, `Status` VARCHAR(10) NOT NULL DEFAULT \'Pending\',
                `AdminNote` VARCHAR(300) NULL, `CreatedAt` DATETIME NOT NULL, `UpdatedAt` DATETIME NULL,
                PRIMARY KEY (`Id`), KEY `IX_CA_User` (`UserId`), KEY `IX_CA_Status` (`Status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
    }

    /** ইউজারের সর্বশেষ আবেদন */
    public function GetCreatorApp(int $userId): ?Obj
    {
        $this->EnsureCreatorTable();
        return $this->one('SELECT * FROM `CreatorApplications` WHERE `UserId` = :u ORDER BY `Id` DESC LIMIT 1', ['u' => $userId]);
    }

    public function GetCreatorAppById(int $id): ?Obj
    {
        $this->EnsureCreatorTable();
        return $this->one('SELECT * FROM `CreatorApplications` WHERE `Id` = :i', ['i' => $id]);
    }

    public function CreateCreatorApp(int $userId, array $d): int
    {
        $this->EnsureCreatorTable();
        $this->exec('INSERT INTO `CreatorApplications` (`UserId`, `Subject`, `Types`, `Frequency`, `SampleLink`, `About`, `Status`, `CreatedAt`)
            VALUES (:u, :s, :t, :f, :l, :a, \'Pending\', :c)', ['u' => $userId, 's' => $d['subject'], 't' => $d['types'], 'f' => $d['frequency'],
            'l' => $d['link'] !== '' ? $d['link'] : null, 'a' => $d['about'], 'c' => now()]);
        return (int)$this->pdo->lastInsertId();
    }

    /** অ্যাডমিন তালিকা — ইউজারের নাম/রোল/মোবাইলসহ */
    public function GetCreatorAppsAdmin(string $status = ''): array
    {
        $this->EnsureCreatorTable();
        $w = $status !== '' ? 'WHERE a.`Status` = :s' : '';
        return $this->all("SELECT a.*, u.`FullName`, u.`UserName`, u.`Role`, u.`MobileNumber`, u.`Email` FROM `CreatorApplications` a
            LEFT JOIN `Users` u ON u.`Id` = a.`UserId` $w ORDER BY (a.`Status` = 'Pending') DESC, a.`Id` DESC LIMIT 500", $status !== '' ? ['s' => $status] : []);
    }

    /** @return array{Pending:int,Approved:int,Rejected:int} */
    public function CountCreatorApps(): array
    {
        $c = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
        try {
            $this->EnsureCreatorTable();
            foreach ($this->all('SELECT `Status`, COUNT(*) AS N FROM `CreatorApplications` GROUP BY `Status`') as $r) $c[(string)$r->Status] = (int)$r->N;
        } catch (Throwable $e) { }
        return $c;
    }

    public function SetCreatorStatus(int $id, string $status, string $note): void
    {
        $this->EnsureCreatorTable();
        $this->exec('UPDATE `CreatorApplications` SET `Status` = :s, `AdminNote` = :n, `UpdatedAt` = :t WHERE `Id` = :i',
            ['s' => $status, 'n' => $note !== '' ? $note : null, 't' => now(), 'i' => $id]);
    }
}
