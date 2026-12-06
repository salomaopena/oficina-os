<?php

namespace App\Relatorios;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Gera um arquivo que o Excel em português abre direito. */
class Csv
{
    /**
     * @param  array<int, string>  $cabecalho
     * @param  iterable<int, array<int, mixed>>  $linhas
     */
    public static function baixar(string $nome, array $cabecalho, iterable $linhas): StreamedResponse
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $saida = fopen('php://output', 'w');

            // BOM: avisa o Excel de que o texto é UTF-8. Sem ele, os acentos quebram.
            fwrite($saida, "\xEF\xBB\xBF");
            self::escrever($saida, $cabecalho);

            foreach ($linhas as $linha) {
                self::escrever($saida, array_map(self::celula(...), $linha));
            }

            fclose($saida);
        }, $nome, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Uma célula que começa com = + - @ é lida pela planilha como FÓRMULA.
     * Como o texto veio de um formulário, colocamos um apóstrofo na frente.
     */
    public static function celula(mixed $valor): string
    {
        $texto = (string) $valor;

        return preg_match('/^[=+\-@\t\r]/', $texto) ? "'{$texto}" : $texto;
    }

    /** Ponto e vírgula, porque no Brasil a vírgula é a casa decimal. */
    private static function escrever($saida, array $linha): void
    {
        fputcsv($saida, $linha, separator: ';', enclosure: '"', escape: '');
    }
}
