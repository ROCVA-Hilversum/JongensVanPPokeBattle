<?php

function getFallbackPokemon(): array
{
    $catalog = [
        [1, 'Bulbasaur', ['grass', 'poison'], [45, 49, 49, 65, 65, 45], ['tackle', 'growl', 'vine-whip', 'razor-leaf']],
        [2, 'Ivysaur', ['grass', 'poison'], [60, 62, 63, 80, 80, 60], ['tackle', 'vine-whip', 'razor-leaf', 'solar-beam']],
        [3, 'Venusaur', ['grass', 'poison'], [80, 82, 83, 100, 100, 80], ['tackle', 'razor-leaf', 'solar-beam', 'sleep-powder']],
        [4, 'Charmander', ['fire'], [39, 52, 43, 60, 50, 65], ['scratch', 'growl', 'ember', 'fire-spin']],
        [5, 'Charmeleon', ['fire'], [58, 64, 58, 80, 65, 80], ['scratch', 'ember', 'flamethrower', 'fire-spin']],
        [6, 'Charizard', ['fire', 'flying'], [78, 84, 78, 109, 85, 100], ['scratch', 'ember', 'flamethrower', 'wing-attack']],
        [7, 'Squirtle', ['water'], [44, 48, 65, 50, 64, 43], ['tackle', 'tail-whip', 'water-gun', 'bubble-beam']],
        [8, 'Wartortle', ['water'], [59, 63, 80, 65, 80, 58], ['tackle', 'water-gun', 'bubble-beam', 'hydro-pump']],
        [9, 'Blastoise', ['water'], [79, 83, 100, 85, 105, 78], ['tackle', 'water-gun', 'bubble-beam', 'hydro-pump']],
        [10, 'Caterpie', ['bug'], [45, 30, 35, 20, 20, 45], ['tackle', 'string-shot', 'bug-bite', 'electroweb']],
        [11, 'Metapod', ['bug'], [50, 20, 55, 25, 25, 30], ['tackle', 'harden', 'bug-bite', 'electroweb']],
        [12, 'Butterfree', ['bug', 'flying'], [60, 45, 50, 90, 80, 70], ['gust', 'confusion', 'psybeam', 'sleep-powder']],
        [13, 'Weedle', ['bug', 'poison'], [40, 35, 30, 20, 20, 50], ['poison-sting', 'string-shot', 'bug-bite', 'electroweb']],
        [14, 'Kakuna', ['bug', 'poison'], [45, 25, 50, 25, 25, 35], ['poison-sting', 'harden', 'bug-bite', 'electroweb']],
        [15, 'Beedrill', ['bug', 'poison'], [65, 90, 40, 45, 80, 75], ['fury-attack', 'twineedle', 'pin-missile', 'poison-jab']],
        [16, 'Pidgey', ['normal', 'flying'], [40, 45, 40, 35, 35, 56], ['tackle', 'gust', 'quick-attack', 'wing-attack']],
        [17, 'Pidgeotto', ['normal', 'flying'], [63, 60, 55, 50, 50, 71], ['tackle', 'gust', 'quick-attack', 'wing-attack']],
        [18, 'Pidgeot', ['normal', 'flying'], [83, 80, 75, 70, 70, 101], ['tackle', 'gust', 'quick-attack', 'wing-attack']],
        [19, 'Rattata', ['normal'], [30, 56, 35, 25, 35, 72], ['tackle', 'quick-attack', 'bite', 'hyper-fang']],
        [20, 'Raticate', ['normal'], [55, 81, 60, 50, 70, 97], ['tackle', 'quick-attack', 'bite', 'hyper-fang']],
        [21, 'Spearow', ['normal', 'flying'], [40, 60, 30, 31, 31, 70], ['peck', 'leer', 'fury-attack', 'drill-peck']],
        [22, 'Fearow', ['normal', 'flying'], [65, 90, 65, 61, 61, 100], ['peck', 'fury-attack', 'drill-peck', 'agility']],
        [23, 'Ekans', ['poison'], [35, 60, 44, 40, 54, 55], ['wrap', 'poison-sting', 'bite', 'glare']],
        [24, 'Arbok', ['poison'], [60, 95, 69, 65, 79, 80], ['wrap', 'poison-sting', 'bite', 'earthquake']],
        [25, 'Pikachu', ['electric'], [35, 55, 40, 50, 50, 90], ['thunder-shock', 'quick-attack', 'thunder-wave', 'thunderbolt']],
        [26, 'Raichu', ['electric'], [60, 90, 55, 90, 80, 110], ['thunder-shock', 'quick-attack', 'thunder-wave', 'thunderbolt']],
        [27, 'Sandshrew', ['ground'], [50, 75, 85, 20, 30, 40], ['scratch', 'sand-attack', 'slash', 'earthquake']],
        [28, 'Sandslash', ['ground'], [75, 100, 110, 45, 55, 65], ['scratch', 'sand-attack', 'slash', 'earthquake']],
        [29, 'Nidoran-f', ['poison'], [55, 47, 52, 40, 40, 41], ['scratch', 'poison-sting', 'bite', 'double-kick']],
        [30, 'Nidorina', ['poison'], [70, 62, 67, 55, 55, 56], ['scratch', 'poison-sting', 'bite', 'double-kick']],
        [31, 'Nidoqueen', ['poison', 'ground'], [90, 92, 87, 75, 85, 76], ['scratch', 'double-kick', 'bite', 'earthquake']],
        [32, 'Nidoran-m', ['poison'], [46, 57, 40, 40, 40, 50], ['scratch', 'poison-sting', 'horn-attack', 'double-kick']],
        [33, 'Nidorino', ['poison'], [61, 72, 57, 55, 55, 65], ['scratch', 'poison-sting', 'horn-attack', 'double-kick']],
        [34, 'Nidoking', ['poison', 'ground'], [81, 102, 77, 85, 75, 85], ['scratch', 'double-kick', 'horn-attack', 'earthquake']],
        [35, 'Clefairy', ['fairy'], [70, 45, 48, 60, 65, 35], ['pound', 'sing', 'double-slap', 'moonblast']],
        [36, 'Clefable', ['fairy'], [95, 70, 73, 95, 90, 60], ['pound', 'sing', 'double-slap', 'moonblast']],
        [37, 'Vulpix', ['fire'], [38, 41, 40, 50, 65, 65], ['ember', 'quick-attack', 'will-o-wisp', 'flamethrower']],
        [38, 'Ninetales', ['fire'], [73, 76, 75, 81, 100, 100], ['ember', 'quick-attack', 'will-o-wisp', 'flamethrower']],
        [39, 'Jigglypuff', ['normal', 'fairy'], [115, 45, 20, 45, 25, 20], ['pound', 'sing', 'double-slap', 'body-slam']],
        [40, 'Wigglytuff', ['normal', 'fairy'], [140, 70, 45, 85, 50, 45], ['pound', 'sing', 'double-slap', 'body-slam']]
    ];

    $moveInfo = [
        'tackle' => ['Normal', 40, 100, 35, 'physical', null],
        'growl' => ['Normal', null, 100, 40, 'status', 'Lowers the target’s Attack.'],
        'vine-whip' => ['Grass', 45, 100, 25, 'physical', null],
        'razor-leaf' => ['Grass', 55, 95, 25, 'physical', 'High critical-hit chance.'],
        'solar-beam' => ['Grass', 120, 100, 10, 'special', 'Charges on the first turn.'],
        'scratch' => ['Normal', 40, 100, 35, 'physical', null],
        'ember' => ['Fire', 40, 100, 25, 'special', 'May burn the target.'],
        'fire-spin' => ['Fire', 35, 85, 15, 'special', 'Traps the target briefly.'],
        'flamethrower' => ['Fire', 90, 100, 15, 'special', 'May burn the target.'],
        'wing-attack' => ['Flying', 60, 100, 35, 'physical', null],
        'tail-whip' => ['Normal', null, 100, 30, 'status', 'Lowers the target’s Defense.'],
        'water-gun' => ['Water', 40, 100, 25, 'special', null],
        'bubble-beam' => ['Water', 65, 100, 20, 'special', 'May lower the target’s Speed.'],
        'hydro-pump' => ['Water', 110, 80, 5, 'special', null],
        'string-shot' => ['Bug', null, 95, 40, 'status', 'Lowers the target’s Speed.'],
        'bug-bite' => ['Bug', 60, 100, 20, 'physical', null],
        'electroweb' => ['Electric', 55, 95, 15, 'special', 'Lowers the target’s Speed.'],
        'gust' => ['Flying', 40, 100, 35, 'special', null],
        'confusion' => ['Psychic', 50, 100, 25, 'special', 'May confuse the target.'],
        'psybeam' => ['Psychic', 65, 100, 20, 'special', 'May confuse the target.'],
        'poison-sting' => ['Poison', 15, 100, 35, 'physical', 'May poison the target.'],
        'harden' => ['Normal', null, 100, 30, 'status', 'Raises the user’s Defense.'],
        'fury-attack' => ['Normal', 15, 85, 20, 'physical', 'Hits 2–5 times.'],
        'twineedle' => ['Bug', 25, 100, 20, 'physical', 'Hits twice; may poison the target.'],
        'pin-missile' => ['Bug', 25, 95, 20, 'physical', 'Hits 2–5 times.'],
        'poison-jab' => ['Poison', 80, 100, 20, 'physical', 'May poison the target.'],
        'quick-attack' => ['Normal', 40, 100, 30, 'physical', 'Usually moves first.'],
        'bite' => ['Dark', 60, 100, 25, 'physical', 'May make the target flinch.'],
        'hyper-fang' => ['Normal', 80, 90, 15, 'physical', 'May make the target flinch.'],
        'peck' => ['Flying', 35, 100, 35, 'physical', null],
        'leer' => ['Normal', null, 100, 30, 'status', 'Lowers the target’s Defense.'],
        'drill-peck' => ['Flying', 80, 100, 20, 'physical', null],
        'agility' => ['Psychic', null, 100, 30, 'status', 'Raises the user’s Speed.'],
        'wrap' => ['Normal', 15, 90, 20, 'physical', 'Traps the target briefly.'],
        'glare' => ['Normal', null, 100, 30, 'status', 'May paralyze the target.'],
        'thunder-shock' => ['Electric', 40, 100, 30, 'special', 'May paralyze the target.'],
        'thunder-wave' => ['Electric', null, 90, 20, 'status', 'Paralyzes the target.'],
        'thunderbolt' => ['Electric', 90, 100, 15, 'special', 'May paralyze the target.'],
        'sand-attack' => ['Ground', null, 100, 15, 'status', 'Lowers the target’s accuracy.'],
        'slash' => ['Normal', 70, 100, 20, 'physical', 'High critical-hit chance.'],
        'double-kick' => ['Fighting', 30, 100, 30, 'physical', 'Hits twice.'],
        'horn-attack' => ['Normal', 65, 100, 25, 'physical', null],
        'pound' => ['Normal', 40, 100, 35, 'physical', null],
        'sing' => ['Normal', null, 55, 15, 'status', 'Puts the target to sleep.'],
        'double-slap' => ['Normal', 15, 85, 10, 'physical', 'Hits 2–5 times.'],
        'moonblast' => ['Fairy', 95, 100, 15, 'special', 'May lower the target’s Special Attack.'],
        'will-o-wisp' => ['Fire', null, 85, 15, 'status', 'Burns the target.'],
        'body-slam' => ['Normal', 85, 100, 15, 'physical', 'May paralyze the target.'],
        'sleep-powder' => ['Grass', null, 75, 15, 'status', 'Puts the target to sleep.'],
        'earthquake' => ['Ground', 100, 100, 10, 'physical', null]
    ];

    $pokemon = [];
    foreach ($catalog as $entry) {
        [$id, $name, $types, $baseStats, $moveNames] = $entry;
        $stats = [];
        $statNames = ['hp', 'attack', 'defense', 'specialAttack', 'specialDefense', 'speed'];
        foreach ($statNames as $index => $statName) {
            $stats[$statName] = $index === 0
                ? (int)floor((2 * $baseStats[$index] + 31) * 50 / 100) + 50 + 10
                : (int)floor((2 * $baseStats[$index] + 31) * 50 / 100) + 5;
        }

        $moves = [];
        foreach ($moveNames as $moveName) {
            [$type, $power, $accuracy, $pp, $category, $effect] = $moveInfo[$moveName];
            $moves[] = [
                'name' => ucwords(str_replace('-', ' ', $moveName)),
                'type' => $type,
                'power' => $power,
                'accuracy' => $accuracy,
                'category' => $category,
                'pp' => $pp,
                'effect' => $effect
            ];
        }

        $pokemon[] = [
            'id' => $id,
            'name' => $name,
            'pokedexNumber' => $id,
            'sprite' => 'https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/' . $id . '.png',
            'types' => $types,
            'level' => 50,
            'stats' => $stats,
            'moves' => $moves
        ];
    }

    return $pokemon;
}

function getTypeEffectiveness(string $moveType, array $defenderTypes): float
{
    $moveType = ucfirst(strtolower($moveType));
    $defenderTypes = array_map(static fn(string $type): string => ucfirst(strtolower($type)), $defenderTypes);
    $chart = [
        'Normal' => ['weak' => ['Rock', 'Steel'], 'immune' => ['Ghost']],
        'Fire' => ['strong' => ['Grass', 'Ice', 'Bug', 'Steel'], 'weak' => ['Fire', 'Water', 'Rock', 'Dragon']],
        'Water' => ['strong' => ['Fire', 'Ground', 'Rock'], 'weak' => ['Water', 'Grass', 'Dragon']],
        'Electric' => ['strong' => ['Water', 'Flying'], 'weak' => ['Electric', 'Grass', 'Dragon'], 'immune' => ['Ground']],
        'Grass' => ['strong' => ['Water', 'Ground', 'Rock'], 'weak' => ['Fire', 'Grass', 'Poison', 'Flying', 'Bug', 'Dragon', 'Steel']],
        'Ice' => ['strong' => ['Grass', 'Ground', 'Flying', 'Dragon'], 'weak' => ['Fire', 'Water', 'Ice', 'Steel']],
        'Fighting' => ['strong' => ['Normal', 'Ice', 'Rock', 'Dark', 'Steel'], 'weak' => ['Poison', 'Flying', 'Psychic', 'Bug', 'Fairy'], 'immune' => ['Ghost']],
        'Poison' => ['strong' => ['Grass', 'Fairy'], 'weak' => ['Poison', 'Ground', 'Rock', 'Ghost'], 'immune' => ['Steel']],
        'Ground' => ['strong' => ['Fire', 'Electric', 'Poison', 'Rock', 'Steel'], 'weak' => ['Grass', 'Bug'], 'immune' => ['Flying']],
        'Flying' => ['strong' => ['Grass', 'Fighting', 'Bug'], 'weak' => ['Electric', 'Rock', 'Steel']],
        'Psychic' => ['strong' => ['Fighting', 'Poison'], 'weak' => ['Steel'], 'immune' => ['Dark']],
        'Bug' => ['strong' => ['Grass', 'Psychic', 'Dark'], 'weak' => ['Fire', 'Fighting', 'Poison', 'Flying', 'Ghost', 'Steel', 'Fairy']],
        'Rock' => ['strong' => ['Fire', 'Ice', 'Flying', 'Bug'], 'weak' => ['Fighting', 'Ground', 'Steel']],
        'Ghost' => ['strong' => ['Psychic', 'Ghost'], 'weak' => ['Dark'], 'immune' => ['Normal']],
        'Dragon' => ['strong' => ['Dragon'], 'weak' => ['Steel'], 'immune' => ['Fairy']],
        'Dark' => ['strong' => ['Psychic', 'Ghost'], 'weak' => ['Fighting', 'Dark', 'Fairy']],
        'Steel' => ['strong' => ['Ice', 'Rock', 'Fairy'], 'weak' => ['Fire', 'Water', 'Electric', 'Steel']],
        'Fairy' => ['strong' => ['Fighting', 'Dragon', 'Dark'], 'weak' => ['Fire', 'Poison', 'Steel']]
    ];

    $effectiveness = 1.0;
    foreach ($defenderTypes as $defenderType) {
        if (in_array($defenderType, $chart[$moveType]['immune'] ?? [], true)) {
            return 0.0;
        }
        if (in_array($defenderType, $chart[$moveType]['strong'] ?? [], true)) {
            $effectiveness *= 2.0;
        } elseif (in_array($defenderType, $chart[$moveType]['weak'] ?? [], true)) {
            $effectiveness *= 0.5;
        }
    }

    return $effectiveness;
}

function getFallbackPokemonByIds(array $ids): ?array
{
    $catalog = [];
    foreach (getFallbackPokemon() as $pokemon) {
        $catalog[$pokemon['id']] = $pokemon;
    }

    $team = [];
    $seen = [];
    foreach ($ids as $id) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || !isset($catalog[$id]) || isset($seen[$id])) {
            return null;
        }
        $seen[$id] = true;
        $pokemon = $catalog[$id];
        $requiredStats = ['hp', 'attack', 'defense', 'specialAttack', 'specialDefense', 'speed'];
        foreach ($requiredStats as $stat) {
            if (!isset($pokemon['stats'][$stat]) || !is_int($pokemon['stats'][$stat]) || $pokemon['stats'][$stat] < 1) {
                return null;
            }
        }
        if ($pokemon['level'] !== 50 || count($pokemon['moves']) !== 4) {
            return null;
        }
        foreach ($pokemon['moves'] as $move) {
            if (!isset($move['name']) || $move['name'] === '') {
                return null;
            }
        }
        $team[] = $pokemon;
    }

    return $team;
}
