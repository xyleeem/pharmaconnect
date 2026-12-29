<?php

namespace App\Controller;

use App\Entity\LigneCommande;
use App\Form\LigneCommandeType;
use App\Repository\LigneCommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/ligne/commande')]
#[IsGranted('ROLE_ADMIN')]
final class LigneCommandeController extends AbstractController
{
    #[Route(name: 'app_ligne_commande_index', methods: ['GET'])]
    public function index(LigneCommandeRepository $repository): Response
    {
        return $this->render('ligne_commande/index.html.twig', [
            'ligne_commandes' => $repository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_ligne_commande_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        LigneCommandeRepository $repository
    ): Response {
        $ligne = new LigneCommande();
        $form = $this->createForm(LigneCommandeType::class, $ligne);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $medicament = $ligne->getMedicament();
            $commande = $ligne->getCommande();
            $quantite = $ligne->getQuantite();

            if (!$medicament || !$commande || $quantite === null || $quantite < 1) {
                $this->addFlash('danger', 'Informations invalides.');
                return $this->render('ligne_commande/new.html.twig', [
                    'ligne_commande' => $ligne,
                    'form' => $form,
                ]);
            }

            if ($quantite > $medicament->getQuantiteStock()) {
                $this->addFlash('danger', 'Stock insuffisant.');
                return $this->render('ligne_commande/new.html.twig', [
                    'ligne_commande' => $ligne,
                    'form' => $form,
                ]);
            }

            $ligne->setPrixUnitaire($medicament->getPrix());

            $em->wrapInTransaction(function () use ($em, $repository, $ligne, $commande): void {
                $em->persist($ligne);
                $em->flush();
                $commande->setTotal($repository->calculateOrderTotal($commande));
                $em->flush();
            });

            $this->addFlash('success', 'Ligne ajoutée avec succès.');
            return $this->redirectToRoute('app_ligne_commande_index');
        }

        return $this->render('ligne_commande/new.html.twig', [
            'ligne_commande' => $ligne,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_ligne_commande_show', methods: ['GET'])]
    public function show(LigneCommande $ligneCommande): Response
    {
        return $this->render('ligne_commande/show.html.twig', [
            'ligne_commande' => $ligneCommande,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_ligne_commande_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        LigneCommande $ligneCommande,
        EntityManagerInterface $em,
        LigneCommandeRepository $repository
    ): Response {
        $ancienneCommande = $ligneCommande->getCommande();
        $ancienMedicament = $ligneCommande->getMedicament();

        $form = $this->createForm(LigneCommandeType::class, $ligneCommande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $commande = $ligneCommande->getCommande();
            $medicament = $ligneCommande->getMedicament();
            $quantite = $ligneCommande->getQuantite();

            if (!$commande || !$medicament || $quantite === null || $quantite < 1) {
                $this->addFlash('danger', 'Informations invalides.');
                return $this->render('ligne_commande/edit.html.twig', [
                    'ligne_commande' => $ligneCommande,
                    'form' => $form,
                ]);
            }

            if ($quantite > $medicament->getQuantiteStock()) {
                $this->addFlash('danger', 'Stock insuffisant.');
                return $this->render('ligne_commande/edit.html.twig', [
                    'ligne_commande' => $ligneCommande,
                    'form' => $form,
                ]);
            }

            if ($ancienMedicament !== $medicament) {
                $ligneCommande->setPrixUnitaire($medicament->getPrix());
            }

            $em->wrapInTransaction(function () use ($em, $repository, $ligneCommande, $commande, $ancienneCommande): void {
                $em->flush();
                $commande->setTotal($repository->calculateOrderTotal($commande));
                if ($ancienneCommande !== null && $ancienneCommande !== $commande) {
                    $ancienneCommande->setTotal($repository->calculateOrderTotal($ancienneCommande));
                }
                $em->flush();
            });

            $this->addFlash('success', 'Ligne modifiée avec succès.');
            return $this->redirectToRoute('app_ligne_commande_index');
        }

        return $this->render('ligne_commande/edit.html.twig', [
            'ligne_commande' => $ligneCommande,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_ligne_commande_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        LigneCommande $ligneCommande,
        EntityManagerInterface $em,
        LigneCommandeRepository $repository
    ): Response {
        if (!$this->isCsrfTokenValid('delete' . $ligneCommande->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('app_ligne_commande_index');
        }

        $commande = $ligneCommande->getCommande();

        $em->wrapInTransaction(function () use ($em, $repository, $ligneCommande, $commande): void {
            $em->remove($ligneCommande);
            $em->flush();
            if ($commande !== null) {
                $commande->setTotal($repository->calculateOrderTotal($commande));
                $em->flush();
            }
        });

        $this->addFlash('success', 'Ligne supprimée avec succès.');
        return $this->redirectToRoute('app_ligne_commande_index');
    }
}