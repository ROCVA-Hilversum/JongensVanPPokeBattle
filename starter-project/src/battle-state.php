<?php

function getBattleViewMonster(array $monster): array
{
    return [
        'pokemonId' => (int)($monster['pokemon_id'] ?? 0),
        'name' => (string)($monster['name'] ?? 'Pokémon'),
        'hp' => max(0, (int)($monster['hp'] ?? 0)),
        'maxHp' => max(1, (int)($monster['max_hp'] ?? 1))
    ];
}

function getBattleViewState(array $game): array
{
    $team = array_merge(
        [getBattleViewMonster($game['player'])],
        array_map('getBattleViewMonster', $game['reserve'] ?? [])
    );

    return [
        'player' => $team[0],
        'opponent' => getBattleViewMonster($game['opponent']),
        'team' => $team,
        'winner' => $game['winner'] ?? null,
        'status' => ($game['winner'] ?? null) === null ? 'active' : 'finished',
        'source' => $game['source'] ?? 'direct',
        'trainerName' => (string)($game['opponent']['trainerName'] ?? ''),
        'log' => array_slice($game['log'] ?? [], -6),
        'message' => (string)(end($game['log']) ?: ''),
        'canSwitch' => hasAvailableReserve($game)
    ];
}
