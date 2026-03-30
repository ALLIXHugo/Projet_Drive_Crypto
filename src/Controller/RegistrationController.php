<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, UtilisateurRepository $userRepo): Response
    {
        $user = new Utilisateur();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            
            if ($form->isValid()) {
                
                // 1. Barrière manuelle contre la faille de la casse (majuscule/minuscule)
                $emailSaisi = strtolower($user->getEmail());
                $user->setEmail($emailSaisi);
                
                $existant = $userRepo->findOneBy(['email' => $emailSaisi]);
                if ($existant) {
                    $this->addFlash('danger', 'Erreur : Cette adresse email est déjà associée à un coffre-fort.');
                    return $this->redirectToRoute('app_login');
                }

                // 2. Chiffrement Symfony
                $user->setPassword(
                    $userPasswordHasher->hashPassword(
                        $user,
                        $form->get('plainPassword')->getData()
                    )
                );

                // 3. Génération des clés RSA
                $config = [
                    "private_key_bits" => 2048,
                    "private_key_type" => OPENSSL_KEYTYPE_RSA,
                ];

                /* Partie Crypto Inscription */
                
                $res = openssl_pkey_new($config); // Génère la paire de clés brute en mémoire
                openssl_pkey_export($res, $privKey, $form->get('plainPassword')->getData()); //Extrait la clé privée et la verrouille avec l'argument $motDePasse.
                $pubKey = openssl_pkey_get_details($res); // Permet de récupérer la clé publique associée.
                $pubKey = $pubKey["key"];

                $user->setEncPrivateKey($privKey);
                $user->setPublicKey($pubKey);

                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Votre coffre-fort a été créé ! Vous pouvez maintenant vous connecter.');
                return $this->redirectToRoute('app_login');
                
            } else {
                // On extrait les erreurs précises du formulaire
                $erreurs = $form->getErrors(true);
                
                foreach ($erreurs as $erreur) {
                    // Symfony va automatiquement te donner le texte exact (ex: "Il y a déjà un compte avec cet email" ou "Votre mot de passe doit faire au moins 6 caractères")
                    $this->addFlash('danger', $erreur->getMessage());
                }
                
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->redirectToRoute('app_login');
    }
}
