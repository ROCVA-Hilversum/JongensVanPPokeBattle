<?php
session_start();
require_once __DIR__ . '/src/game.php';
require_once __DIR__ . '/src/pokemon.php';
require_once __DIR__ . '/src/overworld.php';
require_once __DIR__ . '/src/battle-state.php';

$selectionError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if ($action === 'begin_adventure' || $action === 'start_battle') {
        $ids = json_decode(isset($_POST['team_ids']) ? (string)$_POST['team_ids'] : '', true);
        $team = is_array($ids) && count($ids) === 6
            ? getFallbackPokemonByIds($ids)
            : null;
        if ($team === null || count($team) !== 6) {
            $selectionError = 'Kies zes verschillende geldige Pokémon om de battle te starten.';
        } elseif ($action === 'begin_adventure') {
            foreach ($team as &$pokemon) {
                $pokemon['currentHp'] = $pokemon['stats']['hp'];
            }
            unset($pokemon);
            $_SESSION['adventure'] = [
                'team' => $team,
                'player' => ['x' => 6, 'y' => 17, 'direction' => 'down', 'steps' => 0],
                'rotation' => 0,
                'lastTrainerId' => null,
                'lastPokemonId' => null,
                'pendingBattle' => null,
                'lastResult' => null
            ];
            unset($_SESSION['game']);
            header('Location: overworld.php');
            exit;
        } else {
            startGame($team);
        }
    } elseif ($action === 'return_overworld'
        && isset($_SESSION['game'], $_SESSION['adventure'])
        && ($_SESSION['game']['source'] ?? 'direct') === 'overworld') {
        $game = $_SESSION['game'];
        if ($game['winner'] !== null) {
            storeOverworldBattleResult($_SESSION['adventure'], $game);
            unset($_SESSION['game']);
            header('Location: overworld.php?returned=1');
            exit;
        }
    } elseif ($action === 'leave_adventure') {
        unset($_SESSION['adventure'], $_SESSION['game']);
    } elseif (isset($_SESSION['game'])) {
        handleAction($_POST);
    }
}

$hasGame = isset($_SESSION['game']);
if (!$hasGame && isset($_SESSION['adventure'])) {
    header('Location: overworld.php');
    exit;
}

if ($hasGame) {
    $game = $_SESSION['game'];
    $player = $game['player'];
    $opponent = $game['opponent'];
    $isFinished = $game['winner'] !== null;
    $reserveTeam = array_values($game['reserve']);
    $battleState = getBattleViewState($game);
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
<link rel="stylesheet" href="public/overworld.css">
<link rel="stylesheet" href="public/battle-layout.css">
</head>
<body data-view="<?= $hasGame ? 'battle' : 'team-builder' ?>">
<?php if (!$hasGame): ?>
<main class="game-shell team-builder">
  <header class="game-header"><div><span class="eyebrow">Monster Battle Academy</span><h1>Stel je team samen</h1><p>Kies zes Pokémon voor je overworld-team.</p></div><div class="round-label">LEVEL 50</div></header>
  <section class="team-panel" aria-labelledby="team-heading">
    <div class="team-heading"><div><h2 id="team-heading">Jouw team</h2><p id="team-count" aria-live="polite">0/6 Pokémon geselecteerd</p></div>
      <form method="post" id="start-form">
        <input type="hidden" name="team_ids" id="team-ids">
        <div class="start-options">
          <button type="submit" name="action" value="begin_adventure" class="primary start-battle" id="start-battle" disabled>Start overworld</button>
          <button type="submit" name="action" value="start_battle" class="direct-battle" id="start-direct-battle" disabled>Direct naar Battle Arena</button>
        </div>
      </form>
    </div>
    <?php if ($selectionError !== ''): ?><p class="error-message" role="alert"><?= htmlspecialchars($selectionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <p class="team-help">Verplaats Pokémon met de pijltjes. De eerste keuze start als eerste in de battle.</p>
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
<?php
$battleViewGame = $game;
require __DIR__ . '/src/battle-view.php';
?>
<script>window.BATTLE_STATE = <?= json_encode($battleState, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;</script>
<script src="public/battle.js" defer></script>
<?php endif; ?>
<script src="public/scroll-position.js" defer></script>
</body>
</html>
