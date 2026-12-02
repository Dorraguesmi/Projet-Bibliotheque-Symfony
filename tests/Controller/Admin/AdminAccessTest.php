<?php

namespace App\Tests\Controller\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminAccessTest extends WebTestCase
{
    #[DataProvider('adminPaths')]
    public function testUtilisateurAnonymeRedirigeVersConnexion(string $path): void
    {
        $client = static::createClient();
        $client->request('GET', $path);

        $this->assertResponseRedirects();
        $this->assertStringContainsString('/login', (string) $client->getResponse()->headers->get('Location'));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function adminPaths(): iterable
    {
        yield 'tableau de bord' => ['/admin'];
        yield 'emprunts' => ['/admin/emprunt'];
        yield 'utilisateurs' => ['/admin/utilisateurs'];
        yield 'livres' => ['/admin/livre'];
    }
}
