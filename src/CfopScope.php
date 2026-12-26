<?php

declare(strict_types=1);

namespace Capibr\Cfop;

/**
 * O alcance da operação de um CFOP, lido do primeiro dígito: State (dentro do estado, 1 e 5),
 * Interstate (com outro estado, 2 e 6) ou Foreign (com o exterior, 3 e 7). Espelha o tipo
 * `CfopScope` do TypeScript; o valor é a string de lá.
 *
 * @api
 */
enum CfopScope: string
{
    case State = 'state';
    case Interstate = 'interstate';
    case Foreign = 'foreign';
}
