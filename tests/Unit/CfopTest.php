<?php

declare(strict_types=1);

use Capibr\Cfop\Cfop;
use Capibr\Cfop\CfopDirection;
use Capibr\Cfop\CfopInfo;
use Capibr\Cfop\CfopScope;

const TITLE_5102 = 'Venda de mercadoria adquirida ou recebida de terceiros, ou qualquer venda de mercadoria efetuada pelo MEI com exceção das saídas classificadas nos códigos 5.501, 5.502, 5.504 e 5.505.';

const SPACES = ["\t", "\n", "\x0B", "\f", "\r", ' '];

/**
 * Os códigos de uma lista de entradas.
 *
 * @param list<CfopInfo> $entries
 * @return list<string>
 */
function codesOf(array $entries): array
{
    return array_map(fn (CfopInfo $entry): string => $entry->code, $entries);
}

/** Uma entrada com uma janela de vigência, para testar inForce(). */
function windowEntry(string $start, ?string $end): CfopInfo
{
    return new CfopInfo(
        '5102',
        '5.102',
        'x',
        'y',
        $start,
        $end,
        CfopDirection::Exit,
        CfopScope::State,
        true,
        false,
        false,
        false,
        false,
        false,
        false,
        false,
        0,
        false,
    );
}

describe('find()', function () {
    it('answers the entry of a code, with every field of the table', function () {
        $entry = Cfop::find('5102');
        expect($entry)->toBeInstanceOf(CfopInfo::class);
        expect($entry?->toArray())->toMatchArray([
            'code' => '5102',
            'formatted' => '5.102',
            'title' => TITLE_5102,
            'startDate' => '2006-01-01',
            'endDate' => null,
            'direction' => 'exit',
            'scope' => 'state',
            'allowedInNfe' => true,
            'communication' => false,
            'transport' => false,
            'goodsReturn' => false,
            'shipmentReturn' => false,
            'annulment' => false,
            'shipment' => false,
            'fuel' => false,
            'fuelIndicator' => 0,
            'ibsCbsOnlyTaxpayer' => false,
        ]);
        expect($entry?->description)->toStartWith('Classificam-se neste código as vendas');
        expect($entry?->direction)->toBe(CfopDirection::Exit);
        expect($entry?->scope)->toBe(CfopScope::State);
    });

    it('reads the direction and the scope from the first digit', function () {
        $cases = [
            ['1101', CfopDirection::Entry, CfopScope::State],
            ['2102', CfopDirection::Entry, CfopScope::Interstate],
            ['3101', CfopDirection::Entry, CfopScope::Foreign],
            ['5101', CfopDirection::Exit, CfopScope::State],
            ['6101', CfopDirection::Exit, CfopScope::Interstate],
            ['7101', CfopDirection::Exit, CfopScope::Foreign],
        ];
        foreach ($cases as [$code, $direction, $scope]) {
            expect(Cfop::find($code)?->direction)->toBe($direction);
            expect(Cfop::find($code)?->scope)->toBe($scope);
        }
    });

    it('takes a dot after the first digit and ASCII whitespace around', function () {
        expect(Cfop::find('5.102')?->code)->toBe('5102');
        expect(Cfop::find('7.949')?->code)->toBe('7949');
        foreach (SPACES as $space) {
            expect(Cfop::find("{$space}6.108{$space}")?->code)->toBe('6108');
        }
        expect(Cfop::find("  \t5102\r\n ")?->code)->toBe('5102');
    });

    it('takes an integer', function () {
        expect(Cfop::find(5102)?->code)->toBe('5102');
        expect(Cfop::find(-5102))->toBeNull();
        expect(Cfop::find(0))->toBeNull();
    });

    it('answers null for a value without the shape of a CFOP', function () {
        $values = ['', ' ', '4102', '8102', '0102', '9102', '510', '51022', '5.1023', '5..102',
            '5,102', '5 102', '5-102', '.5102', '5102.', 'x5102', '5102x', '+5102', "5102\n.",
            "\u{a0}5102", "5102\u{a0}", "\u{85}5102", '５１０２', '٥١٠٢'];
        foreach ($values as $value) {
            expect(Cfop::find($value))->toBeNull();
        }
    });

    it('answers null for a code that is not in the table', function () {
        expect(Cfop::find('5100'))->toBeNull();
        expect(Cfop::find(1000))->toBeNull();
    });
});

describe('inForce()', function () {
    it('holds from the start date to the end date, both included', function () {
        $entry = windowEntry('2020-02-01', '2020-12-31');
        expect(Cfop::inForce($entry, '2020-01-31'))->toBeFalse();
        expect(Cfop::inForce($entry, '2020-02-01'))->toBeTrue();
        expect(Cfop::inForce($entry, '2020-12-31'))->toBeTrue();
        expect(Cfop::inForce($entry, '2021-01-01'))->toBeFalse();
    });

    it('holds from the start date on when there is no end date', function () {
        $entry = windowEntry('2020-02-01', null);
        expect(Cfop::inForce($entry, '2020-01-31'))->toBeFalse();
        expect(Cfop::inForce($entry, '2020-02-01'))->toBeTrue();
        expect(Cfop::inForce($entry, '9999-12-31'))->toBeTrue();
    });
});

describe('isValid()', function () {
    it('is true for a code of the table in force on the date', function () {
        expect(Cfop::isValid('5102', '2026-12-24'))->toBeTrue();
        expect(Cfop::isValid('5.102', '2006-01-01'))->toBeTrue();
        expect(Cfop::isValid('5102', '2005-12-31'))->toBeFalse();
        expect(Cfop::isValid('5452', '2019-11-30'))->toBeFalse();
        expect(Cfop::isValid('5452', '2019-12-01'))->toBeTrue();
        expect(Cfop::isValid('5100', '2026-12-24'))->toBeFalse();
    });

    it('reads a DateTimeInterface with its own year, month and day', function () {
        $late = new DateTimeImmutable('2019-11-30 23:30', new DateTimeZone('America/Cuiaba'));
        expect(Cfop::isValid('5452', $late))->toBeFalse();
        expect(Cfop::isValid('5452', $late->modify('+1 hour')))->toBeTrue();
        expect(Cfop::isValid(5102, new DateTime('2026-12-24')))->toBeTrue();
        expect(Cfop::isValid('5102', new DateTimeImmutable('0001-01-01')))->toBeFalse();
    });

    it('uses today when the date is left out', function () {
        expect(Cfop::isValid('5102'))->toBeTrue();
        expect(Cfop::isValid('5102', null))->toBeTrue();
        expect(Cfop::isValid('5100'))->toBeFalse();
    });

    it('takes every calendar date from year 1 to 9999', function () {
        $days = ['0001-01-01', '9999-12-31', '0909-09-09', '2000-10-20', '2024-02-29', '2000-02-29',
            '2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31', '2026-06-30',
            '2026-07-31', '2026-08-31', '2026-09-30', '2026-10-31', '2026-11-30', '2026-12-31'];
        foreach ($days as $day) {
            expect(Cfop::isValid('5102', $day))->toBe($day >= '2006-01-01');
        }
    });

    it('throws for a day that is not in the calendar, even when the code is not in the table', function () {
        $days = ['2026-02-29', '2023-02-29', '1900-02-29', '2100-02-29', '2024-02-30', '2026-04-31',
            '2026-06-31', '2026-09-31', '2026-11-31', '2026-01-32', '2026-13-01', '2026-00-10',
            '2026-01-00', '0000-01-01'];
        foreach ($days as $day) {
            expect(fn () => Cfop::isValid('5100', $day))
                ->toThrow(InvalidArgumentException::class, "{$day} is not a calendar date.");
        }
    });

    it('throws for a string that is not Y-m-d', function () {
        $days = ['', '24/12/2026', '2026-12-24 ', ' 2026-12-24', 'x2026-12-24', '2026-12-24x',
            '2026-1-05', '2026-01-5', '026-01-01', '20261-01-01', '2026-001-01', '2026-01-001',
            '2026/01/01', '20260101', '２０２６-12-24', "2026-12-24\n"];
        foreach ($days as $day) {
            expect(fn () => Cfop::isValid('5102', $day))
                ->toThrow(InvalidArgumentException::class, "Expected a date as Y-m-d, got \"{$day}\".");
        }
    });

    it('throws for a DateTimeInterface out of the years 1 to 9999', function () {
        expect(fn () => Cfop::isValid('5102', new DateTimeImmutable('0000-06-01')))
            ->toThrow(InvalidArgumentException::class, '0000-06-01 is not a calendar date.');
        expect(fn () => Cfop::isValid('5102', (new DateTimeImmutable('9999-12-31'))->modify('+1 day')))
            ->toThrow(InvalidArgumentException::class, 'Expected a date as Y-m-d, got "10000-01-01".');
        expect(fn () => Cfop::isValid('5102', new DateTimeImmutable('-0001-01-01')))
            ->toThrow(InvalidArgumentException::class, 'Expected a date as Y-m-d, got "-0001-01-01".');
    });
});

describe('format()', function () {
    it('puts a dot after the first digit', function () {
        expect(Cfop::format('5102'))->toBe('5.102');
        expect(Cfop::format(5102))->toBe('5.102');
        expect(Cfop::format('5.102'))->toBe('5.102');
        expect(Cfop::format(" 7949\n"))->toBe('7.949');
    });

    it('goes by the shape only, in the table or not', function () {
        expect(Cfop::format('5100'))->toBe('5.100');
        expect(Cfop::format('4102'))->toBeNull();
        expect(Cfop::format('51023'))->toBeNull();
        expect(Cfop::format(''))->toBeNull();
    });
});

describe('fold()', function () {
    it('maps every accented letter of the list to its base letter', function () {
        expect(Cfop::fold('ÁÀÂÃÄáàâãäÉÈÊËéèêëÍÌÎÏíìîïÓÒÔÕÖóòôõöÚÙÛÜúùûüÇçÑñ'))
            ->toBe('aaaaaaaaaaeeeeeeeeiiiiiiiioooooooooouuuuuuuuccnn');
    });

    it('lowercases the ASCII letters only', function () {
        expect(Cfop::fold('@AZ[`az{'))->toBe('@az[`az{');
        expect(Cfop::fold('ΩÅŒ'))->toBe('ΩÅŒ');
    });

    it('drops the combining marks of a decomposed letter', function () {
        expect(Cfop::fold("E\u{301}\u{300}a\u{36F}b"))->toBe('eab');
        expect(Cfop::fold("\u{2FF}\u{370}"))->toBe("\u{2FF}\u{370}");
    });

    it('keeps anything else as it is and drops a text that is not UTF-8', function () {
        expect(Cfop::fold(''))->toBe('');
        expect(Cfop::fold("5.102 “x” ß\u{a0}ñ"))->toBe("5.102 “x” ß\u{a0}n");
        expect(Cfop::fold("abc\xFF"))->toBe('');
    });
});

describe('search()', function () {
    it('keeps the entries whose title or description holds every term', function () {
        expect(codesOf(Cfop::search('combustiveis armazenagem')))->toBe([
            '1663', '1664', '2663', '2664', '5663', '5664', '5665', '5666', '6663', '6664', '6665',
            '6666',
        ]);
    });

    it('ignores accents, case and the ASCII whitespace between terms', function () {
        $expected = codesOf(Cfop::search('anulacao transporte'));
        expect($expected)->toBe(['1206', '2206', '3206', '5206', '6206', '7206']);
        foreach (SPACES as $space) {
            expect(codesOf(Cfop::search("{$space}ANULAÇÃO{$space}{$space}Transporte{$space}")))
                ->toBe($expected);
        }
        expect(codesOf(Cfop::search("ANULAC\u{327}A\u{303}O transporte")))->toBe($expected);
    });

    it('reads the title and the description, apart', function () {
        expect(count(Cfop::search('Classificam-se')))->toBeGreaterThan(500);
        expect(codesOf(Cfop::search('industrializacao')))->toContain('1408');
        expect(Cfop::search('5.505.classificam-se'))->toBe([]);
    });

    it('gives nothing for a search without terms, without a match or not UTF-8', function () {
        expect(Cfop::search(''))->toBe([]);
        expect(Cfop::search(" \t\n"))->toBe([]);
        expect(Cfop::search('xyzzy'))->toBe([]);
        expect(Cfop::search('5102'))->toBe([]);
        expect(Cfop::search("comodato\xFF"))->toBe([]);
    });
});

describe('all()', function () {
    it('lists every entry in ascending order of code', function () {
        $codes = codesOf(Cfop::all());
        expect($codes)->toHaveCount(619);
        expect($codes[0])->toBe('1101');
        expect($codes[618])->toBe('7949');
        $sorted = $codes;
        sort($sorted, SORT_STRING);
        expect($codes)->toBe($sorted);
    });
});

describe('CfopInfo', function () {
    it('gives the TypeScript keys and values', function () {
        expect(windowEntry('2020-02-01', '2020-12-31')->toArray())->toBe([
            'code' => '5102',
            'formatted' => '5.102',
            'title' => 'x',
            'description' => 'y',
            'startDate' => '2020-02-01',
            'endDate' => '2020-12-31',
            'direction' => 'exit',
            'scope' => 'state',
            'allowedInNfe' => true,
            'communication' => false,
            'transport' => false,
            'goodsReturn' => false,
            'shipmentReturn' => false,
            'annulment' => false,
            'shipment' => false,
            'fuel' => false,
            'fuelIndicator' => 0,
            'ibsCbsOnlyTaxpayer' => false,
        ]);
    });
});
