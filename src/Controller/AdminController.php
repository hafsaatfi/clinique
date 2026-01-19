<?php

namespace App\Controller;

use App\Entity\Disponibilite;
use App\Entity\User;
use App\Entity\Specialite;
use App\Form\DisponibiliteType;
use App\Form\UserCreationType;
use App\Form\SpecialiteType;
use App\Repository\AbsenceRepository;
use App\Repository\ConsultationRepository;
use App\Repository\DisponibiliteRepository;
use App\Repository\RendezVousRepository;
use App\Repository\UserRepository;
use App\Repository\SpecialiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard')]
    public function index(UserRepository $userRepo, RendezVousRepository $rvRepo, ConsultationRepository $consulRepo, SpecialiteRepository $specialiteRepo): Response
    {
        // Statistiques utilisateurs
        $allUsers = $userRepo->findAll();
        $totalUsers = count($allUsers);

        $totalMedecins = 0;
        $totalAdmins = 0;
        $totalPatients = 0;

        foreach ($allUsers as $user) {
            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles)) {
                $totalAdmins++;
            } elseif (in_array('ROLE_MEDECIN', $roles)) {
                $totalMedecins++;
            } else {
                $totalPatients++;
            }
        }

        // Statistiques rendez-vous
        $today = new \DateTimeImmutable('today');
        $rdvToday = $rvRepo->createQueryBuilder('r')
            ->select('count(r.id)')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $today->setTime(0, 0, 0))
            ->setParameter('end', $today->setTime(23, 59, 59))
            ->getQuery()
            ->getSingleScalarResult();

        // Rendez-vous cette semaine
        $weekStart = $today->modify('monday this week');
        $weekEnd = $today->modify('sunday this week')->setTime(23, 59, 59);
        $rdvThisWeek = $rvRepo->createQueryBuilder('r')
            ->select('count(r.id)')
            ->where('r.dateHeure >= :start')
            ->andWhere('r.dateHeure <= :end')
            ->setParameter('start', $weekStart)
            ->setParameter('end', $weekEnd)
            ->getQuery()
            ->getSingleScalarResult();

        // Rendez-vous par statut
        $rdvByStatus = $rvRepo->createQueryBuilder('r')
            ->select('r.statut, count(r.id) as count')
            ->groupBy('r.statut')
            ->getQuery()
            ->getResult();

        // Statistiques spécialités
        $totalSpecialites = $specialiteRepo->count([]);
        $specialitesWithMedecins = $specialiteRepo->createQueryBuilder('s')
            ->select('count(distinct s.id)')
            ->join('s.medecins', 'm')
            ->getQuery()
            ->getSingleScalarResult();

        // Statistiques consultations
        $totalConsultations = $consulRepo->count([]);

        // Données pour les graphiques
        // RDV par jour (7 derniers jours)
        $rdvByDay = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->modify("-$i days");
            $start = $date->setTime(0, 0, 0);
            $end = $date->setTime(23, 59, 59);
            $count = $rvRepo->createQueryBuilder('r')
                ->select('count(r.id)')
                ->where('r.dateHeure >= :start')
                ->andWhere('r.dateHeure <= :end')
                ->setParameter('start', $start)
                ->setParameter('end', $end)
                ->getQuery()
                ->getSingleScalarResult();
            $rdvByDay[] = [
                'date' => $date->format('d/m'),
                'count' => (int)$count
            ];
        }

        // Spécialités utilisées
        $specialitesUsage = $specialiteRepo->createQueryBuilder('s')
            ->select('s.nom, count(m.id) as medecins_count')
            ->leftJoin('s.medecins', 'm')
            ->groupBy('s.id')
            ->orderBy('medecins_count', 'DESC')
            ->getQuery()
            ->getResult();

        // Consultations par mois (6 derniers mois)
        $consultationsByMonth = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $today->modify("first day of -$i months");
            $start = $month->setTime(0, 0, 0);
            $end = $month->modify('last day of this month')->setTime(23, 59, 59);
            $count = $consulRepo->createQueryBuilder('c')
                ->select('count(c.id)')
                ->where('c.dateCreation >= :start')
                ->andWhere('c.dateCreation <= :end')
                ->setParameter('start', $start)
                ->setParameter('end', $end)
                ->getQuery()
                ->getSingleScalarResult();
            $consultationsByMonth[] = [
                'month' => $month->format('M Y'),
                'count' => (int)$count
            ];
        }

        $chartData = [
            'usersByRole' => [
                'labels' => ['Patients', 'Médecins', 'Administrateurs'],
                'data' => [$totalPatients, $totalMedecins, $totalAdmins],
                'colors' => ['#007bff', '#28a745', '#dc3545']
            ],
            'rdvByDay' => [
                'labels' => array_column($rdvByDay, 'date'),
                'data' => array_column($rdvByDay, 'count'),
            ],
            'specialites' => [
                'labels' => array_column($specialitesUsage, 'nom'),
                'data' => array_column($specialitesUsage, 'medecins_count'),
                'colors' => ['#007bff', '#28a745', '#ffc107', '#dc3545', '#17a2b8', '#6c757d']
            ],
            'consultationsByMonth' => [
                'labels' => array_column($consultationsByMonth, 'month'),
                'data' => array_column($consultationsByMonth, 'count'),
            ]
        ];

        return $this->render('admin/index.html.twig', [
            'nbUsers' => $totalUsers,
            'nbPatients' => $totalPatients,
            'nbMedecins' => $totalMedecins,
            'nbAdmins' => $totalAdmins,
            'nbRdvToday' => $rdvToday,
            'nbRdvThisWeek' => $rdvThisWeek,
            'nbSpecialites' => $totalSpecialites,
            'nbSpecialitesUsed' => $specialitesWithMedecins,
            'nbConsultations' => $totalConsultations,
            'chartData' => $chartData,
        ]);
    }

    #[Route('/admin/utilisateur/creer', name: 'app_admin_user_create')]
    public function createUser(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em): Response
    {
        $user = new User();
        $form = $this->createForm(UserCreationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set roles based on the selected role
            $selectedRole = $form->get('roles')->getData();
            switch ($selectedRole) {
                case 'ROLE_MEDECIN':
                    $user->setRoles(['ROLE_MEDECIN']);
                    break;
                case 'ROLE_ADMIN':
                    $user->setRoles(['ROLE_ADMIN']);
                    break;
                default:
                    $user->setRoles(['ROLE_USER']);
                    break;
            }

            // Hash the password
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $form->get('plainPassword')->getData()
            );
            $user->setPassword($hashedPassword);

            // Set default values
            $user->setIsActive(true);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', 'Utilisateur créé avec succès.');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/user_create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/utilisateur/{id}/edit', name: 'app_admin_user_edit')]
    public function editUser(User $user, Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em): Response
    {
        // Determine the primary role for the form
        $primaryRole = 'ROLE_USER'; // default
        $userRoles = $user->getRoles();
        if (in_array('ROLE_ADMIN', $userRoles)) {
            $primaryRole = 'ROLE_ADMIN';
        } elseif (in_array('ROLE_MEDECIN', $userRoles)) {
            $primaryRole = 'ROLE_MEDECIN';
        }

        $form = $this->createForm(UserCreationType::class, $user);
        // Set the roles field value
        $form->get('roles')->setData($primaryRole);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set roles based on the selected role
            $selectedRole = $form->get('roles')->getData();
            switch ($selectedRole) {
                case 'ROLE_MEDECIN':
                    $user->setRoles(['ROLE_MEDECIN']);
                    break;
                case 'ROLE_ADMIN':
                    $user->setRoles(['ROLE_ADMIN']);
                    break;
                default:
                    $user->setRoles(['ROLE_USER']);
                    break;
            }

            // Hash the password only if it's provided
            $plainPassword = $form->get('plainPassword')->getData();
            if (!empty($plainPassword)) {
                $hashedPassword = $passwordHasher->hashPassword(
                    $user,
                    $plainPassword
                );
                $user->setPassword($hashedPassword);
            }

            $em->flush();

            $this->addFlash('success', 'Utilisateur modifié avec succès.');
            return $this->redirectToRoute('app_admin_users');
        }

        return $this->render('admin/user_edit.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/admin/utilisateurs', name: 'app_admin_users')]
    public function listUsers(UserRepository $userRepo, AbsenceRepository $absenceRepo): Response
    {
        $users = $userRepo->findAll();
        $today = new \DateTime('today');
        
        // Pour chaque utilisateur, vérifier s'il est actuellement absent
        foreach ($users as $user) {
            // Vérifier si aujourd'hui est entre dateDebut et dateFin d'une absence
            $currentAbsence = $absenceRepo->createQueryBuilder('a')
                ->where('a.medecin = :medecin')
                ->andWhere(':today BETWEEN a.dateDebut AND a.dateFin')
                ->setParameter('medecin', $user)
                ->setParameter('today', $today)
                ->getQuery()
                ->getOneOrNullResult();
            
            $user->currentAbsence = $currentAbsence;
        }

        return $this->render('admin/users.html.twig', [
            'users' => $userRepo->findAll(),
        ]);
    }

    #[Route('/admin/user/{id}/toggle-status', name: 'app_admin_user_toggle')]
    public function toggleStatus(User $user, EntityManagerInterface $em): Response
    {
        $user->setIsActive(!$user->isIsActive()); // Inverse le statut actuel
        $em->flush();
        
        $this->addFlash('success', 'Statut du compte mis à jour.');
        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/admin/user/{id}/promote/{role}', name: 'app_admin_user_promote')]
    public function promote(User $user, string $role, EntityManagerInterface $em): Response
    {
        // On définit le rôle (ex: ROLE_MEDECIN)
        $user->setRoles([$role]);
        $em->flush();

        $this->addFlash('success', 'Rôle mis à jour avec succès.');
        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/admin/disponibilites', name: 'app_admin_disponibilites')]
    public function listDispos(DisponibiliteRepository $repo): Response
    {
        return $this->render('admin/disponibilites.html.twig', [
            'dispos' => $repo->findAll(),
        ]);
    }

    #[Route('/admin/disponibilite/edit/{id}', name: 'app_admin_dispo_edit')]
    public function editDispo(Disponibilite $dispo, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(DisponibiliteType::class, $dispo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Paramètres mis à jour pour le ' . $dispo->getJourSemaine());
            return $this->redirectToRoute('app_admin_disponibilites');
        }

        return $this->render('admin/dispo_edit.html.twig', [
            'form' => $form->createView(),
            'jour' => $dispo->getJourSemaine()
        ]);
    }

    // GESTION DES SPECIALITES

    #[Route('/admin/specialites', name: 'app_admin_specialites')]
    public function listSpecialites(SpecialiteRepository $specialiteRepo): Response
    {
        $specialites = $specialiteRepo->findBy([], ['nom' => 'ASC']);

        return $this->render('admin/specialites_list.html.twig', [
            'specialites' => $specialites,
        ]);
    }

    #[Route('/admin/specialites/creer', name: 'app_admin_specialite_create')]
    public function createSpecialite(Request $request, EntityManagerInterface $em): Response
    {
        $specialite = new Specialite();
        $form = $this->createForm(SpecialiteType::class, $specialite);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($specialite);
            $em->flush();

            $this->addFlash('success', 'Spécialité créée avec succès.');
            return $this->redirectToRoute('app_admin_specialites');
        }

        return $this->render('admin/specialite_form.html.twig', [
            'form' => $form->createView(),
            'specialite' => $specialite,
            'action' => 'create',
        ]);
    }

    #[Route('/admin/specialites/{id}/modifier', name: 'app_admin_specialite_edit')]
    public function editSpecialite(Specialite $specialite, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SpecialiteType::class, $specialite);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Spécialité modifiée avec succès.');
            return $this->redirectToRoute('app_admin_specialites');
        }

        return $this->render('admin/specialite_form.html.twig', [
            'form' => $form->createView(),
            'specialite' => $specialite,
            'action' => 'edit',
        ]);
    }

    #[Route('/admin/utilisateur/{id}/supprimer', name: 'app_admin_user_delete', methods: ['POST'])]
    public function deleteUser(User $user, EntityManagerInterface $em): Response
    {
        // Empêcher la suppression de l'utilisateur actuel
        if ($user === $this->getUser()) {
            $this->addFlash('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('app_admin_users');
        }

        // Vérifier si l'utilisateur a des rendez-vous ou consultations
        if (!$user->getRendezVouses()->isEmpty() || !$user->getConsultations()->isEmpty() || !$user->getRendezVousMedecin()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer cet utilisateur car il a des rendez-vous ou consultations associés.');
            return $this->redirectToRoute('app_admin_users');
        }

        $em->remove($user);
        $em->flush();

        $this->addFlash('success', 'Utilisateur supprimé avec succès.');
        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/admin/specialites/{id}/supprimer', name: 'app_admin_specialite_delete', methods: ['POST'])]
    public function deleteSpecialite(Specialite $specialite, EntityManagerInterface $em): Response
    {
        // Vérifier si la spécialité est utilisée par des médecins
        if (!$specialite->getMedecins()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer cette spécialité car elle est assignée à des médecins.');
            return $this->redirectToRoute('app_admin_specialites');
        }

        $em->remove($specialite);
        $em->flush();

        $this->addFlash('success', 'Spécialité supprimée avec succès.');
        return $this->redirectToRoute('app_admin_specialites');
    }
}
