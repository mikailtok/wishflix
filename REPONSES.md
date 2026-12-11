# Réponses

## Séance 3 — Sous le capot

### C1 — Comment `Game` devine sa table

**Q1** — `Illuminate/Database/Eloquent/Model.php` → `getTable`

```php
return $this->table ?? Str::snake(Str::pluralStudly(class_basename($this)));
```

Si la propriété `$table` est définie dans le modèle, elle est utilisée. Sinon (`null`), le nom est calculé à partir du nom de la classe. `Game` ne définit pas `$table`, donc le nom est calculé.

**Q2** — Tinker

- `class_basename(App\Models\Game::class)` → `"Game"` (le nom sans le namespace)
- `Str::pluralStudly('Game')` → `"Games"` (le pluriel anglais)
- `Str::snake('Games')` → `"games"` (en snake_case, donc en minuscules)
- `(new App\Models\Game)->getTable()` → `"games"`

**Q3** — Prédiction pour `GameReview` : `game_reviews`.
Vérifié : `GameReview` → `GameReviews` → `game_reviews`.

**Q4** — Il faut définir la propriété dans le modèle : `protected $table = 'nom_de_la_table';`

### C2 — Comment `belongsToMany` devine la table pivot

**Q5** — `Illuminate/Database/Eloquent/Concerns/HasRelationships.php` → `belongsToMany`
Sans nom de table (`is_null($table)`), Laravel appelle `$this->joiningTable($related, $instance)` pour le deviner.

**Q6** — `joiningTable` : le commentaire dit que la table pivot est le nom des deux modèles en snake_case, triés par ordre alphabétique et reliés par un `_`.
Depuis `Game::platforms()`, `$segments` vaut `['platform', 'game']` : d'abord le modèle lié (`Platform`), puis le modèle courant (`Game`), via `joiningTableSegment()`.

**Q7** — `sort($segments)` trie par ordre alphabétique : `['game', 'platform']`. `strtolower(implode('_', $segments))` colle les segments avec `_` et met tout en minuscules : `game_platform`.

**Q8** — Depuis `Platform::games()` : avant le `sort` on a `['game', 'platform']`, et après le `sort` aussi `['game', 'platform']`.
Sans le tri, on obtiendrait `platform_game` d'un côté et `game_platform` de l'autre. Le tri garantit que les deux côtés de la relation tombent sur la même table.

**Q9** — `(new App\Models\Game)->joiningTable(App\Models\Platform::class)` → `"game_platform"`

**Q10** — `User` + `Game` : `['game', 'user']` après tri → `game_user`.

### C3 — `$game->title` et `$game->category`

**Q11** — `Illuminate/Database/Eloquent/Model.php` → `__get`
`Game` n'a pas besoin de `public $title` : quand on lit une propriété qui n'existe pas, PHP appelle la méthode magique `__get($key)`, qui redirige vers `$this->getAttribute($key)`.

**Q12** — `Illuminate/Database/Eloquent/Concerns/HasAttributes.php` → `getAttribute`

- Le test `if ($this->hasAttribute($key))` sépare le cas « colonne » du cas « relation ».
- Colonne : `getAttributeValue($key)`.
- Relation : si `isRelation($key) || relationLoaded($key)`, alors `getRelationValue($key)`.
- Les valeurs des colonnes sont stockées dans le tableau `$this->attributes`.

**Q13**

- `$game->title` : `title` est une colonne, donc `hasAttribute` renvoie vrai et la valeur est lue avec `getAttributeValue` dans `$attributes`. Aucune requête SQL.
- `$game->category` : ce n'est pas une colonne, mais `category()` est une méthode de relation. `isRelation` renvoie vrai, puis `getRelationValue` → `getRelationshipFromMethod`.

**Q14** — `HasAttributes.php` → `getRelationshipFromMethod` : la ligne `$this->$method()` appelle ma méthode `Game::category()` (le `belongsTo`).
Dans ma version de Laravel, la ligne est `Relation::withConstraintsForNestedRelation(fn () => $this->$method())`.

**Q15** — Si la méthode ne renvoie pas un objet `Relation`, une `LogicException` est levée. Le message suggère d'avoir oublié le `return` :

```
App\Models\Game::category must return a relationship instance, but "null" was returned. Was the "return" keyword used?
```

**Q16** — `relationLoaded('category')` renvoie `false` avant la lecture, puis `true` après.
Le résultat a été gardé en mémoire dans `$this->relations`. La ligne responsable est `$this->setRelation($method, $results)`, dans le `tap(...)` de `getRelationshipFromMethod`.

**Q17** — 2 requêtes : une pour `Game::first()` et une pour la première lecture de `category`.
La deuxième lecture n'en ajoute pas : `getRelationValue` voit que `relationLoaded('category')` est vrai et renvoie directement `$this->relations['category']`.

**Q18** — Avec 20 jeux : 1 requête pour `Game::all()` + 1 requête par jeu pour sa catégorie, soit **21 requêtes** (vérifié dans Tinker avec `DB::getQueryLog()`). C'est le problème N+1.

**Q19** — Quand la vue lit `$game->category`, PHP ne trouve pas de propriété `category` et appelle `__get`, qui appelle `getAttribute`. Ce n'est pas une colonne, mais c'est une relation : `getRelationValue` vérifie d'abord si la relation est déjà en mémoire. Si non, `getRelationshipFromMethod` appelle ma méthode `category()`, qui renvoie un `BelongsTo`. `getResults()` exécute la requête `select * from categories where id = ? limit 1`. Le résultat est stocké avec `setRelation`, et les lectures suivantes ne refont pas de requête.
