<?php

namespace App\Service;

use App\Entity\BannedIp;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AiModerationApiService
{
    private $entityManager;
    private $httpClient;
    private string $hfToken = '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';

    public function __construct(EntityManagerInterface $entityManager, HttpClientInterface $httpClient)
    {
        $this->entityManager = $entityManager;
        $this->httpClient = $httpClient;
    }

    /**
     * Analyse un texte avec Hugging Face API
     */
    public function isInappropriate(string $text): bool
    {
        try {
            $response = $this->httpClient->request('POST', 
                'https://router.huggingface.co/hf-inference/models/unitary/toxic-bert',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->hfToken,
                        'Content-Type' => 'application/json'
                    ],
                    'json' => ['inputs' => $text]
                ]
            );

            $result = $response->toArray();
            
            // Analyser les scores de toxicité
            if (isset($result[0]) && is_array($result[0])) {
                foreach ($result[0] as $item) {
                    if (isset($item['label']) && isset($item['score'])) {
                        // Si le score de toxicité dépasse 0.5, le texte est inapproprié
                        if ($item['label'] === 'toxic' && $item['score'] > 0.5) {
                            return true;
                        }
                    }
                }
            }
            
            return false;
                   
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getOrCreateBannedIp(string $ipAddress): BannedIp
    {
        $repo = $this->entityManager->getRepository(BannedIp::class);
        $bannedIp = $repo->findOneBy(['ipAddress' => $ipAddress]);
        
        if (!$bannedIp) {
            $bannedIp = new BannedIp();
            $bannedIp->setIpAddress($ipAddress);
            $this->entityManager->persist($bannedIp);
            $this->entityManager->flush();
        }
        
        return $bannedIp;
    }

    public function handleInappropriateComment(string $ipAddress): array
    {
        $bannedIp = $this->getOrCreateBannedIp($ipAddress);
        $bannedIp->incrementWarningCount();
        $this->entityManager->flush();
        
        $warningsLeft = 3 - $bannedIp->getWarningCount();
        
        if ($bannedIp->isBanned()) {
            return [
                'banned' => true,
                'message' => '🚫 Vous avez été BANNI pour 3 commentaires inappropriés !',
                'warningsLeft' => 0
            ];
        }
        
        return [
            'banned' => false,
            'message' => "⚠️ Commentaire inapproprié détecté ! Avertissement {$bannedIp->getWarningCount()}/3",
            'warningsLeft' => $warningsLeft
        ];
    }

    public function isIpBanned(string $ipAddress): bool
    {
        $repo = $this->entityManager->getRepository(BannedIp::class);
        $bannedIp = $repo->findOneBy(['ipAddress' => $ipAddress]);
        
        return $bannedIp && $bannedIp->isBanned();
    }
}