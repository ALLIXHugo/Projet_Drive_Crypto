<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;

class LoginSubscriber implements EventSubscriberInterface
{
    public function __construct(private RequestStack $requestStack) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        $request = $event->getRequest(); // On intercepte la requête du navigateur

        if (!$user instanceof Utilisateur) {
            return;
        }

        /* Partie Crypto Connexion */
        
        // On récupère le mot de passe en clair directement depuis le champ du formulaire
        $password = $request->request->get('_password'); 

        if ($password) {
            // On utilise ce mot de passe pour déchiffrer la clé privée stockée en base
            $privateKeyResource = openssl_pkey_get_private($user->getEncPrivateKey(), $password);
            
            if ($privateKeyResource) {
                // On exporte la clé déchiffrée et on la stocke dans la Session (mémoire temporaire)
                openssl_pkey_export($privateKeyResource, $decryptedPrivateKey);
                $this->requestStack->getSession()->set('private_key', $decryptedPrivateKey);
            }
        }
    }
}