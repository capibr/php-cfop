<?php

declare(strict_types=1);

namespace Capibr\Cfop;

/**
 * O sentido da operação de um CFOP, lido do primeiro dígito: Entry (entrada, 1, 2 e 3) ou Exit
 * (saída, 5, 6 e 7). Espelha o tipo `CfopDirection` do TypeScript; o valor é a string de lá.
 *
 * @api
 */
enum CfopDirection: string
{
    case Entry = 'entry';
    case Exit = 'exit';
}
