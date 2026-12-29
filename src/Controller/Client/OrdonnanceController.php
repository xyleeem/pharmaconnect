<?php

namespace App\Controller\Client;

use App\Entity\Ordonnance;
use App\Form\OrdonnanceType;
use App\Service\OrdonnanceUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/client/ordonnance')]
#[IsGranted('ROLE_CLIENT')]
final class OrdonnanceController extends AbstractController
{
    #[Route('/new', name: 'client_ordonnance_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        OrdonnanceUploader $uploader
    ): Response {
        $ordonnance = new Ordonnance();
        $form = $this->createForm(OrdonnanceType::class, $ordonnance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('fichier')->getData();
            if ($file) {
                $ordonnance->setFichier($uploader->upload($file));
            }
            $ordonnance->setDateDepot(new \DateTime());
            $ordonnance->setStatut('En attente');
            $ordonnance->setPatient($this->getUser());
            $em->persist($ordonnance);
            $em->flush();

            $this->addFlash('success', 'Ordonnance envoyée.');
            return $this->redirectToRoute('client_ordonnance_list');
        }

        return $this->render('client/ordonnance/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/', name: 'client_ordonnance_list', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $ordonnances = $em->getRepository(Ordonnance::class)->findBy(
            ['patient' => $this->getUser()],
            ['dateDepot' => 'DESC']
        );
        return $this->render('client/ordonnance/list.html.twig', [
            'ordonnances' => $ordonnances,
        ]);
    }
}