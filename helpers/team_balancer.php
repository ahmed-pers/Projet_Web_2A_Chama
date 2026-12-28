<?php
declare(strict_types=1);

final class TeamBalancer
{
    private array $weights;

    public function __construct(array $weights = [])
    {
        $this->weights = $weights !== [] ? $weights : [
            'debutant' => 1,
            'intermediaire' => 2,
            'avance' => 3,
            'expert' => 4,
        ];
    }

    public function getWeight(string $niveau): int
    {
        $key = strtolower(trim($niveau));
        return $this->weights[$key] ?? 2;
    }

    public function balance(array $participants): array
    {
        $enriched = [];
        foreach ($participants as $index => $player) {
            $niveau = (string)($player['niveau'] ?? 'intermediaire');
            $enriched[] = [
                'player' => $player,
                'weight' => $this->getWeight($niveau),
                'order' => $index,
            ];
        }

        usort($enriched, static function (array $a, array $b): int {
            if ($b['weight'] !== $a['weight']) {
                return $b['weight'] <=> $a['weight'];
            }
            return $a['order'] <=> $b['order'];
        });

        $teamA = [];
        $teamB = [];
        $scoreA = 0;
        $scoreB = 0;

        foreach ($enriched as $item) {
            $assignToA = ($scoreA < $scoreB)
                ? true
                : (($scoreB < $scoreA) ? false : (count($teamA) <= count($teamB)));

            $playerData = $item['player'];
            $playerData['poids_niveau'] = $item['weight'];

            if ($assignToA) {
                $teamA[] = $playerData;
                $scoreA += $item['weight'];
            } else {
                $teamB[] = $playerData;
                $scoreB += $item['weight'];
            }
        }

        return [
            'team_a' => $teamA,
            'team_b' => $teamB,
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'diff' => abs($scoreA - $scoreB),
        ];
    }
}
