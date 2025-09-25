<?php
// src/Controller/TestMailController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;

class TestMailController extends AbstractController
{
    #[Route('/test-mail', name: 'test_mail')]
    public function sendTestEmail(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('admin@example.com')
            ->to('user@example.com')
            ->subject('Test MailDev')
            ->text('Test email via MailDev')
            ->html('<p>Test email via <strong>MailDev</strong></p>');

        try {
            $mailer->send($email);
            return new Response('Email envoyé sans erreur');
        } catch (\Exception $e) {
            return new Response('Erreur lors de l’envoi : ' . $e->getMessage());
        }
    }
}
