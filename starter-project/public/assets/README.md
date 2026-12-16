# Overworld assets

`kenney-rpg-urban-tiles.png` is from Kenney's [RPG Urban Pack](https://kenney.nl/assets/rpg-urban-pack), licensed CC0 1.0. The PNG was retrieved from a [mirror of the pack](https://github.com/PBMCube/kenney-rpg-urban-pack-phaser-game/blob/master/assets/Tilemap/tilemap.png). Kenney states that attribution is not required; the source is recorded here for provenance.

The original asset page describes 16×16 tiles. The inspected sheet is 458×305 pixels; the accompanying [tile metadata](https://github.com/PBMCube/kenney-rpg-urban-pack-phaser-game/blob/master/assets/Tilemap/tilemap.txt) specifies margin 0 and spacing 1 pixel, giving a 27×18 grid.

The ground tiles (grass, path, flowers, water and cliffs) are drawn in `public/overworld.js` to match the tileset. Source rectangles and gameplay properties are documented in `data/tileset_legend.json`.
