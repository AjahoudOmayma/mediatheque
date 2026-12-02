<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatsController extends AbstractController
{
    #[Route('/stats', name: 'app_stats')]
    public function index(Connection $db): Response
    {
        // 1) Top 10 documents les plus empruntés
        $top = $db->fetchAllAssociative(<<<'SQL'
            SELECT COALESCE(e.title, w.title) AS title,
                   COUNT(l.id) AS loans
            FROM edition e
            LEFT JOIN work w ON w.id = e.work_id
            LEFT JOIN copy c ON c.edition_id = e.id
            LEFT JOIN loan l ON l.copy_id = c.id
            GROUP BY e.id, e.title, w.title
            HAVING loans > 0
            ORDER BY loans DESC
            LIMIT 10
        SQL);

        // 2) Taux de rotation = nb de prêts / nb d'exemplaires, par édition
        $rotation = $db->fetchAllAssociative(<<<'SQL'
            SELECT COALESCE(e.title, w.title) AS title,
                   COUNT(DISTINCT c.id) AS copies,
                   COUNT(DISTINCT l.id) AS loans,
                   ROUND(COUNT(DISTINCT l.id) / NULLIF(COUNT(DISTINCT c.id), 0), 2) AS turnover
            FROM edition e
            LEFT JOIN work w ON w.id = e.work_id
            LEFT JOIN copy c ON c.edition_id = e.id
            LEFT JOIN loan l ON l.copy_id = c.id
            GROUP BY e.id, e.title, w.title
            ORDER BY turnover DESC
            LIMIT 20
        SQL);

        // 3) Documents jamais empruntés
        $never = $db->fetchAllAssociative(<<<'SQL'
            SELECT COALESCE(e.title, w.title) AS title
            FROM edition e
            LEFT JOIN work w ON w.id = e.work_id
            WHERE NOT EXISTS (
                SELECT 1 FROM copy c
                JOIN loan l ON l.copy_id = c.id
                WHERE c.edition_id = e.id
            )
            ORDER BY title
            LIMIT 20
        SQL);

        return $this->render('stats/index.html.twig', [
            'top' => $top,
            'rotation' => $rotation,
            'never' => $never,
        ]);
    }
}