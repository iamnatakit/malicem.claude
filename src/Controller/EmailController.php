<?php

namespace App\Controller;

use App\Email\ContactEmailQueue;
use App\Entity\Contact;
use App\Entity\OutgoingEmail;
use App\Enum\EmailStatus;
use App\Form\OutgoingEmailType;
use App\Repository\OutgoingEmailRepository;
use App\Security\TenantVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class EmailController extends AbstractController
{
    private const LIMIT_MESSAGE = 'องค์กรของคุณส่งอีเมลครบจำนวนที่กำหนดต่อชั่วโมงแล้ว กรุณาลองใหม่ภายหลัง';

    #[Route('/emails', name: 'app_email_index', methods: ['GET'])]
    public function index(OutgoingEmailRepository $emails, #[MapQueryParameter] string $q = '', #[MapQueryParameter] int $page = 1): Response
    {
        $q = trim($q);

        return $this->render('email/index.html.twig', ['page' => $emails->search($q, $page), 'q' => $q]);
    }

    #[Route('/emails/{id}', name: 'app_email_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(TenantVoter::VIEW, 'email', statusCode: 404)]
    public function show(OutgoingEmail $email): Response
    {
        return $this->render('email/show.html.twig', ['email' => $email]);
    }

    #[Route('/contacts/{id}/email', name: 'app_email_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TenantVoter::VIEW, 'contact', statusCode: 404)]
    public function new(Contact $contact, Request $request, ContactEmailQueue $queue): Response
    {
        if (!$contact->getEmail()) {
            throw $this->createNotFoundException('The contact has no email address.');
        }

        $email = new OutgoingEmail($contact, $this->getUser()->getUserIdentifier());
        $form = $this->createForm(OutgoingEmailType::class, $email)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($queue->add($email)) {
                $this->addFlash('success', 'รับอีเมลเข้าคิวส่งแล้ว');

                return $this->redirectToRoute('app_email_show', ['id' => $email->getId()], Response::HTTP_SEE_OTHER);
            }

            $form->addError(new FormError(self::LIMIT_MESSAGE));
        }

        return $this->render('email/form.html.twig', ['contact' => $contact, 'form' => $form]);
    }

    #[Route('/emails/{id}/resend', name: 'app_email_resend', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TenantVoter::EDIT, 'email', statusCode: 404)]
    public function resend(OutgoingEmail $email, Request $request, ContactEmailQueue $queue): Response
    {
        if (!$this->isCsrfTokenValid('resend'.$email->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Only failed emails: resending a queued one would send it twice.
        if (EmailStatus::Failed === $email->getStatus()) {
            if ($queue->add($email)) {
                $this->addFlash('success', 'รับอีเมลเข้าคิวส่งอีกครั้งแล้ว');
            } else {
                $this->addFlash('error', self::LIMIT_MESSAGE);
            }
        }

        return $this->redirectToRoute('app_email_show', ['id' => $email->getId()], Response::HTTP_SEE_OTHER);
    }
}
