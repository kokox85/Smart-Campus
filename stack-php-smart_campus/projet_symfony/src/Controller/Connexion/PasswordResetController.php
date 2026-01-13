<?php

namespace App\Controller\Connexion;

use App\Service\PasswordReset\PasswordResetService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PasswordResetController extends AbstractController
{
    #[Route('/mot-de-passe-oublie', name: 'app_forgot_password')]
    public function request(Request $request, PasswordResetService $passwordResetService): Response
    {
        if ($request->isMethod('POST')) {
            $emailInput = $request->request->get('email');
            
            $result = $passwordResetService->requestPasswordReset($emailInput);
            
            if ($result['success']) {
                $this->addFlash('success', $result['message']);
            } else {
                $this->addFlash('error', $result['message']);
            }

            return $this->redirectToRoute('app_forgot_password');
        }

        return $this->render('security/forgot_password.html.twig');
    }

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
            'token' => $token,
        ]);
    }
}
