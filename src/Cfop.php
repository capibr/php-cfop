<?php

declare(strict_types=1);

namespace Capibr\Cfop;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * A Tabela de CFOP (Código Fiscal de Operações e Prestações) do Informe Técnico 2023.002 do
 * Portal da NF-e.
 *
 * Funções estáticas que espelham as do TypeScript:
 *
 * | PHP                            | TypeScript             |
 * | ------------------------------ | ---------------------- |
 * | `Cfop::find($code)`            | `find(code)`           |
 * | `Cfop::isValid($code, $date)`  | `isValid(code, date)`  |
 * | `Cfop::format($code)`          | `format(code)`         |
 * | `Cfop::search($text)`          | `search(text)`         |
 * | `Cfop::all()`                  | `all()`                |
 *
 * @api
 */
final class Cfop
{
    /**
     * Um CFOP como pode ser digitado: o primeiro dígito (1, 2, 3, 5, 6 ou 7), um ponto opcional
     * e mais três dígitos ASCII, com espaços em branco ASCII opcionais nas pontas. O \v de uma
     * classe do PCRE pegaria mais que o tab vertical, por isso a faixa \x09-\x0D.
     */
    private const SHAPE = '/^[\x09-\x0D\x20]*([1235-7])\.?([0-9]{3})[\x09-\x0D\x20]*$/D';

    /** Um termo de busca: o que fica entre os espaços em branco ASCII. */
    private const TERM = '/[^\x09-\x0D\x20]+/';

    /** As marcas combinantes (U+0300 a U+036F), que uma letra decomposta (NFD) traz à parte. */
    private const COMBINING = '/[\x{0300}-\x{036F}]/u';

    /** Uma data Y-m-d: quatro dígitos de ano, dois de mês e dois de dia, só ASCII. */
    private const ISO_DATE = '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D';

    /** As letras acentuadas que a busca reconhece, cada uma com a sua letra base. */
    private const ACCENTS = [
        'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ç' => 'c', 'ç' => 'c', 'Ñ' => 'n', 'ñ' => 'n',
    ];

    /**
     * A entrada do código na Tabela de CFOP, em vigor ou não, ou null quando ele não está na
     * tabela.
     *
     * @param int|string $code O código como inteiro (5102) ou string ('5102', '5.102', com
     *                         espaços em branco ASCII opcionais nas pontas).
     */
    public static function find(int|string $code): ?CfopInfo
    {
        $key = self::normalize($code);
        foreach (Table::all() as $entry) {
            if ($entry->code === $key) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * True quando o código está na Tabela de CFOP e em vigor na data: do início ao fim de
     * vigência, os dois dias incluídos.
     *
     * @param int|string $code O código, lido como em find().
     * @param string|DateTimeInterface|null $date A data de referência, Y-m-d ou um
     *        DateTimeInterface (lido com o próprio ano, mês e dia); hoje, no fuso horário padrão,
     *        quando é null. Lança InvalidArgumentException para uma data que não é Y-m-d de um
     *        dia do calendário, mesmo quando o código não está na tabela.
     */
    public static function isValid(int|string $code, string|DateTimeInterface|null $date = null): bool
    {
        $day = self::referenceDate($date);
        $entry = self::find($code);

        return $entry !== null && self::inForce($entry, $day);
    }

    /**
     * O código com o ponto depois do primeiro dígito ('5102' dá '5.102'), ou null quando o
     * valor não tem a forma de um CFOP. Formata pela forma, esteja o código na tabela ou não.
     */
    public static function format(int|string $code): ?string
    {
        $key = self::normalize($code);

        return $key === null ? null : substr($key, 0, 1) . '.' . substr($key, 1);
    }

    /**
     * As entradas cujo título ou descrição contém todos os termos da busca, em ordem crescente
     * de código. Os termos são separados por espaços em branco ASCII; a comparação ignora
     * acentos e caixa ('COMBUSTIVEIS armazenagem' acha 'Entrada de combustíveis ou lubrificantes
     * para armazenagem.'). Uma busca sem termos, ou que não é UTF-8 válido, dá [].
     *
     * @return list<CfopInfo>
     */
    public static function search(string $text): array
    {
        preg_match_all(self::TERM, self::fold($text), $match);
        $terms = $match[0];
        if ($terms === []) {
            return [];
        }
        $found = [];
        foreach (Table::all() as $entry) {
            if (self::holdsAll(self::fold($entry->title . "\n" . $entry->description), $terms)) {
                $found[] = $entry;
            }
        }

        return $found;
    }

    /**
     * Todas as entradas da Tabela de CFOP, em vigor ou não, em ordem crescente de código.
     *
     * @return list<CfopInfo>
     */
    public static function all(): array
    {
        return Table::all();
    }

    /**
     * True quando a entrada está em vigor na data (Y-m-d): do início de vigência até o fim de
     * vigência, os dois dias incluídos; sem fim, vale de vez.
     *
     * @internal
     */
    public static function inForce(CfopInfo $entry, string $day): bool
    {
        return $entry->startDate <= $day && ($entry->endDate === null || $day <= $entry->endDate);
    }

    /**
     * O texto como a busca o compara: sem marcas combinantes, com as letras ASCII em minúsculas
     * e cada letra acentuada da lista trocada pela sua letra base. Um texto que não é UTF-8
     * válido dá '' (nenhum termo).
     *
     * @internal
     */
    public static function fold(string $text): string
    {
        return strtr(strtolower(preg_replace(self::COMBINING, '', $text) ?? ''), self::ACCENTS);
    }

    /**
     * Lê a data de referência como Y-m-d. Lança InvalidArgumentException para uma data fora do
     * formato, um dia que não existe no calendário ou um ano fora de 1 a 9999.
     */
    private static function referenceDate(string|DateTimeInterface|null $date): string
    {
        $text = $date instanceof DateTimeInterface
            ? $date->format('Y-m-d')
            : $date ?? (new DateTimeImmutable('today'))->format('Y-m-d');
        if (preg_match(self::ISO_DATE, $text, $match) !== 1) {
            throw new InvalidArgumentException(sprintf('Expected a date as Y-m-d, got "%s".', $text));
        }
        $year = (int) $match[1];
        $month = (int) $match[2];
        $day = (int) $match[3];
        if ($year < 1 || $month < 1 || $month > 12 || $day < 1 || $day > self::daysInMonth($year, $month)) {
            throw new InvalidArgumentException(sprintf('%s is not a calendar date.', $text));
        }

        return $text;
    }

    /** Quantos dias tem o mês no calendário gregoriano proléptico. */
    private static function daysInMonth(int $year, int $month): int
    {
        if ($month === 2) {
            return ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0 ? 29 : 28;
        }

        return $month === 4 || $month === 6 || $month === 9 || $month === 11 ? 30 : 31;
    }

    /**
     * True quando o texto contém todos os termos.
     *
     * @param list<string> $terms
     */
    private static function holdsAll(string $haystack, array $terms): bool
    {
        foreach ($terms as $term) {
            if (!str_contains($haystack, $term)) {
                return false;
            }
        }

        return true;
    }

    /** Lê um código digitado e devolve os quatro dígitos, ou null quando ele não tem a forma. */
    private static function normalize(int|string $code): ?string
    {
        return preg_match(self::SHAPE, (string) $code, $match) === 1 ? $match[1] . $match[2] : null;
    }
}
