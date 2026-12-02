<?php

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Member;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Enum\CopyStatus;
use App\Enum\MemberStatus;
use App\Enum\ReservationStatus;
use App\Enum\TransferStatus;
use App\Exception\ReservationRuleViolation;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    /** Nombre de jours pour retirer un exemplaire mis de côté. */
    public const HOLD_DAYS = 5;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * Crée une réservation puis tente aussitôt de la servir.
     *
     * @throws ReservationRuleViolation
     */
    public function reserve(Member $member, Edition $edition, Site $pickupSite, ?\DateTimeImmutable $now = null): Reservation
    {
        $now ??= new \DateTimeImmutable();

        if ($member->getStatus() !== MemberStatus::Active) {
            throw new ReservationRuleViolation('Cet adhérent n\'est pas actif : il ne peut pas réserver.');
        }

        if ($member->getSubscriptionEnd() < $now->setTime(0, 0)) {
            throw new ReservationRuleViolation('L\'abonnement de cet adhérent est terminé.');
        }

        $active = $this->activeReservationsOf($member);
        foreach ($active as $existing) {
            if ($existing->getEdition()->getId() === $edition->getId()) {
                throw new ReservationRuleViolation('Cet adhérent a déjà une réservation en cours pour ce document.');
            }
        }

        $plan = $member->getPlan();
        if (count($active) >= $plan->getMaxReservations()) {
            throw new ReservationRuleViolation(sprintf(
                'Limite de %d réservations atteinte pour la formule « %s ».',
                $plan->getMaxReservations(),
                $plan->getName()
            ));
        }

        $reservation = (new Reservation())
            ->setMember($member)
            ->setEdition($edition)
            ->setPickupSite($pickupSite)
            ->setStatus(ReservationStatus::Waiting)
            ->setCreatedAt($now);
        $this->em->persist($reservation);
        $this->em->flush();

        $this->serveQueue($edition, $now);

        return $reservation;
    }

    /**
     * Attribue les exemplaires disponibles aux réservations en attente, par ordre de création.
     *
     * @return Reservation[] les réservations servies
     */
    public function serveQueue(Edition $edition, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $served = [];

        $waiting = $this->em->getRepository(Reservation::class)->findBy(
            ['edition' => $edition, 'status' => ReservationStatus::Waiting, 'assignedCopy' => null],
            ['createdAt' => 'ASC', 'id' => 'ASC']
        );

        foreach ($waiting as $reservation) {
            $copy = $this->findAvailableCopy($edition, $reservation->getPickupSite());
            if ($copy === null) {
                break; // toutes les réservations d'une édition se disputent les mêmes exemplaires
            }

            $this->assign($reservation, $copy, $now);
            $this->em->flush(); // l'exemplaire n'est plus disponible pour la réservation suivante
            $served[] = $reservation;
        }

        return $served;
    }

    /**
     * Enregistre l'arrivée d'un exemplaire transféré sur le site de retrait.
     *
     * @throws ReservationRuleViolation
     */
    public function receiveTransfer(Transfer $transfer, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();

        if ($transfer->getStatus() !== TransferStatus::InTransit) {
            throw new ReservationRuleViolation('Ce transfert n\'est pas en cours.');
        }

        $copy = $transfer->getCopy();
        $transfer->setStatus(TransferStatus::Received)->setReceivedAt($now);
        $copy->setSite($transfer->getToSite());

        $reservation = $transfer->getReservation();
        $stillWanted = $reservation !== null && $reservation->getStatus() === ReservationStatus::Waiting;

        if ($stillWanted) {
            $copy->setStatus(CopyStatus::OnHold);
            $reservation
                ->setStatus(ReservationStatus::Ready)
                ->setReadyUntil($now->modify(sprintf('+%d days', self::HOLD_DAYS)));
        } else {
            // Réservation annulée pendant le transit : l'exemplaire redevient disponible.
            $copy->setStatus(CopyStatus::Available);
        }

        $this->em->flush();

        if (!$stillWanted) {
            $this->serveQueue($copy->getEdition(), $now);
        }
    }

    /**
     * Annule une réservation en attente ou prête.
     *
     * @throws ReservationRuleViolation
     */
    public function cancel(Reservation $reservation, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();
        $status = $reservation->getStatus();

        if ($status !== ReservationStatus::Waiting && $status !== ReservationStatus::Ready) {
            throw new ReservationRuleViolation('Cette réservation est déjà terminée.');
        }

        $reservation->setStatus(ReservationStatus::Cancelled);

        if ($status === ReservationStatus::Ready) {
            $reservation->getAssignedCopy()?->setStatus(CopyStatus::Available);
        }

        $this->em->flush();

        if ($status === ReservationStatus::Ready) {
            $this->serveQueue($reservation->getEdition(), $now);
        }
    }

    /**
     * Fait expirer les réservations prêtes dont le délai de retrait est dépassé,
     * libère les exemplaires et sert les suivants.
     *
     * @return int nombre de réservations expirées
     */
    public function expireOverdue(?\DateTimeImmutable $now = null): int
    {
        $now ??= new \DateTimeImmutable();
        $count = 0;
        $editions = [];

        $ready = $this->em->getRepository(Reservation::class)->findBy(['status' => ReservationStatus::Ready]);
        foreach ($ready as $reservation) {
            $limit = $reservation->getReadyUntil();
            if ($limit === null || $limit >= $now) {
                continue;
            }

            $reservation->setStatus(ReservationStatus::Expired);
            $reservation->getAssignedCopy()?->setStatus(CopyStatus::Available);
            $editions[$reservation->getEdition()->getId()] = $reservation->getEdition();
            ++$count;
        }

        $this->em->flush();

        foreach ($editions as $edition) {
            $this->serveQueue($edition, $now);
        }

        return $count;
    }

    /**
     * Réservations en attente ou prêtes d'un adhérent.
     *
     * @return Reservation[]
     */
    public function activeReservationsOf(Member $member): array
    {
        $all = $this->em->getRepository(Reservation::class)->findBy(['member' => $member]);

        return array_values(array_filter(
            $all,
            fn (Reservation $r) => in_array($r->getStatus(), [ReservationStatus::Waiting, ReservationStatus::Ready], true)
        ));
    }

    /** Vrai si au moins une réservation attend un exemplaire de cette édition. */
    public function hasWaitingFor(Edition $edition): bool
    {
        return $this->em->getRepository(Reservation::class)->count([
            'edition' => $edition,
            'status' => ReservationStatus::Waiting,
        ]) > 0;
    }

    private function assign(Reservation $reservation, Copy $copy, \DateTimeImmutable $now): void
    {
        $pickup = $reservation->getPickupSite();
        $reservation->setAssignedCopy($copy);

        if ($copy->getSite()->getId() === $pickup->getId()) {
            // L'exemplaire est déjà sur le bon site : on le met de côté.
            $copy->setStatus(CopyStatus::OnHold);
            $reservation
                ->setStatus(ReservationStatus::Ready)
                ->setReadyUntil($now->modify(sprintf('+%d days', self::HOLD_DAYS)));

            return;
        }

        // Autre site : la réservation reste en attente jusqu'à l'arrivée de l'exemplaire.
        $transfer = (new Transfer())
            ->setCopy($copy)
            ->setFromSite($copy->getSite())
            ->setToSite($pickup)
            ->setReservation($reservation)
            ->setStatus(TransferStatus::InTransit)
            ->setRequestedAt($now);
        $copy->setStatus(CopyStatus::InTransit);
        $this->em->persist($transfer);
    }

    /** Préfère un exemplaire du site de retrait, sinon le premier disponible. */
    private function findAvailableCopy(Edition $edition, Site $pickupSite): ?Copy
    {
        $copies = $this->em->getRepository(Copy::class)->findBy(
            ['edition' => $edition, 'status' => CopyStatus::Available],
            ['id' => 'ASC']
        );

        foreach ($copies as $copy) {
            if ($copy->getSite()->getId() === $pickupSite->getId()) {
                return $copy;
            }
        }

        return $copies[0] ?? null;
    }
}