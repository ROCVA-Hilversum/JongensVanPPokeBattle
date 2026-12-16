<?php
$battleViewGame ??= $_SESSION['game'] ?? null;
$battleViewId ??= 'battle-view';
$battleViewHidden ??= false;
$battleViewFinished = $battleViewGame !== null && $battleViewGame['winner'] !== null;
$battleViewSource = $battleViewGame['source'] ?? 'direct';
$battleViewPlayer = $battleViewGame['player'] ?? [
    'name' => 'Jouw Pokémon',
    'hp' => 1,
    'max_hp' => 1,
    'pokemon_id' => 0
];
$battleViewOpponent = $battleViewGame['opponent'] ?? [
    'name' => 'Tegenstander',
    'hp' => 1,
    'max_hp' => 1,
    'pokemon_id' => 0
];
$battleViewTeam = array_merge([$battleViewPlayer], $battleViewGame['reserve'] ?? []);
$battleViewLog = $battleViewGame['log'] ?? [];
$battleViewStatus = $battleViewFinished
    ? ($battleViewGame['winner'] === 'player' ? 'Jij hebt gewonnen!' : 'De tegenstander heeft gewonnen.')
    : '';
?>
<main class="game-shell battle-shell" id="<?= htmlspecialchars($battleViewId, ENT_QUOTES, 'UTF-8') ?>"<?= $battleViewHidden ? ' hidden' : '' ?>>
  <header class="game-header">
    <div><span class="eyebrow">Monster Battle Academy</span><h1>Battle Arena</h1>
      <p>Level 50 · <?= htmlspecialchars((string)($battleViewOpponent['trainerName'] ?? 'eerste Pokémon uit jouw team'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="round-label"><?= $battleViewSource === 'overworld' ? 'OVERWORLD BATTLE' : 'TRAINER BATTLE' ?></div>
  </header>
  <div class="arena">
    <section class="fighter opponent" aria-label="Tegenstander">
      <div class="health-card">
        <strong id="opponent-name"><?= htmlspecialchars((string)$battleViewOpponent['name'], ENT_QUOTES, 'UTF-8') ?></strong>
        <div class="health-track"><div class="health-fill" id="opponent-hp-fill" style="width:<?= max(0, min(100, (int)($battleViewOpponent['hp'] / max(1, $battleViewOpponent['max_hp']) * 100))) ?>%"></div></div>
        <small id="opponent-hp-label"><?= (int)$battleViewOpponent['hp'] ?> / <?= (int)$battleViewOpponent['max_hp'] ?> HP</small>
      </div>
      <div class="pokemon-sprites">
        <?php if ((int)$battleViewOpponent['pokemon_id'] > 0): ?>
          <img class="monster-image" id="opponent-sprite" src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= (int)$battleViewOpponent['pokemon_id'] ?>.png" alt="<?= htmlspecialchars((string)$battleViewOpponent['name'], ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
          <img class="monster-image" id="opponent-sprite" alt="">
        <?php endif; ?>
      </div>
    </section>
    <section class="fighter player" aria-label="Jouw Pokémon">
      <div class="pokemon-sprites">
        <?php if ((int)$battleViewPlayer['pokemon_id'] > 0): ?>
          <img class="monster-image" id="player-sprite" src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/back/<?= (int)$battleViewPlayer['pokemon_id'] ?>.png" alt="<?= htmlspecialchars((string)$battleViewPlayer['name'], ENT_QUOTES, 'UTF-8') ?>">
        <?php else: ?>
          <img class="monster-image" id="player-sprite" alt="">
        <?php endif; ?>
      </div>
      <div class="health-card">
        <strong id="player-name"><?= htmlspecialchars((string)$battleViewPlayer['name'], ENT_QUOTES, 'UTF-8') ?></strong>
        <div class="health-track"><div class="health-fill" id="player-hp-fill" style="width:<?= max(0, min(100, (int)($battleViewPlayer['hp'] / max(1, $battleViewPlayer['max_hp']) * 100))) ?>%"></div></div>
        <small id="player-hp-label"><?= (int)$battleViewPlayer['hp'] ?> / <?= (int)$battleViewPlayer['max_hp'] ?> HP</small>
      </div>
    </section>
  </div>
  <section class="battle-team" aria-label="Jouw team">
    <strong>JOUW TEAM</strong>
    <div class="battle-team-list" id="battle-team-list">
      <?php foreach ($battleViewTeam as $index => $member): ?>
        <span class="battle-team-member<?= $index === 0 ? ' active' : '' ?>" data-team-id="<?= (int)$member['pokemon_id'] ?>">
          <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= (int)$member['pokemon_id'] ?>.png" alt="">
          <span><?= htmlspecialchars((string)$member['name'], ENT_QUOTES, 'UTF-8') ?><small><?= (int)$member['hp'] ?>/<?= (int)$member['max_hp'] ?> HP</small></span>
        </span>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="controls">
    <div class="battle-log" aria-live="polite">
      <strong>BATTLE LOG</strong>
      <div id="battle-log-entries">
        <?php foreach (array_slice($battleViewLog, -6) as $logMessage): ?>
          <p><?= htmlspecialchars((string)$logMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="actions" id="battle-actions">
      <button type="button" class="primary" data-battle-action="attack"<?= $battleViewFinished ? ' disabled' : '' ?>>⚡ Aanvallen</button>
      <button type="button" data-battle-action="switch"<?= $battleViewFinished ? ' disabled' : '' ?>>↔ Wisselen</button>
      <button type="button" class="primary" data-battle-action="return_overworld"<?= $battleViewSource !== 'overworld' || !$battleViewFinished ? ' hidden' : '' ?>>↩ Terug naar de overworld</button>
      <form method="post" class="reset-action"<?= $battleViewSource === 'overworld' ? ' hidden' : '' ?>>
        <button type="submit" name="action" value="reset">↻ Nieuw team</button>
      </form>
    </div>
  </section>
  <p class="hint" id="battle-result" aria-live="polite"><?= htmlspecialchars($battleViewStatus, ENT_QUOTES, 'UTF-8') ?></p>
</main>
