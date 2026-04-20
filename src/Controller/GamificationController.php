<?php

namespace App\Controller;

use App\Service\GamificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class GamificationController extends AbstractController
{
    #[Route('/gamification/profile', name: 'app_gamification_profile')]
    public function profile(Request $request, GamificationService $gamification, EntityManagerInterface $entityManager): Response
    {
        // Normaliser l'IP comme dans PublicationController
        $ipAddress = $request->getClientIp();
        if ($ipAddress === '::1' || $ipAddress === '127.0.0.1') {
            $ipAddress = '127.0.0.1';
        }
        
        // Récupérer les statistiques
        $stats = $gamification->getStats($ipAddress);
        $badges = $gamification->getBadges($ipAddress);
        
        // Calcul du pourcentage XP
        $xpPercent = 0;
        $nextLevelXp = 100;
        if ($stats) {
            $nextLevelXp = $gamification->getNextLevelXp($stats->getXp());
            $currentLevelXp = $nextLevelXp == 100 ? 0 : $nextLevelXp - 100;
            $xpInLevel = $stats->getXp() - $currentLevelXp;
            $xpNeeded = $nextLevelXp - $currentLevelXp;
            $xpPercent = $xpNeeded > 0 ? ($xpInLevel / $xpNeeded) * 100 : 0;
        }
        
        return $this->render('front/gamification/profile.html.twig', [
            'stats' => $stats,
            'badges' => $badges,
            'levelTitle' => $stats ? $gamification->getLevelTitle($stats->getLevel()) : 'Visiteur',
            'nextLevelXp' => $nextLevelXp,
            'xpPercent' => $xpPercent,
        ]);
    }
}