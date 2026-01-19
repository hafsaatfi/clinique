# Gestion_Medical - Système de Gestion de Cabinet Médical

Un système complet de gestion de cabinet médical développé avec Symfony 6.4, permettant la gestion des rendez-vous, patients, médecins et consultations médicales.

## 🚀 Fonctionnalités

### Pour les Patients

-   Prise de rendez-vous en ligne
-   Consultation de l'historique des rendez-vous
-   Accès aux consultations et prescriptions
-   Téléchargement de rapports de consultation en PDF

### Pour les Médecins

-   Calendrier interactif des rendez-vous (FullCalendar)
-   Gestion des statuts de rendez-vous
-   Création et gestion des consultations
-   Accès aux dossiers patients
-   Génération de rapports PDF

### Pour les Administrateurs

-   Tableau de bord avec statistiques détaillées
-   Gestion complète des utilisateurs (CRUD)
-   Gestion des spécialités médicales
-   Gestion des disponibilités des médecins
-   Vue d'ensemble des rendez-vous et consultations

## 🛠️ Technologies Utilisées

-   **Framework** : Symfony 6.4
-   **Base de données** : MySQL/MariaDB
-   **ORM** : Doctrine
-   **Frontend** : Twig + Bootstrap 5 + Font Awesome
-   **Calendrier** : FullCalendar.js
-   **PDF** : Dompdf
-   **Authentification** : Système de sécurité Symfony

## 📋 Prérequis

-   PHP 8.1 ou supérieur
-   Composer
-   MySQL/MariaDB
-   Symfony CLI (recommandé)

## 🚀 Installation et Initialisation

### Installation Manuelle (Étape par étape)

### 1. Cloner le projet

```bash
git clone https://github.com/lahmidichaimae46-sketch/Gestion_Medical.git
cd Gestion_Medical
```

### 2. Installer les dépendances PHP

```bash
composer install
```

### 4. Configuration de l'environnement

Copiez le fichier d'environnement et configurez-le :

```bash
cp .env .env.local
```

Modifiez `.env.local` avec vos paramètres de base de données :

```env
DATABASE_URL="mysql://username:password@127.0.0.1:3306/cabinet_medical?serverVersion=8.0"
```

### 5. Créer la base de données

si la base trouve suprimme par:

```bash
    php bin/console doctrine:database:drop --force
```

puis creer par:

```bash
php bin/console doctrine:database:create
```

### 6. Exécuter les migrations

```bash
php bin/console doctrine:migrations:migrate --no-interaction
```

Cette commande va exécuter automatiquement toutes les migrations en attente et :

-   Créer toutes les tables nécessaires
-   Créer un compte administrateur par défaut :
    -   **Email** : `admin@admin.com`
    -   **Mot de passe** : `123456`

### 7. Initialiser les données de base

Exécutez les commandes d'initialisation :

```bash
# Peupler la base avec les spécialités médicales
php bin/console app:populate-specialites

# Initialiser les disponibilités par défaut
php bin/console app:init-disponibilites

# Assigner les spécialités aux médecins
php bin/console app:assign-specialites
```

### 8. Démarrer le serveur

```bash
# Avec Symfony CLI
symfony serve

# Ou avec le serveur PHP intégré
php -S localhost:8000 -t public
```

### 10. Accéder à l'application

-   **URL** : http://localhost:8000
-   **Admin par défaut** : - Email : `admin@cabinet-medical.com` - Mot de passe : `admin123`
    **Note :** Ce projet utilise les CDN pour les assets principaux (Bootstrap, Font Awesome, FullCalendar), donc aucune compilation JavaScript n'est nécessaire. Les fichiers CSS personnalisés sont servis directement depuis `public/css/`.

## 📊 Structure de la Base de Données

Le système repose sur 5 entités principales :

1. **User** - Utilisateurs (patients, médecins, admins)
2. **RendezVous** - Gestion des rendez-vous
3. **Consultation** - Suivi médical et prescriptions
4. **Disponibilite** - Créneaux horaires des médecins
5. **Specialite** - Spécialités médicales

## 🔐 Rôles et Permissions

-   **ROLE_USER** : Patient de base
-   **ROLE_MEDECIN** : Médecin (hérite de ROLE_USER)
-   **ROLE_ADMIN** : Administrateur (hérite de ROLE_USER et ROLE_ALLOWED_TO_SWITCH)

## 🧪 Tests

```bash
# Exécuter les tests
php bin/phpunit

# Avec couverture de code
php bin/phpunit --coverage-html=var/coverage
```

## 📝 Commandes Utiles

```bash
# Créer une nouvelle migration
php bin/console doctrine:migrations:diff

# Vider le cache
php bin/console cache:clear

# Créer un nouveau contrôleur
php bin/console make:controller

# Créer une nouvelle entité
php bin/console make:entity

# Créer un formulaire
php bin/console make:form
```

## 🔧 Configuration Avancée

### Variables d'environnement importantes

```env
# Base de données
DATABASE_URL=mysql://user:password@localhost:3306/cabinet_medical

# Mailer (pour les notifications)
MAILER_DSN=smtp://user:pass@smtp.example.com

# Clé secrète pour la sécurité
APP_SECRET=votre_cle_secrete_ici
```

### Configuration Docker (optionnel)

Si vous utilisez Docker :

```bash
# Démarrer les services
docker-compose up -d

# Installer les dépendances dans le container
docker-compose exec php composer install
```

## 🤝 Contribution

1. Fork le projet
2. Créer une branche pour votre fonctionnalité (`git checkout -b feature/AmazingFeature`)
3. Commit vos changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## 📄 Licence

Ce projet est sous licence propriétaire.

## 📞 Support

Pour toute question ou problème, veuillez contacter l'équipe de développement.

---

**Développé avec ❤️ par l'équipe Gestion_Medical**
