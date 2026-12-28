<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatDateFr(?string $date): string
{
    if (empty($date)) {
        return '-';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $dt ? $dt->format('d/m/Y') : e($date);
}

function formatTimeHm(?string $time): string
{
    if (empty($time)) {
        return '-';
    }
    $dt = DateTimeImmutable::createFromFormat('H:i:s', $time) ?: DateTimeImmutable::createFromFormat('H:i', $time);
    return $dt ? $dt->format('H\hi') : e($time);
}

function formatDateTimeFr(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    try {
        $dt = new DateTimeImmutable($datetime);
        return $dt->format('d/m/Y à H:i');
    } catch (Throwable) {
        return e($datetime);
    }
}

function niveauLabel(string $niveau, array $config): string
{
    $map = $config['niveaux'] ?? [];
    return (string)($map[$niveau] ?? ucfirst($niveau));
}

function statutParticipationLabel(string $statut, array $config): string
{
    $map = $config['statuts_participation'] ?? [];
    return (string)($map[$statut] ?? ucfirst(str_replace('_', ' ', $statut)));
}

function statutParticipationBadgeClass(string $statut): string
{
    return match ($statut) {
        'acceptee' => 'badge-success',
        'refusee' => 'badge-danger',
        default => 'badge-warning',
    };
}

function statutMatchLabel(string $statut, array $config): string
{
    $map = $config['statuts_match'] ?? [];
    return (string)($map[$statut] ?? ucfirst(str_replace('_', ' ', $statut)));
}

function statutMatchBadgeClass(string $statut): string
{
    return match ($statut) {
        'a_venir' => 'badge-info',
        'en_cours' => 'badge-success',
        'complet' => 'badge-warning',
        'termine' => 'badge-muted',
        default => 'badge-info',
    };
}
