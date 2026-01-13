<?php

namespace App\Controller;

use App\Service\PasswordReset\PasswordResetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for handling password reset requests and processing.
 */
class PasswordResetController extends AbstractController
{
    /**
     * Request a password reset email.
     *
     * @param Request $request
     * @param PasswordResetService $passwordResetService
     * @return Response
     */
    #[Route('/mot-de-passe-oublie', name: 'app_forgot_password')]
    public function request(Request $request, PasswordResetService $passwordResetService): Response
    {
        $form = $this->get('form.factory')->createNamed('', \App\Form\User\RequestPasswordResetType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $emailInput = $data['email'];
            
            $result = $passwordResetService->requestPasswordReset($emailInput);
            
            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }

            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('security/forgot_password.html.twig', [
            'form' => $form->createView()
        ]);
    }

    /**
     * Reset password using a valid token.
     *
     * @param string $token
     * @param Request $request
     * @param PasswordResetService $passwordResetService
     * @return Response
     */
    #[Route('/reinitialiser-mot-de-passe/{token}', name: 'app_reset_password')]
    public function reset(
        string $token,
        Request $request,
        PasswordResetService $passwordResetService
    ): Response {
        $validation = $passwordResetService->validateResetToken($token);

        if (!$validation['valid']) {
            $this->addFlash('error', $validation['message']);
            return $this->redirectToRoute('app_forgot_password');
        }

        $form = $this->createForm(\App\Form\User\ResetPasswordType::class);
        
        if ($request->isMethod('POST')) {
            $newData = [
                'plainPassword' => [
                    'first' => $request->request->get('new_password') ?? $request->request->get('reset_password')['plainPassword']['first'] ?? '',
                    'second' => $request->request->get('confirm_password') ?? $request->request->get('reset_password')['plainPassword']['second'] ?? '',
                ]
            ];
            
            $form->submit($newData);

            if ($form->isValid()) {
                $newPassword = $form->get('plainPassword')->getData();

                $result = $passwordResetService->resetPassword(
                    $validation['user'],
                    $newPassword,
                    $newPassword
                );

                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                    return $this->redirectToRoute('app_login');
                } else {
                    $this->addFlash('error', $result['message']);
                    return $this->redirectToRoute('app_reset_password', ['token' => $token]);
                }
            } else {
                 foreach ($form->getErrors(true) as $error) {
                    $this->addFlash('error', $error->getMessage());
                }
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token,
            'form' => $form->createView()
        ]);
    }
}
