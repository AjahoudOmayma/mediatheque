<?php

namespace App\Exception;

/** Levée quand une opération de réservation ou de transfert viole une règle métier. */
class ReservationRuleViolation extends \DomainException
{
}