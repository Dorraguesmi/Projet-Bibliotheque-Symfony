<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Parcours fonctionnel de l'espace agent sur une base SQLite temporaire.
 */
class AdminWorkflowTest extends WebTestCase
{
    private string $dbFile;
    private ?string $previousEnv = null;

    protected function setUp(): void
    {
        if (!\extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite est requis pour ce test fonctionnel.');
        }

        $this->dbFile = sys_get_temp_dir() . '/biblio_admin_' . bin2hex(random_bytes(4)) . '.db';
        $this->previousEnv = $_ENV['DATABASE_URL'] ?? $_SERVER['DATABASE_URL'] ?? null;

        $url = 'sqlite:///' . str_replace('\\', '/', $this->dbFile);
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = $url;
        putenv('DATABASE_URL=' . $url);
    }

    protected function tearDown(): void
    {
        if ($this->previousEnv !== null) {
            $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = $this->previousEnv;
            putenv('DATABASE_URL=' . $this->previousEnv);
        } else {
            unset($_ENV['DATABASE_URL'], $_SERVER['DATABASE_URL']);
            putenv('DATABASE_URL');
        }

        if (isset($this->dbFile) && is_file($this->dbFile)) {
            @unlink($this->dbFile);
        }

        parent::tearDown();
    }

    public function testParcoursEmpruntPuisRetour(): void
    {
        [$client, $em, $hasher] = $this->bootApplication();

        $agent = (new User())
            ->setEmail('agent.test@biblio.tn')
            ->setNom('Agent Test')
            ->setRoles(['ROLE_AGENT']);
        $agent->setPassword($hasher->hashPassword($agent, 'agent123'));

        $etudiant = (new User())
            ->setEmail('etudiant.test@biblio.tn')
            ->setNom('Étudiant Test')
            ->setRoles(['ROLE_ETUDIANT']);
        $etudiant->setPassword($hasher->hashPassword($etudiant, 'etudiant123'));

        $categorie = (new Categorie())->setDesignation('Test catégorie');
        $editeur = (new Editeur())
            ->setNomEditeur('Éditeur Test')
            ->setPays('Tunisie')
            ->setAdresse('Rue de test')
            ->setTelephone('74000000');
        $auteur = (new Auteur())->setPrenom('Auteur')->setNom('Test');

        $livre = (new Livre())
            ->setTitre('Livre de test')
            ->setIsbn('9781234567890')
            ->setNbPages(200)
            ->setNbExemplaires(2)
            ->setPrix(25.5)
            ->setDateEdition(new \DateTime('-1 year'))
            ->setEditeur($editeur)
            ->setCategorie($categorie)
            ->addAuteur($auteur);

        $reservation = (new Reservation())
            ->setUser($etudiant)
            ->setLivre($livre)
            ->setStatut(Reservation::EN_ATTENTE);

        foreach ([$agent, $etudiant, $categorie, $editeur, $auteur, $livre, $reservation] as $entity) {
            $em->persist($entity);
        }
        $em->flush();

        $reservationId = $reservation->getId();

        // --- Connexion agent ---
        $client->request('GET', '/login');
        $client->submitForm('Se connecter', [
            '_username' => 'agent.test@biblio.tn',
            '_password' => 'agent123',
        ]);
        $client->followRedirect();
        if ($client->getResponse()->isRedirect()) {
            $client->followRedirect();
        }
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Tableau de bord');

        // --- Enregistrement de l'emprunt depuis la réservation EN_ATTENTE ---
        $crawler = $client->request('GET', '/admin/emprunt/nouveau');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton("Enregistrer l'emprunt")->form();
        $client->submit($form, ['emprunt' => ['reservation' => (string) $reservationId]]);

        $this->assertResponseRedirects('/admin/emprunt');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert', 'Emprunt enregistré');

        $em->clear();
        $reservationDb = $em->find(Reservation::class, $reservationId);
        $this->assertNotNull($reservationDb);
        $this->assertSame(Reservation::CONVERTIE, $reservationDb->getStatut());

        $emprunt = $em->getRepository(Emprunt::class)->findOneBy(['reservation' => $reservationDb]);
        $this->assertInstanceOf(Emprunt::class, $emprunt);
        $this->assertNull($emprunt->getDateRetour());
        $this->assertSame($livre->getId(), $emprunt->getLivre()?->getId());
        $this->assertSame($etudiant->getId(), $emprunt->getUser()?->getId());

        // Plus aucune réservation en attente : le formulaire doit le signaler.
        $client->request('GET', '/admin/emprunt/nouveau');
        $this->assertSelectorTextContains('.alert', 'aucune réservation en attente');

        // --- Enregistrement du retour ---
        $crawler = $client->request('GET', '/admin/emprunt/non-retournes');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer le retour')->form();
        $client->submit($form);

        $this->assertResponseRedirects('/admin/emprunt/non-retournes');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert', 'Retour enregistré');

        $em->clear();
        $empruntDb = $em->find(Emprunt::class, $emprunt->getId());
        $this->assertInstanceOf(Emprunt::class, $empruntDb);
        $this->assertNotNull($empruntDb->getDateRetour());

        // Le livre n'apparaît plus dans la liste des non-retournés.
        $client->request('GET', '/admin/emprunt/non-retournes');
        $this->assertSelectorTextContains('.empty-state', 'Tous les livres ont été retournés');
    }

    public function testEtudiantNePeutPasAccederEspaceAgent(): void
    {
        [$client, $em, $hasher] = $this->bootApplication();

        $etudiant = (new User())
            ->setEmail('etudiant.403@biblio.tn')
            ->setNom('Étudiant 403')
            ->setRoles(['ROLE_ETUDIANT']);
        $etudiant->setPassword($hasher->hashPassword($etudiant, 'etudiant123'));

        $em->persist($etudiant);
        $em->flush();

        $client->request('GET', '/login');
        $client->submitForm('Se connecter', [
            '_username' => 'etudiant.403@biblio.tn',
            '_password' => 'etudiant123',
        ]);
        $client->followRedirect();
        if ($client->getResponse()->isRedirect()) {
            $client->followRedirect();
        }
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/admin');
        $this->assertResponseStatusCodeSame(403);
    }

    /**
     * @return array{0: \Symfony\Bundle\FrameworkBundle\KernelBrowser, 1: EntityManagerInterface, 2: UserPasswordHasherInterface}
     */
    private function bootApplication(): array
    {
        $client = static::createClient();
        $container = static::getContainer();

        /** @var EntityManagerInterface $em */
        $em = $container->get(EntityManagerInterface::class);
        $em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = $container->get(UserPasswordHasherInterface::class);

        return [$client, $em, $hasher];
    }
}
