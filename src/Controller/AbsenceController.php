<?php

namespace App\Controller;

use App\Entity\Absence;
use App\Entity\User;
use App\Form\AbsenceType;
use App\Repository\AbsenceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/absence')]
final class AbsenceController extends AbstractController
{
    #[Route('/', name: 'app_absence_index', methods: ['GET'])]
    public function index(AbsenceRepository $absenceRepository): Response
    {
        $user = $this->getUser();
        
        // Vérifier que l'utilisateur est connecté
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        // Si admin, voir toutes les absences, sinon seulement les siennes
        if ($isAdmin) {
            $absences = $absenceRepository->findAll();
        } else {
            $absences = $absenceRepository->findBy(['medecin' => $user]);
        }

        // Organiser les absences par statut
        $today = new \DateTime('today');
        $currentAbsences = [];
        $upcomingAbsences = [];
        $pastAbsences = [];

        foreach ($absences as $absence) {
            if ($absence->getDateDebut() <= $today && $absence->getDateFin() >= $today) {
                $currentAbsences[] = $absence;
            } elseif ($absence->getDateDebut() > $today) {
                $upcomingAbsences[] = $absence;
            } else {
                $pastAbsences[] = $absence;
            }
        }

        // Trier chaque catégorie par date de début (plus récent en premier)
        usort($currentAbsences, fn($a, $b) => $b->getDateDebut() <=> $a->getDateDebut());
        usort($upcomingAbsences, fn($a, $b) => $a->getDateDebut() <=> $b->getDateDebut());
        usort($pastAbsences, fn($a, $b) => $b->getDateDebut() <=> $a->getDateDebut());

        return $this->render('absence/index.html.twig', [
            'current_absences' => $currentAbsences,
            'upcoming_absences' => $upcomingAbsences,
            'past_absences' => $pastAbsences,
        ]);
    }

    #[Route('/new', name: 'app_absence_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $absence = new Absence();
        $absence->setStatut(Absence::STATUT_EN_ATTENTE); // Statut par défaut
        $isAdmin = $this->isGranted('ROLE_ADMIN');
        
        if (!$isAdmin) {
            $absence->setMedecin($this->getUser());
        }

        $form = $this->createForm(AbsenceType::class, $absence, [
            'is_admin' => $isAdmin,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($absence);
            $entityManager->flush();

            $this->addFlash('success', 'Demande d\'absence créée avec succès.');

            return $this->redirectToRoute('app_absence_index');
        }

        return $this->render('absence/new.html.twig', [
            'absence' => $absence,
            'form' => $form,
            'is_admin' => $isAdmin,
        ]);
    }

    #[Route('/calendrier', name: 'app_absence_calendrier', methods: ['GET'])]
    public function calendrier(AbsenceRepository $absenceRepository): Response
    {
        $user = $this->getUser();
        
        // Vérifier que l'utilisateur est connecté
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        // Si admin, voir toutes les absences approuvées, sinon seulement les siennes approuvées
        if ($isAdmin) {
            $absences = $absenceRepository->findBy(['statut' => Absence::STATUT_APPROUVEE]);
        } else {
            $absences = $absenceRepository->findBy([
                'medecin' => $user,
                'statut' => Absence::STATUT_APPROUVEE
            ]);
        }

        $events = [];
        foreach ($absences as $absence) {
            $typeLabel = $absence->getType() ? str_replace(['_', 'congé', 'arrêt', 'consultation', 'événement', 'maladie', 'professionnelle', 'familial'], [' ', 'Congé', 'Arrêt', 'Consultation', 'Événement', 'Maladie', 'Professionnelle', 'Familial'], $absence->getType()) : 'Absence';
            $typeLabel = ucwords(strtolower($typeLabel));

            $events[] = [
                'id' => $absence->getId(),
                'title' => $absence->getMedecin() ? $absence->getMedecin()->getNom() . ' ' . $absence->getMedecin()->getPrenom() . ' - ' . $typeLabel : $typeLabel,
                'start' => $absence->getDateDebut()->format('Y-m-d'),
                'end' => $absence->getDateFin()->modify('+1 day')->format('Y-m-d'), // FullCalendar end date is exclusive
                'backgroundColor' => $this->getAbsenceColor($absence->getType()),
                'borderColor' => $this->getAbsenceColor($absence->getType()),
                'textColor' => '#ffffff',
                'url' => $this->generateUrl('app_absence_show', ['id' => $absence->getId()]),
            ];
        }

        return $this->render('absence/calendrier.html.twig', [
            'events' => json_encode($events),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_absence_show', methods: ['GET'])]
    public function show(Absence $absence): Response
    {
        // Vérifier que l'utilisateur peut voir cette absence
        if (!$this->isGranted('ROLE_ADMIN') && $absence->getMedecin() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('absence/show.html.twig', [
            'absence' => $absence,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_absence_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Absence $absence, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que l'utilisateur peut modifier cette absence
        if (!$this->isGranted('ROLE_ADMIN') && $absence->getMedecin() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted('ROLE_ADMIN');
        $form = $this->createForm(AbsenceType::class, $absence, [
            'is_admin' => $isAdmin,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Demande d\'absence modifiée avec succès.');

            return $this->redirectToRoute('app_absence_index');
        }

        return $this->render('absence/edit.html.twig', [
            'absence' => $absence,
            'form' => $form,
            'is_admin' => $isAdmin,
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_absence_delete', methods: ['POST'])]
    public function delete(Request $request, Absence $absence, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que l'utilisateur peut supprimer cette absence
        if (!$this->isGranted('ROLE_ADMIN') && $absence->getMedecin() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete'.$absence->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($absence);
            $entityManager->flush();

            $this->addFlash('success', 'Demande d\'absence supprimée.');
        }

        return $this->redirectToRoute('app_absence_index');
    }

    #[Route('/{id<\d+>}/approve', name: 'app_absence_approve', methods: ['POST'])]
    public function approve(Request $request, Absence $absence, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que l'utilisateur est admin
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('approve'.$absence->getId(), $request->getPayload()->getString('_token'))) {
            $absence->setStatut(Absence::STATUT_APPROUVEE);
            $entityManager->flush();

            $this->addFlash('success', 'Demande d\'absence approuvée.');
        }

        return $this->redirectToRoute('app_absence_index');
    }

    #[Route('/{id<\d+>}/reject', name: 'app_absence_reject', methods: ['POST'])]
    public function reject(Request $request, Absence $absence, EntityManagerInterface $entityManager): Response
    {
        // Vérifier que l'utilisateur est admin
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('reject'.$absence->getId(), $request->getPayload()->getString('_token'))) {
            $absence->setStatut(Absence::STATUT_REJETEE);
            $entityManager->flush();

            $this->addFlash('success', 'Demande d\'absence rejetée.');
        }

        return $this->redirectToRoute('app_absence_index');
    }

    private function getAbsenceColor(?string $type): string
    {
        $colors = [
            'congé_annuel' => '#28a745', // vert
            'congé_maladie' => '#dc3545', // rouge
            'formation' => '#007bff', // bleu
            'congé_parental' => '#6f42c1', // violet
            'congé_sans_solde' => '#fd7e14', // orange
            'récupération' => '#20c997', // teal
            'congé_exceptionnel' => '#e83e8c', // rose
            'congé_maternité' => '#ffc107', // jaune
            'congé_paternité' => '#17a2b8', // cyan
            'arrêt_maladie' => '#dc3545', // rouge
            'consultation_médicale' => '#6c757d', // gris
            'congé_sabbatique' => '#343a40', // gris foncé
            'congé_adoption' => '#007bff', // bleu
            'congé_deuil' => '#6c757d', // gris
            'congé_mariage' => '#e83e8c', // rose
            'congé_naissance' => '#ffc107', // jaune
            'congé_déménagement' => '#fd7e14', // orange
            'congé_événement_familial' => '#20c997', // teal
            'grève' => '#dc3545', // rouge
            'mise_à_pied' => '#343a40', // gris foncé
            'licenciement' => '#dc3545', // rouge
            'démission' => '#6c757d', // gris
            'retraite' => '#28a745', // vert
            'invalidité' => '#dc3545', // rouge
            'accident_travail' => '#dc3545', // rouge
            'maladie_professionnelle' => '#dc3545', // rouge
            'non_justifié' => '#6c757d', // gris
            'autre' => '#6c757d', // gris
        ];

        return $colors[$type] ?? '#6c757d'; // gris par défaut
    }
}
