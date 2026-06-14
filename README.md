#  Système de Gestion du Patrimoine et d'Inventaire — IFTTS Salé

Application web complète de gestion du patrimoine mobilier développée pour l'Institut de Formation des Techniciens et Techniciens Spécialisés de Salé (IFTTS), établissement relevant du Ministère de l'Intérieur / DGCT.

---

#  Description

Cette application centralise et automatise la gestion du patrimoine mobilier de l'IFTTS Salé. Elle remplace un système manuel basé sur des fichiers Excel dispersés par une solution web accessible depuis tout poste connecté au réseau local de l'établissement.

## Problème résolu

| Avant                             | Après                               |
| --------------------------------- | ----------------------------------- |
| Fichiers Excel non synchronisés   | Inventaire centralisé en temps réel |
| Aucune traçabilité des mouvements | Journal d'audit automatique         |
| Aucune alerte sur les stocks      | Alertes automatiques à 3 niveaux    |
| Rapports difficiles à produire    | Export PDF et Excel à la demande    |
| Accès non contrôlé                | RBAC — 3 rôles — 40+ permissions    |

---

#  Fonctionnalités principales

## 🧊 Équipements

* Suivi individuel par référence unique
* Cycle de vie : Disponible → Affecté → En maintenance → Réformé
* Génération automatique de QR codes pour inventaires terrain
* Import en masse via CSV

## 🧪 Consommables

* Suivi par quantité avec seuil minimal configurable
* Statut calculé automatiquement : Disponible / Sous seuil / Épuisé
* Réapprovisionnement avec traçabilité

## ➡️ Affectations

* Module unifié équipements + consommables
* Récupération et réaffectation des équipements
* Affectation par bloc et salle

## 🔔 Alertes automatiques à 3 niveaux

* Stock faible → Notification InApp
* Stock minimal → Alerte + Email
* Stock épuisé → Alerte urgente + Email

**Workflow :**

```text
Non traité → En cours → Résolu
```

## 📊 Tableau de bord

* Compteurs temps réel
* Graphiques dynamiques par statut, catégorie et bloc

## 👥 RBAC

* 3 rôles : Administrateur, Gestionnaire, Utilisateur
* 40+ permissions granulaires modifiables dynamiquement

## 📋 Traçabilité

* Journal d'audit automatique et immuable

## 📄 Rapports

* Export PDF et Excel avec filtrage par période

---

# 🛠️ Stack technique

| Technologie           | Rôle                       | Version |
| --------------------- | -------------------------- | ------- |
| Laravel               | Framework back-end PHP     | 12      |
| Filament              | Interface d'administration | v4      |
| PostgreSQL            | Base de données            | 16      |
| Spatie Permission     | Gestion RBAC               | v6      |
| Docker / Sail         | Conteneurisation           | —       |
| chillerlan/php-qrcode | Génération QR Codes        | —       |
| Laravel Mail SMTP     | Notifications email        | Natif   |
| Twilio SDK            | Notifications SMS (prêt)   | —       |

---

#  Installation

## Prérequis

- Docker Desktop
- WSL 2 (Windows)
- Git

## 1. Cloner le projet

```bash
git clone https://github.com/SanaeEljaafari/gestion-patrimoine-iftts
cd gestion-patrimoine-iftts
```

## 2. Installer les dépendances PHP

```bash
composer install
```

## 3. Configurer l'environnement

```bash
cp .env.example .env
```

Configurer ensuite les paramètres PostgreSQL et SMTP dans le fichier `.env`.

## 4. Démarrer l'environnement Docker

```bash
./vendor/bin/sail up -d
```

## 5. Générer la clé de l'application

```bash
./vendor/bin/sail artisan key:generate
```

## 6. Exécuter les migrations

```bash
./vendor/bin/sail artisan migrate
```

## 7. Alimenter la base de données

```bash
./vendor/bin/sail artisan db:seed
```

## 8. Compiler les ressources front-end (si nécessaire)

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

## 9. Accéder à l'application

```text
http://localhost
```


# ⚙️ Configuration Email

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=votre.email@gmail.com
MAIL_PASSWORD=mot_de_passe_application
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=patrimoine@iftts.ma
MAIL_FROM_NAME="Gestion Patrimoine IFTTS"
```

## Test

```bash
./vendor/bin/sail artisan test:mail admin@iftts.ma
```

---

#  Structure principale

```text
app/
├── Filament/Resources/     # Articles, Consommables, Affectations...
├── Filament/Widgets/       # Dashboard widgets
├── Models/                 # Article, Consommable, Affectation...
├── Policies/               # Contrôle d'accès aux ressources
├── Observers/              # ArticleObserver, ConsommableObserver...
├── Services/               # AffectationService, ArticleService...
└── Mail/                   # GenericNotificationMail

database/
├── migrations/
└── seeders/
```

---

#  Développé par

**Sanae ELJAAFARI**

Stage de 2ᵉ année Génie Informatique
IFTTS Salé — 2026
