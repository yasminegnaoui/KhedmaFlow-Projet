<?php

namespace App\Controller;

use App\Service\TranslationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class TraductionController extends AbstractController
{
    #[Route('/traduire', name: 'app_traduire')]
    public function traduire(Request $request, TranslationService $translator): Response
    {
        $texte = $request->query->get('texte', 'Bonjour le monde');
        $langue = $request->query->get('lang', 'en');
        
        $traduction = $translator->translate($texte, $langue);
        
        return $this->json([
            'success' => true,
            'original' => $texte,
            'traduction' => $traduction,
            'langue_cible' => $langue
        ]);
    }
}