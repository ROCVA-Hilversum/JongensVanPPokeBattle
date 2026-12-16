<?php
session_start();
require_once __DIR__ . '/src/game.php';
require_once __DIR__ . '/src/pokemon.php';

$selectionError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if ($action === 'start_battle') {
        $ids = json_decode(isset($_POST['team_ids']) ? (string)$_POST['team_ids'] : '', true);
        $team = is_array($ids) && count($ids) === 6
            ? getFallbackPokemonByIds($ids)
            : null;
        if ($team === null || count($team) !== 6) {
            $selectionError = 'Kies zes verschillende geldige Pokémon om de battle te starten.';
        } else {
            startGame($team);
        }
    } elseif (isset($_SESSION['game'])) {
        handleAction($_POST);
    }
}

$hasGame = isset($_SESSION['game']);
if ($hasGame) {
    $game = $_SESSION['game'];
    $player = $game['player'];
    $opponent = $game['opponent'];
    $isFinished = $game['winner'] !== null;
    $reserveTeam = array_values($game['reserve']);
} else {
    $fallbackPokemon = getFallbackPokemon();
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $hasGame ? 'Battle Arena' : 'Team Builder' ?> — Monster Battle Academy</title>
<link rel="stylesheet" href="public/style.css">
</head>
<body>
<?php if (!$hasGame): ?>
<main class="game-shell team-builder">
  <header class="game-header"><div><span class="eyebrow">Monster Battle Academy</span><h1>Stel je team samen</h1><p>Kies zes Pokémon. Je eerste keuze start de battle.</p></div><div class="round-label">LEVEL 50</div></header>
  <section class="team-panel" aria-labelledby="team-heading">
    <div class="team-heading"><div><h2 id="team-heading">Jouw team</h2><p id="team-count" aria-live="polite">0/6 Pokémon geselecteerd</p></div>
      <form method="post" id="start-form">
        <input type="hidden" name="action" value="start_battle">
        <input type="hidden" name="team_ids" id="team-ids">
        <button type="submit" class="primary start-battle" id="start-battle" disabled>Start Battle</button>
      </form>
    </div>
    <?php if ($selectionError !== ''): ?><p class="error-message" role="alert"><?= htmlspecialchars($selectionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <p class="team-help">Verplaats Pokémon met de pijltjes. De eerste Pokémon wordt als eerste ingezet.</p>
    <ol class="team-slots" id="team-slots" aria-label="Geselecteerde Pokémon"></ol>
  </section>
  <section class="catalog-panel" aria-labelledby="catalog-heading">
    <div class="catalog-heading"><div><h2 id="catalog-heading">Beschikbare Pokémon</h2><p id="catalog-status" aria-live="polite">40 Pokémon beschikbaar · level 50</p></div>
      <div class="catalog-filters">
        <label class="sr-only" for="pokemon-search">Zoek Pokémon</label>
        <input type="search" id="pokemon-search" placeholder="Zoek op naam…">
        <label class="sr-only" for="type-filter">Filter op type</label>
        <select id="type-filter"><option value="">Alle types</option></select>
      </div>
    </div>
    <div class="pokemon-grid" id="pokemon-grid"></div>
  </section>
  <dialog class="pokemon-dialog" id="pokemon-dialog" aria-labelledby="detail-name">
    <button class="dialog-close" type="button" aria-label="Sluiten">×</button>
    <div id="pokemon-details"></div>
  </dialog>
</main>
<script>window.FALLBACK_POKEMON = <?= json_encode($fallbackPokemon, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="public/team-builder.js" defer></script>
<?php else: ?>
<main class="game-shell">
  <header class="game-header"><div><span class="eyebrow">Monster Battle Academy</span><h1>Battle Arena</h1><p>Level 50 · eerste Pokémon uit jouw team</p></div><div class="round-label">TRAINER BATTLE</div></header>
  <div class="arena">
    <section class="fighter opponent" aria-label="Tegenstander">
      <div class="health-card"><strong><?= htmlspecialchars((string)$opponent['name'], ENT_QUOTES, 'UTF-8') ?></strong><div class="health-track"><div class="health-fill" style="width:<?= max(0,min(100,(int)($opponent['hp'] / max(1,$opponent['max_hp']) * 100))) ?>%"></div></div><small><?= (int)$opponent['hp'] ?> / <?= (int)$opponent['max_hp'] ?> HP</small></div>
      <div class="pokemon-sprites">
        <img class="monster-image" src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= isset($opponent['pokemon_id']) ? (int)$opponent['pokemon_id'] : 26 ?>.png" alt="<?= htmlspecialchars((string)$opponent['name'], ENT_QUOTES, 'UTF-8') ?>">
      </div>
    </section>
    <section class="fighter player" aria-label="Jouw Pokémon">
      <div class="pokemon-sprites">
        <img class="monster-image" src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/back/<?= isset($player['pokemon_id']) ? (int)$player['pokemon_id'] : 5 ?>.png" alt="<?= htmlspecialchars((string)$player['name'], ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div class="health-card"><strong><?= htmlspecialchars((string)$player['name'], ENT_QUOTES, 'UTF-8') ?></strong><div class="health-track"><div class="health-fill" style="width:<?= max(0,min(100,(int)($player['hp'] / max(1,$player['max_hp']) * 100))) ?>%"></div></div><small><?= (int)$player['hp'] ?> / <?= (int)$player['max_hp'] ?> HP</small></div>
    </section>
  </div>
  <section class="battle-team" aria-label="Jouw team">
    <strong>JOUW TEAM</strong>
    <div class="battle-team-list">
      <span class="battle-team-member active"><img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= (int)$player['pokemon_id'] ?>.png" alt=""><span><?= htmlspecialchars((string)$player['name'], ENT_QUOTES, 'UTF-8') ?><small><?= (int)$player['hp'] ?>/<?= (int)$player['max_hp'] ?> HP</small></span></span>
      <?php foreach ($reserveTeam as $reserve): ?>
        <span class="battle-team-member"><img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= (int)$reserve['pokemon_id'] ?>.png" alt=""><span><?= htmlspecialchars((string)$reserve['name'], ENT_QUOTES, 'UTF-8') ?><small><?= (int)$reserve['hp'] ?>/<?= (int)$reserve['max_hp'] ?> HP</small></span></span>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="controls"><div class="battle-log" aria-live="polite"><strong>BATTLE LOG</strong>
    <?php foreach (array_slice($game['log'], -4) as $logMessage): ?>
      <p><?= htmlspecialchars((string)$logMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
  </div>
  <form class="actions" method="post">
    <input type="hidden" name="action" value="attack">
    <?php foreach ($player['moves'] as $index => $move): ?>
      <button type="submit" name="move_index" value="<?= (int)$index ?>" class="primary move-button"<?= $isFinished ? ' disabled' : '' ?>>
        <?= htmlspecialchars((string)$move['name'], ENT_QUOTES, 'UTF-8') ?>
        <small><?= htmlspecialchars((string)$move['type'], ENT_QUOTES, 'UTF-8') ?> · <?= $move['power'] === null ? 'Status' : 'Power ' . (int)$move['power'] ?></small>
      </button>
    <?php endforeach; ?>
    <button type="submit" name="action" value="switch"<?= $isFinished ? ' disabled' : '' ?>>↔ Wisselen</button>
    <button type="submit" name="action" value="reset">↻ Nieuw team</button>
  </form></section>
  <?php if ($isFinished): ?>
    <p class="hint">Het gevecht is afgelopen: <?= $game['winner'] === 'player' ? 'jij hebt gewonnen!' : 'de tegenstander heeft gewonnen.' ?> Stel een nieuw team samen om opnieuw te spelen.</p>
  <?php else: ?>
    <p class="hint">Kies een move; type-effectiviteit beïnvloedt de schade. Wisselen stuurt de volgende beschikbare team-Pokémon in.</p>
  <?php endif; ?>
</main>
<?php endif; ?>
</body>
</html>
