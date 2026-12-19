<?php
/**
 * Backend Algoritma Dijkstra - Rute Bus Surabaya ke Jakarta
 * Pembuat: An Nisaa Nurrahman | 241002 | Sidoarjo
 */
declare(strict_types=1);

function getPetaBusSurabayaJakarta(): array {
    return [
        'Terminal Purabaya (Surabaya)' => ['Terminal Bunder (Gresik)' => 35, 'Terminal Lamongan' => 50, 'Terminal Mangkang (Semarang)' => 250],
        'Terminal Bunder (Gresik)'    => ['Terminal Purabaya (Surabaya)' => 35, 'Tuban' => 90],
        'Terminal Lamongan'           => ['Terminal Purabaya (Surabaya)' => 50, 'Tuban' => 60],
        'Tuban'                       => ['Terminal Bunder (Gresik)' => 90, 'Terminal Lamongan' => 60, 'Terminal Mangkang (Semarang)' => 160],
        'Terminal Mangkang (Semarang)' => ['Terminal Purabaya (Surabaya)' => 250, 'Tuban' => 160, 'Terminal Tegal' => 130, 'Terminal Cicaheum (Bandung)' => 340],
        'Terminal Tegal'              => ['Terminal Mangkang (Semarang)' => 130, 'Terminal Harjamukti (Cirebon)' => 70],
        'Terminal Harjamukti (Cirebon)' => ['Terminal Tegal' => 70, 'Terminal Kampung Rambutan (Jakarta)' => 220],
        'Terminal Cicaheum (Bandung)' => ['Terminal Mangkang (Semarang)' => 340, 'Terminal Kampung Rambutan (Jakarta)' => 150],
        'Terminal Kampung Rambutan (Jakarta)' => ['Terminal Harjamukti (Cirebon)' => 220, 'Terminal Cicaheum (Bandung)' => 150]
    ];
}

function hitungDijkstra(array $graph, string $start, string $end): array {
    $distances = [];
    $previous = [];
    $nodes = array_keys($graph);

    foreach ($nodes as $node) {
        $distances[$node] = INF;
        $previous[$node] = null;
    }
    $distances[$start] = 0;
    $unvisited = $nodes;

    while (!empty($unvisited)) {
        $current = null;
        foreach ($unvisited as $node) {
            if ($current === null || $distances[$node] < $distances[$current]) {
                $current = $node;
            }
        }

        if ($current === null || $distances[$current] === INF) break;
        if ($current === $end) break;

        foreach ($graph[$current] as $neighbor => $weight) {
            $alt = $distances[$current] + $weight;
            if ($alt < $distances[$neighbor]) {
                $distances[$neighbor] = $alt;
                $previous[$neighbor] = $current;
            }
        }
        $unvisited = array_diff($unvisited, [$current]);
    }

    $path = [];
    $curr = $end;
    while ($curr !== null) {
        array_unshift($path, $curr);
        $curr = $previous[$curr];
    }

    return [
        'jarak' => $distances[$end],
        'jalur' => $path
    ];
}