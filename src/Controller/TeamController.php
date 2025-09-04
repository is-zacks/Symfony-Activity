<?php

namespace App\Controller;

use App\Entity\Team;
use App\Form\TeamType;
use App\Repository\TeamRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/team')]
final class TeamController extends AbstractController
{
    #[Route(name: 'app_team_index', methods: ['GET'])]
    public function index(TeamRepository $teamRepository): Response
    {
        return $this->render('team/index.html.twig', [
            'teams' => $teamRepository->findAll(),
        ]);
    }

    #[Route('/api/teams', name: 'api_teams', methods: ['GET'])]
    public function apiTeams(TeamRepository $teamRepository): JsonResponse
    {
        $teams = $teamRepository->findAllWithRelations();

        $data = [];
        foreach ($teams as $team) {
            $data[] = [
                'id' => $team->getId(),
                'teamName' => $team->getTeamName(),
                'city' => $team->getCity(),
                'players' => implode(', ', $team->getPlayers()->map(fn($p) => $p->getName().' '.$p->getLastName())->toArray()),
                'tournaments' => implode(', ', $team->getTournaments()->map(fn($t) => $t->getTournamentName())->toArray()),
                'csrf_token' => $this->container->get('security.csrf.token_manager')
                    ->getToken('delete'.$team->getId())
                    ->getValue(),
            ];
        }

        return $this->json(['data' => $data]);
    }




    #[Route('/new', name: 'app_team_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $team = new Team();
        $form = $this->createForm(TeamType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($team);
            $entityManager->flush();

            return $this->redirectToRoute('app_team_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('team/new.html.twig', [
            'team' => $team,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_team_show', methods: ['GET'])]
    public function show(int $id, TeamRepository $teamRepository): Response
    {
        $teams = $teamRepository->findAllWithRelations();
        $team = null;

        foreach ($teams as $t) {
            if ($t->getId() === $id) {
                $team = $t;
                break;
            }
        }

        if (!$team) {
            throw $this->createNotFoundException('Team not found');
        }

        return $this->render('team/show.html.twig', [
            'team' => $team,
        ]);
    }


    #[Route('/{id}/edit', name: 'app_team_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Team $team, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TeamType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_team_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('team/edit.html.twig', [
            'team' => $team,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_team_delete', methods: ['POST'])]
    public function delete(Request $request, Team $team, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if ($this->isCsrfTokenValid('delete'.$team->getId(), $token)) {
            $em->remove($team);
            $em->flush();
            return $this->json(['success' => true]);
        }

        return $this->json(['success' => false], 400);
    }


}
