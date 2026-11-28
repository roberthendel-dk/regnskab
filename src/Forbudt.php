<?php
declare(strict_types=1);

namespace Regnskab;

/** Svarer 403: brugeren må se ressourcen, men ikke udføre handlingen. */
final class Forbudt extends \RuntimeException
{
}
