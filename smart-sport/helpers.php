<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function sport_date(string $date): string
{
    if ($date === '') return '-';
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $dt ? $dt->format('d/m/Y') : e($date);
}

function sport_time(string $time): string
{
    if ($time === '') return '-';
    $dt = DateTimeImmutable::createFromFormat('H:i:s', $time) ?: DateTimeImmutable::createFromFormat('H:i', $time);
    return $dt ? $dt->format('H\hi') : e($time);
}

function sport_datetime(string $datetime): string
{
    if ($datetime === '') return '-';
    try {
        return (new DateTimeImmutable($datetime))->format('d/m/Y H:i');
    } catch (Throwable) {
        return e($datetime);
    }
}

function sport_label(string $key, array $map): string
{
    return (string) ($map[$key] ?? ucfirst(str_replace('_', ' ', $key)));
}

function sport_match_badge(string $statut): string
{
    return match ($statut) {
        'a_venir' => 'upcoming',
        'en_cours' => 'in_progress',
        'complet' => 'full',
        'termine' => 'finished',
        default => 'upcoming',
    };
}

function sport_participation_badge(string $statut): string
{
    return match ($statut) {
        'acceptee' => 'accepted',
        'refusee' => 'declined',
        default => 'pending',
    };
}
