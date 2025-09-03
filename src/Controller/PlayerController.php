<?php

namespace App\Controller;

use App\Entity\Player;
use App\Form\PlayerType;
use App\Repository\PlayerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/player')]
final class PlayerController extends AbstractController
{
    #[Route(name: 'app_player_index', methods: ['GET'])]
    public function index(PlayerRepository $playerRepository): Response
    {
        return $this->render('player/index.html.twig', [
            'players' => $playerRepository->findAll(),
        ]);
    }

    #[Route('/api/players', name: 'api_players', methods: ['GET'])]
    public function apiPlayers(PlayerRepository $playerRepository): JsonResponse
    {
        $players = $playerRepository->createQueryBuilder('p')
            ->leftJoin('p.team', 't')
            ->addSelect('t')
            ->leftJoin('t.tournaments', 'tr')
            ->addSelect('tr')
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($players as $player) {
            $data[] = [
                'id' => $player->getId(),
                'name' => $player->getName(),
                'lastName' => $player->getLastName(),
                'age' => $player->getAge(),
                'position' => $player->getPosition(),
                'team' => $player->getTeam() ? $player->getTeam()->getTeamName() : 'No team',
                'tournaments' => $player->getTeam() ? implode(', ', $player->getTeam()->getTournaments()->map(fn($t) => $t->getTournamentName())->toArray()) : 'No tournaments',
                'csrf_token' => $this->container->get('security.csrf.token_manager')->getToken('delete'.$player->getId())->getValue()
            ];

        }

        return $this->json(['data' => $data]);
    }

    #[Route('/new', name: 'app_player_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $player = new Player();
        $form = $this->createForm(PlayerType::class, $player);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($player);
            $entityManager->flush();

            return $this->redirectToRoute('app_player_index');
        }

        return $this->render('player/new.html.twig', [
            'player' => $player,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_player_show', methods: ['GET'])]
    public function show(int $id, PlayerRepository $playerRepository): Response
    {
        $player = $playerRepository->findOneWithTeamAndTournaments($id);

        if (!$player) {
            throw $this->createNotFoundException('Player not found');
        }

        return $this->render('player/show.html.twig', [
            'player' => $player,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_player_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Player $player, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PlayerType::class, $player);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_player_index');
        }

        return $this->render('player/edit.html.twig', [
            'player' => $player,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_player_delete', methods: ['POST'])]
    public function delete(Request $request, Player $player, EntityManagerInterface $entityManager): Response
    {
//        if ($this->isCsrfTokenValid('delete'.$player->getId(), $request->getPayload()->getString('_token'))) {
//            $entityManager->remove($player);
//            $entityManager->flush();
//        }
//
//        return $this->redirectToRoute('app_player_index', [], Response::HTTP_SEE_OTHER);
//    }
        $token = $request->request->get('_token'); // <-- request->request->get() en vez de getPayload()
        if ($this->isCsrfTokenValid('delete'.$player->getId(), $token)) {
            $entityManager->remove($player);
            $entityManager->flush();
            return $this->json(['success' => true]); // retorna JSON para AJAX
        }

        return $this->json(['success' => false], 400);
    }
}
