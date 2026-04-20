<?php

namespace App\Controller;

use App\Entity\Publication;
use App\Entity\Commentaire;
use App\Repository\LikeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\GamificationService;  // ← AJOUT

class LikeController extends AbstractController
{
    private function getClientIp(Request $request): string
    {
        $ip = $request->getClientIp();
        
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return 'local_' . session_id();
        }
        
        return $ip;
    }

    #[Route('/like/publication/{id}', name: 'app_like_publication', methods: ['POST'])]
    public function likePublication(Publication $publication, LikeRepository $likeRepository, Request $request, GamificationService $gamification): JsonResponse  // ← AJOUT
    {
        $ipAddress = $this->getClientIp($request);
        
        $alreadyLiked = $likeRepository->isLikedByIp($ipAddress, $publication);
        
        if ($alreadyLiked) {
            $likeRepository->removeLike($ipAddress, $publication);
            $status = 'removed';
            $isLiked = false;
        } else {
            $likeRepository->addLike($ipAddress, $publication);
            $status = 'added';
            $isLiked = true;
            
            // ===== AJOUT : GAMIFICATION - LIKE DONNÉ =====
            $gamification->addXp($ipAddress, 2, 'like_given');
            // ===== FIN AJOUT =====
        }
        
        $likesCount = $likeRepository->countLikes($publication);
        
        return $this->json([
            'status' => $status,
            'likesCount' => $likesCount,
            'isLiked' => $isLiked
        ]);
    }

    #[Route('/like/commentaire/{id}', name: 'app_like_commentaire', methods: ['POST'])]
    public function likeCommentaire(Commentaire $commentaire, LikeRepository $likeRepository, Request $request, GamificationService $gamification): JsonResponse  // ← AJOUT
    {
        $ipAddress = $this->getClientIp($request);
        
        $alreadyLiked = $likeRepository->isLikedByIp($ipAddress, $commentaire);
        
        if ($alreadyLiked) {
            $likeRepository->removeLike($ipAddress, $commentaire);
            $status = 'removed';
            $isLiked = false;
        } else {
            $likeRepository->addLike($ipAddress, $commentaire);
            $status = 'added';
            $isLiked = true;
            
            // ===== AJOUT : GAMIFICATION - LIKE DONNÉ =====
            $gamification->addXp($ipAddress, 2, 'like_given');
            // ===== FIN AJOUT =====
        }
        
        $likesCount = $likeRepository->countLikes($commentaire);
        
        return $this->json([
            'status' => $status,
            'likesCount' => $likesCount,
            'isLiked' => $isLiked
        ]);
    }
}