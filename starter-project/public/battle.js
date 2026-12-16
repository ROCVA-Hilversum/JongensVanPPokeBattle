(() => {
  const root = document.getElementById('battle-view') || document.getElementById('overworld-battle-view');
  if (!root) return;

  const byId = (id) => root.querySelector(`#${id}`);
  const playerName = byId('player-name');
  const opponentName = byId('opponent-name');
  const playerHp = byId('player-hp-label');
  const opponentHp = byId('opponent-hp-label');
  const playerFill = byId('player-hp-fill');
  const opponentFill = byId('opponent-hp-fill');
  const playerSprite = byId('player-sprite');
  const opponentSprite = byId('opponent-sprite');
  const teamList = byId('battle-team-list');
  const logEntries = byId('battle-log-entries');
  const result = byId('battle-result');
  const attackButton = root.querySelector('[data-battle-action="attack"]');
  const switchButton = root.querySelector('[data-battle-action="switch"]');
  const returnButton = root.querySelector('[data-battle-action="return_overworld"]');
  const resetForm = root.querySelector('.reset-action');
  const trainerLabel = root.querySelector('.game-header p');
  let busy = false;
  let currentState = null;

  function setHealth(label, bar, monster) {
    label.textContent = `${monster.hp} / ${monster.maxHp} HP`;
    bar.style.width = `${Math.max(0, Math.min(100, monster.hp / Math.max(1, monster.maxHp) * 100))}%`;
  }

  function updateTeam(team) {
    teamList.replaceChildren();
    team.forEach((monster, index) => {
      const member = document.createElement('span');
      member.className = `battle-team-member${index === 0 ? ' active' : ''}`;
      member.dataset.teamId = monster.pokemonId;

      const sprite = document.createElement('img');
      sprite.src = `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/${monster.pokemonId}.png`;
      sprite.alt = '';

      const copy = document.createElement('span');
      copy.append(document.createTextNode(monster.name));
      const hp = document.createElement('small');
      hp.textContent = `${monster.hp}/${monster.maxHp} HP`;
      copy.append(hp);
      member.append(sprite, copy);
      teamList.append(member);
    });
  }

  function updateLog(lines) {
    logEntries.replaceChildren();
    lines.forEach((line) => {
      const entry = document.createElement('p');
      entry.textContent = line;
      logEntries.append(entry);
    });
    logEntries.scrollTop = logEntries.scrollHeight;
  }

  function renderBattleView(state) {
    currentState = state;
    root.dataset.source = state.source;
    playerName.textContent = state.player.name;
    opponentName.textContent = state.opponent.name;
    setHealth(playerHp, playerFill, state.player);
    setHealth(opponentHp, opponentFill, state.opponent);
    playerSprite.src = `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/back/${state.player.pokemonId}.png`;
    playerSprite.alt = state.player.name;
    opponentSprite.src = `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/${state.opponent.pokemonId}.png`;
    opponentSprite.alt = state.opponent.name;
    trainerLabel.textContent = `Level 50 · ${state.trainerName || 'eerste Pokémon uit jouw team'}`;
    updateTeam(state.team);
    updateLog(state.log);

    const finished = state.winner !== null;
    attackButton.disabled = finished || busy;
    switchButton.disabled = finished || busy || !state.canSwitch;
    returnButton.hidden = state.source !== 'overworld' || !finished;
    if (resetForm) resetForm.hidden = state.source === 'overworld';
    result.textContent = finished
      ? state.winner === 'player' ? 'Jij hebt gewonnen!' : 'De tegenstander heeft gewonnen.'
      : '';
  }

  async function sendAction(action) {
    if (busy) return;
    busy = true;
    attackButton.disabled = true;
    switchButton.disabled = true;
    result.textContent = 'Bezig…';

    try {
      const response = await fetch('battle-api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ action })
      });
      const payload = await response.json();
      if (!response.ok) throw new Error(payload.error || 'De battle-actie is mislukt.');

      if (payload.view === 'overworld') {
        window.dispatchEvent(new CustomEvent('battle-return-overworld'));
        return;
      }

      renderBattleView(payload.state);
    } catch (error) {
      result.textContent = error.message;
    } finally {
      busy = false;
      if (currentState) {
        const finished = currentState.winner !== null;
        attackButton.disabled = finished;
        switchButton.disabled = finished || !currentState.canSwitch;
      }
    }
  }

  root.addEventListener('click', (event) => {
    const button = event.target.closest('[data-battle-action]');
    if (!button || !root.contains(button) || button.disabled || button.hidden) return;
    event.preventDefault();
    sendAction(button.dataset.battleAction);
  });

  window.renderBattleView = renderBattleView;
  if (window.BATTLE_STATE) renderBattleView(window.BATTLE_STATE);
})();
