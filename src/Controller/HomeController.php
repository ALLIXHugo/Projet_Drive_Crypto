<?php

namespace App\Controller;

use App\Entity\Fichier;
use App\Form\FichierType;
use App\Entity\Partage;
use App\Repository\UtilisateurRepository;
use App\Repository\FichierRepository;
use App\Repository\PartageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, FichierRepository $fichierRepository, PartageRepository $partageRepository, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(FichierType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('document')->getData();
            if ($file) {
                $nomOriginal = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($nomOriginal);
                $nouveauNom = $safeFilename.'-'.uniqid().'.enc';

                $cleAES = openssl_random_pseudo_bytes(32); // Génère la clé AES-256 
                $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc')); //Calcule la taille du vecteur d'initialisation (IV) requis pour le mode CBC
                //choix de cbc parce que permet ECB crypte 2 choses pareil de la meme façon. GCM est mieux mais plus complexe

                $contenuSource = file_get_contents($file->getPathname());
                $contenuChiffre = openssl_encrypt($contenuSource, 'aes-256-cbc', $cleAES, 0, $iv);

                openssl_public_encrypt($cleAES, $cleAESChiffree, $user->getPublicKey());

                $destination = $this->getParameter('kernel.project_dir').'/var/storage';
                if (!file_exists($destination)) {
                    mkdir($destination, 0777, true);
                }
                
                file_put_contents($destination.'/'.$nouveauNom, $iv . $contenuChiffre);

                $fichier = new Fichier();
                $fichier->setNomFichier($file->getClientOriginalName());
                $fichier->setCheminServeur($nouveauNom);
                $fichier->setTaille((string)$file->getSize());
                $fichier->setDateCreation(new \DateTimeImmutable());
                $fichier->setCleChiffree(base64_encode($cleAESChiffree));
                $fichier->setIdUtilisateur($user);

                $em->persist($fichier);
                $em->flush();

                $this->addFlash('success', 'Fichier chiffré avec succès !');
                return $this->redirectToRoute('app_home');
            }
        }

        
        return $this->render('home/index.html.twig', [
            'fichiers' => $fichierRepository->findBy(['idUtilisateur' => $user]),
            'partages' => $partageRepository->findBy(['destinataire' => $user]), 
            'form' => $form->createView(),
        ]);
    }

    #[Route('/fichier/download/{id}', name: 'app_fichier_download')]
    public function download(Fichier $fichier, Request $request): Response
    {
        $user = $this->getUser();
        
        if ($fichier->getIdUtilisateur() !== $user) {
            throw new AccessDeniedException('Ce fichier ne vous appartient pas.');
        }

        $privateKey = $request->getSession()->get('private_key');
        if (!$privateKey) {
            $this->addFlash('danger', 'Sécurité : Clé privée introuvable. Veuillez vous reconnecter.');
            return $this->redirectToRoute('app_home');
        }

        $cleAESChiffree = base64_decode($fichier->getCleChiffree());
        $cheminFichier = $this->getParameter('kernel.project_dir') . '/var/storage/' . $fichier->getCheminServeur();

        if (!file_exists($cheminFichier)) {
            throw $this->createNotFoundException('Fichier physique introuvable.');
        }

        $cleAES = '';
        if (!openssl_private_decrypt($cleAESChiffree, $cleAES, $privateKey)) {
            $this->addFlash('danger', 'Erreur cryptographique : Impossible de déchiffrer la clé AES.');
            return $this->redirectToRoute('app_home');
        }

        $contenuFichierChiffre = file_get_contents($cheminFichier);
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        
        $iv = substr($contenuFichierChiffre, 0, $ivLength); // récupere iv pour commencer le déchiffrement
        $contenuChiffre = substr($contenuFichierChiffre, $ivLength);

        $contenuClair = openssl_decrypt($contenuChiffre, 'aes-256-cbc', $cleAES, 0, $iv); //Déchiffrement

        $response = new Response($contenuClair); // Force le navigateur a télécharger le résultat
        $response->headers->set('Content-Type', 'application/octet-stream');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $fichier->getNomFichier() . '"');

        return $response;
    }

    #[Route('/fichier/supprimer/{id}', name: 'app_fichier_delete', methods: ['POST'])]
    public function delete(Request $request, Fichier $fichier, EntityManagerInterface $em): Response
    {
        if ($fichier->getIdUtilisateur()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas supprimer ce fichier.');
        }

        //S'assure que c'est bien une action volontaire de l'utoilisation
        if ($this->isCsrfTokenValid('delete'.$fichier->getId(), $request->request->get('_token'))) {
            
            $cheminFichier = $this->getParameter('kernel.project_dir') . '/var/storage/' . $fichier->getCheminServeur();
            if (file_exists($cheminFichier)) {
                unlink($cheminFichier); //Supprime le fichier
            }

            $em->remove($fichier); // Supprime la ligne dans la BD
            $em->flush();

            $this->addFlash('success', 'Fichier supprimé de manière permanente.');
        } else {
            $this->addFlash('danger', 'Erreur de sécurité : Jeton invalide.');
        }

        return $this->redirectToRoute('app_home');
    }

    #[Route('/fichier/partager/{id}', name: 'app_fichier_share', methods: ['POST'])]
    public function share(Request $request, Fichier $fichier, UtilisateurRepository $userRepo, EntityManagerInterface $em): Response
    {
        // 1. Barrière de sécurité : seul le propriétaire peut partager
        if ($fichier->getIdUtilisateur()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas partager ce fichier.');
        }

        $emailDestinataire = $request->request->get('email_partage');
        $destinataire = $userRepo->findOneBy(['email' => $emailDestinataire]);

        // 2. Le destinataire existe-t-il ?
        if (!$destinataire) {
            $this->addFlash('danger', 'Utilisateur introuvable. Vérifiez l\'adresse email.');
            return $this->redirectToRoute('app_home');
        }

        if ($destinataire === $this->getUser()) {
            $this->addFlash('warning', 'Inutile de partager un fichier avec vous-même.');
            return $this->redirectToRoute('app_home');
        }

        // 3. Logique Cryptographique 
        $privateKey = $request->getSession()->get('private_key');
        if (!$privateKey) {
            $this->addFlash('danger', 'Sécurité : Clé privée introuvable. Veuillez vous reconnecter.');
            return $this->redirectToRoute('app_home');
        }

        // A. Déchiffre la clé AES du fichier avec la clé privée du propriétaire
        $cleAESChiffreeProprietaire = base64_decode($fichier->getCleChiffree());
        $cleAESClaire = '';
        if (!openssl_private_decrypt($cleAESChiffreeProprietaire, $cleAESClaire, $privateKey)) {
            $this->addFlash('danger', 'Erreur cryptographique lors de la lecture de la clé.');
            return $this->redirectToRoute('app_home');
        }

        // B. Re-chiffre la clé AES en clair avec la clé publique du destinataire
        $cleAESChiffreeDestinataire = '';
        if (!openssl_public_encrypt($cleAESClaire, $cleAESChiffreeDestinataire, $destinataire->getPublicKey())) {
            $this->addFlash('danger', 'Erreur cryptographique lors du partage.');
            return $this->redirectToRoute('app_home');
        }

        // 4. Enregistrement en base de données
        $partage = new Partage();
        $partage->setFichier($fichier);
        $partage->setDestinataire($destinataire); 
        $partage->setClePartageChiffree(base64_encode($cleAESChiffreeDestinataire));
        $partage->setDatePartage(new \DateTimeImmutable()); 

        $em->persist($partage);
        $em->flush();

        $this->addFlash('success', 'Fichier partagé avec succès avec ' . $destinataire->getEmail());
        return $this->redirectToRoute('app_home');
    }

    #[Route('/partage/download/{id}', name: 'app_partage_download')]
    public function downloadShared(Partage $partage, Request $request): Response
    {
        $user = $this->getUser();
        //Verifie que l'utilisateur est en droit de lire le fichier
        if ($partage->getDestinataire()->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce fichier partagé.');
        }

        $privateKey = $request->getSession()->get('private_key');
        if (!$privateKey) {
            $this->addFlash('danger', 'Sécurité : Clé privée introuvable. Veuillez vous reconnecter.');
            return $this->redirectToRoute('app_home');
        }

        $fichier = $partage->getFichier();
        // On récupère la clé chiffrée spécifiquement pour le destinataire dans la table Partage
        $cleAESChiffree = base64_decode($partage->getClePartageChiffree()); 
        $cheminFichier = $this->getParameter('kernel.project_dir') . '/var/storage/' . $fichier->getCheminServeur();

        if (!file_exists($cheminFichier)) {
            throw $this->createNotFoundException('Fichier physique introuvable sur le serveur.');
        }

        $cleAES = '';
        //Utilise la clé privé du destinataire déchiffrer
        if (!openssl_private_decrypt($cleAESChiffree, $cleAES, $privateKey)) {
            $this->addFlash('danger', 'Erreur cryptographique : Impossible de déchiffrer la clé de partage.');
            return $this->redirectToRoute('app_home');
        }

        $contenuFichierChiffre = file_get_contents($cheminFichier);
        $ivLength = openssl_cipher_iv_length('aes-256-cbc');
        
        //Isole le IV et déchiffre le doc 
        $iv = substr($contenuFichierChiffre, 0, $ivLength);
        $contenuChiffre = substr($contenuFichierChiffre, $ivLength);
        $contenuClair = openssl_decrypt($contenuChiffre, 'aes-256-cbc', $cleAES, 0, $iv);

        $response = new Response($contenuClair); //force le téléchargement
        $response->headers->set('Content-Type', 'application/octet-stream');
        $response->headers->set('Content-Disposition', 'attachment; filename="[Partagé] ' . $fichier->getNomFichier() . '"');

        return $response;
    }

    #[Route('/partage/supprimer/{id}', name: 'app_partage_delete', methods: ['POST'])]
    public function deleteShare(Request $request, Partage $partage, EntityManagerInterface $em): Response
    {
        // 1. Barrière de sécurité : seul le destinataire peut refuser/retirer ce partage
        if ($partage->getDestinataire()->getId() !== $this->getUser()->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas modifier ce partage.');
        }

        // 2. Vérification du jeton CSRF pour s'assurer que clic est volontaire
        if ($this->isCsrfTokenValid('delete_share'.$partage->getId(), $request->request->get('_token'))) {
            
            // 3. Suppression UNIQUEMENT la ligne de partage mais pas le fichier original dans la table fichier.
            $em->remove($partage);
            $em->flush();

            $this->addFlash('success', 'Le fichier partagé a été retiré de votre espace.');
        } else {
            $this->addFlash('danger', 'Erreur de sécurité : Jeton invalide.');
        }

        return $this->redirectToRoute('app_home');
    }
}