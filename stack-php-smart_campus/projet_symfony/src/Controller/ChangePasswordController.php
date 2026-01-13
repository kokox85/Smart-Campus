<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\ChangePassword\ChangePasswordService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Form\FormFactoryInterface;

/**
 * Controller for user account management (profile and password).
 */
class ChangePasswordController extends AbstractController
{
    /**
     * Displays and processes profile update and password change forms.
     *
     * @param Request $request
     * @param ChangePasswordService $changePasswordService
     * @return Response
     */
    #[Route('/mon-compte', name: 'app_change_password')]
    public function monCompte(
        Request $request,
        ChangePasswordService $changePasswordService,
        FormFactoryInterface $formFactory
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'update_profile') {
                $formProfile = $formFactory->createNamed('', \App\Form\User\ProfileType::class, $user);
                $formProfile->handleRequest($request);

                if ($formProfile->isSubmitted() && $formProfile->isValid()) {
                    $result = $changePasswordService->updateProfile($user, $user->getNom(), $user->getPrenom());

                    if ($result['success']) {
                        $this->addFlash('success', $result['message']);
                    } else {
                        $this->addFlash('error', $result['message']);
                    }

                    return $this->redirectToRoute('app_change_password');
                }
            }

            if ($action === 'change_password') {
                $oldPassword = $request->request->get('old_password');
                $newPassword = $request->request->get('new_password');
                $confirmPassword = $request->request->get('confirm_password');

                // Validation directe sans formulaire Symfony
                $result = $changePasswordService->changePassword(
                    $user,
                    $oldPassword,
                    $newPassword,
                    $confirmPassword
                );

                if ($result['success']) {
                    $this->addFlash('success', $result['message']);
                } else {
                    $this->addFlash('error', $result['message']);
                }

                return $this->redirectToRoute('app_change_password');
            }
        }

        return $this->render('security/change_password.html.twig');
    }
}
