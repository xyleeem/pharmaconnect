<?php

namespace App\Controller\Client;

use App\Entity\Reclamation;
use App\Form\ReclamationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/client/reclamation')]
#[IsGranted('ROLE_CLIENT')]
final class ReclamationController extends AbstractController
{
    #[Route('/new', name: 'client_reclamation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $reclamation = new Reclamation();
        $form = $this->createForm(ReclamationType::class, $reclamation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $reclamation->setDateReclamation(new \DateTime());
            $reclamation->setStatut('En attente');
            $reclamation->setClient($this->getUser());
            $em->persist($reclamation);
            $em->flush();

            $this->addFlash('success', 'Réclamation envoyée.');
            return $this->redirectToRoute('client_reclamation_list');
        }

        return $this->render('client/reclamation/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/', name: 'client_reclamation_list', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $reclamations = $em->getRepository(Reclamation::class)->findBy(
            ['client' => $this->getUser()],
            ['dateReclamation' => 'DESC']
        );
        return $this->render('client/reclamation/list.html.twig', [
            'reclamations' => $reclamations,
        ]);
    }
}