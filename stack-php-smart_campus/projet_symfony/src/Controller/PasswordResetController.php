<?php

namespace App\Controller;

use App\Service\PasswordReset\PasswordResetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormFactoryInterface;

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
        if ($request->isMethod('POST')) {
            $emailInput = $request->request->get('email');
            
            if (empty($emailInput)) {
                $this->addFlash('error', 'Veuillez entrer une adresse email.');
            } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
                $this->addFlash('error', 'Veuillez entrer une adresse email valide.');
            } else {
                $result = $passwordResetService->requestPasswordReset($emailInput);
                
                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                } else {
                    $this->addFlash('error', $result['message']);
                }
            }

            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('security/forgot_password.html.twig');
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

        if ($request->isMethod('POST')) {
            $newPassword = $request->request->get('new_password');
            $confirmPassword = $request->request->get('confirm_password');
            
            // Validation manuelle
            if (empty($newPassword) || empty($confirmPassword)) {
                $this->addFlash('error', 'Veuillez remplir tous les champs.');
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }
            
            if (strlen($newPassword) < 6) {
                $this->addFlash('error', 'Le mot de passe doit faire au moins 6 caractères.');
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }
            
            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }

            $result = $passwordResetService->resetPassword(
                $validation['user'],
                $newPassword,
                $confirmPassword
            );

            if ($result['success']) {
                $this->addFlash('success', $result['message']);
                return $this->redirectToRoute('app_login');
            } else {
                $this->addFlash('error', $result['message']);
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }
        }

        return $this->render('security/reset_password.html.twig', [
            'token' => $token
        ]);
    }
}
