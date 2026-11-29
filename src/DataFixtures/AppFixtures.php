<?php

namespace App\DataFixtures;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // ========== 1. Utilisateurs ==========
        // Agents : agent@biblio.tn et agent2@biblio.tn / mot de passe : agent123
        foreach ([['agent@biblio.tn', 'Agent Principal'], ['agent2@biblio.tn', 'Agent Second']] as [$email, $nom]) {
            $agent = new User();
            $agent->setEmail($email)
                  ->setNom($nom)
                  ->setRoles(['ROLE_AGENT']);
            $agent->setPassword($this->hasher->hashPassword($agent, 'agent123'));
            $manager->persist($agent);
        }

        // Étudiants : etudiant1@biblio.tn ... etudiant8@biblio.tn / mot de passe : etudiant123
        $etudiants = [];
        for ($i = 1; $i <= 8; $i++) {
            $etudiant = new User();
            $etudiant->setEmail("etudiant$i@biblio.tn")
                     ->setNom($faker->firstName() . ' ' . $faker->lastName())
                     ->setRoles(['ROLE_ETUDIANT']);
            $etudiant->setPassword($this->hasher->hashPassword($etudiant, 'etudiant123'));
            $manager->persist($etudiant);
            $etudiants[] = $etudiant;
        }

        // ========== 2. Catégories ==========
        $categories = [];
        foreach (['Développement web', 'Bases de données', 'Réseaux', 'Intelligence artificielle',
                  'Systèmes et logiciel libre', 'Romans', 'Sciences', 'Histoire'] as $designation) {
            $categorie = new Categorie();
            $categorie->setDesignation($designation)
                      ->setDescription($faker->sentence(10));
            $manager->persist($categorie);
            $categories[] = $categorie;
        }

        // ========== 3. Éditeurs ==========
        $editeurs = [];
        for ($i = 0; $i < 6; $i++) {
            $editeur = new Editeur();
            $editeur->setNomEditeur('Éditions ' . $faker->lastName())
                    ->setPays($faker->country())
                    ->setAdresse($faker->address())
                    ->setTelephone($faker->phoneNumber());
            $manager->persist($editeur);
            $editeurs[] = $editeur;
        }

        // ========== 4. Auteurs ==========
        $auteurs = [];
        // Deux auteurs connus, utiles pour les exercices du TD
        foreach ([['Richard', 'Stallman'], ['Fabien', 'Potencier']] as [$prenom, $nom]) {
            $auteur = new Auteur();
            $auteur->setPrenom($prenom)->setNom($nom)->setBiographie($faker->paragraph());
            $manager->persist($auteur);
            $auteurs[] = $auteur;
        }
        for ($i = 0; $i < 13; $i++) {
            $auteur = new Auteur();
            $auteur->setPrenom($faker->firstName())
                   ->setNom($faker->lastName())
                   ->setBiographie($faker->paragraph());
            $manager->persist($auteur);
            $auteurs[] = $auteur;
        }

        // ========== 5. Livres (50) ==========
        $livres = [];
        for ($i = 0; $i < 50; $i++) {
            $livre = new Livre();
            $livre->setTitre($faker->catchPhrase())
                  ->setIsbn($faker->unique()->isbn13())
                  ->setResume($faker->realText(400))
                  ->setNbPages($faker->numberBetween(80, 900))
                  ->setNbExemplaires($faker->numberBetween(1, 5))
                  ->setPrix($faker->randomFloat(2, 15, 150))
                  ->setDateEdition($faker->dateTimeBetween('-20 years', 'now'))
                  ->setEditeur($faker->randomElement($editeurs))
                  ->setCategorie($faker->randomElement($categories));

            // 1 ou 2 auteurs par livre
            foreach ($faker->randomElements($auteurs, $faker->numberBetween(1, 2)) as $auteur) {
                $livre->addAuteur($auteur);
            }

            $manager->persist($livre);
            $livres[] = $livre;
        }

        // ========== 6. Emprunts (livres 0 à 19) ==========
        // 0-4   : emprunt en cours EN RETARD
        // 5-9   : emprunt en cours, dans les délais
        // 10-19 : emprunt déjà retourné
        for ($i = 0; $i < 20; $i++) {
            $etudiant = $faker->randomElement($etudiants);

            if ($i < 5) {
                $jours = $faker->numberBetween(20, 30);
            } elseif ($i < 10) {
                $jours = $faker->numberBetween(1, 10);
            } else {
                $jours = $faker->numberBetween(30, 60);
            }
            $dateEmprunt = new \DateTimeImmutable("-$jours days");

            // Un emprunt vient toujours d'une réservation CONVERTIE
            $reservation = new Reservation();
            $reservation->setUser($etudiant)
                        ->setLivre($livres[$i])
                        ->setDateReservation($dateEmprunt->modify('-5 hours'))
                        ->setStatut(Reservation::CONVERTIE);
            $manager->persist($reservation);

            $emprunt = new Emprunt();
            $emprunt->setUser($etudiant)
                    ->setLivre($livres[$i])
                    ->setReservation($reservation)
                    ->setDateEmprunt($dateEmprunt)
                    ->setDateRetourPrevue($dateEmprunt->modify('+14 days'));

            if ($i >= 10) {
                $emprunt->setDateRetour($dateEmprunt->modify('+' . $faker->numberBetween(3, 14) . ' days'));
            }
            $manager->persist($emprunt);
        }

        // ========== 7. Réservations EN_ATTENTE (livres 20 à 27) ==========
        // Les 2 dernières ont plus de 24 h : pour tester l'annulation automatique
        foreach ([2, 5, 8, 12, 18, 22, 30, 48] as $k => $heures) {
            $reservation = new Reservation();
            $reservation->setUser($faker->randomElement($etudiants))
                        ->setLivre($livres[20 + $k])
                        ->setDateReservation(new \DateTimeImmutable("-$heures hours"))
                        ->setStatut(Reservation::EN_ATTENTE);
            $manager->persist($reservation);
        }

        // ========== 8. Réservations ANNULEE (livres 28 à 30) ==========
        for ($i = 28; $i <= 30; $i++) {
            $reservation = new Reservation();
            $reservation->setUser($faker->randomElement($etudiants))
                        ->setLivre($livres[$i])
                        ->setDateReservation(new \DateTimeImmutable('-3 days'))
                        ->setStatut(Reservation::ANNULEE);
            $manager->persist($reservation);
        }

        // Livres 31 à 49 : libres (disponibles)

        $manager->flush();
    }
}