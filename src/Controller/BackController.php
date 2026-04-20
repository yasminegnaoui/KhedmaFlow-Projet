<?php
namespace App\Controller;

use App\Entity\Publication;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BackController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function dashboard(EntityManagerInterface $entityManager): Response
    {
        $publicationRepository = $entityManager->getRepository(Publication::class);
        
        // 1. Total des publications
        $totalPublications = $publicationRepository->count([]);
        
        // 2. Publications en ligne
        $publicationsEnLigne = $publicationRepository->count([]);
        
        // 3. Publications du mois ACTUEL seulement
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
        
        return $this->render('back/dashboard.html.twig', [
            'total_publications' => $totalPublications,
            'publications_en_ligne' => $publicationsEnLigne,
            'publications_ce_mois' => $publicationsCeMois,
            'mois_actuel' => $now->format('F Y'), // Affiche le mois actuel (ex: "April 2026")
        ]);
    }

    #[Route('/syndicat', name: 'app_syndicat')]
    public function syndicat(): Response
    {
        return $this->render('back/syndicat-back.html.twig');
    }
}