<?php

namespace App\Controller;

use App\Repository\AuteurRepository;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RechercheController extends AbstractController
{
    // ---------- Méthodes d'affichage communes ----------

    // Affiche une liste de livres
    private function afficherListe(string $titre, string $code, array $livres): Response
    {
        return $this->render('recherche/liste.html.twig', [
            'titre' => $titre,
            'code' => $code,
            'livres' => $livres,
        ]);
    }

    // Affiche une ou plusieurs valeurs simples (texte)
    private function afficherValeur(string $titre, string $code, array $lignes): Response
    {
        return $this->render('recherche/valeur.html.twig', [
            'titre' => $titre,
            'code' => $code,
            'lignes' => $lignes,
        ]);
    }

    // ---------- Menu ----------

    #[Route('/td', name: 'td_menu')]
    public function menu(): Response
    {
        return $this->render('recherche/index.html.twig');
    }

    // =========================================================
    // EXERCICE 1 : findAll(), findBy(), findOneBy()
    // =========================================================

    // Q1 : tous les livres
    #[Route('/td/ex1/q1', name: 'ex1_q1')]
    public function ex1q1(LivreRepository $rep): Response
    {
        $livres = $rep->findAll();

        return $this->afficherListe('Ex1 - Q1 : tous les livres',
            '$rep->findAll();', $livres);
    }

    // Q2 : livres de 300 pages
    #[Route('/td/ex1/q2', name: 'ex1_q2')]
    public function ex1q2(LivreRepository $rep): Response
    {
        $livres = $rep->findBy(['nbPages' => 300]);
        // Autre méthode : $livres = $rep->findByNbPages(300);

        return $this->afficherListe('Ex1 - Q2 : livres de 300 pages',
            "\$rep->findBy(['nbPages' => 300]);", $livres);
    }

    // Q3 : 300 pages ET prix = 70 DT
    #[Route('/td/ex1/q3', name: 'ex1_q3')]
    public function ex1q3(LivreRepository $rep): Response
    {
        $livres = $rep->findBy(['nbPages' => 300, 'prix' => 70]);

        return $this->afficherListe('Ex1 - Q3 : 300 pages et 70 DT',
            "\$rep->findBy(['nbPages' => 300, 'prix' => 70]);", $livres);
    }

    // Q4 : même chose, triés par titre décroissant
    #[Route('/td/ex1/q4', name: 'ex1_q4')]
    public function ex1q4(LivreRepository $rep): Response
    {
        $livres = $rep->findBy(
            ['nbPages' => 300, 'prix' => 70],
            ['titre' => 'DESC']
        );

        return $this->afficherListe('Ex1 - Q4 : 300 pages, 70 DT, titre décroissant',
            "\$rep->findBy(['nbPages' => 300, 'prix' => 70], ['titre' => 'DESC']);", $livres);
    }

    // Q5 : le livre ayant l'ISBN 9783161484100
    #[Route('/td/ex1/q5', name: 'ex1_q5')]
    public function ex1q5(LivreRepository $rep): Response
    {
        $livre = $rep->findOneBy(['isbn' => '9783161484100']);
        // Autre méthode : $livre = $rep->findOneByIsbn('9783161484100');

        // findOneBy renvoie un seul objet (ou null) : on le met dans un tableau pour l'afficher
        $livres = $livre ? [$livre] : [];

        return $this->afficherListe('Ex1 - Q5 : livre ISBN 9783161484100',
            "\$rep->findOneBy(['isbn' => '9783161484100']);", $livres);
    }

    // Q6 : question théorique
    #[Route('/td/ex1/q6', name: 'ex1_q6')]
    public function ex1q6(): Response
    {
        return $this->afficherValeur('Ex1 - Q6 : type de isbn', '#[ORM\Column(length: 13)] private ?string $isbn;', [
            'Type conseillé : string (longueur 13).',
            'Un ISBN a 13 chiffres : trop grand pour un integer classique.',
            'On ne fait pas de calcul dessus et il peut contenir un X ou des tirets.',
            'bigint est aussi accepté par la correction.',
        ]);
    }

    // Q7 : exemple de valeur datetime
    #[Route('/td/ex1/q7', name: 'ex1_q7')]
    public function ex1q7(): Response
    {
        $date = new \DateTime('2026-10-29 12:46:00');

        return $this->afficherValeur('Ex1 - Q7 : exemple de datetime',
            "new \\DateTime('2026-10-29 12:46:00');", [
            'En base de données : ' . $date->format('Y-m-d H:i:s'),
            'Affichage en français : ' . $date->format('d/m/Y H:i:s'),
        ]);
    }

    // Q8 : nomEditeur du livre ayant l'ISBN 9783161484100
    #[Route('/td/ex1/q8', name: 'ex1_q8')]
    public function ex1q8(LivreRepository $rep): Response
    {
        $livre = $rep->findOneBy(['isbn' => '9783161484100']);

        if (!$livre) {
            $lignes = ['Aucun livre avec cet ISBN dans la base.'];
        } else {
            $nomEditeur = $livre->getEditeur()->getNomEditeur();
            $lignes = ['Éditeur : ' . $nomEditeur];
        }

        return $this->afficherValeur('Ex1 - Q8 : éditeur du livre 9783161484100',
            "\$rep->findOneBy(['isbn' => '9783161484100'])->getEditeur()->getNomEditeur();", $lignes);
    }

    // Q9 : nomEditeur du (des) livre(s) écrit(s) par Richard Stallman
    #[Route('/td/ex1/q9', name: 'ex1_q9')]
    public function ex1q9(AuteurRepository $repAuteur): Response
    {
        $auteur = $repAuteur->findOneBy([
            'prenom' => 'Richard',
            'nom' => 'Stallman',
        ]);

        $lignes = [];
        if (!$auteur) {
            $lignes[] = "L'auteur Richard Stallman n'existe pas dans la base.";
        } else {
            // getLivres() renvoie une collection : on la parcourt
            foreach ($auteur->getLivres() as $livre) {
                $lignes[] = $livre->getTitre() . ' : ' . $livre->getEditeur()->getNomEditeur();
            }
            if (empty($lignes)) {
                $lignes[] = "Richard Stallman n'a aucun livre.";
            }
        }

        return $this->afficherValeur('Ex1 - Q9 : éditeur des livres de Richard Stallman',
            "\$repAuteur->findOneBy(['prenom' => 'Richard', 'nom' => 'Stallman'])->getLivres();", $lignes);
    }

    // =========================================================
    // EXERCICE 2 : méthodes du LivreRepository
    // x = prix minimum, y = nombre de pages maximum
    // =========================================================

    #[Route('/td/ex2/q1/{x}', name: 'ex2_q1')]
    public function ex2q1($x, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixSup((float) $x);

        return $this->afficherListe("Ex2 - Q1 : prix > $x",
            "\$rep->findByPrixSup($x);", $livres);
    }

    #[Route('/td/ex2/q2/{x}/{y}', name: 'ex2_q2')]
    public function ex2q2($x, $y, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixPages((float) $x, (int) $y);

        return $this->afficherListe("Ex2 - Q2 : prix > $x et pages < $y",
            "\$rep->findByPrixPages($x, $y);", $livres);
    }

    #[Route('/td/ex2/q3/{x}/{y}', name: 'ex2_q3')]
    public function ex2q3($x, $y, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixPages10((float) $x, (int) $y);

        return $this->afficherListe("Ex2 - Q3 : 10 premiers, prix > $x et pages < $y",
            "\$rep->findByPrixPages10($x, $y);", $livres);
    }

    #[Route('/td/ex2/q4/{x}/{y}', name: 'ex2_q4')]
    public function ex2q4($x, $y, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixPagesTrie((float) $x, (int) $y);

        return $this->afficherListe("Ex2 - Q4 (et Q6) : prix > $x, pages < $y, prix décroissant",
            "\$rep->findByPrixPagesTrie($x, $y);", $livres);
    }

    #[Route('/td/ex2/q5/{x}/{y}', name: 'ex2_q5')]
    public function ex2q5($x, $y, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixPages10Trie((float) $x, (int) $y);

        return $this->afficherListe("Ex2 - Q5 : 10 premiers, prix > $x, pages < $y, prix décroissant",
            "\$rep->findByPrixPages10Trie($x, $y);", $livres);
    }

    // Q6 = Q4 : pas de nouvelle méthode

    #[Route('/td/ex2/q7/{x}/{y}', name: 'ex2_q7')]
    public function ex2q7($x, $y, LivreRepository $rep): Response
    {
        $livres = $rep->findByPrixPagesAuteurTrie((float) $x, (int) $y);

        return $this->afficherListe("Ex2 - Q7 : Fabien Potencier, prix > $x, pages < $y",
            "\$rep->findByPrixPagesAuteurTrie($x, $y);", $livres);
    }
}