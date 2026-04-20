<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class TranslationService
{
    private $httpClient;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
    }

    public function translate(string $text, string $targetLang, string $sourceLang = 'fr'): string
    {
        $url = 'https://api.mymemory.translated.net/get';
        
        try {
            $response = $this->httpClient->request('GET', $url, [
                'query' => [
                    'q' => $text,
                    'langpair' => $sourceLang . '|' . $targetLang,
                ]
            ]);

            $data = $response->toArray();
            
            if (isset($data['responseData']['translatedText'])) {
                return $data['responseData']['translatedText'];
            }
            
            return $text;
            
        } catch (\Exception $e) {
            return $text;
        }
    }
}