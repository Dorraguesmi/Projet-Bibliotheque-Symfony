# 📚 Bibliotheque — Gestion de bibliothèque

Application web de gestion d'une bibliothèque universitaire développée avec **Symfony** : gestion du catalogue, réservations, emprunts et retours, avec un **assistant IA** qui recommande des livres en langage naturel.

![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7-000000?logo=symfony&logoColor=white)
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

---

## 🛠️ Technologies

| Domaine | Technologies |
|---|---|
| Back-end | PHP 8.2, Symfony 7, Doctrine ORM |
| Base de données | MySQL 8 (ou MariaDB) |
| Front-end | Twig, Bootstrap 5, Font Awesome 6 |
| Sécurité | Symfony Security (connexion par formulaire, rôles `ROLE_AGENT` / `ROLE_ETUDIANT`) |
| Données de test | Doctrine Fixtures, Faker |
| Intelligence artificielle | Symfony AI (`ai-bundle`, `ai-agent`), Ollama, modèle `qwen2.5:3b` |

---

## 📋 Prérequis

- PHP **8.2** ou plus, avec les extensions `pdo_mysql`, `intl`, `mbstring`, `xml`, `zip`, `curl`
- [Composer](https://getcomposer.org/)
- [Symfony CLI](https://symfony.com/download) (recommandé)
- MySQL 8 ou MariaDB
- [Ollama](https://ollama.com/) (pour l'assistant IA)
- Git

---

## 🚀 Installation

### 1. Cloner le projet

```bash
git clone https://github.com/Dorraguesmi/Projet-Bibliotheque-Symfony.git
cd Projet-Bibliotheque-Symfony
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer la base de données

Créer un fichier `.env.local` à la racine du projet, avec ses propres identifiants MySQL :

```dotenv
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/bibliotheque?serverVersion=8.0&charset=utf8mb4"
OLLAMA_HOST_URL=http://localhost:11434
```

### 4. Créer la base et charger les données de test

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load
```

Répondre `yes` aux confirmations.

### 5. Lancer le serveur

```bash
symfony server:start
```

Sans Symfony CLI :

```bash
php -S 127.0.0.1:8000 -t public
```

L'application est disponible sur **http://127.0.0.1:8000**.

---

## 🤖 Installation d'Ollama (assistant IA)

L'assistant IA utilise un modèle qui tourne **en local** grâce à Ollama. Le reste du site fonctionne sans Ollama.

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
2. Ouvrir un terminal (PowerShell) et télécharger le modèle :

```powershell
ollama pull qwen2.5:3b
```

Ollama tourne en arrière-plan (icône dans la barre des tâches).

### ✅ Vérifier l'installation

```bash
ollama run qwen2.5:3b "Bonjour"
```

> 💡 Le modèle `qwen2.5:3b` (~2 Go) fonctionne sans carte graphique. Avec 16 Go de RAM ou plus, `qwen2.5:7b` donne de meilleurs résultats : il suffit de modifier la ligne `model` dans `config/packages/ai.yaml`.

---

## 🔑 Comptes de test

Créés par les fixtures :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Agent | `agent@biblio.tn` | `agent123` |
| Étudiant | `etudiant1@biblio.tn` … `etudiant8@biblio.tn` | `etudiant123` |

---

## 📁 Structure du projet

```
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
config/packages/ai.yaml  # Configuration de l'assistant IA
```

---

## 🧰 Commandes utiles

| Commande | Rôle |
|---|---|
| `php bin/console cache:clear` | Vider le cache |
| `php bin/console doctrine:fixtures:load` | Recharger les données de test |
| `php bin/console debug:router` | Lister les routes |
| `php bin/console list app` | Lister les commandes du projet |
