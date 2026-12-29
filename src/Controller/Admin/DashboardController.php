<?php
namespace App\Controller\Admin;

use App\Repository\CommandeRepository;
use App\Repository\MedicamentRepository;
use App\Repository\ReclamationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(
        MedicamentRepository $medicamentRepo,
        CommandeRepository $commandeRepo,
        UserRepository $userRepo,
        ReclamationRepository $reclamationRepo
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'total_medicaments' => count($medicamentRepo->findAll()),
            'total_commandes' => count($commandeRepo->findAll()),
            'total_clients' => count($userRepo->findAll()),
            'total_reclamations' => count($reclamationRepo->findAll()),
            'dernieres_commandes' => $commandeRepo->findBy([], ['dateCommande' => 'DESC'], 5),
        ]);
    }
}