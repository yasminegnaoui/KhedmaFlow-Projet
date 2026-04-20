<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FrontController extends AbstractController
{
    #[Route('/employe', name: 'app_employe')]
    public function employe(): Response
    {
        return $this->render('front/employe-front.html.twig');
    }

    #[Route('/sponsor', name: 'app_sponsor')]
    public function sponsor(): Response
    {
        return $this->render('front/sponsor-front.html.twig');
    }

    #[Route('/candidat', name: 'app_candidat')]
    public function candidat(): Response
    {
        return $this->render('front/candidat-front.html.twig');
    }

    #[Route('/acceuil', name: 'app_accueil')]
    public function acceuil(): Response
    {
        return $this->render('front/base.html.twig');
    }

    #[Route(path: '/logout', name: 'app_logout')]
public function logout(): void
{
    throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
}



}