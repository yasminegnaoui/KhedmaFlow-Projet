<?php

namespace App\Controller;

use App\Entity\Publication;
use App\Entity\Commentaire;
use App\Repository\ReactionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class ReactionController extends AbstractController
{
    private function getClientIp(Request $request): string
    {
        $ip = $request->getClientIp();
        if ($ip === '127.0.0.1' || $ip === '::1') {
            return '127.0.0.1';
        }
        return $ip;
    }

    #[Route('/reaction/publication/{id}/{type}', name: 'app_reaction_publication', methods: ['POST'])]
    public function reactionPublication(Publication $publication, string $type, Request $request, ReactionRepository $reactionRepository): JsonResponse
    {
        $ipAddress = $this->getClientIp($request);
        
        $reactionRepository->setReaction($ipAddress, $publication, $type);
        $counts = $reactionRepository->getReactionsCount($publication);
        $userReaction = $reactionRepository->getUserReaction($ipAddress, $publication);
        
        return $this->json([
            'counts' => $counts,
            'userReaction' => $userReaction
        ]);
    }

    #[Route('/reaction/commentaire/{id}/{type}', name: 'app_reaction_commentaire', methods: ['POST'])]
    public function reactionCommentaire(Commentaire $commentaire, string $type, Request $request, ReactionRepository $reactionRepository): JsonResponse
    {
        $ipAddress = $this->getClientIp($request);
        
        $reactionRepository->setReaction($ipAddress, $commentaire, $type);
        $counts = $reactionRepository->getReactionsCount($commentaire);
        $userReaction = $reactionRepository->getUserReaction($ipAddress, $commentaire);
        
        return $this->json([
            'counts' => $counts,
            'userReaction' => $userReaction
        ]);
    }
}