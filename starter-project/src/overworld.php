<?php

function getOverworldMap(): array
{
    return getOverworldTileMap()['layers']['ground'];
}

function getOverworldTileMap(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $path = __DIR__ . '/../data/overworld-map.json';
    $json = file_get_contents($path);
    if ($json === false) {
        throw new RuntimeException('De overworld-kaart kon niet worden gelezen.');
    }

    $map = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    $width = $map['width'] ?? 0;
    $height = $map['height'] ?? 0;
    $layers = $map['layers'] ?? [];
    if (!is_int($width) || !is_int($height)
        || !isset($layers['ground'], $layers['collision'], $layers['environment'], $layers['overhead'], $layers['interactables'])
        || count($layers['ground']) !== $height || count($layers['collision']) !== $height) {
        throw new UnexpectedValueException('De overworld-kaart heeft ongeldige lagen of afmetingen.');
    }

    foreach ($layers['ground'] as $row) {
        if (!is_string($row) || strlen($row) !== $width) {
            throw new UnexpectedValueException('De grondlaag heeft een ongeldige rijbreedte.');
        }
    }
    foreach ($layers['collision'] as $row) {
        if (count($row) !== $width || array_diff($row, [0, 1]) !== []) {
            throw new UnexpectedValueException('De collision-laag moet uit 0/1-rijen bestaan.');
        }
    }

    return $map;
}

function getOverworldTileLegend(): array
{
    static $legend = null;
    if ($legend !== null) {
        return $legend;
    }

    $json = file_get_contents(__DIR__ . '/../data/tileset_legend.json');
    if ($json === false) {
        throw new RuntimeException('De tileset-legenda kon niet worden gelezen.');
    }

    $legend = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    return $legend;
}

function getOverworldTrainerRoster(): array
{
    return [
        ['id' => 'mila', 'name' => 'Mila', 'role' => 'Boswachter', 'shirt' => '#d95b52', 'hair' => '#56392d'],
        ['id' => 'daan', 'name' => 'Daan', 'role' => 'Ranger', 'shirt' => '#467fb2', 'hair' => '#3d3027'],
        ['id' => 'noor', 'name' => 'Noor', 'role' => 'Verkenner', 'shirt' => '#a15aaf', 'hair' => '#342b36'],
        ['id' => 'sem', 'name' => 'Sem', 'role' => 'Trainer', 'shirt' => '#d69c36', 'hair' => '#49372b'],
        ['id' => 'fay', 'name' => 'Fay', 'role' => 'Wandelaar', 'shirt' => '#4b9b70', 'hair' => '#49362b']
    ];
}

function getOverworldTrainerSlots(): array
{
    return [
        ['x' => 12, 'y' => 18],
        ['x' => 22, 'y' => 12],
        ['x' => 35, 'y' => 18],
        ['x' => 43, 'y' => 9]
    ];
}

function getVisibleOverworldTrainers(array $adventure): array
{
    $roster = getOverworldTrainerRoster();
    $slots = getOverworldTrainerSlots();
    $count = count($roster);
    $rotation = (int)($adventure['rotation'] ?? 0);
    $trainers = [];

    foreach ($slots as $index => $slot) {
        $rosterIndex = ($index + $rotation) % $count;
        $positionIndex = ($index + $rotation) % count($slots);
        $trainers[] = $roster[$rosterIndex] + [
            'slot' => $index,
            'x' => $slots[$positionIndex]['x'],
            'y' => $slots[$positionIndex]['y'],
            'facing' => ['down', 'left', 'up', 'right'][($index + $rotation) % 4]
        ];
    }

    return $trainers;
}

function chooseAdventurePokemon(array &$adventure): array
{
    $pokemon = getFallbackPokemon();
    $lastId = $adventure['lastPokemonId'] ?? null;
    $choices = array_values(array_filter(
        $pokemon,
        static fn(array $entry): bool => $entry['id'] !== $lastId
    ));
    $selected = $choices[array_rand($choices)];
    $adventure['lastPokemonId'] = $selected['id'];

    return $selected;
}

function createAdventureOpponent(array $pokemon, string $kind, ?array $trainer = null): array
{
    $opponent = createBattleMonster($pokemon);
    $opponent['encounterKind'] = $kind;
    $opponent['trainerName'] = $trainer === null
        ? 'Wilde ontmoeting'
        : $trainer['name'] . ' · ' . $trainer['role'];

    return $opponent;
}

function storeOverworldBattleResult(array &$adventure, array $game): void
{
    $battleMembers = array_merge([$game['player']], $game['reserve'] ?? []);
    foreach ($battleMembers as $member) {
        foreach ($adventure['team'] as &$pokemon) {
            if ($pokemon['id'] === (int)$member['pokemon_id']) {
                $pokemon['currentHp'] = max(0, min((int)$member['max_hp'], (int)$member['hp']));
                break;
            }
        }
        unset($pokemon);
    }

    $adventure['lastResult'] = $game['winner'];
    $adventure['pendingBattle'] = null;
    $adventure['rotation']++;
}
