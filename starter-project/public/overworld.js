(() => {
  const state = window.OVERWORLD_STATE;
  const mapData = state.map;
  const mapLayers = mapData.layers;
  const legend = state.legend;
  const canvas = document.getElementById('overworld-canvas');
  const context = canvas.getContext('2d');
  const tileSize = mapData.tileSize;
  const mapWidth = mapData.width;
  const mapHeight = mapData.height;
  const player = { ...state.player };
  let trainers = state.trainers;
  let tilesetImage = null;
  let tilesetReady = false;
  let moving = null;
  let busy = false;
  let heldDirection = null;
  let dialog = null;
  let alertSlot = null;
  let grassRipple = null;
  let leaves = [];
  let camera = { x: 0, y: 0 };
  const message = document.getElementById('world-message');
  const stepCount = document.getElementById('step-count');
  const dialogBox = document.getElementById('retro-dialog');
  const dialogSpeaker = document.getElementById('dialog-speaker');
  const dialogCopy = document.getElementById('dialog-copy');
  const dialogConfirm = document.getElementById('dialog-confirm');
  const dialogCancel = document.getElementById('dialog-cancel');
  const wipe = document.getElementById('battle-wipe');
  const partyStrip = document.getElementById('party-strip');
  const overworldView = document.getElementById('overworld-view');
  const battleView = document.getElementById('overworld-battle-view');

  context.imageSmoothingEnabled = false;

  const directionVectors = {
    up: [0, -1],
    down: [0, 1],
    left: [-1, 0],
    right: [1, 0]
  };
  const keyDirections = {
    ArrowUp: 'up', w: 'up', W: 'up',
    ArrowDown: 'down', s: 'down', S: 'down',
    ArrowLeft: 'left', a: 'left', A: 'left',
    ArrowRight: 'right', d: 'right', D: 'right'
  };

  function api(action, values = {}) {
    return fetch('overworld-api.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ action, ...values })
    }).then(async (response) => {
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'De overworld-aanvraag is mislukt.');
      return data;
    });
  }

  function currentPosition() {
    if (!moving) return { x: player.x, y: player.y };
    const progress = Math.min(1, (performance.now() - moving.startedAt) / moving.duration);
    return {
      x: moving.fromX + (moving.toX - moving.fromX) * progress,
      y: moving.fromY + (moving.toY - moving.fromY) * progress
    };
  }

  function terrainAt(x, y) {
    if (x < 0 || y < 0 || x >= mapWidth || y >= mapHeight) return 'c';
    return mapLayers.ground[y][x];
  }

  function isBlockedAt(x, y) {
    if (x < 0 || y < 0 || x >= mapWidth || y >= mapHeight) return true;
    return mapLayers.collision[y][x] === 1;
  }

  function canWalk(x, y) {
    if (isBlockedAt(x, y)) return false;
    return !trainers.some((trainer) => trainer.x === x && trainer.y === y);
  }

  function pixelRect(x, y, width, height, color) {
    context.fillStyle = color;
    context.fillRect(Math.round(x), Math.round(y), width, height);
  }

  function drawGround(x, y, worldX, worldY) {
    pixelRect(x, y, tileSize, tileSize, '#6da563');
    const seed = (worldX * 17 + worldY * 31) % 13;
    pixelRect(x + 2 + seed % 8, y + 3 + seed % 7, 2, 1, '#99c978');
    pixelRect(x + 10 - seed % 5, y + 11 - seed % 6, 2, 1, '#5d8f58');
  }

  function drawPath(x, y, worldX, worldY) {
    pixelRect(x, y, tileSize, tileSize, '#d2ba7c');
    const seed = (worldX * 9 + worldY * 23) % 11;
    pixelRect(x + 3 + seed % 7, y + 4 + seed % 8, 2, 1, '#aa8c58');
    pixelRect(x + 9 - seed % 4, y + 10 - seed % 5, 2, 1, '#ecdbab');
    if (terrainAt(worldX, worldY - 1) !== 'p') pixelRect(x, y, 16, 1, '#789e5e');
    if (terrainAt(worldX, worldY + 1) !== 'p') pixelRect(x, y + 15, 16, 1, '#789e5e');
    if (terrainAt(worldX - 1, worldY) !== 'p') pixelRect(x, y, 1, 16, '#789e5e');
    if (terrainAt(worldX + 1, worldY) !== 'p') pixelRect(x + 15, y, 1, 16, '#789e5e');
  }

  function drawTallGrass(x, y, worldX, worldY, time) {
    pixelRect(x, y, tileSize, tileSize, '#5c9454');
    const seed = Math.abs((worldX * 13 + worldY * 7) % 4);
    pixelRect(x + seed, y + 2, 2, 13, '#477e4a');
    pixelRect(x + 3 + seed, y + 5, 2, 11, '#6aa052');
    pixelRect(x + 7 + seed, y + 1, 2, 15, '#477e4a');
    pixelRect(x + 11 - seed, y + 4, 2, 12, '#6aa052');
    const sway = Math.sin(time / 95 + worldX * 1.7 + worldY) > 0 ? 1 : -1;
    for (let blade = 0; blade < 4; blade++) {
      const bx = x + 1 + blade * 4 + seed;
      pixelRect(bx + sway, y + 2 + (blade % 2), 2, 6, '#91bd57');
      pixelRect(bx + sway * 2, y + 1 + (blade % 2), 1, 3, '#d3e67e');
    }

    if (grassRipple && grassRipple.x === worldX && grassRipple.y === worldY && grassRipple.until > time) {
      const offset = Math.sin(time / 18) * 2;
      pixelRect(x + 3 + offset, y + 5, 2, 2, '#fff0a3');
      pixelRect(x + 11 - offset, y + 8, 2, 2, '#d3ec85');
    }
  }

  function drawFlowers(x, y, worldX, worldY) {
    drawGround(x, y, worldX, worldY);
    const seed = Math.abs((worldX * 17 + worldY * 31) % 7);
    const colors = ['#f5d76e', '#f4f0d7', '#e98b84'];
    for (let index = 0; index < 3; index++) {
      const fx = x + 2 + ((seed + index * 4) % 12);
      const fy = y + 3 + ((seed * 2 + index * 5) % 10);
      pixelRect(fx, fy, 2, 2, colors[(seed + index) % colors.length]);
      pixelRect(fx, fy + 2, 1, 2, '#3f804b');
    }
  }

  function drawWater(x, y, worldX, worldY, time) {
    pixelRect(x, y, tileSize, tileSize, '#55a6c1');
    const shimmer = Math.floor(time / 180 + worldX + worldY) % 5;
    pixelRect(x + 2 + shimmer, y + 4, 4, 1, '#d1efe0');
    pixelRect(x + 8 - shimmer, y + 10, 4, 1, '#a6d9d1');
    for (const [dx, dy] of [[0, -1], [1, 0], [0, 1], [-1, 0]]) {
      if (terrainAt(worldX + dx, worldY + dy) !== 'w') {
        if (dx === 0) pixelRect(x + 1, y + (dy < 0 ? 0 : 14), 14, 1, '#d3d9a1');
        else pixelRect(x + (dx < 0 ? 0 : 14), y + 1, 1, 14, '#d3d9a1');
      }
    }
  }

  function drawCliff(x, y, worldX, worldY) {
    pixelRect(x, y, tileSize, tileSize, '#73776a');
    const seed = Math.abs((worldX * 7 + worldY * 11) % 5);
    pixelRect(x + 2 + seed, y + 4, 4, 2, '#a8a38a');
    pixelRect(x + 9 - seed, y + 9, 4, 2, '#5f665e');
    if (terrainAt(worldX, worldY + 1) !== 'c') pixelRect(x, y + 14, 16, 2, '#514f4b');
  }

  function drawDoor(x, y, tile) {
    pixelRect(x + 3, y + 1, 10, 14, '#64483a');
    pixelRect(x + 5, y + 3, 6, 12, tile === 'h' ? '#c45e4e' : '#47745a');
    pixelRect(x + 6, y + 4, 4, 4, '#d8e6bf');
    pixelRect(x + 6, y + 10, 4, 1, '#79543c');
    pixelRect(x + 10, y + 9, 1, 1, '#f3d16a');
  }

  function drawTile(worldX, worldY, screenX, screenY, time) {
    const tile = terrainAt(worldX, worldY);
    if (tile === 'p') drawPath(screenX, screenY, worldX, worldY);
    else if (tile === 'g') drawTallGrass(screenX, screenY, worldX, worldY, time);
    else if (tile === 'f') drawFlowers(screenX, screenY, worldX, worldY);
    else if (tile === 'w') drawWater(screenX, screenY, worldX, worldY, time);
    else if (tile === 'c') drawCliff(screenX, screenY, worldX, worldY);
    else drawGround(screenX, screenY, worldX, worldY);

    if (tile === 'h' || tile === 'd') drawDoor(screenX, screenY, tile);
  }

  function drawAtlasSprite(sprite, x, y) {
    if (!tilesetReady) return;
    const source = sprite.sourceRect;
    const columns = sprite.atlasColumns || 1;
    const rows = sprite.atlasRows || 1;
    const pitch = tileSize + legend.spacing;
    for (let row = 0; row < rows; row++) {
      for (let column = 0; column < columns; column++) {
        context.drawImage(
          tilesetImage,
          source.x + column * pitch, source.y + row * pitch, tileSize, tileSize,
          x + column * tileSize, y + row * tileSize, tileSize, tileSize
        );
      }
    }
  }

  function drawBuildingWall(object, x, y) {
    const isClinic = object.tile === 'clinic-wall';
    const trim = isClinic ? '#c35b50' : '#43886d';
    const wall = isClinic ? '#f2e4bc' : '#e8d6a5';
    pixelRect(x, y, 96, 48, '#66534a');
    pixelRect(x + 2, y + 2, 92, 45, wall);
    pixelRect(x + 2, y + 2, 92, 5, trim);
    pixelRect(x + 2, y + 44, 92, 3, isClinic ? '#7a9862' : '#6b8c5a');

    for (const windowX of [12, 68]) {
      pixelRect(x + windowX, y + 13, 16, 20, '#514f59');
      pixelRect(x + windowX + 2, y + 15, 12, 15, '#8fc4c1');
      pixelRect(x + windowX + 7, y + 15, 2, 15, '#e6e1c0');
      pixelRect(x + windowX + 2, y + 21, 12, 2, '#e6e1c0');
      pixelRect(x + windowX - 2, y + 11, 20, 2, trim);
    }

    pixelRect(x + 40, y + 17, 16, 31, '#59433a');
    pixelRect(x + 43, y + 20, 10, 25, isClinic ? '#d2705c' : '#58876a');
    pixelRect(x + 45, y + 22, 6, 8, '#b8d8c6');
    pixelRect(x + 52, y + 35, 1, 1, '#f4d36d');
  }

  function drawSign(x, y) {
    pixelRect(x + 7, y + 11, 3, 13, '#75543e');
    pixelRect(x + 1, y + 2, 14, 10, '#76523a');
    pixelRect(x + 2, y + 3, 12, 7, '#f1d98c');
    pixelRect(x + 4, y + 5, 8, 1, '#5d7551');
    pixelRect(x + 4, y + 7, 6, 1, '#5d7551');
  }

  function drawMapObjects(objects) {
    objects.forEach((object) => {
      const sprite = legend.sprites[object.tile];
      if (!sprite) throw new Error(`Onbekende tileset-sprite: ${object.tile}`);
      const x = object.x * tileSize - camera.x;
      const y = object.y * tileSize - camera.y;
      const width = sprite.drawWidth || tileSize;
      const height = sprite.drawHeight || tileSize;
      if (x + width < 0 || y + height < 0 || x > canvas.width || y > canvas.height) return;

      if (sprite.renderer === 'atlas') drawAtlasSprite(sprite, x, y);
      else if (sprite.renderer === 'buildingWall') drawBuildingWall(object, x, y);
      else if (sprite.renderer === 'sign') drawSign(x, y - 8);
      else throw new Error(`Onbekende renderer voor tileset-sprite: ${sprite.renderer}`);
    });
  }

  function playerSprite(direction, frame) {
    const sprites = {
      down: [
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HSESSESH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '...PPPPPP...', '..PPPPPPPP..', '..BB....BB..'],
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HSESSESH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '..PPPPPPPP..', '...PPPPPP...', '.BBB....BBB.']
      ],
      up: [
        ['....CCCC....', '...CCCCCC...', '..CCHHHHCC..', '..CHHHHHHC..', '..CCHHHHCC..', '...HHHHHH...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '...PPPPPP...', '..PPPPPPPP..', '..BB....BB..'],
        ['....CCCC....', '...CCCCCC...', '..CCHHHHCC..', '..CHHHHHHC..', '..CCHHHHCC..', '...HHHHHH...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '..PPPPPPPP..', '...PPPPPP...', '.BBB....BBB.']
      ],
      left: [
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HSESSSHH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '...PPPPPP...', '..PPPPPPPP..', '..BB....BB..'],
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HSESSSHH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '..PPPPPPPP..', '...PPPPPP...', '.BBB....BBB.']
      ],
      right: [
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HHSSSESH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '...PPPPPP...', '..PPPPPPPP..', '..BB....BB..'],
        ['....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HHSSSESH..', '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.', '.TTTTTTTTTT.', '..PPPPPPPP..', '...PPPPPP...', '.BBB....BBB.']
      ]
    };
    return sprites[direction][frame];
  }

  function drawPixelSprite(matrix, x, y, palette, pixelSize = 1) {
    matrix.forEach((row, rowIndex) => {
      [...row].forEach((pixel, columnIndex) => {
        if (palette[pixel]) {
          pixelRect(
            x + columnIndex * pixelSize,
            y + rowIndex * pixelSize,
            Math.ceil(pixelSize),
            Math.ceil(pixelSize),
            palette[pixel]
          );
        }
      });
    });
  }

  function drawPlayer(position, time) {
    const bob = moving ? (Math.floor(time / 55) % 2) : 0;
    const x = position.x * tileSize - camera.x + 2;
    const y = position.y * tileSize - camera.y + 1 - bob;
    pixelRect(x + 1, y + 14, 12, 2, '#355341');
    drawPixelSprite(playerSprite(player.direction, bob), x, y, {
      H: '#483b35', C: '#e6bf59', S: '#e6b28b', E: '#252b33',
      T: '#437ca1', P: '#394b76', B: '#493b39'
    }, 1);
  }

  function drawTrainer(trainer, position, time) {
    const x = position.x * tileSize - camera.x + 2;
    const y = position.y * tileSize - camera.y + 1 + (Math.floor(time / 330) % 2);
    pixelRect(x + 1, y + 14, 12, 2, '#355341');
    const face = {
      down: '..HSESSESH..',
      up: '..HHSSSSHH..',
      left: '..HSESSSHH..',
      right: '..HHSSSESH..'
    }[trainer.facing] || '..HSESSESH..';
    drawPixelSprite([
      '....HHHH....', '...HHHHHH...', '..HHSSSSHH..', '..HSESSESH..',
      '..HHSSSSHH..', '...SSSSSS...', '..TTTTTTTT..', '.TTTTTTTTTT.',
      '.TTTTTTTTTT.', '...PPPPPP...', '..PPPPPPPP..', '..BB....BB..'
    ].map((row, index) => index === 3 ? face : row), x, y, {
      H: trainer.hair || '#40352f',
      S: '#e5b28a',
      E: '#252b33',
      T: trainer.shirt || '#c25f57',
      P: '#394b76',
      B: '#493b39'
    }, 1);

    if (alertSlot === trainer.slot) {
      pixelRect(x + 4, y - 11, 8, 10, '#fff8df');
      pixelRect(x + 5, y - 10, 6, 7, '#e34e48');
      pixelRect(x + 7, y - 2, 3, 2, '#e34e48');
      pixelRect(x + 6, y + 2, 4, 2, '#fff8df');
    }
  }

  function drawLeaves(time) {
    leaves = leaves.filter((leaf) => leaf.until > time);
    leaves.forEach((leaf) => {
      const progress = (time - leaf.startedAt) / (leaf.until - leaf.startedAt);
      pixelRect(leaf.x - camera.x + leaf.vx * progress, leaf.y - camera.y + leaf.vy * progress, 2, 2, '#f3e789');
    });
  }

  function draw(time) {
    context.clearRect(0, 0, canvas.width, canvas.height);
    const position = currentPosition();
    const targetX = position.x * tileSize + tileSize / 2 - canvas.width / 2;
    const targetY = position.y * tileSize + tileSize / 2 - canvas.height / 2;
    camera.x += (targetX - camera.x) * .14;
    camera.y += (targetY - camera.y) * .14;
    camera.x = Math.max(0, Math.min(mapWidth * tileSize - canvas.width, camera.x));
    camera.y = Math.max(0, Math.min(mapHeight * tileSize - canvas.height, camera.y));

    const firstX = Math.floor(camera.x / tileSize);
    const firstY = Math.floor(camera.y / tileSize);
    const offsetX = -Math.floor(camera.x % tileSize);
    const offsetY = -Math.floor(camera.y % tileSize);
    for (let row = 0; row <= Math.ceil(canvas.height / tileSize); row++) {
      for (let column = 0; column <= Math.ceil(canvas.width / tileSize); column++) {
        const worldX = firstX + column;
        const worldY = firstY + row;
        drawTile(worldX, worldY, offsetX + column * tileSize, offsetY + row * tileSize, time);
      }
    }

    drawMapObjects(mapLayers.environment);
    trainers.forEach((trainer) => drawTrainer(trainer, trainer, time));
    drawPlayer(position, time);
    drawMapObjects(mapLayers.overhead);
    drawLeaves(time);
    if (moving && time - moving.startedAt >= moving.duration) finishStep();
    requestAnimationFrame(draw);
  }

  function setMessage(text) {
    message.textContent = text;
  }

  function updateParty(team) {
    team.forEach((pokemon) => {
      const card = partyStrip.querySelector(`[data-pokemon-id="${pokemon.id}"]`);
      if (!card) return;
      const percent = pokemon.maxHp ? Math.max(0, Math.min(100, pokemon.hp / pokemon.maxHp * 100)) : 0;
      card.querySelector('.party-hp i').style.width = `${percent}%`;
      card.querySelector('small').textContent = `${pokemon.hp} / ${pokemon.maxHp} HP`;
      card.dataset.fainted = pokemon.hp <= 0 ? 'true' : 'false';
    });
  }

  function refreshState() {
    return fetch('overworld-api.php?state=1', { headers: { Accept: 'application/json' } })
      .then(async (response) => {
        const nextState = await response.json();
        if (!response.ok) throw new Error(nextState.error || 'De kaartstatus kon niet worden geladen.');
        trainers = nextState.trainers;
        Object.assign(player, nextState.player);
        stepCount.textContent = nextState.steps;
        updateParty(nextState.team);
        return nextState;
      });
  }

  function showDialog(speaker, text, encounter) {
    dialog = { speaker, text, encounter, visibleLength: 0 };
    dialogSpeaker.textContent = speaker;
    dialogCopy.textContent = '';
    dialogBox.hidden = false;
    dialogConfirm.focus();
    const typeText = () => {
      if (!dialog) return;
      dialog.visibleLength = Math.min(dialog.text.length, dialog.visibleLength + 2);
      dialogCopy.textContent = dialog.text.slice(0, dialog.visibleLength);
      if (dialog.visibleLength < dialog.text.length) window.setTimeout(typeText, 22);
    };
    typeText();
  }

  function closeDialog(cancelEncounter) {
    const activeDialog = dialog;
    dialog = null;
    dialogBox.hidden = true;
    alertSlot = null;
    if (cancelEncounter && activeDialog) {
      api('cancel-dialog').catch((error) => setMessage(error.message));
    }
  }

  function beginBattle() {
    if (!dialog || dialog.visibleLength < dialog.text.length || busy) {
      if (dialog) {
        dialog.visibleLength = dialog.text.length;
        dialogCopy.textContent = dialog.text;
      }
      return;
    }
    busy = true;
    dialogConfirm.disabled = true;
    api('start-battle').then((result) => {
      wipe.classList.add('active');
      window.setTimeout(() => {
        dialogBox.hidden = true;
        dialog = null;
        overworldView.hidden = true;
        battleView.hidden = false;
        window.renderBattleView(result.state);
      }, 720);
    }).catch((error) => {
      busy = false;
      dialogConfirm.disabled = false;
      setMessage(error.message);
    });
  }

  function confirmDialog() {
    if (!dialog) return;
    if (dialog.visibleLength < dialog.text.length) {
      dialog.visibleLength = dialog.text.length;
      dialogCopy.textContent = dialog.text;
      return;
    }
    beginBattle();
  }

  function showEncounter(encounter) {
    if (encounter.kind === 'trainer') {
      const npc = trainers.find((trainer) => trainer.slot === encounter.slot);
      if (npc) {
        npc.name = encounter.trainer.name;
        npc.role = encounter.trainer.role;
        npc.shirt = encounter.trainer.shirt;
        npc.hair = encounter.trainer.hair;
      }
      alertSlot = encounter.slot;
      showDialog(
        `${encounter.trainer.name} · ${encounter.trainer.role}`,
        `Hé, jij daar! Ik daag je uit met ${encounter.pokemon.name}, level 50!`,
        encounter
      );
    } else {
      showDialog(
        'WILD GRASS',
        `Er springt een wilde ${encounter.pokemon.name} tevoorschijn! Klaar voor de Battle Arena?`,
        encounter
      );
    }
  }

  function challengeTrainer(trainer) {
    if (busy || dialog) return;
    busy = true;
    alertSlot = trainer.slot;
    setMessage(`${trainer.name} heeft je gezien!`);
    window.setTimeout(() => {
      api('trainer', { slot: trainer.slot }).then((result) => {
        busy = false;
        showEncounter(result.encounter);
      }).catch((error) => {
        busy = false;
        alertSlot = null;
        setMessage(error.message);
      });
    }, 380);
  }

  function trainerAhead() {
    const [dx, dy] = directionVectors[player.direction];
    for (let distance = 1; distance <= 3; distance++) {
      const x = player.x + dx * distance;
      const y = player.y + dy * distance;
      if (isBlockedAt(x, y)) return null;
      const trainer = trainers.find((entry) => entry.x === x && entry.y === y);
      if (trainer) return trainer;
    }
    return null;
  }

  function nearestTrainer() {
    return trainers
      .map((trainer) => ({ trainer, distance: Math.abs(trainer.x - player.x) + Math.abs(trainer.y - player.y) }))
      .filter((entry) => entry.distance === 1)
      .sort((a, b) => a.distance - b.distance)[0]?.trainer || null;
  }

  function finishStep() {
    if (!moving) return;
    const completedMove = moving;
    moving = null;
    player.x = completedMove.toX;
    player.y = completedMove.toY;
    busy = true;
    api('step', { x: player.x, y: player.y, direction: player.direction }).then((result) => {
      busy = false;
      stepCount.textContent = Number(stepCount.textContent) + 1;
      if (result.terrain === 'g') {
        grassRipple = { x: player.x, y: player.y, until: performance.now() + 520 };
        for (let index = 0; index < 5; index++) {
          leaves.push({
            x: player.x * tileSize + 5 + Math.random() * 7,
            y: player.y * tileSize + 4 + Math.random() * 6,
            vx: Math.random() * 14 - 7,
            vy: -8 - Math.random() * 10,
            startedAt: performance.now(),
            until: performance.now() + 480
          });
        }
      }
      if (result.healed) {
        refreshState().then((nextState) => updateParty(nextState.team)).catch((error) => setMessage(error.message));
        setMessage(result.message || 'Het Pokémon Center heeft je team volledig genezen!');
      } else if (result.encounter) {
        showEncounter(result.encounter);
      } else {
        setMessage(result.message || 'Verken de route. Kijk uit voor trainers in je zichtlijn.');
        const trainer = trainerAhead();
        if (trainer) challengeTrainer(trainer);
      }
      if (!dialog && heldDirection) {
        window.setTimeout(() => tryStep(heldDirection), 125);
      }
    }).catch((error) => {
      busy = false;
      player.x = completedMove.fromX;
      player.y = completedMove.fromY;
      setMessage(error.message);
    });
  }

  function tryStep(direction) {
    if (busy || moving || dialog || !directionVectors[direction]) return;
    player.direction = direction;
    const [dx, dy] = directionVectors[direction];
    const toX = player.x + dx;
    const toY = player.y + dy;
    const trainer = trainers.find((entry) => entry.x === toX && entry.y === toY);
    if (trainer) {
      challengeTrainer(trainer);
      return;
    }
    if (!canWalk(toX, toY)) return;
    moving = {
      fromX: player.x,
      fromY: player.y,
      toX,
      toY,
      startedAt: performance.now(),
      duration: 125
    };
  }

  function directionForKey(key) {
    return keyDirections[key] || null;
  }

  function interactAhead() {
    if (busy || dialog) return;
    const [dx, dy] = directionVectors[player.direction];
    const x = player.x + dx;
    const y = player.y + dy;
    if (!mapLayers.interactables.some((object) => object.x === x && object.y === y)) {
      setMessage('Loop naast een trainer of kijk naar een deur/bordje en druk op E.');
      return;
    }

    busy = true;
    api('interact', { x, y }).then((result) => {
      if (result.healed) refreshState().catch((error) => setMessage(error.message));
      setMessage(result.message);
    }).catch((error) => {
      setMessage(error.message);
    }).finally(() => {
      busy = false;
    });
  }

  window.addEventListener('keydown', (event) => {
    const direction = directionForKey(event.key);
    if (direction) {
      event.preventDefault();
      heldDirection = direction;
      tryStep(direction);
    } else if (['Enter', ' ', 'e', 'E'].includes(event.key)) {
      event.preventDefault();
      if (dialog) confirmDialog();
      else {
        const trainer = nearestTrainer();
        if (trainer) challengeTrainer(trainer);
        else interactAhead();
      }
    } else if (event.key === 'Escape' && dialog) {
      closeDialog(true);
    }
  });

  window.addEventListener('keyup', (event) => {
    if (directionForKey(event.key) === heldDirection) heldDirection = null;
  });
  window.addEventListener('blur', () => { heldDirection = null; });
  window.addEventListener('battle-return-overworld', async () => {
    busy = true;
    moving = null;
    heldDirection = null;
    dialog = null;
    dialogConfirm.disabled = false;
    battleView.hidden = true;
    overworldView.hidden = false;
    wipe.classList.remove('active');

    try {
      const nextState = await refreshState();
      setMessage(nextState.lastResult === 'player'
        ? 'Je hebt gewonnen! Het trainer-aanbod en de kaart zijn vernieuwd.'
        : 'Je bent verslagen. Je teamstatus is opgeslagen; rust uit in het herstelhuisje.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      busy = false;
    }
  });

  document.querySelectorAll('[data-direction]').forEach((button) => {
    button.addEventListener('click', () => tryStep(button.dataset.direction));
  });
  dialogConfirm.addEventListener('click', confirmDialog);
  dialogCancel.addEventListener('click', () => closeDialog(true));
  dialogBox.addEventListener('click', (event) => {
    if (event.target === dialogBox || event.target === dialogCopy) confirmDialog();
  });
  canvas.addEventListener('click', () => canvas.focus());

  if (state.lastResult) {
    setMessage(state.lastResult === 'player'
      ? 'Je hebt gewonnen! Het trainer-aanbod en de kaart zijn vernieuwd.'
      : 'Je bent verslagen. Je teamstatus is opgeslagen; rust uit in het herstelhuisje.');
  }
  if (state.pendingBattle) showEncounter(state.pendingBattle);

  tilesetImage = new Image();
  tilesetImage.addEventListener('load', () => {
    tilesetReady = true;
    requestAnimationFrame(draw);
  }, { once: true });
  tilesetImage.addEventListener('error', () => {
    setMessage('De Kenney-tileset kon niet worden geladen; de terreinlaag blijft zichtbaar.');
    requestAnimationFrame(draw);
  }, { once: true });
  tilesetImage.src = legend.spritesheet.src;
})();
