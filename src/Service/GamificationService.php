<?php

namespace App\Service;

use App\Entity\VisitorStats;
use App\Entity\VisitorBadge;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\MailjetService;  // ← CHANGÉ

class GamificationService
{
    private $entityManager;
    private $mailjetService;  // ← CHANGÉ

    // Badges disponibles
    private array $badges = [
        'first_comment' => ['name' => '🚀 Premier pas', 'xp' => 10],
        'talkative' => ['name' => '💬 Bavard', 'xp' => 50],
        'very_talkative' => ['name' => '🗣️ Grand bavard', 'xp' => 200],
        'author' => ['name' => '📝 Auteur', 'xp' => 50],
        'great_author' => ['name' => '📚 Grand auteur', 'xp' => 200],
        'popular' => ['name' => '❤️ Populaire', 'xp' => 50],
        'very_popular' => ['name' => '⭐ Très populaire', 'xp' => 200],
        'generous' => ['name' => '🎁 Généreux', 'xp' => 50],
    ];

    public function __construct(EntityManagerInterface $entityManager, MailjetService $mailjetService)  // ← CHANGÉ
    {
        $this->entityManager = $entityManager;
        $this->mailjetService = $mailjetService;  // ← CHANGÉ
    }

    private function normalizeIp(string $ipAddress): string
    {
        if ($ipAddress === '::1') {
            return '127.0.0.1';
        }
        return $ipAddress;
    }

    private function getOrCreateStats(string $ipAddress): VisitorStats
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        
        $repo = $this->entityManager->getRepository(VisitorStats::class);
        $stats = $repo->findOneBy(['ipAddress' => $ipAddress]);
        
        if (!$stats) {
            $stats = new VisitorStats();
            $stats->setIpAddress($ipAddress);
            $stats->setLastActivity(new \DateTime());
            $stats->setFirstActivity(new \DateTime());
            $this->entityManager->persist($stats);
            $this->entityManager->flush();
        }
        
        return $stats;
    }

    public function addXp(string $ipAddress, int $xp, string $action): void
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        $stats = $this->getOrCreateStats($ipAddress);
        $oldLevel = $stats->getLevel();
        
        switch ($action) {
            case 'publication_added':
                $stats->incrementPublicationsCount();
                break;
            case 'comment_added':
                $stats->incrementCommentsCount();
                break;
            case 'like_given':
                $stats->incrementLikesGiven();
                break;
            case 'like_received':
                $stats->incrementLikesReceived();
                break;
        }
        
        $stats->addXp($xp);
        $stats->setLastActivity(new \DateTime());
        $stats->recalculateLevel();
        $newLevel = $stats->getLevel();
        
        // ===== DÉTECTION DU NIVEAU 10 ET ENVOI D'EMAIL =====
        if ($oldLevel < 10 && $newLevel >= 10 && !empty($stats->getEmail())) {
            $this->mailjetService->sendLevel10Email($stats->getEmail(), 'Cher membre');
        }
        // ===== FIN DÉTECTION =====
        
        $this->entityManager->flush();
        
        $this->checkBadges($ipAddress);
    }

    private function checkBadges(string $ipAddress): void
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        $stats = $this->getOrCreateStats($ipAddress);
        $repo = $this->entityManager->getRepository(VisitorBadge::class);
        
        // Vérifier badge Premier pas
        if ($stats->getCommentsCount() >= 1 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'first_comment'])) {
            $this->unlockBadge($ipAddress, 'first_comment', $stats);
        }
        
        // Vérifier badge Bavard
        if ($stats->getCommentsCount() >= 10 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'talkative'])) {
            $this->unlockBadge($ipAddress, 'talkative', $stats);
        }
        
        // Vérifier badge Grand bavard
        if ($stats->getCommentsCount() >= 50 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'very_talkative'])) {
            $this->unlockBadge($ipAddress, 'very_talkative', $stats);
        }
        
        // Vérifier badge Auteur
        if ($stats->getPublicationsCount() >= 5 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'author'])) {
            $this->unlockBadge($ipAddress, 'author', $stats);
        }
        
        // Vérifier badge Grand auteur
        if ($stats->getPublicationsCount() >= 20 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'great_author'])) {
            $this->unlockBadge($ipAddress, 'great_author', $stats);
        }
        
        // Vérifier badge Populaire
        if ($stats->getLikesReceived() >= 20 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'popular'])) {
            $this->unlockBadge($ipAddress, 'popular', $stats);
        }
        
        // Vérifier badge Très populaire
        if ($stats->getLikesReceived() >= 100 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'very_popular'])) {
            $this->unlockBadge($ipAddress, 'very_popular', $stats);
        }
        
        // Vérifier badge Généreux
        if ($stats->getLikesGiven() >= 50 && !$repo->findOneBy(['ipAddress' => $ipAddress, 'badgeCode' => 'generous'])) {
            $this->unlockBadge($ipAddress, 'generous', $stats);
        }
    }

    private function unlockBadge(string $ipAddress, string $code, VisitorStats $stats): void
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        $badge = $this->badges[$code];
        
        $newBadge = new VisitorBadge();
        $newBadge->setIpAddress($ipAddress);
        $newBadge->setBadgeCode($code);
        $newBadge->setBadgeName($badge['name']);
        $newBadge->setUnlockedAt(new \DateTime());
        $this->entityManager->persist($newBadge);
        
        $stats->addXp($badge['xp']);
        $stats->recalculateLevel();
        
        $this->entityManager->flush();
    }

    public function getStats(string $ipAddress): ?VisitorStats
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        $repo = $this->entityManager->getRepository(VisitorStats::class);
        return $repo->findOneBy(['ipAddress' => $ipAddress]);
    }

    public function getBadges(string $ipAddress): array
    {
        $ipAddress = $this->normalizeIp($ipAddress);
        $repo = $this->entityManager->getRepository(VisitorBadge::class);
        return $repo->findBy(['ipAddress' => $ipAddress]);
    }

    public function getLevelTitle(int $level): string
    {
        $titles = [
            1 => 'Visiteur',
            2 => 'Curieux',
            3 => 'Contributeur',
            4 => 'Membre actif',
            5 => 'Expert',
            6 => 'Vétéran',
            7 => 'Ambassadeur',
            8 => 'Leader',
            9 => 'Légende',
            10 => 'Maître du forum',
        ];
        
        return $titles[$level] ?? 'Membre';
    }

    public function getNextLevelXp(int $currentXp): int
    {
        $levels = [100, 350, 800, 1500, 2500, 4000, 6000, 8500, 12000];
        foreach ($levels as $xpNeeded) {
            if ($currentXp < $xpNeeded) {
                return $xpNeeded;
            }
        }
        return $currentXp;
    }

    // ===== AJOUT : MÉTHODES POUR L'EMAIL =====
    public function hasEmail(string $ipAddress): bool
    {
        $stats = $this->getStats($ipAddress);
        return $stats && !empty($stats->getEmail());
    }

    public function setEmail(string $ipAddress, string $email): void
    {
        $stats = $this->getOrCreateStats($ipAddress);
        if (empty($stats->getEmail())) {
            $stats->setEmail($email);
            $this->entityManager->flush();
        }
    }
    // ===== FIN AJOUT =====
}