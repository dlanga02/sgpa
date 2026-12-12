<?php

namespace App\Exceptions;

use RuntimeException;

/** Erro de regra de negócio na facturação, com mensagem pronta a mostrar ao utilizador. */
class BillingException extends RuntimeException
{
}
