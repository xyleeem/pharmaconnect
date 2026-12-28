<?php

namespace App\Controller\Client;

use App\Repository\MedicamentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    #[Route('/', name: 'cart_index')]
    public function index(SessionInterface $session, MedicamentRepository $repo): Response
    {
        $cart = $session->get('cart', []);
        $items = [];
        $total = 0;

        foreach ($cart as $id => $qty) {
            $medicament = $repo->find($id);
            if ($medicament) {
                $items[] = ['medicament' => $medicament, 'quantity' => $qty];
                $total += $medicament->getPrix() * $qty;
            }
        }

        return $this->render('client/cart/index.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    #[Route('/add/{id}', name: 'cart_add', requirements: ['id' => '\d+'])]
    public function add(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        $cart[$id] = ($cart[$id] ?? 0) + 1;
        $session->set('cart', $cart);

        $this->addFlash('success', 'Médicament ajouté au panier.');

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/remove/{id}', name: 'cart_remove', requirements: ['id' => '\d+'])]
    public function remove(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        unset($cart[$id]);
        $session->set('cart', $cart);

        return $this->redirectToRoute('cart_index');
    }

    #[Route('/checkout', name: 'cart_checkout')]
    public function checkout(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CLIENT');

        return $this->redirectToRoute('client_commande_create');
    }
}