<?php
session_start();
require_once __DIR__ . '/src/pokemon.php';
require_once __DIR__ . '/src/overworld.php';

if (!isset($_SESSION['adventure'])) {
    header('Location: index.php');
    exit;
}
if (isset($_SESSION['game'])) {
    header('Location: index.php');
    exit;
}

$adventure = $_SESSION['adventure'];
$team = array_map(static fn(array $pokemon): array => [
    'id' => $pokemon['id'],
    'name' => $pokemon['name'],
    'hp' => (int)$pokemon['currentHp'],
    'maxHp' => (int)$pokemon['stats']['hp']
], $adventure['team']);
$worldState = [
    'map' => getOverworldTileMap(),
    'legend' => getOverworldTileLegend(),
    'player' => $adventure['player'],
    'trainers' => getVisibleOverworldTrainers($adventure),
    'team' => $team,
    'steps' => (int)$adventure['player']['steps'],
    'lastResult' => $adventure['lastResult'] ?? null,
    'pendingBattle' => is_array($adventure['pendingBattle'])
        ? [
            'kind' => $adventure['pendingBattle']['kind'],
            'pokemon' => ['name' => $adventure['pendingBattle']['pokemon']['name'], 'level' => 50],
            'trainer' => $adventure['pendingBattle']['trainer'],
            'slot' => $adventure['pendingBattle']['slot']
        ]
        : null
];
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Overworld — Monster Battle Academy</title>
<link rel="stylesheet" href="public/style.css">
<link rel="stylesheet" href="public/overworld.css">
<link rel="stylesheet" href="public/battle-layout.css">
</head>
<body class="overworld-page" data-view="overworld">
<main class="overworld-shell" id="overworld-view">
  <header class="overworld-header">
    <div><span class="overworld-eyebrow">Monster Battle Academy</span><h1>Route 01</h1><p>Verken het gebied en zoek trainers in het hoge gras.</p></div>
    <div class="overworld-level">LEVEL 50</div>
  </header>
  <section class="world-status" aria-live="polite">
    <span>STAPPEN <strong id="step-count"><?= (int)$worldState['steps'] ?></strong></span>
    <span id="world-message">Pijltjes / WASD om te lopen · E om een trainer aan te spreken</span>
  </section>
  <div class="canvas-frame">
    <canvas id="overworld-canvas" width="640" height="416" tabindex="0" aria-label="Pixel-art overworld. Gebruik pijltjestoetsen of WASD om te lopen."></canvas>
    <div class="battle-wipe" id="battle-wipe" aria-hidden="true"></div>
    <section class="retro-dialog" id="retro-dialog" role="dialog" aria-live="polite" aria-modal="false" hidden>
      <div class="dialog-speaker" id="dialog-speaker"></div>
      <p id="dialog-copy"></p>
      <div class="dialog-actions">
        <button type="button" id="dialog-cancel">Terug</button>
        <button type="button" id="dialog-confirm">Verder <span>▶</span></button>
      </div>
      <span class="dialog-hint">ENTER / SPATIE / KLIK</span>
    </section>
  </div>
  <section class="party-panel" aria-label="Jouw team">
    <h2>JOUW TEAM <span>HP blijft bewaard na gevechten</span></h2>
    <div class="party-strip" id="party-strip">
      <?php foreach ($team as $pokemon): ?>
        <div class="party-member" data-pokemon-id="<?= (int)$pokemon['id'] ?>">
          <strong><?= htmlspecialchars($pokemon['name'], ENT_QUOTES, 'UTF-8') ?></strong>
          <span class="party-hp"><i style="width:<?= (int)round($pokemon['hp'] / max(1, $pokemon['maxHp']) * 100) ?>%"></i></span>
          <small><?= (int)$pokemon['hp'] ?> / <?= (int)$pokemon['maxHp'] ?> HP</small>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
  <nav class="overworld-controls" aria-label="Loopbediening">
    <span>LOPEN</span>
    <div class="d-pad">
      <button type="button" data-direction="up" aria-label="Omhoog">▲</button>
      <button type="button" data-direction="left" aria-label="Links">◀</button>
      <button type="button" data-direction="down" aria-label="Omlaag">▼</button>
      <button type="button" data-direction="right" aria-label="Rechts">▶</button>
    </div>
    <span>ENTER / SPATIE = DIALOOG</span>
  </nav>
  <form method="post" action="index.php" class="leave-world-form">
    <button type="submit" name="action" value="leave_adventure">Avontuur afsluiten</button>
  </form>
</main>
<?php
$battleViewGame = null;
$battleViewId = 'overworld-battle-view';
$battleViewHidden = true;
require __DIR__ . '/src/battle-view.php';
?>
<script>
window.OVERWORLD_STATE = <?= json_encode($worldState, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="public/battle.js" defer></script>
<script src="public/overworld.js" defer></script>
<script src="public/scroll-position.js" defer></script>
</body>
</html>
