<?php

namespace App\Controller;

use App\Entity\Publication;
use App\Entity\Commentaire;
use App\Entity\PublicationVersion;
use App\Form\PublicationType;
use App\Form\CommentaireType;
use App\Repository\PublicationRepository;
use App\Repository\ReactionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Knp\Component\Pager\PaginatorInterface;
use App\Service\GamificationService;
use App\Service\TranslationService;
use App\Service\NotificationService;

#[Route('/publication')]
class PublicationController extends AbstractController
{
    // ==================== PARTIE BACK (existante - non modifiée) ====================
    
    #[Route('/', name: 'app_publication_index', methods: ['GET'])]
    public function index(PublicationRepository $publicationRepository, EntityManagerInterface $entityManager): Response
    {
        $publications = $publicationRepository->findAll();
        
        $totalPublications = count($publications);
        $publicationsEnLigne = $totalPublications;
        
        $now = new \DateTime();
        $premierJourMois = new \DateTime($now->format('Y-m-01 00:00:00'));
        $dernierJourMois = new \DateTime($now->format('Y-m-t 23:59:59'));
        
        $publicationsCeMois = $entityManager->createQueryBuilder()
            ->select('COUNT(p.id)')
            ->from(Publication::class, 'p')
            ->where('p.datePublication BETWEEN :debut AND :fin')
            ->setParameter('debut', $premierJourMois)
            ->setParameter('fin', $dernierJourMois)
            ->getQuery()
            ->getSingleScalarResult();
        
        return $this->render('back/publication/index.html.twig', [
            'publications' => $publications,
            'total_publications' => $totalPublications,
            'publications_en_ligne' => $publicationsEnLigne,
            'publications_ce_mois' => $publicationsCeMois,
        ]);
    }

    #[Route('/new', name: 'app_publication_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $publication = new Publication();
        $form = $this->createForm(PublicationType::class, $publication);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = [];
            
            $titre = $publication->getTitre();
            $contenu = $publication->getContenu();
            $datePublication = $publication->getDatePublication();
            $imageUrl = $publication->getImageUrl();
            
            if (empty($titre)) {
                $errors[] = 'Le titre est obligatoire';
            } elseif (strlen($titre) < 3) {
                $errors[] = 'Le titre doit contenir au moins 3 caractères';
            } elseif (strlen($titre) > 255) {
                $errors[] = 'Le titre ne peut pas dépasser 255 caractères';
            }
            
            if (empty($contenu)) {
                $errors[] = 'Le contenu est obligatoire';
            } elseif (strlen($contenu) < 10) {
                $errors[] = 'Le contenu doit contenir au moins 10 caractères';
            }
            
            if ($datePublication !== null) {
                if (!($datePublication instanceof \DateTime)) {
                    $errors[] = 'La date n\'est pas valide';
                } else {
                    $year = intval($datePublication->format('Y'));
                    $currentYear = intval(date('Y'));
                    
                    if ($year != $currentYear) {
                        $errors[] = 'La date doit être dans l\'année ' . $currentYear;
                    }
                }
            } else {
                $publication->setDatePublication(new \DateTime());
            }
            
            if (!empty($imageUrl)) {
                if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $errors[] = 'L\'URL de l\'image n\'est pas valide';
                }
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->render('back/publication/new.html.twig', [
                    'publication' => $publication,
                    'form' => $form,
                ]);
            }
            
            $entityManager->persist($publication);
            $entityManager->flush();
            
            $this->addFlash('success', 'Publication créée avec succès !');

            return $this->redirectToRoute('app_publication_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('back/publication/new.html.twig', [
            'publication' => $publication,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_publication_show', methods: ['GET'])]
    public function show(Publication $publication): Response
    {
        return $this->render('back/publication/show.html.twig', [
            'publication' => $publication,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_publication_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Publication $publication, EntityManagerInterface $entityManager): Response
    {
        $oldTitle = $publication->getTitre();
        $oldContent = $publication->getContenu();
        
        $form = $this->createForm(PublicationType::class, $publication);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = [];
            
            $titre = $publication->getTitre();
            $contenu = $publication->getContenu();
            $datePublication = $publication->getDatePublication();
            $imageUrl = $publication->getImageUrl();
            
            if (empty($titre)) {
                $errors[] = 'Le titre est obligatoire';
            } elseif (strlen($titre) < 3) {
                $errors[] = 'Le titre doit contenir au moins 3 caractères';
            } elseif (strlen($titre) > 255) {
                $errors[] = 'Le titre ne peut pas dépasser 255 caractères';
            }
            
            if (empty($contenu)) {
                $errors[] = 'Le contenu est obligatoire';
            } elseif (strlen($contenu) < 10) {
                $errors[] = 'Le contenu doit contenir au moins 10 caractères';
            }
            
            if ($datePublication !== null) {
                if (!($datePublication instanceof \DateTime)) {
                    $errors[] = 'La date n\'est pas valide';
                } else {
                    $year = intval($datePublication->format('Y'));
                    $currentYear = intval(date('Y'));
                    
                    if ($year != $currentYear) {
                        $errors[] = 'La date doit être dans l\'année ' . $currentYear;
                    }
                }
            } else {
                $publication->setDatePublication(new \DateTime());
            }
            
            if (!empty($imageUrl)) {
                if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $errors[] = 'L\'URL de l\'image n\'est pas valide';
                }
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->render('back/publication/edit.html.twig', [
                    'publication' => $publication,
                    'form' => $form,
                ]);
            }
            
            // Vérifier si des modifications ont été faites
            $hasChanges = ($oldTitle != $publication->getTitre() || $oldContent != $publication->getContenu());
            
            if ($hasChanges) {
                $this->saveVersion(
                    $publication,
                    $this->getUser() ? $this->getUser()->getEmail() : $request->getClientIp(),
                    $request->request->get('version_comment'),
                    $entityManager
                );
            }
            
            $entityManager->flush();
            
            $this->addFlash('success', 'Publication modifiée avec succès !');

            return $this->redirectToRoute('app_publication_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('back/publication/edit.html.twig', [
            'publication' => $publication,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_publication_delete', methods: ['POST'])]
public function delete(Request $request, Publication $publication, EntityManagerInterface $entityManager): Response
{
    if ($this->isCsrfTokenValid('delete' . $publication->getId(), $request->request->get('_token'))) {
        
        // Supprimer les réactions associées
        $reactionRepo = $entityManager->getRepository(\App\Entity\Reaction::class);
        $reactions = $reactionRepo->findBy(['publication' => $publication]);
        foreach ($reactions as $reaction) {
            $entityManager->remove($reaction);
        }
        
        // Supprimer les commentaires et leurs réactions
        foreach ($publication->getCommentaires() as $commentaire) {
            $commentReactions = $reactionRepo->findBy(['commentaire' => $commentaire]);
            foreach ($commentReactions as $commentReaction) {
                $entityManager->remove($commentReaction);
            }
            $entityManager->remove($commentaire);
        }
        
        // Supprimer les versions
        $versions = $entityManager->getRepository(PublicationVersion::class)->findBy(['publication' => $publication]);
        foreach ($versions as $version) {
            $entityManager->remove($version);
        }
        
        // Enfin supprimer la publication
        $entityManager->remove($publication);
        $entityManager->flush();
        
        $this->addFlash('success', 'Publication supprimée avec succès !');
    } else {
        $this->addFlash('error', 'Token invalide - suppression impossible');
    }

    return $this->redirectToRoute('app_publication_index', [], Response::HTTP_SEE_OTHER);
}
    
    #[Route('/{id}/commentaires', name: 'app_publication_commentaires', methods: ['GET'])]
    public function commentaires(Publication $publication): Response
    {
        $commentaires = $publication->getCommentaires();
        
        return $this->render('back/publication/commentaires.html.twig', [
            'publication' => $publication,
            'commentaires' => $commentaires,
        ]);
    }

    // ==================== MÉTHODES FRONT MODIFIÉES AVEC TRADUCTION ====================

    #[Route('/front/forum', name: 'app_front_forum', methods: ['GET'])]
    public function forumFront(
        EntityManagerInterface $entityManager, 
        PaginatorInterface $paginator, 
        Request $request, 
        GamificationService $gamification, 
        ReactionRepository $reactionRepository,
        TranslationService $translator
    ): Response {
        $ipAddress = $request->getClientIp();
        if ($ipAddress === '::1' || $ipAddress === '127.0.0.1') {
            $ipAddress = '127.0.0.1';
        }
        
        $session = $request->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        $targetLang = $session->get('forum_language', 'fr');
        
        $search = $request->query->get('search', '');
        
        $queryBuilder = $entityManager->getRepository(Publication::class)
            ->createQueryBuilder('p');
        
        if (!empty($search)) {
            $queryBuilder->andWhere('p.titre LIKE :search OR p.contenu LIKE :search')
                         ->setParameter('search', '%' . $search . '%');
        }
        
        $queryBuilder->orderBy('p.datePublication', 'DESC');
        
        $query = $queryBuilder->getQuery();
        
        $publications = $paginator->paginate(
            $query,
            $request->query->getInt('page', 1),
            6
        );
        
        $stats = $gamification->getStats($ipAddress);
        $badges = $gamification->getBadges($ipAddress);
        
        $xpPercent = 0;
        $nextLevelXp = 100;
        if ($stats) {
            $nextLevelXp = $gamification->getNextLevelXp($stats->getXp());
            $currentLevelXp = $nextLevelXp == 100 ? 0 : $nextLevelXp - 100;
            $xpInLevel = $stats->getXp() - $currentLevelXp;
            $xpNeeded = $nextLevelXp - $currentLevelXp;
            $xpPercent = $xpNeeded > 0 ? ($xpInLevel / $xpNeeded) * 100 : 0;
        }
        
        foreach ($publications as $publication) {
            $reactions = $reactionRepository->getReactionsCount($publication);
            $publication->setReactionsCounts($reactions);
            
            if ($targetLang !== 'fr') {
                $cacheKeyTitle = md5('pub_title_' . $publication->getId() . '_' . $targetLang);
                $cacheKeyContent = md5('pub_content_' . $publication->getId() . '_' . $targetLang);
                
                $translatedTitle = $session->get($cacheKeyTitle);
                $translatedContent = $session->get($cacheKeyContent);
                
                if (!$translatedTitle) {
                    $translatedTitle = $translator->translate($publication->getTitre(), $targetLang);
                    $session->set($cacheKeyTitle, $translatedTitle);
                }
                
                if (!$translatedContent) {
                    $translatedContent = $translator->translate($publication->getContenu(), $targetLang);
                    $session->set($cacheKeyContent, $translatedContent);
                }
                
                $publication->setTitre($translatedTitle);
                $publication->setContenu($translatedContent);
            }
        }
        
        return $this->render('front/forum/index.html.twig', [
            'publications' => $publications,
            'current_lang' => $targetLang,
            'search' => $search,
            'gamification_stats' => $stats ? [
                'level' => $stats->getLevel(),
                'xp' => $stats->getXp(),
                'xpPercent' => $xpPercent,
                'nextLevelXp' => $nextLevelXp,
                'levelTitle' => $gamification->getLevelTitle($stats->getLevel()),
                'badges' => $badges,
                'publicationsCount' => $stats->getPublicationsCount(),
                'commentsCount' => $stats->getCommentsCount(),
                'likesGiven' => $stats->getLikesGiven(),
                'likesReceived' => $stats->getLikesReceived(),
            ] : null,
        ]);
    }

    #[Route('/front/new', name: 'app_front_publication_new', methods: ['GET', 'POST'])]
    public function newFront(
        Request $request, 
        EntityManagerInterface $entityManager, 
        GamificationService $gamification,
        NotificationService $notificationService
    ): Response {
        if ($request->isMethod('POST')) {
            $titre = trim($request->request->get('titre'));
            $contenu = trim($request->request->get('contenu'));
            $imageUrl = trim($request->request->get('imageUrl'));
            
            $errors = [];
            
            if (empty($titre)) {
                $errors[] = 'Le titre est obligatoire';
            } elseif (strlen($titre) < 3) {
                $errors[] = 'Le titre doit contenir au moins 3 caractères';
            } elseif (strlen($titre) > 255) {
                $errors[] = 'Le titre ne peut pas dépasser 255 caractères';
            }
            
            if (empty($contenu)) {
                $errors[] = 'Le contenu est obligatoire';
            } elseif (strlen($contenu) < 10) {
                $errors[] = 'Le contenu doit contenir au moins 10 caractères';
            }
            
            if (!empty($imageUrl)) {
                if (!filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $errors[] = 'L\'URL de l\'image n\'est pas valide';
                }
            }
            
            $currentYear = intval(date('Y'));
            $datePublication = new \DateTime();
            $year = intval($datePublication->format('Y'));
            
            if ($year !== $currentYear) {
                $errors[] = 'La date doit être dans l\'année ' . $currentYear;
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->render('front/publication/new.html.twig');
            }
            
            $publication = new Publication();
            $publication->setTitre($titre);
            $publication->setContenu($contenu);
            if (!empty($imageUrl)) {
                $publication->setImageUrl($imageUrl);
            }
            $publication->setDatePublication($datePublication);
            
            $ipAddress = $request->getClientIp();
            if ($ipAddress === '::1' || $ipAddress === '127.0.0.1') {
                $ipAddress = '127.0.0.1';
            }
            
            if (!$gamification->hasEmail($ipAddress)) {
                $email = trim($request->request->get('email'));
                if (empty($email)) {
                    $this->addFlash('error', 'Veuillez entrer votre email pour continuer (une seule fois)');
                    return $this->render('front/publication/new.html.twig');
                }
                $gamification->setEmail($ipAddress, $email);
            }
            
            if ($this->getUser()) {
                $publication->setAuteur($this->getUser());
            }
            
            $entityManager->persist($publication);
            $entityManager->flush();
            
            $notificationService->createNotification(
                'publication',
                '📝 Nouvelle publication',
                'Une nouvelle publication a été créée sur le forum',
                $publication->getId(),
                substr($contenu, 0, 100),
                $ipAddress
            );
            
            $oldXp = $gamification->getStats($ipAddress)?->getXp() ?? 0;
            $gamification->addXp($ipAddress, 20, 'publication_added');
            $newXp = $gamification->getStats($ipAddress)?->getXp() ?? 0;
            
            $this->addFlash('success', '📝 Publication ajoutée ! +20 XP (Total: ' . $newXp . ' XP)');
            return $this->redirectToRoute('app_front_forum');
        }
        
        return $this->render('front/publication/new.html.twig');
    }

    #[Route('/front/{id}', name: 'app_front_publication_show', methods: ['GET', 'POST'])]
    public function showFront(
        int $id,
        Request $request, 
        EntityManagerInterface $entityManager, 
        GamificationService $gamification, 
        ReactionRepository $reactionRepository,
        TranslationService $translator
    ): Response {
        $publication = $entityManager->getRepository(Publication::class)->find($id);
        
        if (!$publication) {
            throw $this->createNotFoundException('La publication demandée n\'existe pas.');
        }
        
        $ipAddress = $request->getClientIp();
        if ($ipAddress === '::1' || $ipAddress === '127.0.0.1') {
            $ipAddress = '127.0.0.1';
        }
        
        $session = $request->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        $targetLang = $session->get('forum_language', 'fr');
        
        $stats = $gamification->getStats($ipAddress);
        $badges = $gamification->getBadges($ipAddress);
        
        $xpPercent = 0;
        $nextLevelXp = 100;
        if ($stats) {
            $nextLevelXp = $gamification->getNextLevelXp($stats->getXp());
            $currentLevelXp = $nextLevelXp == 100 ? 0 : $nextLevelXp - 100;
            $xpInLevel = $stats->getXp() - $currentLevelXp;
            $xpNeeded = $nextLevelXp - $currentLevelXp;
            $xpPercent = $xpNeeded > 0 ? ($xpInLevel / $xpNeeded) * 100 : 0;
        }
        
        $publicationReactions = $reactionRepository->getReactionsCount($publication);
        $publication->setReactionsCounts($publicationReactions);
        
        $originalTitle = $publication->getTitre();
        $originalContent = $publication->getContenu();
        
        if ($targetLang !== 'fr') {
            $cacheKeyTitle = md5('pub_title_' . $publication->getId() . '_' . $targetLang);
            $cacheKeyContent = md5('pub_content_' . $publication->getId() . '_' . $targetLang);
            
            $translatedTitle = $session->get($cacheKeyTitle);
            $translatedContent = $session->get($cacheKeyContent);
            
            if (!$translatedTitle) {
                $translatedTitle = $translator->translate($originalTitle, $targetLang);
                $session->set($cacheKeyTitle, $translatedTitle);
            }
            
            if (!$translatedContent) {
                $translatedContent = $translator->translate($originalContent, $targetLang);
                $session->set($cacheKeyContent, $translatedContent);
            }
            
            $publication->setTitre($translatedTitle);
            $publication->setContenu($translatedContent);
        }
        
        $commentaires = $publication->getCommentaires();
        foreach ($commentaires as $commentaire) {
            $commentaireReactions = $reactionRepository->getReactionsCount($commentaire);
            $commentaire->setReactionsCounts($commentaireReactions);
            
            if ($targetLang !== 'fr') {
                $cacheKeyComment = md5('comment_' . $commentaire->getId() . '_' . $targetLang);
                $translatedComment = $session->get($cacheKeyComment);
                
                if (!$translatedComment) {
                    $translatedComment = $translator->translate($commentaire->getContenu(), $targetLang);
                    $session->set($cacheKeyComment, $translatedComment);
                }
                
                $commentaire->setContenu($translatedComment);
            }
        }
        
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
            
            $currentYear = intval(date('Y'));
            $dateCommentaire = new \DateTime();
            $year = intval($dateCommentaire->format('Y'));
            
            if ($year !== $currentYear) {
                $errors[] = 'La date doit être dans l\'année ' . $currentYear;
            }
            
            if (!empty($errors)) {
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
                return $this->redirectToRoute('app_front_publication_show', ['id' => $publication->getId()]);
            }
            
            $commentaire = new Commentaire();
            $commentaire->setContenu($contenu);
            $commentaire->setPublication($publication);
            $commentaire->setDateCommentaire($dateCommentaire);
            
            if ($this->getUser()) {
                $commentaire->setAuteur($this->getUser());
            }
            
            $entityManager->persist($commentaire);
            $entityManager->flush();
            
            $this->addFlash('success', 'Commentaire ajouté avec succès !');
            
            return $this->redirectToRoute('app_front_publication_show', ['id' => $publication->getId()]);
        }
        
        return $this->render('front/publication/show.html.twig', [
            'publication' => $publication,
            'commentaires' => $commentaires,
            'current_lang' => $targetLang,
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

    // ===== ROUTE POUR CHANGER DE LANGUE =====
    #[Route('/front/change-language/{lang}', name: 'app_front_change_language', methods: ['GET'])]
    public function changeLanguage(string $lang, Request $request): Response
    {
        $session = $request->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        
        $session->set('forum_language', $lang);
        
        $referer = $request->headers->get('referer');
        return $this->redirect($referer ?: $this->generateUrl('app_front_forum'));
    }

    // ==================== SYSTÈME DE VERSIONS DES PUBLICATIONS ====================

    private function saveVersion(Publication $publication, string $modifiedBy, ?string $comment, EntityManagerInterface $entityManager): void
    {
        $versionCount = $entityManager->getRepository(PublicationVersion::class)
            ->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->where('v.publication = :pub')
            ->setParameter('pub', $publication)
            ->getQuery()
            ->getSingleScalarResult();
        
        $newVersion = new PublicationVersion();
        $newVersion->setPublication($publication);
        $newVersion->setVersion($versionCount + 1);
        $newVersion->setTitle($publication->getTitre());
        $newVersion->setContent($publication->getContenu());
        $newVersion->setModifiedBy($modifiedBy);
        $newVersion->setComment($comment);
        
        $entityManager->persist($newVersion);
        $entityManager->flush();
    }

    #[Route('/{id}/history', name: 'app_publication_history', methods: ['GET'])]
    public function history(Publication $publication, EntityManagerInterface $entityManager): Response
    {
        $versions = $entityManager->getRepository(PublicationVersion::class)
            ->findBy(['publication' => $publication], ['version' => 'DESC']);
        
        return $this->render('back/publication/history.html.twig', [
            'publication' => $publication,
            'versions' => $versions
        ]);
    }

    #[Route('/{id}/restore/{versionId}', name: 'app_publication_restore', methods: ['POST'])]
    public function restore(
        Publication $publication, 
        int $versionId, 
        Request $request, 
        EntityManagerInterface $entityManager
    ): Response {
        $version = $entityManager->getRepository(PublicationVersion::class)->find($versionId);
        
        if (!$version || $version->getPublication()->getId() != $publication->getId()) {
            throw $this->createNotFoundException('Version non trouvée');
        }
        
        $this->saveVersion(
            $publication,
            $this->getUser() ? $this->getUser()->getEmail() : $request->getClientIp(),
            'Restauration vers la version ' . $version->getVersion(),
            $entityManager
        );
        
        $publication->setTitre($version->getTitle());
        $publication->setContenu($version->getContent());
        $entityManager->flush();
        
        $this->addFlash('success', 'Version ' . $version->getVersion() . ' restaurée avec succès !');
        return $this->redirectToRoute('app_publication_edit', ['id' => $publication->getId()]);
    }
}