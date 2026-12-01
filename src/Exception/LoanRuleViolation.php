<?php

namespace App\Exception;

/** Levée quand une opération de prêt viole une règle métier. */
class LoanRuleViolation extends \DomainException
{
}