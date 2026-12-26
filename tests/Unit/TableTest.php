<?php

declare(strict_types=1);

use Capibr\Cfop\CfopDirection;
use Capibr\Cfop\CfopInfo;
use Capibr\Cfop\Table;

/**
 * Quantas entradas da tabela atendem ao filtro.
 *
 * @param callable(CfopInfo): bool $pick
 */
function countWhere(callable $pick): int
{
    return count(array_filter(Table::all(), $pick));
}

describe('the embedded table', function () {
    it('has the 619 entries of the Tabela de CFOP v2.10', function () {
        expect(Table::all())->toHaveCount(619);
        $byDigit = array_count_values(array_map(fn (CfopInfo $entry): string => $entry->code[0], Table::all()));
        expect($byDigit)->toBe(['1' => 131, '2' => 125, '3' => 32, '5' => 154, '6' => 149, '7' => 28]);
    });

    it('counts the indicators of the source', function () {
        expect(countWhere(fn (CfopInfo $e): bool => $e->allowedInNfe))->toBe(585);
        expect(countWhere(fn (CfopInfo $e): bool => $e->communication))->toBe(15);
        expect(countWhere(fn (CfopInfo $e): bool => $e->transport))->toBe(23);
        expect(countWhere(fn (CfopInfo $e): bool => $e->goodsReturn))->toBe(105);
        expect(countWhere(fn (CfopInfo $e): bool => $e->shipmentReturn))->toBe(64);
        expect(countWhere(fn (CfopInfo $e): bool => $e->annulment))->toBe(18);
        expect(countWhere(fn (CfopInfo $e): bool => $e->shipment))->toBe(52);
        expect(countWhere(fn (CfopInfo $e): bool => $e->fuelIndicator === 1))->toBe(16);
        expect(countWhere(fn (CfopInfo $e): bool => $e->fuelIndicator === 2))->toBe(47);
        expect(countWhere(fn (CfopInfo $e): bool => $e->fuel))->toBe(63);
        expect(countWhere(fn (CfopInfo $e): bool => $e->ibsCbsOnlyTaxpayer))->toBe(72);
        expect(countWhere(fn (CfopInfo $e): bool => $e->endDate !== null))->toBe(0);
        expect(countWhere(fn (CfopInfo $e): bool => $e->startDate !== '2006-01-01'))->toBe(59);
    });

    it('keeps each entry consistent with its code', function () {
        foreach (Table::all() as $entry) {
            expect($entry->code)->toMatch('/^[1235-7][0-9]{3}$/');
            expect($entry->formatted)->toBe($entry->code[0] . '.' . substr($entry->code, 1));
            expect($entry->direction)->toBe((int) $entry->code[0] < 5 ? CfopDirection::Entry : CfopDirection::Exit);
            expect($entry->fuel)->toBe($entry->fuelIndicator !== 0);
        }
    });

    it('builds the entries once', function () {
        expect(Table::all()[0])->toBe(Table::all()[0]);
    });
});
