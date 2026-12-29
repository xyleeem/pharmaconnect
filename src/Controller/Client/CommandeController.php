<?php

namespace App\Controller\Client;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Repository\MedicamentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/client/commande')]
#[IsGranted('ROLE_CLIENT')]
final class CommandeController extends AbstractController
{
    #[Route('/create', name: 'client_commande_create')]
    public function create(
        SessionInterface $session,
        MedicamentRepository $repo,
        EntityManagerInterface $em
    ): Response {
        $cart = $session->get('cart', []);
        if (empty($cart)) {
            $this->addFlash('error', 'Panier vide');
            return $this->redirectToRoute('cart_index');
        }

        $commande = new Commande();
        $commande->setDateCommande(new \DateTime());
        $commande->setStatut('En attente');
        $commande->setClient($this->getUser());
        $total = 0;

        foreach ($cart as $id => $qty) {
            $med = $repo->find($id);
            if ($med) {
                $ligne = new LigneCommande();
                $ligne->setMedicament($med);
                $ligne->setQuantite($qty);
                $ligne->setPrixUnitaire($med->getPrix());
                $ligne->setCommande($commande);
                $commande->addLigneCommande($ligne);
                $total += $med->getPrix() * $qty;
                $em->persist($ligne);
            }
        }

        $commande->setTotal($total);
        $em->persist($commande);
        $em->flush();

        $session->remove('cart');
        $this->addFlash('success', 'Commande passée avec succès');
        return $this->redirectToRoute('client_commande_list');
    }

    #[Route('/list', name: 'client_commande_list')]
    public function list(EntityManagerInterface $em): Response
    {
        $commandes = $em->getRepository(Commande::class)->findBy(
            ['client' => $this->getUser()],
            ['dateCommande' => 'DESC']
        );
        return $this->render('client/commande/list.html.twig', [
            'commandes' => $commandes,
        ]);
    }
}