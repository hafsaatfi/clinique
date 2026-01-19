<?php

namespace App\Controller;

use App\Entity\RendezVous;
use App\Form\RendezVousType;
use App\Repository\AbsenceRepository;
use App\Repository\DisponibiliteRepository;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AppointmentController extends AbstractController
{
    #[Route('/appointment', name: 'app_appointment')]
    public function index(): Response
    {
        return $this->render('appointment/index.html.twig', [
            'controller_name' => 'AppointmentController',
        ]);
    }



    #[Route('/appointment/new', name: 'app_appointment_new')]
    public function new(Request $request,EntityManagerInterface $entityManager,RendezVousRepository $rvRepo,DisponibiliteRepository $dispRepo, AbsenceRepository $absenceRepo): Response
    {
        $rendezVous=new RendezVous();

        // Vérifier si c'est une requête AJAX pour mise à jour du formulaire
        if ($request->isXmlHttpRequest() && $request->request->get('ajax')) {
            // Pour les requêtes AJAX, soumettre le formulaire avec les données partielles
            // pour déclencher les écouteurs d'événements et mettre à jour les champs dynamiques
            $form = $this->createForm(RendezVousType::class, $rendezVous);
            $form->handleRequest($request);

            return $this->render('appointment/_form.html.twig', [
                'form' => $form->createView(),
            ], new Response('', 200, ['Content-Type' => 'text/html']));
        }

        $form=$this->createForm(RendezVousType::class,$rendezVous);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $dateSelectionnee = $rendezVous->getDateHeure();
            $medecin = $rendezVous->getMedecin();

            // Vérifier si le médecin est absent à cette date
            if ($absenceRepo->isMedecinAbsent($medecin, $dateSelectionnee)) {
                $this->addFlash('danger', 'Le médecin sélectionné est absent pendant cette période. Veuillez choisir une autre date ou un autre médecin.');
                return $this->redirectToRoute('app_appointment_new');
            }

            // Vérifier que la date est dans le futur
            $now = new \DateTime();
            if ($dateSelectionnee <= $now) {
                $this->addFlash('danger', 'La date et heure doivent être dans le futur.');
                return $this->redirectToRoute('app_appointment_new');
            }

            // Vérifier les disponibilités du médecin sélectionné
            $jourFr = ['Sunday'=>'Dimanche', 'Monday'=>'Lundi', 'Tuesday'=>'Mardi', 'Wednesday'=>'Mercredi', 'Thursday'=>'Jeudi', 'Friday'=>'Vendredi', 'Saturday'=>'Samedi'];
            $nomJour = $jourFr[$dateSelectionnee->format('l')];
            $dispo = $dispRepo->findOneBy(['jourSemaine' => $nomJour]);

            if (!$dispo) {
                $this->addFlash('danger', 'Aucune disponibilité pour le jour sélectionné. Veuillez choisir un autre jour.');
                return $this->redirectToRoute('app_appointment_new');
            }

            // Vérifier que l'heure est dans les créneaux disponibles
            $heureSelectionnee = $dateSelectionnee->format('H:i:s');
            $heureDebut = $dispo->getHeureDebut()->format('H:i:s');
            $heureFin = $dispo->getHeureFin()->format('H:i:s');

            if ($heureSelectionnee < $heureDebut || $heureSelectionnee > $heureFin) {
                $this->addFlash('danger', 'L\'heure sélectionnée n\'est pas dans les créneaux disponibles (' . $heureDebut . ' - ' . $heureFin . ').');
                return $this->redirectToRoute('app_appointment_new');
            }

            // Vérifier que le médecin n'a pas déjà un rendez-vous à cette heure
            $existingAppointment = $rvRepo->findOneBy([
                'medecin' => $medecin,
                'dateHeure' => $dateSelectionnee
            ]);

            if ($existingAppointment) {
                $this->addFlash('danger', 'Ce médecin a déjà un rendez-vous à cette heure. Veuillez choisir une autre heure.');
                return $this->redirectToRoute('app_appointment_new');
            }

            $rendezVous->setPatient($this->getUser());
            $rendezVous->setStatut('EN_ATTENTE');
            $entityManager->persist($rendezVous);
            $entityManager->flush();
            $this->addFlash('success', 'Rendez-vous créé avec succès !');
            return $this->redirectToRoute('app_patient_appointments');
        }
        return $this->render('appointment/new.html.twig', [
            'form'=>$form->createView(),
        ]);

       
    }
}
