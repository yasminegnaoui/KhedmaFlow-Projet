<?php

namespace App\Controller;

use App\Entity\Commentaire;
use App\Entity\Publication;
use App\Form\CommentaireType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\AiModerationApiService;
use App\Service\GamificationService;
use App\Service\TranslationService;
use App\Service\NotificationService;

#[Route('/commentaire')]
class CommentaireController extends AbstractController
{
    // ==================== PARTIE BACK (existante - non modifiée) ====================
    
    // ... (toutes vos méthodes BACK restent IDENTIQUES) ...
    // Les méthodes new, edit, delete restent exactement comme elles sont

    // ==================== MÉTHODES FRONT MODIFIÉES ====================

    #[Route('/front/new', name: 'app_front_commentaire_new', methods: ['POST'])]
    public function newFront(
        Request $request, 
        EntityManagerInterface $entityManager, 
        AiModerationApiService $aiModeration, 
        GamificationService $gamification,
        TranslationService $translator,
        NotificationService $notificationService
    ): Response {
        $publicationId = $request->request->get('publication_id');
        
        $publication = $entityManager->getRepository(Publication::class)->find($publicationId);
        
        if (!$publication) {
            $this->addFlash('error', 'Publication non trouvée');
            return $this->redirectToRoute('app_front_forum');
        }
        
        $contenu = trim($request->request->get('contenu'));
        $ipAddress = $request->getClientIp();
        
        // ===== VÉRIFICATION DE L'EMAIL (UNE SEULE FOIS) =====
        if (!$gamification->hasEmail($ipAddress)) {
            $email = trim($request->request->get('email'));
            if (empty($email)) {
                $this->addFlash('error', 'Veuillez entrer votre email pour continuer (une seule fois)');
                return $this->redirectToRoute('app_front_publication_show', ['id' => $publicationId]);
            }
            $gamification->setEmail($ipAddress, $email);
        }
        // ===== FIN VÉRIFICATION =====
        
        if ($aiModeration->isIpBanned($ipAddress)) {
            $this->addFlash('error', '🚫 Vous êtes banni ! Vous ne pouvez plus commenter.');
            return $this->redirectToRoute('app_front_publication_show', ['id' => $publicationId]);
        }
        
        $errors = [];
        
        if (empty($contenu)) {
            $errors[] = 'Le commentaire ne peut pas être vide';
        } elseif (strlen($contenu) < 2) {
            $errors[] = 'Le commentaire doit contenir au moins 2 caractères';
        } elseif (strlen($contenu) > 1000) {
            $errors[] = 'Le commentaire ne peut pas dépasser 1000 caractères';
        }
        
        $currentYear = (int)(new \DateTime())->format('Y');
        $dateCommentaire = new \DateTime();
        $year = (int)$dateCommentaire->format('Y');
        
        if ($year !== $currentYear) {
            $errors[] = 'La date doit être dans l\'année ' . $currentYear;
        }
        
        if ($aiModeration->isInappropriate($contenu)) {
            $result = $aiModeration->handleInappropriateComment($ipAddress);
            $this->addFlash('error', $result['message']);
            
            if ($result['banned']) {
                return $this->redirectToRoute('app_front_forum');
            }
            return $this->redirectToRoute('app_front_publication_show', ['id' => $publicationId]);
        }
        
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('app_front_publication_show', ['id' => $publicationId]);
        }
        
        $commentaire = new Commentaire();
        $commentaire->setPublication($publication);
        $commentaire->setContenu($contenu);
        $commentaire->setDateCommentaire($dateCommentaire);
        
        $entityManager->persist($commentaire);
        $entityManager->flush();
        
        // ===== AJOUT : NOTIFICATION POUR NOUVEAU COMMENTAIRE =====
        $notificationService->createNotification(
            'commentaire',
            '💬 Nouveau commentaire',
            'Un nouveau commentaire a été ajouté sur la publication "' . $publication->getTitre() . '"',
            $commentaire->getId(),
            substr($contenu, 0, 100),
            $ipAddress
        );
        // ===== FIN NOTIFICATION =====
        
        $gamification->addXp($ipAddress, 5, 'comment_added');
        
        // Récupérer les stats mises à jour pour le template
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
            $xpPercent = ($xpInLevel / $xpNeeded) * 100;
        }
        
        $this->addFlash('success', 'Commentaire ajouté avec succès !');
        
        // Rediriger avec les stats
        return $this->redirectToRoute('app_front_publication_show', [
            'id' => $publicationId,
            'gamification_stats' => $stats ? [
                'level' => $stats->getLevel(),
                'xp' => $stats->getXp(),
                'xpPercent' => $xpPercent,
                'nextLevelXp' => $nextLevelXp,
                'levelTitle' => $gamification->getLevelTitle($stats->getLevel()),
                'badges' => $badges,
            ] : null,
        ]);
    }

    // ===== NOUVELLE MÉTHODE POUR RÉCUPÉRER LES COMMENTAIRES TRADUITS =====
    #[Route('/front/{id}/traduits', name: 'app_front_commentaires_traduits', methods: ['GET'])]
    public function getCommentairesTraduits(
        int $id,
        EntityManagerInterface $entityManager,
        TranslationService $translator,
        Request $request
    ): Response {
        $publication = $entityManager->getRepository(Publication::class)->find($id);
        
        if (!$publication) {
            return $this->json(['error' => 'Publication non trouvée'], 404);
        }
        
        $session = $request->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        $targetLang = $session->get('forum_language', 'fr');
        
        $commentaires = $publication->getCommentaires();
        $commentairesTraduits = [];
        
        foreach ($commentaires as $commentaire) {
            $contenuOriginal = $commentaire->getContenu();
            
            if ($targetLang !== 'fr') {
                $cacheKey = md5('comment_' . $commentaire->getId() . '_' . $targetLang);
                $contenuTraduit = $session->get($cacheKey);
                
                if (!$contenuTraduit) {
                    $contenuTraduit = $translator->translate($contenuOriginal, $targetLang);
                    $session->set($cacheKey, $contenuTraduit);
                }
            } else {
                $contenuTraduit = $contenuOriginal;
            }
            
            $commentairesTraduits[] = [
                'id' => $commentaire->getId(),
                'contenu' => $contenuTraduit,
                'date' => $commentaire->getDateCommentaire()->format('d/m/Y H:i'),
                'original' => $contenuOriginal
            ];
        }
        
        return $this->json([
            'commentaires' => $commentairesTraduits,
            'current_lang' => $targetLang
        ]);
    }

    // Les méthodes editFront et deleteFront restent IDENTIQUES
    #[Route('/front/{id}/edit', name: 'app_front_commentaire_edit', methods: ['GET', 'POST'])]
    public function editFront(Request $request, Commentaire $commentaire, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST')) {
            $contenu = trim($request->request->get('contenu'));
            
            $errors = [];
            
            if (empty($contenu)) {
                $errors[] = 'Le commentaire ne peut pas être vide';
            } elseif (strlen($contenu) < 2) {
                $errors[] = 'Le commentaire doit contenir au moins 2 caractères';
            } elseif (strlen($contenu) > 1000) {
                $errors[] = 'Le commentaire ne peut pas dépasser 1000 caractères';
            }
            
            $currentYear = (int)(new \DateTime())->format('Y');
            $dateCommentaire = new \DateTime();
            $year = (int)$dateCommentaire->format('Y');
            
            if ($year !== $currentYear) {
                $errors[] = 'La date doit être dans l\'année ' . $currentYear;
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->redirectToRoute('app_front_publication_show', [
                    'id' => $commentaire->getPublication()->getId()
                ]);
            }
            
            $commentaire->setContenu($contenu);
            $commentaire->setDateCommentaire($dateCommentaire);
            $entityManager->flush();
            
            $this->addFlash('success', 'Commentaire modifié avec succès !');
            
            return $this->redirectToRoute('app_front_publication_show', [
                'id' => $commentaire->getPublication()->getId()
            ]);
        }
        
        return $this->render('front/commentaire/edit.html.twig', [
            'commentaire' => $commentaire,
        ]);
    }

    #[Route('/front/{id}/delete', name: 'app_front_commentaire_delete', methods: ['POST'])]
    public function deleteFront(Request $request, Commentaire $commentaire, EntityManagerInterface $entityManager): Response
    {
        $publicationId = $commentaire->getPublication()->getId();

        if ($this->isCsrfTokenValid('delete' . $commentaire->getId(), $request->request->get('_token'))) {
            $entityManager->remove($commentaire);
            $entityManager->flush();
            $this->addFlash('success', 'Commentaire supprimé avec succès !');
        } else {
            $this->addFlash('error', 'Token invalide - suppression impossible');
        }

        return $this->redirectToRoute('app_front_publication_show', ['id' => $publicationId]);
    }
}