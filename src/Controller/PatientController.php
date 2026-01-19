<?php

namespace App\Controller;

use App\Entity\Consultation;
use App\Repository\ConsultationRepository;
use App\Repository\RendezVousRepository;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PatientController extends AbstractController
{
    #[Route('/patient/rendezvous', name: 'app_patient_appointments')]
   public function index(RendezVousRepository $rvRepo): Response
{
    // On récupère l'utilisateur connecté
    $user = $this->getUser();

    // On cherche ses rendez-vous par ordre chronologique
    $mesRendezVous = $rvRepo->findBy(
        ['patient' => $user],
        ['dateHeure' => 'ASC']
    );

    return $this->render('patient/index.html.twig', [
        'rendezvous' => $mesRendezVous,
    ]);
}

    #[Route('/patient/consultation/{id}/pdf', name: 'app_patient_consultation_pdf')]
    public function generateConsultationPdf(Consultation $consultation): Response
    {
        // Vérification que la consultation appartient au patient connecté
        $patient = $this->getUser();
        if ($consultation->getPatient() !== $patient) {
            throw $this->createAccessDeniedException('Accès non autorisé à cette consultation.');
        }

        // Trouver le médecin associé (via les RDV du patient)
        $medecin = null;
        foreach ($consultation->getPatient()->getRendezVouses() as $rdv) {
            if ($rdv->getStatut() === 'TERMINE') {
                $medecin = $rdv->getMedecin();
                break;
            }
        }

        // Configuration Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);

        // Génération du HTML pour le PDF
        $html = $this->renderView('patient/consultation_pdf.html.twig', [
            'consultation' => $consultation,
            'medecin' => $medecin,
            'prixConsultation' => $medecin?->getPrixConsultation() ?: $medecin?->getSpecialite()?->getPrix(),
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Retourner le PDF
        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="consultation_' . $consultation->getId() . '.pdf"'
            ]
        );
    }

    #[Route('/patient/consultations', name: 'app_patient_consultations')]
    public function consultations(ConsultationRepository $consultationRepo): Response
    {
        // On récupère l'utilisateur connecté
        $user = $this->getUser();

        // On cherche ses consultations par ordre chronologique (plus récent en premier)
        $mesConsultations = $consultationRepo->findBy(
            ['patient' => $user],
            ['dateCreation' => 'DESC']
        );

        return $this->render('patient/consultations.html.twig', [
            'consultations' => $mesConsultations,
        ]);
    }
}