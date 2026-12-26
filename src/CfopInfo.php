<?php

declare(strict_types=1);

namespace Capibr\Cfop;

/**
 * Um Código Fiscal de Operações e Prestações (CFOP) da Tabela de CFOP do Informe Técnico
 * 2023.002 do Portal da NF-e, com os indicadores da tabela em nomes em inglês.
 *
 * Espelha a interface `CfopInfo` do TypeScript; toArray() dá as chaves e os valores de lá (e
 * de `spec/`).
 *
 * @api
 */
final readonly class CfopInfo
{
    /**
     * @param string $code O código de quatro dígitos, como '5102'.
     * @param string $formatted O código com o ponto depois do primeiro dígito, como '5.102'.
     * @param string $title O título do CFOP, como a tabela o escreve.
     * @param string $description A descrição (nota explicativa) do CFOP, como a tabela a escreve.
     * @param string $startDate O início de vigência, Y-m-d.
     * @param string|null $endDate O último dia de vigência, Y-m-d, ou null quando não tem fim.
     * @param CfopDirection $direction Entrada (1, 2 e 3) ou saída (5, 6 e 7).
     * @param CfopScope $scope Estadual (1 e 5), interestadual (2 e 6) ou com o exterior (3 e 7).
     * @param bool $allowedInNfe indNFe: o CFOP é aceito na NF-e.
     * @param bool $communication indComunica: CFOP de prestação de serviço de comunicação.
     * @param bool $transport indTransp: CFOP de prestação de serviço de transporte ou ligado a ela.
     * @param bool $goodsReturn indDevol: CFOP de devolução.
     * @param bool $shipmentReturn indRetor: CFOP de retorno (a volta do que saiu em remessa).
     * @param bool $annulment indAnula: CFOP de anulação de valor.
     * @param bool $shipment indRemes: CFOP de remessa.
     * @param bool $fuel indComb diferente de 0: CFOP de combustível ou lubrificante.
     * @param int $fuelIndicator O valor de indComb como a tabela o traz (0, 1 ou 2).
     * @param bool $ibsCbsOnlyTaxpayer indExcIBSCBS: CFOP marcado para o contribuinte exclusivo do
     *                                 IBS e da CBS (o que não é contribuinte do ICMS).
     */
    public function __construct(
        public string $code,
        public string $formatted,
        public string $title,
        public string $description,
        public string $startDate,
        public ?string $endDate,
        public CfopDirection $direction,
        public CfopScope $scope,
        public bool $allowedInNfe,
        public bool $communication,
        public bool $transport,
        public bool $goodsReturn,
        public bool $shipmentReturn,
        public bool $annulment,
        public bool $shipment,
        public bool $fuel,
        public int $fuelIndicator,
        public bool $ibsCbsOnlyTaxpayer,
    ) {
    }

    /**
     * Os campos como dados simples, com as chaves e os valores do objeto TypeScript.
     *
     * @return array{code: string, formatted: string, title: string, description: string, startDate: string, endDate: string|null, direction: string, scope: string, allowedInNfe: bool, communication: bool, transport: bool, goodsReturn: bool, shipmentReturn: bool, annulment: bool, shipment: bool, fuel: bool, fuelIndicator: int, ibsCbsOnlyTaxpayer: bool}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'formatted' => $this->formatted,
            'title' => $this->title,
            'description' => $this->description,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'direction' => $this->direction->value,
            'scope' => $this->scope->value,
            'allowedInNfe' => $this->allowedInNfe,
            'communication' => $this->communication,
            'transport' => $this->transport,
            'goodsReturn' => $this->goodsReturn,
            'shipmentReturn' => $this->shipmentReturn,
            'annulment' => $this->annulment,
            'shipment' => $this->shipment,
            'fuel' => $this->fuel,
            'fuelIndicator' => $this->fuelIndicator,
            'ibsCbsOnlyTaxpayer' => $this->ibsCbsOnlyTaxpayer,
        ];
    }
}
