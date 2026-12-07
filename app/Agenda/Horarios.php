<?php

namespace App\Agenda;

use App\Models\Agendamento;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** As regras de calendário da oficina: quando abre, de quanto em quanto tempo se marca, quantas vagas há. */
class Horarios
{
    /** O dia de atendimento: [abre, fecha]. Domingo, null: fechado. */
    public static function expediente(CarbonInterface $dia): ?array
    {
        $dia = CarbonImmutable::instance($dia)->startOfDay();

        if ($dia->isSunday()) {
            return null;
        }

        $fecha = $dia->isSaturday() ? config('oficina.agenda.sabado_fecha') : config('oficina.agenda.fecha');

        return [
            $dia->setTimeFromTimeString(config('oficina.agenda.abre')),
            $dia->setTimeFromTimeString($fecha),
        ];
    }

    /**
     * Cada horário em que é possível marcar naquele dia. O último é o que ainda termina
     * dentro do expediente: com 1 hora de duração e fechando às 18h, o último começa às 17h.
     *
     * @return Collection<int, CarbonImmutable>
     */
    public static function inicios(CarbonInterface $dia): Collection
    {
        $expediente = self::expediente($dia);

        if ($expediente === null) {
            return collect();
        }

        [$abre, $fecha] = $expediente;
        $duracao = (int) config('oficina.agenda.duracao');
        $passo = (int) config('oficina.agenda.passo');
        $inicios = collect();

        for ($inicio = $abre; $inicio->addMinutes($duracao) <= $fecha; $inicio = $inicio->addMinutes($passo)) {
            $inicios->push($inicio);
        }

        return $inicios;
    }

    public static function fim(CarbonInterface $inicio): CarbonImmutable
    {
        return CarbonImmutable::instance($inicio)->addMinutes((int) config('oficina.agenda.duracao'));
    }

    /**
     * Quantas vagas ainda há para quem começar neste horário.
     * O que importa é o pior momento da visita: quem está marcado às 8h30 e quem está às 9h30
     * não disputam vaga entre si, então só contamos quem está na oficina ao mesmo tempo.
     */
    public static function vagasLivres(CarbonInterface $inicio): int
    {
        $fim = self::fim($inicio);
        $marcados = Agendamento::ocupando()->sobrepondo($inicio, $fim)->get(['inicio', 'fim']);
        $passo = (int) config('oficina.agenda.passo');
        $pior = 0;

        for ($momento = CarbonImmutable::instance($inicio); $momento < $fim; $momento = $momento->addMinutes($passo)) {
            $pior = max($pior, $marcados->filter(fn ($a) => $a->inicio <= $momento && $a->fim > $momento)->count());
        }

        return max((int) config('oficina.agenda.vagas') - $pior, 0);
    }
}
