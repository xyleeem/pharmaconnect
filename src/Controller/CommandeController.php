<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Form\CommandeType;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commande')]
#[IsGranted('ROLE_ADMIN')]
final class CommandeController extends AbstractController
{
    #[Route(name: 'app_commande_index', methods: ['GET'])]
    public function index(CommandeRepository $commandeRepository): Response
    {
        return $this->render('commande/index.html.twig', [
            'commandes' => $commandeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_commande_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $commande = new Commande();

        $commande->setDateCommande(new \DateTime());
        $commande->setStatut('En attente');
        $commande->setTotal(0.0);

        $form = $this->createForm(CommandeType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            if ($commande->getClient() === null) {
                $this->addFlash('danger', 'Veuillez sélectionner un client.');

                return $this->render('commande/new.html.twig', [
                    'commande' => $commande,
                    'form' => $form,
                ]);
            }

            $entityManager->persist($commande);
            $entityManager->flush();

            $this->addFlash('success', 'Commande créée avec succès.');

            return $this->redirectToRoute(
                'app_commande_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('commande/new.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_commande_show', methods: ['GET'])]
    public function show(Commande $commande): Response
    {
        return $this->render('commande/show.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_commande_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Commande $commande,
        EntityManagerInterface $entityManager
    ): Response {
       $form = $this->createForm(CommandeType::class, $commande, [
    'is_creation' => true,
]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $entityManager->flush();

            $this->addFlash('success', 'Commande modifiée avec succès.');

            return $this->redirectToRoute(
                'app_commande_index',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('commande/edit.html.twig', [
            'commande' => $commande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_commande_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        Commande $commande,
        EntityManagerInterface $entityManager
    ): Response {
        if ($this->isCsrfTokenValid(
            'delete' . $commande->getId(),
            $request->getPayload()->getString('_token')
        )) {
            $entityManager->remove($commande);
            $entityManager->flush();

            $this->addFlash('success', 'Commande supprimée avec succès.');
        } else {
            $this->addFlash('danger', 'Token CSRF invalide.');
        }

        return $this->redirectToRoute(
            'app_commande_index',
            [],
            Response::HTTP_SEE_OTHER
        );
    }
        #[Route('/{id}/validate', name: 'app_commande_validate', methods: ['POST'])]
    public function validate(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('validate' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            $commande->setStatut('Validée');
            $em->flush();
            $this->addFlash('success', 'Commande validée');
        }
        return $this->redirectToRoute('app_commande_index');
    }

    #[Route('/{id}/refuse', name: 'app_commande_refuse', methods: ['POST'])]
    public function refuse(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('refuse' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            $commande->setStatut('Refusée');
            $em->flush();
            $this->addFlash('warning', 'Commande refusée');
        }
        return $this->redirectToRoute('app_commande_index');
    }

    #[Route('/{id}/expedier', name: 'app_commande_expedier', methods: ['POST'])]
    public function expedier(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('expedier' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            $commande->setStatut('Expédiée');
            $em->flush();
        }
        return $this->redirectToRoute('app_commande_index');
    }

    #[Route('/{id}/livrer', name: 'app_commande_livrer', methods: ['POST'])]
    public function livrer(Request $request, Commande $commande, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('livrer' . $commande->getId(), $request->getPayload()->getString('_token'))) {
            $commande->setStatut('Livrée');
            $em->flush();
        }
        return $this->redirectToRoute('app_commande_index');
    }
}
