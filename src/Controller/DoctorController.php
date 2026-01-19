<?php

namespace App\Controller;

use App\Entity\Consultation;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Form\ConsultationType;
use App\Repository\RendezVousRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Dompdf\Dompdf;
use Dompdf\Options;

final class DoctorController extends AbstractController
{
    #[Route('/medecin/calendrier', name: 'app_doctor_calendar')]
    public function calendar(): Response
    {
        return $this->render('doctor/calendar.html.twig');
    }

    #[Route('/medecin', name: 'app_doctor_dashboard')]
    public function index(RendezVousRepository $rvRepo, EntityManagerInterface $em): Response
    {
        // On récupère l'utilisateur connecté (médecin)
        $medecin = $this->getUser();

        // Rendez-vous du médecin
        $allAppointments = $rvRepo->findBy(['medecin' => $medecin], ['dateHeure' => 'DESC']);

        // Statistiques
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');
        $weekStart = new \DateTime('monday this week');
        $weekEnd = new \DateTime('sunday this week 23:59:59');

        $todayAppointments = array_filter($allAppointments, function($rdv) use ($today, $tomorrow) {
            return $rdv->getDateHeure() >= $today && $rdv->getDateHeure() < $tomorrow;
        });

        $weekAppointments = array_filter($allAppointments, function($rdv) use ($weekStart, $weekEnd) {
            return $rdv->getDateHeure() >= $weekStart && $rdv->getDateHeure() <= $weekEnd;
        });

        // Prochains rendez-vous (les 5 prochains)
        $upcomingAppointments = array_filter($allAppointments, function($rdv) {
            return $rdv->getDateHeure() >= new \DateTime() && $rdv->getStatut() !== 'ANNULE';
        });
        $upcomingAppointments = array_slice($upcomingAppointments, 0, 5);

        // Consultations récentes (les 5 dernières)
        $recentConsultations = $em->createQuery(
            'SELECT c FROM App\Entity\Consultation c
             JOIN c.patient p
             JOIN p.rendezVouses r
             WHERE r.medecin = :medecin
             ORDER BY c.dateCreation DESC'
        )->setParameter('medecin', $medecin)
         ->setMaxResults(5)
         ->getResult();

        // Nombre total de patients uniques
        $uniquePatients = $em->createQuery(
            'SELECT COUNT(DISTINCT p.id) FROM App\Entity\User p
             JOIN p.rendezVouses r
             WHERE r.medecin = :medecin'
        )->setParameter('medecin', $medecin)
         ->getSingleScalarResult();

        // Récupérer les absences du médecin
        $absences = $em->getRepository('App\Entity\Absence')->findBy(['medecin' => $medecin], ['dateDebut' => 'DESC']);

        return $this->render('doctor/index.html.twig', [
            'appointments' => array_slice($allAppointments, 0, 10), // Les 10 derniers seulement
            'stats' => [
                'today_count' => count($todayAppointments),
                'week_count' => count($weekAppointments),
                'total_patients' => $uniquePatients,
                'total_appointments' => count($allAppointments),
            ],
            'upcoming_appointments' => $upcomingAppointments,
            'recent_consultations' => $recentConsultations,
            'absences' => $absences,
        ]);
    }

    #[Route('/medecin/rdv/{id}/statut/{nouveauStatut}', name: 'app_doctor_set_status')]
    public function setStatus(RendezVous $rendezVous, string $nouveauStatut, EntityManagerInterface $em): Response
    {
        // Vérification des droits d'accès via le Voter
        $this->denyAccessUnlessGranted('RDV_VIEW', $rendezVous);
        // On met à jour le statut (ex: 'CONFIRME', 'ANNULE', 'TERMINE')
        $rendezVous->setStatut($nouveauStatut);
        $em->flush();

        $this->addFlash('info', 'Le statut du rendez-vous a été mis à jour.');
        return $this->redirectToRoute('app_doctor_dashboard');
    }

    #[Route('/medecin/consultation/creer/{id}', name: 'app_doctor_consultation_new')]
    public function createConsultation(RendezVous $rdv, Request $request, EntityManagerInterface $em): Response
    {
        // Vérification des droits d'accès via le Voter
        $this->denyAccessUnlessGranted('RDV_VIEW', $rdv);
        $consultation = new Consultation();
        $form = $this->createForm(ConsultationType::class, $consultation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $consultation->setPatient($rdv->getPatient()); // On lie au patient du RDV
            $consultation->setDateCreation(new \DateTimeImmutable());
            
            // On passe aussi le RDV en statut "TERMINE" automatiquement
            $rdv->setStatut('TERMINE');

            $em->persist($consultation);
            $em->flush();

            $this->addFlash('success', 'La consultation a été enregistrée et le rendez-vous clôturé.');
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        return $this->render('doctor/consultation_new.html.twig', [
            'form' => $form->createView(),
            'patient' => $rdv->getPatient(),
        ]);
    }

    #[Route('/medecin/patients', name: 'app_doctor_patients_list')]
    public function listPatients(EntityManagerInterface $em): Response
    {
        $medecin = $this->getUser();

        // Récupérer les patients qui ont eu ou auront des rendez-vous avec ce médecin
        $patients = $em->createQuery(
            'SELECT DISTINCT p FROM App\Entity\User p
             JOIN p.rendezVouses r
             WHERE r.medecin = :medecin
             ORDER BY p.nom, p.prenom'
        )->setParameter('medecin', $medecin)
         ->getResult();

        // Enrichir les données des patients
        $patientsData = [];
        foreach ($patients as $patient) {
            // Rendez-vous passés et futurs
            $pastAppointments = $em->createQuery(
                'SELECT COUNT(r.id) FROM App\Entity\RendezVous r
                 WHERE r.patient = :patient AND r.medecin = :medecin AND r.dateHeure < :now'
            )->setParameters([
                'patient' => $patient,
                'medecin' => $medecin,
                'now' => new \DateTime()
            ])->getSingleScalarResult();

            $futureAppointments = $em->createQuery(
                'SELECT COUNT(r.id) FROM App\Entity\RendezVous r
                 WHERE r.patient = :patient AND r.medecin = :medecin AND r.dateHeure >= :now'
            )->setParameters([
                'patient' => $patient,
                'medecin' => $medecin,
                'now' => new \DateTime()
            ])->getSingleScalarResult();

            // Prochain rendez-vous
            $nextAppointment = $em->createQuery(
                'SELECT r FROM App\Entity\RendezVous r
                 WHERE r.patient = :patient AND r.medecin = :medecin AND r.dateHeure >= :now
                 ORDER BY r.dateHeure ASC'
            )->setParameters([
                'patient' => $patient,
                'medecin' => $medecin,
                'now' => new \DateTime()
            ])->setMaxResults(1)
             ->getOneOrNullResult();

            // Dernière consultation
            $lastConsultation = $em->createQuery(
                'SELECT c FROM App\Entity\Consultation c
                 WHERE c.patient = :patient
                 ORDER BY c.dateCreation DESC'
            )->setParameter('patient', $patient)
             ->setMaxResults(1)
             ->getOneOrNullResult();

            $patientsData[] = [
                'patient' => $patient,
                'past_appointments' => $pastAppointments,
                'future_appointments' => $futureAppointments,
                'next_appointment' => $nextAppointment,
                'last_consultation' => $lastConsultation,
            ];
        }

        return $this->render('doctor/patients_list.html.twig', [
            'patients_data' => $patientsData,
        ]);
    }

    #[Route('/medecin/consultations', name: 'app_doctor_consultations')]
    public function listConsultations(EntityManagerInterface $em): Response
    {
        $medecin = $this->getUser();

        // Récupérer les consultations des patients qui ont eu des RDV avec ce médecin
        $consultations = $em->createQuery(
            'SELECT c FROM App\Entity\Consultation c
             JOIN c.patient p
             JOIN p.rendezVouses r
             WHERE r.medecin = :medecin'
        )->setParameter('medecin', $medecin)
         ->getResult();

        return $this->render('doctor/consultations.html.twig', [
            'consultations' => $consultations,
            'prixConsultation' => $medecin->getPrixConsultation() ?: $medecin->getSpecialite()?->getPrix(),
        ]);
    }

    #[Route('/medecin/patient/{id}/dossier', name: 'app_doctor_patient_record')]
    public function showRecord(User $patient): Response
    {
        // Grâce aux relations créées en Phase 2, on peut accéder directement 
        // aux rendez-vous et consultations via l'objet $patient.
        return $this->render('doctor/patient_record.html.twig', [
            'patient' => $patient,
            'appointments' => $patient->getRendezVouses(),
            'history' => $patient->getConsultations(),
        ]);
    }

    #[Route('/medecin/api/rendezvous', name: 'app_doctor_api_rendezvous', methods: ['GET'])]
    public function getRendezVousApi(RendezVousRepository $rvRepo): Response
    {
        // On récupère seulement les rendez-vous du médecin connecté
        $medecin = $this->getUser();
        $rendezVous = $rvRepo->findBy(['medecin' => $medecin]);
        $events = [];

        foreach ($rendezVous as $rdv) {
            $events[] = [
                'id' => $rdv->getId(),
                'title' => $rdv->getPatient()->getNom() . ' ' . $rdv->getPatient()->getPrenom(),
                'start' => $rdv->getDateHeure()->format('Y-m-d\TH:i:s'),
                'end' => $rdv->getDateHeure()->add(new \DateInterval('PT30M'))->format('Y-m-d\TH:i:s'), // Assuming 30min appointments
                'backgroundColor' => $this->getStatusColor($rdv->getStatut()),
                'extendedProps' => [
                    'patientId' => $rdv->getPatient()->getId(),
                    'statut' => $rdv->getStatut(),
                    'description' => 'Rendez-vous avec ' . $rdv->getPatient()->getNom() . ' ' . $rdv->getPatient()->getPrenom()
                ]
            ];
        }

        return $this->json($events);
    }

    #[Route('/medecin/prix-consultation', name: 'app_doctor_prix_consultation')]
    public function managePrixConsultation(Request $request, EntityManagerInterface $em): Response
    {
        $medecin = $this->getUser();

        if ($request->isMethod('POST')) {
            $prix = $request->request->get('prix_consultation');
            $prix = str_replace(',', '.', $prix); // Remplacer la virgule par un point
            $prix = floatval($prix);

            if ($prix > 0) {
                $medecin->setPrixConsultation($prix);
                $em->flush();

                $this->addFlash('success', 'Le prix de consultation a été mis à jour avec succès.');
                return $this->redirectToRoute('app_doctor_prix_consultation');
            } else {
                $this->addFlash('error', 'Le prix doit être supérieur à 0.');
            }
        }

        return $this->render('doctor/prix_consultation.html.twig');
    }

    #[Route('/medecin/consultation/{id}/pdf', name: 'app_doctor_consultation_pdf')]
    public function generateConsultationPdf(Consultation $consultation): Response
    {
        // Vérification des droits d'accès via le Voter ou vérification que le médecin a eu un RDV avec ce patient
        $medecin = $this->getUser();
        $patient = $consultation->getPatient();

        // Vérifier si le patient a eu un RDV avec ce médecin
        $hasAppointment = false;
        foreach ($patient->getRendezVouses() as $rdv) {
            if ($rdv->getMedecin() === $medecin) {
                $hasAppointment = true;
                break;
            }
        }

        if (!$hasAppointment) {
            throw $this->createAccessDeniedException('Accès non autorisé à cette consultation.');
        }

        // Configuration Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);

        // Génération du HTML pour le PDF
        $html = $this->renderView('doctor/consultation_pdf.html.twig', [
            'consultation' => $consultation,
            'medecin' => $medecin,
            'prixConsultation' => $medecin->getPrixConsultation() ?: $medecin->getSpecialite()?->getPrix(),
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

    #[Route('/medecin/statut-absence', name: 'app_doctor_statut_absence', methods: ['POST'])]
    public function changeStatutAbsence(Request $request, EntityManagerInterface $entityManager): Response
    {
        // Vérifier le token CSRF
        if (!$this->isCsrfTokenValid('change_statut_absence', $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide');
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        $user = $this->getUser();
        $statut = $request->request->get('statut_absence');

        // Vérifier que l'utilisateur est un médecin
        if (!in_array('ROLE_MEDECIN', $user->getRoles())) {
            throw $this->createAccessDeniedException('Accès réservé aux médecins');
        }

        // Valider le statut
        $statutsValides = ['PRESENT', 'ABSENT', 'EN_CONGE'];
        if (!in_array($statut, $statutsValides)) {
            $this->addFlash('error', 'Statut d\'absence invalide');
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        $user->setStatutAbsence($statut);
        $entityManager->flush();

        $message = match ($statut) {
            'PRESENT' => 'Vous êtes maintenant marqué comme présent',
            'ABSENT' => 'Vous êtes maintenant marqué comme absent',
            'EN_CONGE' => 'Vous êtes maintenant marqué en congé',
        };

        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_doctor_dashboard');
    }

    private function getStatusColor(string $statut): string
    {
        return match ($statut) {
            'CONFIRME' => '#28a745', // green
            'EN_ATTENTE' => '#ffc107', // yellow
            'ANNULE' => '#dc3545', // red
            'TERMINE' => '#6c757d', // gray
            default => '#007bff', // blue
        };
    }
}
