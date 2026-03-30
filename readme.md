# CryptoDrive - Chiffrement Hybride (Zero-Knowledge)

Projet de fin de module démontrant une architecture de stockage et de partage de fichiers "Zero-Knowledge" utilisant Symfony et PostgreSQL.

## Lien de Démonstration

L'application est actuellement déployée et fonctionnelle. Vous pouvez la tester directement ici :
[Accéder à CryptoDrive](http://51.83.36.122/~allhug/projet_crypto/public/)

*(Note technique : L'application web est hébergée sur les serveurs de l'IUT, tandis que la base de données PostgreSQL est externalisée sur Alwaysdata).*

## Architecture Cryptographique

Ce projet n'utilise pas de simples mots de passe pour protéger les fichiers, mais une véritable infrastructure à clés publiques (PKI) et un chiffrement hybride :

* **Chiffrement des fichiers (AES-256-CBC) :** Les fichiers sont chiffrés avec une clé symétrique unique générée à la volée. Un Vecteur d'Initialisation (IV) est utilisé pour garantir l'effet d'avalanche.
* **Protection des clés (RSA 2048) :** La clé AES de chaque fichier est chiffrée avec la clé publique RSA de l'utilisateur. 
* **Zero-Knowledge :** La clé privée RSA de l'utilisateur est elle-même chiffrée en base de données via dérivation du mot de passe maître (KDF). Le serveur ne connaît ni les fichiers en clair, ni les clés privées.
* **Partage sécurisé :** Le partage de fichiers s'effectue par re-chiffrement transversal de la clé AES avec la clé publique du destinataire, sans jamais dupliquer le fichier physique.

## Installation de l'environnement

Suivez ces étapes pour lancer le projet en local après avoir cloné ce dépôt.

### 1. Prérequis
* PHP 8.2 ou supérieur
* Composer
* Un serveur PostgreSQL

### 2. Installation des dépendances
Ouvrez un terminal à la racine du projet et lancez :
```bash
composer install
```

### 3. Configuration de la base de données
Copiez le fichier .env en .env.local et modifiez la ligne DATABASE_URL avec vos propres identifiants PostgreSQL :
```env
DATABASE_URL="postgresql://VOTRE_USER:VOTRE_MOT_DE_PASSE@127.0.0.1:5432/crypto_drive?serverVersion=16&charset=utf8"
```

### 4. Création de la base et des tables (Migrations)
Pour générer les tables (Utilisateur, Fichier, Partage) requises par le projet :
```bash
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
```

### 5. Lancement du serveur
```bash
symfony server:start
```

Rendez-vous sur http://localhost:8000 pour tester l'application.