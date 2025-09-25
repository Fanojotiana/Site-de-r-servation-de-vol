<?php
// src/Notification/ReservationNotification.php
namespace App\Notification;

use Dompdf\Dompdf;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use App\Entity\Reservation;
use Dompdf\Options;

class ReservationNotification
{
    private MailerInterface $mailer;
    private string $adminEmail;

    public function __construct(MailerInterface $mailer, string $adminEmail = 'admin@example.com')
    {
        $this->mailer = $mailer;
        $this->adminEmail = $adminEmail;
    }

    public function sendReservationConfirmation(Reservation $reservation)
    {
        // 1. Configuration Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);

        // 2. Génération du HTML du billet (à adapter selon ton template)
        $html = "<h1>Billet d'avion</h1>
                 <p>Nom: " . $reservation->getUser()->getUsername() . "</p>
                 <p>Date: " . $reservation->getDateReservation()->format('d/m/Y') . "</p>";

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // 3. Récupérer le contenu PDF
        $pdfContent = $dompdf->output();

        // 4. Chemin temporaire pour le fichier PDF
        $pdfPath = sys_get_temp_dir() . '/billet-reservation-' . $reservation->getId() . '.pdf';

        // 5. Sauvegarder le PDF sur disque temporairement
        file_put_contents($pdfPath, $pdfContent);

        // 6. Vérifier que le fichier existe bien
        if (!file_exists($pdfPath) || !is_readable($pdfPath)) {
            throw new \Exception("Erreur : le PDF n'a pas été généré correctement");
        }


        // Création de l'email avec pièce jointe
        $email = (new Email())
            ->from('noreply@example.com')
            ->to($reservation->getUser()->getEmail())
            ->subject('Confirmation de réservation')
            ->html("
                <p>Bonjour {$reservation->getUser()->getUsername()},</p>
                <p>Votre réservation du <strong>{$reservation->getDateReservation()->format('d/m/Y')}</strong> a bien été enregistrée.</p>
            ")
            ->attach($pdfPath, 'billet.pdf', 'application/pdf'); // ✅ NE PAS le mettre après ;


        // Envoi
        $this->mailer->send($email);

        // Nettoyage du fichier temporaire
        @unlink($pdfPath);
    }
}
