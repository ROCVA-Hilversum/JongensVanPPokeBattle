# Monster Battle — PHP startproject

Deze versie gebruikt een procedurele PHP-battle. Teamkeuze, HP, reserves, winnaar en battle-log worden in een PHP-sessie opgeslagen.

## Team kiezen
Voor iedere nieuwe battle kiest de speler zes verschillende Pokémon uit de ingebouwde catalogus. De eerste Pokémon wordt ingezet; met **Wisselen** gaat de volgende beschikbare teamgenoot naar voren. Het team kan vóór de start worden geordend en alle Pokémon starten op level 50.

PokéAPI-details worden pas opgehaald wanneer de speler **Bekijk details** opent. De browser cachet responses 30 dagen in `localStorage` en voorkomt dubbele gelijktijdige requests. Bij een API- of opslagstoring blijven de 40 ingebouwde Pokémon, level-50-stats en vier fallback-moves bruikbaar. De level-50-stats gebruiken vaste IV 31, EV 0 en een neutrale nature. Moves in de details zijn level-up-moves uit generatie IX; de battle zelf blijft de bestaande eenvoudige aanval-/wisselregel gebruiken.

De fallback-moves bevatten type, power, accuracy, category, PP en een korte effectbeschrijving. In een battle kies je een move; schade gebruikt physical/special-stats, STAB, accuracy en type-effectiviteit. De type-chart staat in `src/pokemon.php` (`getTypeEffectiveness`); immuniteit geeft 0× schade, resistentie 0,5× en zwakte 2× per verdedigend type. Statusmoves tonen hun effectbeschrijving in de Battle Log, maar statuscondities en statveranderingen worden nog niet als battle-mechaniek toegepast.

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
- `public/style.css`: styling van de battle-interface.
- `public/team-builder.js`: teambeheer, details en lazy PokéAPI-loading/cache.
- `public/assets/`: originele placeholder-SVG's; noteer externe assets met bron/licentie.

Laat functies zoveel mogelijk zelf uitwerken. Maak niet te snel extra classes, gebruik geen database of framework.
