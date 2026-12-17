<?php

namespace App\Services;

/**
 * Lê um ficheiro CSV sem ser preciso dizer como foi gravado: descobre a codificação
 * (o Excel em português costuma gravar em Windows-1252) e o separador (";", "," ...).
 */
class LeitorCsv
{
    /**
     * Separadores possíveis. Em caso de dúvida ganha o primeiro, que é o do Excel em português.
     */
    private const SEPARADORES = [';', "\t", ',', '|'];

    /**
     * Linhas com conteúdo, pelo número que têm na folha de cálculo (a primeira é a 1).
     *
     * @return array<int, list<string>>
     */
    public function ler(string $conteudo): array
    {
        $conteudo = $this->emUtf8($conteudo);
        $melhor = [];
        $melhorPontuacao = null;

        foreach (self::SEPARADORES as $separador) {
            $linhas = $this->separar($conteudo, $separador);
            $pontuacao = $this->pontuar($linhas);

            if ($melhorPontuacao === null || $pontuacao > $melhorPontuacao) {
                [$melhor, $melhorPontuacao] = [$linhas, $pontuacao];
            }
        }

        return $melhor;
    }

    /**
     * Número de colunas mais frequente.
     *
     * @param  array<int, list<string>>  $linhas
     */
    public function numeroDeColunas(array $linhas): int
    {
        if ($linhas === []) {
            return 0;
        }

        $frequencias = array_count_values(array_map(count(...), $linhas));
        arsort($frequencias);

        return array_key_first($frequencias);
    }

    private function emUtf8(string $conteudo): string
    {
        // Os primeiros bytes (BOM) dizem a codificação, quando o programa os escreve.
        $conteudo = match (true) {
            str_starts_with($conteudo, "\xEF\xBB\xBF") => substr($conteudo, 3),
            str_starts_with($conteudo, "\xFF\xFE") => mb_convert_encoding(substr($conteudo, 2), 'UTF-8', 'UTF-16LE'),
            str_starts_with($conteudo, "\xFE\xFF") => mb_convert_encoding(substr($conteudo, 2), 'UTF-8', 'UTF-16BE'),
            default => $conteudo,
        };

        return mb_check_encoding($conteudo, 'UTF-8')
            ? $conteudo
            : mb_convert_encoding($conteudo, 'UTF-8', 'Windows-1252');
    }

    /**
     * @return array<int, list<string>>
     */
    private function separar(string $conteudo, string $separador): array
    {
        $ficheiro = fopen('php://temp', 'r+');
        fwrite($ficheiro, $conteudo);
        rewind($ficheiro);

        $linhas = [];

        // O fgetcsv() percebe as respostas entre aspas com separadores ou mudanças de linha.
        for ($numero = 1; ($celulas = fgetcsv($ficheiro, null, $separador, '"', '')) !== false; $numero++) {
            $celulas = array_map(fn (?string $celula): string => trim((string) $celula), $celulas);

            if (implode('', $celulas) !== '') {
                $linhas[$numero] = $celulas;
            }
        }

        fclose($ficheiro);

        return $linhas;
    }

    /**
     * O separador certo é o que divide mais linhas no mesmo número de colunas.
     *
     * @param  array<int, list<string>>  $linhas
     * @return array{int, bool}
     */
    private function pontuar(array $linhas): array
    {
        $colunas = $this->numeroDeColunas($linhas);

        if ($colunas < 2) {
            return [0, false];
        }

        return [count(array_filter($linhas, fn (array $linha): bool => count($linha) === $colunas)), $colunas >= 3];
    }
}
