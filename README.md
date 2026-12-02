# 📚 Bibliotheque — Gestion de bibliothèque

Application web de gestion d'une bibliothèque universitaire développée avec **Symfony** : gestion du catalogue, réservations, emprunts et retours, avec un **assistant IA** qui recommande des livres en langage naturel.

![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4-000000?logo=symfony&logoColor=white)
![Doctrine](https://img.shields.io/badge/Doctrine-ORM-FC6A31)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Twig](https://img.shields.io/badge/Twig-3-bacf29)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?logo=bootstrap&logoColor=white)
![Font Awesome](https://img.shields.io/badge/Font%20Awesome-6-528DD7?logo=fontawesome&logoColor=white)
![Symfony AI](https://img.shields.io/badge/Symfony%20AI-0.15-000000?logo=symfony&logoColor=white)
![Ollama](https://img.shields.io/badge/Ollama-qwen2.5%3A3b-000000?logo=ollama&logoColor=white)

---

## ✨ Fonctionnalités

### 🧑‍💼 Espace agent (`/admin`)
- Gestion des catégories, éditeurs, auteurs et livres (CRUD)
- Consultation des utilisateurs
- Enregistrement des emprunts (uniquement pour un livre réservé) et des retours
- Liste des emprunts, des retours et des livres non retournés
- Tableau de bord avec statistiques et alertes de retard

### 🎓 Espace étudiant (`/etudiant`)
- Inscription et connexion
- Catalogue des livres avec leur disponibilité
- Recherche par catégorie, auteur ou éditeur
- Réservation d'un livre et page « Mes réservations »
- Annulation automatique des réservations non converties en emprunt au bout de 24 h

### 🤖 Assistant IA (`/etudiant/assistant`)
- Recommandation de livres en langage naturel
- Réponses basées uniquement sur le catalogue réel (aucun livre inventé)
- Disponibilité en temps réel et bouton **Réserver** sur chaque livre proposé
- Questions de suivi : « Et le premier, est-il disponible ? »

> L'assistant IA nécessite **Ollama** en local. Le reste de l'application fonctionne sans Ollama.

---

## 🛠️ Technologies

| Domaine | Technologies |
|---|---|
| Back-end | PHP 8.2+, Symfony 7.4, Doctrine ORM |
| Base de données | MySQL 8.0 / 8.4 (ou MariaDB 10.11+) |
| Front-end | Twig, Bootstrap 5, Font Awesome 6 |
| Sécurité | Symfony Security (connexion par formulaire, rôles `ROLE_AGENT` / `ROLE_ETUDIANT`) |
| Données de test | Doctrine Fixtures, Faker |
| Intelligence artificielle | Symfony AI (`ai-bundle`, `ai-agent`), Ollama, modèle `qwen2.5:3b` |
| Tests | PHPUnit 11 |

---

## 📋 Prérequis

- PHP **8.2** ou plus (testé avec PHP 8.3.28), avec les extensions :
  `pdo_mysql`, `pdo_sqlite`, `intl`, `mbstring`, `xml`, `zip`, `curl`
- [Composer](https://getcomposer.org/) 2
- [Symfony CLI](https://symfony.com/download) (recommandé, facultatif)
- MySQL 8.0 / 8.4 ou MariaDB 10.11+
- Git
- [Ollama](https://ollama.com/) (uniquement pour l'assistant IA)

Vérification rapide sous PowerShell :

```powershell
php -v
php -m | Select-String "pdo_mysql|pdo_sqlite|intl|mbstring|xml|zip|curl"
composer --version
mysql --version
```

---

## 🚀 Installation sur un PC vierge (Windows)

### 1. Cloner le projet

```powershell
git clone https://github.com/Dorraguesmi/Projet-Bibliotheque-Symfony.git
cd Projet-Bibliotheque-Symfony
```

### 2. Installer les dépendances PHP

```powershell
composer install
```

### 3. Créer la base MySQL et un utilisateur dédié

Ouvrir MySQL en administrateur, puis exécuter les commandes ci-dessous en remplaçant `VOTRE_MOT_DE_PASSE` par un mot de passe local **que vous ne commitez jamais** :

```sql
CREATE DATABASE IF NOT EXISTS app
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'app'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';
CREATE USER IF NOT EXISTS 'app'@'127.0.0.1' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';

GRANT ALL PRIVILEGES ON app.* TO 'app'@'localhost';
GRANT ALL PRIVILEGES ON app.* TO 'app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

> Si l'utilisateur existe déjà, utilisez `ALTER USER 'app'@'localhost' IDENTIFIED BY 'VOTRE_MOT_DE_PASSE';` puis faites de même pour `'app'@'127.0.0.1'`.

### 4. Configurer l'environnement local

Copier l'exemple, puis adapter les valeurs :

```powershell
Copy-Item .env.example .env.local
notepad .env.local
```

Contenu attendu (avec **vos** identifiants) :

```dotenv
APP_ENV=dev
APP_SECRET=UNE_VALEUR_ALEATOIRE
DATABASE_URL="mysql://app:VOTRE_MOT_DE_PASSE@127.0.0.1:3306/app?serverVersion=8.0&charset=utf8mb4"
OLLAMA_HOST_URL=http://localhost:11434
```

Générer une valeur pour `APP_SECRET` :

```powershell
php -r "echo bin2hex(random_bytes(16)), PHP_EOL;"
```

> `.env` contient uniquement des valeurs génériques. Les identifiants réels vont dans `.env.local`, qui est **ignoré par Git**.
> Si le mot de passe contient `@`, `:`, `/` ou `#`, encodez-le en URL (par exemple `@` devient `%40`).

### 5. Créer le schéma et charger les données de démonstration

```powershell
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

> `doctrine:fixtures:load` **vide puis recharge** les tables. À réserver au développement et aux tests, jamais à la production.

### 6. Lancer le serveur

Avec Symfony CLI :

```powershell
symfony server:start
```

Sans Symfony CLI :

```powershell
php -S 127.0.0.1:8000 -t public
```

L'application est disponible sur **http://127.0.0.1:8000**.

---

## 🪟 Notes spécifiques à Windows / WAMP

- PHP peut être appelé avec son chemin complet :
  ```powershell
  C:\wamp64\bin\php\php8.3.28\php.exe -v
  ```
- Vérifier que `pdo_mysql`, `pdo_sqlite`, `intl`, `mbstring`, `xml`, `zip` et `curl` sont activés dans le `php.ini` utilisé par la CLI.
- WAMP peut installer MariaDB sur le port **3307** en plus de MySQL sur **3306**. Ne lancez pas les deux sur le même port.
- Si `php -v` ou Composer utilisent une version trop ancienne (par exemple PHP 8.1), placer le dossier PHP 8.3 en tête du `PATH` :
  ```powershell
  $env:PATH = "C:\wamp64\bin\php\php8.3.28;" + $env:PATH
  php -v
  composer check-platform-reqs
  ```
- Si Symfony CLI n'utilise pas le bon PHP :
  ```powershell
  $env:SYMFONY_CLI_PHP_BINARY_PATH = "C:\wamp64\bin\php\php8.3.28\php.exe"
  symfony server:start
  ```
- Le service MySQL doit être démarré avant les migrations et avant le serveur.

---

## 🤖 Installation d'Ollama (assistant IA)

L'assistant IA utilise un modèle qui tourne **en local** grâce à Ollama. Le reste du site fonctionne sans Ollama ; en cas d'absence, un message d'erreur explicite est affiché.

### 🐧 Ubuntu

```bash
sudo apt-get install zstd
curl -fsSL https://ollama.com/install.sh | sh
ollama pull qwen2.5:3b
```

Ollama démarre automatiquement en tant que service. Pour le vérifier :

```bash
systemctl is-active ollama
```

### 🪟 Windows

1. Télécharger et lancer l'installateur depuis [ollama.com/download](https://ollama.com/download).
2. Ouvrir un terminal PowerShell et télécharger le modèle :

```powershell
ollama pull qwen2.5:3b
```

Ollama tourne en arrière-plan (icône dans la barre des tâches). Pour le lancer manuellement :

```powershell
ollama serve
```

### ✅ Vérifier l'installation

```bash
ollama run qwen2.5:3b "Bonjour"
```

> 💡 Le modèle `qwen2.5:3b` (~2 Go) fonctionne sans carte graphique. Avec 16 Go de RAM ou plus, `qwen2.5:7b` donne de meilleurs résultats : il suffit de modifier la ligne `model` dans `config/packages/ai.yaml`.

---

## 🔑 Comptes de test

Créés par les fixtures. **Ces mots de passe sont uniquement des données de démonstration.**

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Agent | `agent@biblio.tn` | `agent123` |
| Agent 2 | `agent2@biblio.tn` | `agent123` |
| Étudiant | `etudiant1@biblio.tn` … `etudiant8@biblio.tn` | `etudiant123` |

---

## ✅ Vérifications et tests

```powershell
composer validate
composer install
composer audit
composer check-platform-reqs

php bin/console lint:container
php bin/console lint:yaml config .gitlab-ci.yml
php bin/console lint:twig templates

php bin/console doctrine:schema:validate
php bin/console doctrine:migrations:status

php bin/phpunit --configuration phpunit.dist.xml
```

Les tests fonctionnels de l'espace agent utilisent une base **SQLite temporaire** ; `pdo_sqlite` est donc requis. Le pipeline CI vérifie en plus les migrations et le schéma sur **MySQL 8.4**.

---

## 🔄 Pipeline GitLab

Le fichier `.gitlab-ci.yml` est fourni à la racine du projet. Il :

1. installe PHP 8.3 et les extensions nécessaires ;
2. démarre un service MySQL 8.4 ;
3. installe les dépendances Composer ;
4. crée la base, exécute les migrations et charge les fixtures ;
5. vérifie la configuration Symfony et Doctrine ;
6. lance PHPUnit.

Le pipeline ne teste pas l'assistant IA de bout en bout, car Ollama n'est pas lancé dans le runner.

> ⚠️ Le dépôt distant actuel est **GitHub**. GitLab CI ne s'exécute que si le projet est hébergé sur GitLab. Dans le cas contraire, `.gitlab-ci.yml` sert de référence et doit être porté vers GitHub Actions (ou un dépôt GitLab doit être configuré).

---

## 📁 Structure du projet

```text
src/
├── Ai/                  # Assistant IA : agent, outils et services
├── Command/             # Commandes console (expiration des réservations)
├── Controller/
│   ├── Admin/           # Espace agent
│   └── Etudiant/        # Espace étudiant
├── DataFixtures/        # Données de test
├── Entity/              # Entités Doctrine
├── Form/                # Formulaires
└── Repository/          # Requêtes Doctrine
templates/               # Vues Twig
migrations/              # Migrations Doctrine
config/packages/ai.yaml  # Configuration de l'assistant IA
```

---

## 🧰 Commandes utiles

| Commande | Rôle |
|---|---|
| `php bin/console cache:clear` | Vider le cache |
| `php bin/console doctrine:migrations:migrate` | Appliquer les migrations |
| `php bin/console doctrine:fixtures:load` | Recharger les données de test |
| `php bin/console debug:router` | Lister les routes |
| `php bin/console list app` | Lister les commandes du projet |

---

## 🩺 Dépannage

| Problème | Solution |
|---|---|
| `could not find driver` | Activer `pdo_mysql` (et `pdo_sqlite` pour les tests) dans le `php.ini` utilisé par la CLI. |
| `Access denied for user 'app'` | Vérifier le mot de passe, l'hôte (`localhost` / `127.0.0.1`) et les privilèges MySQL. |
| `SQLSTATE[HY000] [2002]` | MySQL n'est pas démarré ou n'écoute pas sur le port attendu. |
| Port 3306 déjà utilisé | Arrêter MariaDB/WAMP en conflit, ou changer de port et adapter `DATABASE_URL`. |
| `doctrine:fixtures:load` échoue | Vérifier que les migrations sont passées et que l'utilisateur MySQL possède les droits sur la base. |
| Assistant IA indisponible | Lancer `ollama serve` et vérifier `ollama list` / `OLLAMA_HOST_URL`. |

---

## 🔐 Sécurité et collaboration

- Ne jamais commiter `.env.local`, un mot de passe, un dump SQL ou une base locale.
- `.env` ne contient que des valeurs génériques ; `DATABASE_URL` doit être adaptée dans `.env.local`.
- Ne pas lancer `doctrine:fixtures:load` sur une base contenant des données réelles : la commande purge les tables.
- Utiliser une branche dédiée et une merge request ; ne pas pousser directement sur `main`.
