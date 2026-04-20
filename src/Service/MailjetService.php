<?php

namespace App\Service;

use Mailjet\Client;
use Mailjet\Resources;

class MailjetService
{
    private $client;
    private $certificatService;

    public function __construct(string $apiKey, string $apiSecret, CertificatService $certificatService)
    {
        $this->client = new Client($apiKey, $apiSecret, true, ['version' => 'v3.1']);
        $this->certificatService = $certificatService;
    }

    public function sendLevel10Email(string $toEmail, string $userName): void
    {
        // Générer le certificat PDF
        $pdfContent = $this->certificatService->generateCertificat($userName);
        $pdfBase64 = base64_encode($pdfContent);
        
        $body = [
            'Messages' => [
                [
                    'From' => [
                        'Email' => 'amounaemna272@gmail.com',
                        'Name' => 'KhedmaFlow'
                    ],
                    'To' => [
                        ['Email' => $toEmail, 'Name' => $userName]
                    ],
                    'Subject' => '🏆 FÉLICITATIONS ! Vous êtes Maître du Forum ! 🏆',
                    'HTMLPart' => "
                        <html>
                        <head>
                            <style>
                                body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
                                .container { max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; }
                                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; }
                                .header h1 { color: white; margin: 0; }
                                .content { padding: 30px; }
                                .rewards { background-color: #f0f0f0; padding: 20px; border-radius: 10px; margin: 20px 0; text-align: center; }
                                .btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block; }
                                .footer { color: #888; font-size: 12px; text-align: center; margin-top: 30px; }
                            </style>
                        </head>
                        <body>
                            <div class='container'>
                                <div class='header'>
                                    <h1>🏆 FÉLICITATIONS ! 🏆</h1>
                                </div>
                                <div class='content'>
                                    <p style='font-size: 18px;'>Bonjour <strong>$userName</strong>,</p>
                                    <p>Vous avez atteint le <strong style='font-size: 24px; color: #764ba2;'>NIVEAU 10 - MAÎTRE DU FORUM</strong> !</p>
                                    <p>Grâce à votre engagement et votre expertise, vous faites partie des membres les plus actifs de notre communauté.</p>
                                    
                                    <div class='rewards'>
                                        <h3>🎁 VOS RÉCOMPENSES :</h3>
                                        <p>✅ Badge exclusif <strong>\"Légende du forum\"</strong></p>
                                        <p>✅ <strong>Certificat officiel</strong> en pièce jointe</p>
                                        <p>✅ Mention dans la <strong>Galerie des légendes</strong></p>
                                        <p>✅ Accès prioritaire aux nouvelles fonctionnalités</p>
                                        <p>✅ Code promo : <strong style='font-size: 20px;'>MAITRE10</strong> (-20%)</p>
                                        <p>✅ <strong>1 heure de formation offerte</strong> (au choix)</p>
                                    </div>
                                    
                                    <div style='text-align: center; margin-top: 30px;'>
                                        <a href='https://khedmaflow.com/forum' class='btn'>👉 Continuer à partager votre expertise</a>
                                    </div>
                                    
                                    <div class='footer'>
                                        <p>KhedmaFlow - Valorisons l'expertise ensemble</p>
                                        <p>📞 Contactez les RH pour bénéficier de votre formation offerte</p>
                                    </div>
                                </div>
                            </div>
                        </body>
                        </html>
                    ",
                    'Attachments' => [
                        [
                            'ContentType' => 'application/pdf',
                            'Filename' => 'certificat_maitre_forum.pdf',
                            'Base64Content' => $pdfBase64
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->client->post(Resources::$Email, ['body' => $body]);
        
        if ($response->success()) {
            error_log('Email avec certificat envoyé à ' . $toEmail);
        } else {
            error_log('Erreur Mailjet: ' . json_encode($response->getData()));
        }
    }
}