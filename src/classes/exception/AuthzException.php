<?php

declare(strict_types=1);

namespace iutnc\deefy\exception;

/**
 * Levée lorsqu'une requête n'est pas valide (jeton CSRF absent ou incorrect...).
 */
class AuthzException extends \Exception
{
}
