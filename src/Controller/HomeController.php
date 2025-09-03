<?php

// src/Controller/HomeController.php
namespace App\Controller;

use App\Repository\PlayerRepository;
use App\Repository\TeamRepository;
use App\Repository\TournamentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        PlayerRepository $playerRepository,
        TeamRepository $teamRepository,
        TournamentRepository $tournamentRepository
    ): Response {
        return $this->render('home/index.html.twig', [
            'players' => $playerRepository->findAll(),
            'teams' => $teamRepository->findAll(),
            'tournaments' => $tournamentRepository->findAll(),
        ]);
    }
}
