<?php

namespace App\Controller;

use App\Entity\Tournament;
use App\Form\TournamentType;
use App\Repository\TournamentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tournament')]
final class TournamentController extends AbstractController
{
    #[Route(name: 'app_tournament_index', methods: ['GET'])]
    public function index(TournamentRepository $tournamentRepository): Response
    {
        return $this->render('tournament/index.html.twig', [
            'tournaments' => $tournamentRepository->findAllWithRelations(),
        ]);
    }


    #[Route('/api/tournaments', name: 'app_tournament_api', methods: ['GET'])]
    public function api(TournamentRepository $tournamentRepository): JsonResponse
    {
        $tournaments = $tournamentRepository->findAll(); // o findAllWithRelations si agregas relaciones
        $data = [];

        foreach ($tournaments as $t) {
            $csrfToken = $this->container->get('security.csrf.token_manager')
                ->getToken('delete'.$t->getId())
                ->getValue();

            $data[] = [
                'id' => $t->getId(),
                'tournamentName' => $t->getTournamentName(),
                'startDate' => $t->getStartDate()?->format('Y-m-d'),
                'endDate' => $t->getEndDate()?->format('Y-m-d'),
                'csrf_token' => $csrfToken
            ];
        }

        return $this->json(['data' => $data]);
    }



    #[Route('/new', name: 'app_tournament_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $tournament = new Tournament();
        $form = $this->createForm(TournamentType::class, $tournament);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($tournament);
            $entityManager->flush();

            return $this->redirectToRoute('app_tournament_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('tournament/new.html.twig', [
            'tournament' => $tournament,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_tournament_show', methods: ['GET'])]
    public function show(int $id, TournamentRepository $tournamentRepository): Response
    {
        // Traemos todos los torneos con sus equipos y jugadores
        $tournaments = $tournamentRepository->findAllWithRelations();

        // Buscamos el torneo específico
        $tournament = null;
        foreach ($tournaments as $t) {
            if ($t->getId() === $id) {
                $tournament = $t;
                break;
            }
        }

        if (!$tournament) {
            throw $this->createNotFoundException('Tournament not found');
        }

        return $this->render('tournament/show.html.twig', [
            'tournament' => $tournament,
        ]);
    }


    #[Route('/{id}/edit', name: 'app_tournament_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Tournament $tournament, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TournamentType::class, $tournament);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_tournament_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('tournament/edit.html.twig', [
            'tournament' => $tournament,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_tournament_delete', methods: ['POST'])]
    public function delete(Request $request, Tournament $tournament, EntityManagerInterface $entityManager): Response
    {
        $token = $request->request->get('_token');
        if ($this->isCsrfTokenValid('delete'.$tournament->getId(), $token)) {
            $entityManager->remove($tournament);
            $entityManager->flush();
            return $this->json(['success' => true]);
        }

        return $this->json(['success' => false], 400);
    }

}
