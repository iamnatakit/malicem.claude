<?php

namespace App\Controller;

use App\Entity\Company;
use App\Form\CompanyType;
use App\Repository\CompanyRepository;
use App\Security\TenantVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/companies', name: 'app_company_')]
final class CompanyController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CompanyRepository $companies, #[MapQueryParameter] string $q = '', #[MapQueryParameter] int $page = 1): Response
    {
        $q = trim($q);

        return $this->render('company/index.html.twig', [
            'page' => $companies->search($q, $page),
            'q' => $q,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $company = new Company();

        return $this->handleForm($company, $request, $em);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TenantVoter::VIEW, 'company', statusCode: 404)]
    public function show(Company $company): Response
    {
        return $this->render('company/show.html.twig', ['company' => $company]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TenantVoter::EDIT, 'company', statusCode: 404)]
    public function edit(Company $company, Request $request, EntityManagerInterface $em): Response
    {
        return $this->handleForm($company, $request, $em);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TenantVoter::DELETE, 'company', statusCode: 404)]
    public function delete(Company $company, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessTokenValid('delete'.$company->getId(), $request);

        $em->remove($company);
        $em->flush();
        $this->addFlash('success', 'ลบบริษัทแล้ว');

        return $this->redirectToRoute('app_company_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(Company $company, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CompanyType::class, $company)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($company);
            $em->flush();
            $this->addFlash('success', 'บันทึกบริษัทแล้ว');

            return $this->redirectToRoute('app_company_show', ['id' => $company->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('company/form.html.twig', ['company' => $company, 'form' => $form]);
    }

    private function denyUnlessTokenValid(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
