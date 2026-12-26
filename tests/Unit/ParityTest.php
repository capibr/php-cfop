<?php

declare(strict_types=1);

use Capibr\Cfop\Cfop;
use Capibr\Cfop\CfopInfo;

/**
 * Sobe a partir de $start até o spec/<file> mais próximo. Um caminho relativo fixo quebra
 * quando os testes rodam de uma cópia do pacote, como a do Infection.
 */
function cfopSpecPath(string $start, string $file): string
{
    $dir = $start;
    while (true) {
        $candidate = $dir . '/spec/' . $file;
        if (is_file($candidate)) {
            return $candidate;
        }
        $parent = dirname($dir);
        if ($parent === $dir) {
            throw new RuntimeException("spec/{$file} not found above {$start}");
        }
        $dir = $parent;
    }
}

/**
 * O spec/cfop.json lido.
 *
 * @return array{document: string, count: int, codes: list<string>, find: list<array{input: string|int, info?: array<string, mixed>}>, isValid: list<array{input: string|int, date?: string, valid?: bool, error?: true}>, format: list<array{input: string|int, formatted: string|null}>, search: list<array{text: string, codes: list<string>}>}
 */
function cfopSpec(): array
{
    /** @var array{document: string, count: int, codes: list<string>, find: list<array{input: string|int, info?: array<string, mixed>}>, isValid: list<array{input: string|int, date?: string, valid?: bool, error?: true}>, format: list<array{input: string|int, formatted: string|null}>, search: list<array{text: string, codes: list<string>}>} */
    return json_decode((string) file_get_contents(cfopSpecPath(__DIR__, 'cfop.json')), true, 512, JSON_THROW_ON_ERROR);
}

describe('Parity: spec/cfop.json, same answers in every language', function () {
    it('lists the entries of the spec, each answered by find()', function () {
        $spec = cfopSpec();
        expect($spec['document'])->toBe('cfop');
        $entries = Cfop::all();
        expect($entries)->toHaveCount($spec['count']);
        expect(array_map(fn (CfopInfo $entry): string => $entry->code, $entries))->toBe($spec['codes']);
        foreach ($entries as $entry) {
            expect(Cfop::find($entry->code))->toBe($entry);
        }
    });

    it('answers every find case', function () {
        foreach (cfopSpec()['find'] as $case) {
            expect(Cfop::find($case['input'])?->toArray())->toBe($case['info'] ?? null);
        }
    });

    it('answers every isValid case', function () {
        foreach (cfopSpec()['isValid'] as $case) {
            $date = $case['date'] ?? null;
            if (isset($case['error'])) {
                expect(fn () => Cfop::isValid($case['input'], $date))->toThrow(InvalidArgumentException::class);
            } else {
                expect(Cfop::isValid($case['input'], $date))->toBe($case['valid'] ?? null);
            }
        }
    });

    it('answers every format case', function () {
        foreach (cfopSpec()['format'] as $case) {
            expect(Cfop::format($case['input']))->toBe($case['formatted']);
        }
    });

    it('answers every search case', function () {
        foreach (cfopSpec()['search'] as $case) {
            $codes = array_map(fn (CfopInfo $entry): string => $entry->code, Cfop::search($case['text']));
            expect($codes)->toBe($case['codes']);
        }
    });
});
