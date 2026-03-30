<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si l'utilisateur est déjà connecté, on le renvoie vers le Drive
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // --- PARTIE CONNEXION ---
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        // --- PARTIE INSCRIPTION ---
        // On crée un formulaire d'inscription vide pour l'afficher sur la page
        $user = new Utilisateur();
        $registerForm = $this->createForm(RegistrationFormType::class, $user, [
            'action' => $this->generateUrl('app_register'), // Le formulaire pointera vers la route d'inscription
        ]);

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            'registerForm' => $registerForm->createView(), // On passe le formulaire à Twig
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}