<?php
declare(strict_types=1);

namespace Regnskab;

/** Fejl, som brugeren skal se (fx ugyldigt input). Vises som besked, ikke som systemfejl. */
class Fejl extends \RuntimeException
{
}
