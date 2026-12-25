<?php

namespace App\Controller;

use App\Entity\Contact;
use App\Form\ContactType;
use App\Repository\CompanyRepository;
use App\Repository\ContactRepository;
use App\Security\TenantVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/contacts', name: 'app_contact_')]
final class ContactController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(ContactRepository $contacts, #[MapQueryParameter] string $q = '', #[MapQueryParameter] int $page = 1): Response
    {
        $q = trim($q);

        return $this->render('contact/index.html.twig', [
            'page' => $contacts->search($q, $page),
            'q' => $q,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, CompanyRepository $companies, #[MapQueryParameter('company')] ?int $companyId = null): Response
    {
        $contact = new Contact();
        if ($companyId) {
            $contact->setCompany($companies->find($companyId));
        }

        return $this->handleForm($contact, $request, $em);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TenantVoter::VIEW, 'contact', statusCode: 404)]
    public function show(Contact $contact): Response
    {
        return $this->render('contact/show.html.twig', ['contact' => $contact]);
    }

    #[Route('/{id}/edit', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TenantVoter::EDIT, 'contact', statusCode: 404)]
    public function edit(Contact $contact, Request $request, EntityManagerInterface $em): Response
    {
        return $this->handleForm($contact, $request, $em);
    }

    #[Route('/{id}/delete', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TenantVoter::DELETE, 'contact', statusCode: 404)]
    public function delete(Contact $contact, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyUnlessTokenValid('delete'.$contact->getId(), $request);

        $em->remove($contact);
        $em->flush();
        $this->addFlash('success', 'ลบผู้ติดต่อแล้ว');

        return $this->redirectToRoute('app_contact_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(Contact $contact, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ContactType::class, $contact)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($contact);
            $em->flush();
            $this->addFlash('success', 'บันทึกผู้ติดต่อแล้ว');

            return $this->redirectToRoute('app_contact_show', ['id' => $contact->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('contact/form.html.twig', ['contact' => $contact, 'form' => $form]);
    }

    private function denyUnlessTokenValid(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }
}
