<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class LanguageController extends AbstractController
{
    #[Route('/change-language/{locale}', name: 'app_change_language')]
    public function changeLanguage(string $locale, Request $request): Response
    {
        // Créer un cookie pour la langue (valable 1 an)
        $response = $this->redirect($request->headers->get('referer', $this->generateUrl('app_front_forum')));
        $response->headers->setCookie(new \Symfony\Component\HttpFoundation\Cookie('_locale', $locale, time() + 365 * 24 * 3600));
        
        return $response;
    }
}