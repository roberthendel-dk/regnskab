<?php
declare(strict_types=1);

namespace Regnskab;

/** Svarer 404. Bruges også, når rollen slet ikke har adgang, så svaret ikke afslører, om noget findes. */
final class IkkeFundet extends \RuntimeException
{
}
