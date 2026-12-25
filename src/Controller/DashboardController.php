<?php

namespace App\Controller;

use App\Enum\DealStage;
use App\Repository\CompanyRepository;
use App\Repository\ContactRepository;
use App\Repository\DealRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(DealRepository $deals, CompanyRepository $companies, ContactRepository $contacts): Response
    {
        $summary = $deals->summarizeByStage();

        return $this->render('dashboard/index.html.twig', [
            'stages' => DealStage::cases(),
            'summary' => $summary,
            'open_total' => array_sum(array_map(static fn (DealStage $s) => (float) $summary[$s->value]['total'], DealStage::open())),
            'company_count' => $companies->count(),
            'contact_count' => $contacts->count(),
            'closing_soonest' => $deals->findClosingSoonest(5),
        ]);
    }
}
