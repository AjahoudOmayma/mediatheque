<?php

namespace App\Controller;

use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/member')]
#[IsGranted('ROLE_MEMBER')]
class MemberAreaController extends AbstractController
{
    #[Route('/', name: 'app_member_dashboard')]
    public function dashboard(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Recherche du profil adhérent lié à ce compte utilisateur
        $member = $em->getRepository(Member::class)->findOneBy(['user' => $user]);

        if (!$member) {
            $this->addFlash('error', 'Vous n\'êtes pas connecté en tant qu\'adhérent.');
            return $this->redirectToRoute('app_stats');
        }

        // Récupération des prêts en cours
        $currentLoans = $em->getRepository(Loan::class)->findBy([
            'member' => $member, 
            'returnedAt' => null
        ]);

        // Récupération des réservations en attente
        $activeReservations = $em->getRepository(Reservation::class)->findBy([
            'member' => $member, 
            'status' => 'waiting'
        ]);

        return $this->render('member/dashboard.html.twig', [
            'member' => $member,
            'currentLoans' => $currentLoans,
            'activeReservations' => $activeReservations,
        ]);
    }
}