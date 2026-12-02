<?php

namespace App\Controller;

use App\Repository\LoanRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/member')]
#[IsGranted('ROLE_MEMBER')]
class MemberAreaController extends AbstractController
{
    #[Route('/', name: 'app_member_dashboard')]
    public function dashboard(LoanRepository $loans, ReservationRepository $reservations): Response
    {
        $user = $this->getUser();
        if (!$user || !$user->getMember()) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas un adhérent.');
        }
        
        $member = $user->getMember();

        return $this->render('member/dashboard.html.twig', [
            'member' => $member,
            'currentLoans' => $loans->findBy(['member' => $member, 'returnedAt' => null]),
            'activeReservations' => $reservations->findBy(['member' => $member, 'status' => 'waiting']),
        ]);
    }
}