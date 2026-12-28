<?php

namespace App\Controller\Client;

use App\Repository\CategorieRepository;
use App\Repository\MedicamentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/medicaments')]
class MedicamentController extends AbstractController
{
    #[Route('/', name: 'client_medicament_index')]
    public function index(
        Request $request,
        MedicamentRepository $repo,
        CategorieRepository $catRepo
    ): Response {
        $search = $request->query->get('search');
        $categorieId = $request->query->get('categorie');

        return $this->render('client/medicament/index.html.twig', [
            'medicaments' => $repo->findBySearch($search, $categorieId ? (int) $categorieId : null),
            'categories' => $catRepo->findAll(),
            'search' => $search,
            'selectedCategorie' => $categorieId,
        ]);
    }

    #[Route('/{id}', name: 'client_medicament_show', requirements: ['id' => '\d+'])]
    public function show(int $id, MedicamentRepository $repo): Response
    {
        $medicament = $repo->find($id);
        if (!$medicament) {
            throw $this->createNotFoundException('Médicament introuvable');
        }

        return $this->render('client/medicament/show.html.twig', [
            'medicament' => $medicament,
        ]);
    }
}