<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\ChangePassword\ChangePasswordService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
        ChangePasswordService $changePasswordService
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'update_profile') {
                $formProfile = $this->get('form.factory')->createNamed('', \App\Form\User\ProfileType::class, $user);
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
                $data = [
                    'oldPassword' => $request->request->get('old_password'),
                    'plainPassword' => [
                        'first' => $request->request->get('new_password'),
                        'second' => $request->request->get('confirm_password')
                    ]
                ];

                $formPassword = $this->createForm(\App\Form\User\ChangePasswordType::class);
                $formPassword->submit($data);

                if ($formPassword->isValid()) {
                    $newPassword = $formPassword->get('plainPassword')->getData();
                    $result = $changePasswordService->changePassword(
                        $user,
                        $data['oldPassword'],
                        $newPassword,
                        $data['plainPassword']['second']
                    );

                    if ($result['success']) {
                        $this->addFlash('success', $result['message']);
                    } else {
                        $this->addFlash('error', $result['message']);
                    }

                    return $this->redirectToRoute('app_change_password');
                } else {
                    foreach ($formPassword->getErrors(true) as $error) {
                        $this->addFlash('error', $error->getMessage());
                    }
                }
            }
        }

        return $this->render('security/change_password.html.twig');
    }
}
