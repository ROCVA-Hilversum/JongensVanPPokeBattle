(() => {
  const pokemon = window.FALLBACK_POKEMON || [];
  const selectedIds = [];
  const grid = document.getElementById('pokemon-grid');
  const slots = document.getElementById('team-slots');
  const counter = document.getElementById('team-count');
  const startButton = document.getElementById('start-battle');
  const teamInput = document.getElementById('team-ids');
  const search = document.getElementById('pokemon-search');
  const typeFilter = document.getElementById('type-filter');
  const dialog = document.getElementById('pokemon-dialog');
  const detailContainer = document.getElementById('pokemon-details');
  const status = document.getElementById('catalog-status');
  const memoryCache = new Map();
  const inFlight = new Map();
  const cacheDuration = 30 * 24 * 60 * 60 * 1000;

  function titleCase(value) {
    return value.replace(/-/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[character]);
  }

  function cacheRead(key) {
    if (memoryCache.has(key)) return memoryCache.get(key);
    try {
      const saved = localStorage.getItem(key);
      if (!saved) return null;
      const entry = JSON.parse(saved);
      if (!entry || entry.expiresAt < Date.now()) {
        localStorage.removeItem(key);
        return null;
      }
      memoryCache.set(key, entry.value);
      return entry.value;
    } catch (error) {
      return null;
    }
  }

  function cacheWrite(key, value) {
    memoryCache.set(key, value);
    try {
      localStorage.setItem(key, JSON.stringify({ value, expiresAt: Date.now() + cacheDuration }));
    } catch (error) {
      // The in-memory cache still prevents duplicate requests when storage is unavailable.
    }
  }

  async function fetchCachedJson(url) {
    const key = `pokemon-api:${url}`;
    const cached = cacheRead(key);
    if (cached) return cached;
    if (inFlight.has(key)) return inFlight.get(key);

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 10000);
    const request = fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal })
      .then((response) => {
        if (!response.ok) throw new Error(`PokéAPI gaf HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        cacheWrite(key, data);
        return data;
      })
      .finally(() => {
        clearTimeout(timeout);
        inFlight.delete(key);
      });
    inFlight.set(key, request);
    return request;
  }

  function level50Stats(baseStats) {
    const stats = {};
    for (const [name, base] of Object.entries(baseStats)) {
      stats[name] = name === 'hp'
        ? Math.floor(((2 * base + 31) * 50) / 100) + 60
        : Math.floor(((2 * base + 31) * 50) / 100) + 5;
    }
    return stats;
  }

  function levelUpMoves(apiPokemon) {
    const available = new Map();
    apiPokemon.moves.forEach((entry) => {
      const learnLevels = entry.version_group_details
        .filter((detail) => detail.version_group.name === 'scarlet-violet'
          && detail.move_learn_method.name === 'level-up'
          && detail.level_learned_at <= 50)
        .map((detail) => detail.level_learned_at);
      if (learnLevels.length) {
        available.set(entry.move.name, Math.min(...learnLevels));
      }
    });
    return [...available.entries()]
      .sort((a, b) => a[1] - b[1] || a[0].localeCompare(b[0]))
      .map(([name]) => ({ name: titleCase(name), type: null, power: null, accuracy: null, pp: null }));
  }

  async function loadPokemonDetails(fallback) {
    const pokemonKey = `pokemon-detail:${fallback.id}`;
    const cached = cacheRead(pokemonKey);
    if (cached) return cached;
    if (inFlight.has(pokemonKey)) return inFlight.get(pokemonKey);

    const request = (async () => {
      const data = await fetchCachedJson(`https://pokeapi.co/api/v2/pokemon/${fallback.id}/`);
      const baseStats = {};
      data.stats.forEach((entry) => {
        const statName = {
          hp: 'hp', attack: 'attack', defense: 'defense',
          'special-attack': 'specialAttack', 'special-defense': 'specialDefense', speed: 'speed'
        }[entry.stat.name];
        if (statName) baseStats[statName] = entry.base_stat;
      });

      const moves = levelUpMoves(data);
      const detailedMoves = moves.slice(0, 4);
      await Promise.all(detailedMoves.map(async (move) => {
        const slug = move.name.toLowerCase().replace(/ /g, '-');
        try {
          const moveData = await fetchCachedJson(`https://pokeapi.co/api/v2/move/${slug}/`);
          move.type = titleCase(moveData.type.name);
          move.power = moveData.power;
          move.accuracy = moveData.accuracy;
          move.pp = moveData.pp;
        } catch (error) {
          // Keep the learned move name if optional move metadata cannot be loaded.
        }
      }));

      const detail = {
        id: fallback.id,
        name: titleCase(data.name),
        pokedexNumber: data.id,
        sprite: (data.sprites && data.sprites.other && data.sprites.other['official-artwork']
          && data.sprites.other['official-artwork'].front_default) || data.sprites.front_default || fallback.sprite,
        types: data.types.map((entry) => titleCase(entry.type.name)),
        level: 50,
        stats: level50Stats(baseStats),
        moves
      };
      cacheWrite(pokemonKey, detail);
      return detail;
    })().finally(() => inFlight.delete(pokemonKey));
    inFlight.set(pokemonKey, request);
    return request;
  }

  function renderCards() {
    const query = search.value.trim().toLowerCase();
    const selectedType = typeFilter.value;
    const filtered = pokemon.filter((entry) => entry.name.toLowerCase().includes(query)
      && (!selectedType || entry.types.includes(selectedType)));

    grid.innerHTML = filtered.map((entry) => {
      const selected = selectedIds.includes(entry.id);
      const disabled = !selected && selectedIds.length === 6;
      return `<article class="pokemon-card${selected ? ' selected' : ''}">
        <button type="button" class="card-select" data-select="${entry.id}"${disabled ? ' disabled' : ''} aria-pressed="${selected}">
          <img loading="lazy" src="${escapeHtml(entry.sprite)}" alt="">
          <span class="pokemon-card-name">${escapeHtml(entry.name)}</span>
          <span class="pokemon-types">${entry.types.map((type) => `<span class="type-badge type-${escapeHtml(type)}">${escapeHtml(titleCase(type))}</span>`).join('')}</span>
          <span class="pokemon-card-level">Lv. 50${selected ? ' · Geselecteerd' : ''}</span>
        </button>
        <button type="button" class="card-details" data-details="${entry.id}">Bekijk details</button>
      </article>`;
    }).join('');
    status.textContent = filtered.length === pokemon.length
      ? '40 Pokémon beschikbaar · level 50'
      : `${filtered.length} Pokémon gevonden`;
  }

  function renderTeam() {
    slots.innerHTML = '';
    for (let index = 0; index < 6; index++) {
      const id = selectedIds[index];
      const entry = pokemon.find((item) => item.id === id);
      const slot = document.createElement('li');
      slot.className = `team-slot${entry ? ' filled' : ''}`;
      if (!entry) {
        slot.innerHTML = `<span class="slot-number">${index + 1}</span><span class="slot-empty">Leeg slot</span>`;
      } else {
        slot.innerHTML = `<span class="slot-number">${index + 1}</span>
          <img src="${escapeHtml(entry.sprite)}" alt="">
          <span class="slot-name">${escapeHtml(entry.name)}</span>
          <span class="slot-actions">
            <button type="button" data-move="${index}" data-direction="-1" aria-label="${escapeHtml(entry.name)} omhoog"${index === 0 ? ' disabled' : ''}>↑</button>
            <button type="button" data-move="${index}" data-direction="1" aria-label="${escapeHtml(entry.name)} omlaag"${index === selectedIds.length - 1 ? ' disabled' : ''}>↓</button>
            <button type="button" data-remove="${index}" aria-label="${escapeHtml(entry.name)} verwijderen">×</button>
          </span>`;
      }
      slots.appendChild(slot);
    }
    counter.textContent = `${selectedIds.length}/6 Pokémon geselecteerd`;
    teamInput.value = JSON.stringify(selectedIds);
    startButton.disabled = selectedIds.length !== 6;
    renderCards();
  }

  function renderDetails(detail, notice) {
    const statNames = [
      ['HP', 'hp'], ['Attack', 'attack'], ['Defense', 'defense'],
      ['Special Attack', 'specialAttack'], ['Special Defense', 'specialDefense'], ['Speed', 'speed']
    ];
    const movesHtml = detail.moves.length
      ? `<ul class="move-list">${detail.moves.map((move) => `<li>
          <strong>${escapeHtml(move.name)}</strong>
          ${move.type ? `<span class="type-badge type-${escapeHtml(move.type.toLowerCase())}">${escapeHtml(move.type)}</span>` : ''}
          ${move.power !== null ? `<span>Power ${escapeHtml(move.power)}</span>` : ''}
          ${move.accuracy !== null ? `<span>Accuracy ${escapeHtml(move.accuracy)}%</span>` : ''}
          ${move.category ? `<span>${escapeHtml(titleCase(move.category))}</span>` : ''}
          ${move.pp !== null ? `<span>PP ${escapeHtml(move.pp)}</span>` : ''}
          ${move.effect ? `<span>${escapeHtml(move.effect)}</span>` : ''}
        </li>`).join('')}</ul>`
      : '<p>Geen level-up-aanvallen gevonden voor generatie IX op level 50.</p>';

    detailContainer.innerHTML = `
      ${notice ? `<p class="api-notice" role="status">${escapeHtml(notice)}</p>` : ''}
      <div class="detail-header">
        <img src="${escapeHtml(detail.sprite)}" alt="${escapeHtml(detail.name)}">
        <div><p class="eyebrow">#${String(detail.pokedexNumber).padStart(3, '0')} · LEVEL ${detail.level}</p>
          <h2 id="detail-name">${escapeHtml(detail.name)}</h2>
          <div class="pokemon-types">${detail.types.map((type) => `<span class="type-badge type-${escapeHtml(type.toLowerCase())}">${escapeHtml(titleCase(type.toLowerCase()))}</span>`).join('')}</div>
        </div>
      </div>
      <h3>Stats op level 50</h3>
      <dl class="stats-grid">${statNames.map(([label, key]) => `<div><dt>${label}</dt><dd>${escapeHtml(detail.stats[key])}</dd></div>`).join('')}</dl>
      <h3>Level-up moves · generatie IX</h3>${movesHtml}`;
  }

  function openDetails(entry) {
    renderDetails(entry, 'Lokale gegevens; ophalen van PokéAPI…');
    dialog.showModal();
    loadPokemonDetails(entry).then((detail) => {
      if (dialog.open) renderDetails(detail, '');
    }).catch(() => {
      if (dialog.open) renderDetails(entry, 'PokéAPI is niet bereikbaar. De ingebouwde Pokémon-gegevens zijn beschikbaar.');
      status.textContent = 'PokéAPI niet bereikbaar · ingebouwde gegevens actief';
    });
  }

  const types = [...new Set(pokemon.flatMap((entry) => entry.types))].sort();
  types.forEach((type) => {
    const option = document.createElement('option');
    option.value = type;
    option.textContent = titleCase(type);
    typeFilter.appendChild(option);
  });

  grid.addEventListener('click', (event) => {
    const detailsButton = event.target.closest('[data-details]');
    if (detailsButton) {
      const entry = pokemon.find((item) => item.id === Number(detailsButton.dataset.details));
      if (entry) openDetails(entry);
      return;
    }
    const selectButton = event.target.closest('[data-select]');
    if (!selectButton || selectButton.disabled) return;
    const id = Number(selectButton.dataset.select);
    const currentIndex = selectedIds.indexOf(id);
    if (currentIndex >= 0) selectedIds.splice(currentIndex, 1);
    else if (selectedIds.length < 6) selectedIds.push(id);
    renderTeam();
  });

  slots.addEventListener('click', (event) => {
    const removeButton = event.target.closest('[data-remove]');
    if (removeButton) {
      selectedIds.splice(Number(removeButton.dataset.remove), 1);
      renderTeam();
      return;
    }
    const moveButton = event.target.closest('[data-move]');
    if (moveButton) {
      const index = Number(moveButton.dataset.move);
      const target = index + Number(moveButton.dataset.direction);
      if (target >= 0 && target < selectedIds.length) {
        [selectedIds[index], selectedIds[target]] = [selectedIds[target], selectedIds[index]];
        renderTeam();
      }
    }
  });

  search.addEventListener('input', renderCards);
  typeFilter.addEventListener('change', renderCards);
  document.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
  document.getElementById('start-form').addEventListener('submit', (event) => {
    if (selectedIds.length !== 6 || new Set(selectedIds).size !== 6) event.preventDefault();
    teamInput.value = JSON.stringify(selectedIds);
  });

  renderTeam();
})();
