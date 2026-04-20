<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class MarketingMailService
{
    private $mailer;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

   public function sendLevel10Email(string $toEmail, string $userName): void
{
    $email = (new Email())
        ->from('amounaemna272@gmail.com')  // ← ALIAS
        ->to($toEmail)                           // ← amounaemna272@gmail.com
        ->subject('🏆 FÉLICITATIONS ! Niveau 10 atteint ! 🏆')
        ->text('Félicitations ' . $userName . ' ! Vous avez atteint le niveau 10 !');

    $this->mailer->send($email);
}
}