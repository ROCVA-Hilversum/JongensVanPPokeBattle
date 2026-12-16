# Monster Battle — PHP startproject

Deze versie gebruikt een procedurele PHP-battle. Teamkeuze, HP, reserves, winnaar en battle-log worden in een PHP-sessie opgeslagen.

## Team kiezen
De speler kiest zes verschillende Pokémon uit de ingebouwde catalogus. De eerste keuze wordt als eerste ingezet; met **Wisselen** gaat de volgende beschikbare teamgenoot naar voren. Het team kan vóór de start worden geordend en alle Pokémon starten op level 50.

PokéAPI-details worden pas opgehaald wanneer de speler **Bekijk details** opent. De browser cachet responses 30 dagen in `localStorage` en voorkomt dubbele gelijktijdige requests. Bij een API- of opslagstoring blijven de 40 ingebouwde Pokémon, level-50-stats en vier fallback-moves bruikbaar. De level-50-stats gebruiken vaste IV 31, EV 0 en een neutrale nature. Moves in de details zijn level-up-moves uit generatie IX; de battle zelf blijft de bestaande eenvoudige aanval-/wisselregel gebruiken.

## Overworld spelen
Kies zes Pokémon en klik op **Start overworld**. De kaart gebruikt een canvas met zelfgetekende natuurtegels en een lokale CC0-tileset.

- Bewegen: pijltjestoetsen of WASD; op mobiel kun je de D-pad gebruiken.
- Trainers: loop hun zichtlijn in of ga naast ze staan en druk op **E**.
- Hoog gras: stappen kunnen een wilde Pokémon op level 50 starten.
- Gevechten: na de battle ga je terug naar de kaart; HP en trainerrotatie worden in de PHP-sessie bewaard.
- Het Pokémon Center herstelt het hele team; deuren en het routebord reageren op **E**.
- De kaart is 48×32 tegels en wordt getekend in lagen: `ground`, `environment`, spelers/trainers en `overhead`. Collision staat als een 0/1-matrix in `data/overworld-map.json` en wordt ook server-side gecontroleerd.
- Gras, zandpaden, bloemen, water en kliffen worden als scherpe 16×16 pixeltegels getekend. Dorpsdaken, bomen en hekjes gebruiken de lokale CC0 Kenney-sheet.

`overworld.php` levert de kaartstatus, `public/overworld.js` doet rendering en beweging, `src/overworld.php` laadt de kaartdata, en `overworld-api.php` verwerkt stappen, encounters en interacties server-side. De tegeldefinities en eigenschappen staan in `data/tileset_legend.json`. De route gebruikt dezelfde `startGame()`-functie en battlepagina als de bestaande arena. **Direct naar Battle Arena** behoudt de oorspronkelijke manier om een battle te starten.

Battle-acties lopen zonder documentreload via `public/battle.js` en `battle-api.php`; de HP-balken, teamlijst en Battle Log worden lokaal bijgewerkt. `public/battle-layout.css` houdt de arena en loghoogte stabiel. `public/scroll-position.js` bewaart de scrollpositie als vangnet bij bewuste navigaties/formulieren.

## Starten
```bash
php -S localhost:8000
```
Open http://localhost:8000 vanuit de map `starter-project`.

## Leerroute
- **Sprint 1 (18 + 25 november 2026):** houd alles procedureel. Bouw aanval, tegenaanval, beurtverloop, winnaar en reset met arrays en functies. Geen classes of objects.
- **Sprint 2 (2 + 9 december 2026):** refactor de bestaande code naar een eenvoudige `Monster`-class met constructor, properties en methods. De game moet speelbaar blijven.
- **Sprint 3 (16 december 2026 + 6 januari 2027):** breid de game uit met `FireMonster`, `WaterMonster`, `GrassMonster`, inheritance en overriding. Rond af voor de eindpresentaties op 13 januari.

## Bestanden
- `index.php`: presentatie en HTML-knoppen.
- `src/game.php`: procedurele functies voor het spelverloop.
- `src/pokemon.php`: catalogus met 40 fallback-Pokémon en vaste level-50-data.
- `src/overworld.php`: laadt de kaart, tileset-legenda en trainerdata.
- `data/overworld-map.json`: grond-, object-, overhead-, interactie- en collision-lagen.
- `data/tileset_legend.json`: tile-IDs, sprite-sheet-coördinaten en gameplay-eigenschappen.
- `overworld.php`: canvas-overworld en teamstatus.
- `overworld-api.php`: sessie-endpoint voor stappen, ontmoetingen en battles.
- `public/style.css`: styling van de battle-interface.
- `src/battle-view.php`: gedeelde battle-markup voor directe en overworld-gevechten.
- `src/battle-state.php`: JSON-state voor de Battle Arena.
- `battle-api.php`: fetch-endpoint voor aanvallen, wisselen en terugkeren naar de kaart.
- `public/battle.js`: werkt battle-UI zonder paginareload bij.
- `public/battle-layout.css`: vaste afmetingen voor battle-onderdelen.
- `public/scroll-position.js`: sessionStorage-vangnet voor paginanavigatie.
- `public/overworld.css`: retro-overworld styling.
- `public/overworld.js`: gelaagde pixel-art canvasrenderer, camera, loopanimatie en bediening.
- `public/team-builder.js`: teambeheer, details en lazy PokéAPI-loading/cache.
- `public/assets/`: lokale Kenney RPG Urban Pack CC0-sheet en bronvermelding; tegelindeling is 16×16, margin 0, spacing 1.

Laat functies zoveel mogelijk zelf uitwerken. Maak niet te snel extra classes, gebruik geen database of framework.
