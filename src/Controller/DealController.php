<?php

namespace App\Controller;

use App\Entity\Deal;
use App\Enum\DealStage;
use App\Form\DealType;
use App\Repository\CompanyRepository;
use App\Repository\ContactRepository;
use App\Repository\DealRepository;
use App\Security\TenantVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/deals', name: 'app_deal_')]
final class DealController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(DealRepository $deals, #[MapQueryParameter] string $q = '', #[MapQueryParameter] int $page = 1, #[MapQueryParameter] ?DealStage $stage = null): Response
    {
        $q = trim($q);

        return $this->render('deal/index.html.twig', [
            'page' => $deals->search($q, $page, $stage),
            'q' => $q,
            'stage' => $stage,
            'stages' => DealStage::cases(),
            'summary' => $deals->summarizeByStage(),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        CompanyRepository $companies,
        ContactRepository $contacts,
        #[MapQueryParameter('company')] ?int $companyId = null,
        #[MapQueryParameter('contact')] ?int $contactId = null,
    ): Response {
        $deal = new Deal();
        if ($contactId && $contact = $contacts->find($contactId)) {
            $deal->setContact($contact)->setCompany($contact->getCompany());
        }
        if ($companyId) {
            $deal->setCompany($companies->find($companyId));
        }

        return $this->handleForm($deal, $request, $em);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TenantVoter::VIEW, 'deal', statusCode: 404)]
    public function show(Deal $deal): Response
    {
        return $this->render('deal/show.html.twig', ['deal' => $deal, 'stages' => DealStage::cases()]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TenantVoter::EDIT, 'deal', statusCode: 404)]
    public function edit(Deal $deal, Request $request, EntityManagerInterface $em): Response
    {
        return $this->handleForm($deal, $request, $em);
    }

    #[Route('/{id}/stage', name: 'stage', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TenantVoter::EDIT, 'deal', statusCode: 404)]
    public function moveToStage(Deal $deal, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessTokenValid('stage'.$deal->getId(), $request);

        $stage = DealStage::tryFrom($request->request->getString('stage'))
            ?? throw $this->createNotFoundException('Unknown deal stage.');
        $deal->setStage($stage);
        $em->flush();
        $this->addFlash('success', sprintf('ย้ายไปขั้น “%s” แล้ว', $stage->label()));

        return $this->redirectToRoute('app_deal_show', ['id' => $deal->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TenantVoter::DELETE, 'deal', statusCode: 404)]
    public function delete(Deal $deal, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessTokenValid('delete'.$deal->getId(), $request);

        $em->remove($deal);
        $em->flush();
        $this->addFlash('success', 'ลบดีลแล้ว');

        return $this->redirectToRoute('app_deal_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(Deal $deal, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(DealType::class, $deal)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($deal);
            $em->flush();
            $this->addFlash('success', 'บันทึกดีลแล้ว');

            return $this->redirectToRoute('app_deal_show', ['id' => $deal->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('deal/form.html.twig', ['deal' => $deal, 'form' => $form]);
    }

    private function denyUnlessTokenValid(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
