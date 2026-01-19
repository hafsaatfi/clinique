<?php

namespace App\Controller;

use App\Repository\DisponibiliteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MainController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(DisponibiliteRepository $dispoRepo): Response
    {
        // Redirection automatique selon le rôle
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        if ($this->isGranted('ROLE_MEDECIN')) {
            return $this->redirectToRoute('app_doctor_dashboard');
        }

        // Les patients et utilisateurs non connectés voient la page d'accueil normale
        return $this->render('main/index.html.twig', [
            'disponibilites' => $dispoRepo->findAll(),
        ]);
    }
}
