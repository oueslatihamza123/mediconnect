<?php

namespace App\Controller;

;use App\Entity\UserLogin;
;use App\Repository\UserLoginRepository;
;use Doctrine\ORM\EntityManagerInterface;
;use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
;use Symfony\Component\HttpFoundation\Request;
;use Symfony\Component\HttpFoundation\Response;
;use Symfony\Component\HttpFoundation\Session\SessionInterface;
;use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(): Response
    {
        return $this->render('auth/login.html.twig');
    }

    #[Route('/login/check', name: 'app_login_check', methods: ['POST'])]
    public function loginCheck(Request $request, UserLoginRepository $repo, SessionInterface $session): Response
    {
        $email = $request->request->get('email');
        $password = $request->request->get('password');
        $userType = $request->request->get('user_type');

        $user = $repo->findByEmailAndPassword($email, $password);

        if ($user && $user->getUserType() === $userType) {
            // Save user in session
            $session->set('user_id', $user->getId());
            $session->set('user_name', $user->getName());
            $session->set('user_type', $user->getUserType());

            // Redirect based on user type
            return match($userType) {
                'nurse' => $this->redirectToRoute('app_nurse_index'),
                'doctor' => $this->redirectToRoute('list_docteurs'),
                'patient' => $this->redirectToRoute('app_appointment_index'),
                default => $this->redirectToRoute('app_nurse_index')
            };
        }

        $this->addFlash('error', 'Email ou mot de passe incorrect');
        return $this->redirectToRoute('app_login');
    }

    #[Route('/register', name: 'app_register')]
    public function register(): Response
    {
        return $this->render('auth/register.html.twig');
    }

    #[Route('/register/save', name: 'app_register_save', methods: ['POST'])]
    public function registerSave(Request $request, EntityManagerInterface $em): Response
    {
        $user = new UserLogin();
        $user->setName($request->request->get('name'));
        $user->setEmail($request->request->get('email'));
        $user->setPassword($request->request->get('password'));
        $user->setCin($request->request->get('cin'));
        $user->setUserType($request->request->get('user_type'));

        $em->persist($user);
        $em->flush();

        $this->addFlash('success', 'Compte créé avec succès ! Connectez-vous maintenant.');
        return $this->redirectToRoute('app_login');
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->clear();
        return $this->redirectToRoute('app_login');
    }
}
