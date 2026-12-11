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

## Séance 4 — N+1

Mesuré sur l'accueil (20 jeux seedés), onglet Queries de la Debugbar.

**Avant** (étape A3.3) : **61 requêtes**.
Deux requêtes se répètent 27 fois, une fois par carte (20 jeux du catalogue + 6 « Mieux notés » + le jeu à la une) :

```sql
select * from "categories" where "categories"."id" = ? limit 1
select "platforms".*, ... from "platforms" inner join "game_platform" ... where "game_platform"."game_id" = ?
```

**Après** `with(['category', 'platforms'])` sur le catalogue et sur « Mieux notés » (étape A4.3) : **13 requêtes**, soit 48 requêtes de moins.

Avec `with()`, Laravel ne fait plus une requête par jeu au moment de l'affichage. Il charge toutes les catégories d'un coup avant la boucle, avec un `where "categories"."id" in (1, 2, 3, 4)`, et fait de même pour les plateformes avec `where "game_platform"."game_id" in (...)`.

> Les cartes affichent aussi les plateformes : c'est pour ça que `platforms` est chargé en plus de `category`.

## Séance 4 — Sous le capot

### C1 — D'où vient `when()`

**Q1** — `Illuminate/Database/Eloquent/Builder.php` (`use BuildsQueries`) → `Illuminate/Database/Concerns/BuildsQueries.php` (`use Conditionable`) → `Illuminate/Conditionable/Traits/Conditionable.php` (namespace `Illuminate\Support\Traits`) → `when`.

**Q2** — `Conditionable.php` → `when`
Si la valeur est « falsy » (`null`, `''`), ni le callback ni le `$default` ne sont appelés, et `when` renvoie `$this`, c'est-à-dire la requête inchangée. On peut donc continuer à chaîner `->orderByDesc(...)` sans erreur.

**Q3** — `return $callback($this, $value) ?? $this;`
La closure reçoit la requête en cours (`$query`) et la valeur (`$id`). Si elle ne renvoie rien (`null`), le `?? $this` renvoie quand même la requête. Comme le builder est modifié par référence, le `where` ajouté reste en place.

**Q4** — Prédiction : `select * from "games" where "featured" = ?`, car le `when(null, ...)` n'ajoute rien.
Le `toSql()` réel donne exactement `select * from "games" where "featured" = ?`.

### C2 — Comment `paginate()` fabrique les pages

**Q5** — `Illuminate/Database/Eloquent/Builder.php` → `paginate`

- `Paginator::resolveCurrentPage($pageName)` lit le numéro de page dans l'URL (`?page=`), avec 1 par défaut.
- `getCountForPagination()` exécute le `count(*)` qui donne le nombre total de résultats (et donc de pages).
- `forPage($page, $perPage)` ajoute le `limit` et l'`offset` pour ne récupérer que les lignes de la page.

**Q6** — `Game::paginate(5)` : **2 requêtes**.

```sql
select count(*) as "aggregate" from "games"
select * from "games" limit 5 offset 0
```

**Q7** — `Illuminate/Database/Query/Builder.php` → `forPage` : `$this->offset(($page - 1) * $perPage)->limit($perPage)`.
Pour `?page=3` avec 5 par page : `limit 5 offset 10` (vérifié avec `toSql()`).

**Q8** — `total()` = 20, `currentPage()` = 1, `lastPage()` = 4, `perPage()` = 5.
`get_class($p)` = `Illuminate\Pagination\LengthAwarePaginator`.

**Q9** — Le navigateur demande `/?page=2`. Dans `paginate`, `resolveCurrentPage` lit `page=2`, puis `getCountForPagination` fait un `count(*)` pour connaître le total. `forPage(2, 5)` ajoute `limit 5 offset 5`, et la requête récupère les 5 jeux de la page. Le tout est emballé dans un `LengthAwarePaginator` (résultats + total + page courante). La vue boucle dessus comme sur une Collection, et `links()` génère les liens à partir du total et de la page courante.

## Séance 5 — Sous le capot

### C1 — Qui refuse la requête sans jeton ?

`Illuminate/Foundation/Http/Middleware/ValidateCsrfToken.php` : dans Laravel 13, cette classe est dépréciée et hérite de `PreventRequestForgery.php` (l'ancien `VerifyCsrfToken`) → `handle`, `isReading`, `hasValidOrigin`, `tokensMatch`, `getTokenFromRequest`.

La requête passe si l'une de ces conditions est vraie (sinon `TokenMismatchException`, donc la 419) :

1. `isReading` : la méthode est `HEAD`, `GET` ou `OPTIONS`
2. `runningUnitTests` : on est dans les tests
3. `inExceptArray` : l'URL est dans les exceptions
4. `hasValidOrigin` : le header `Sec-Fetch-Site` vaut `same-origin` (nouveauté de Laravel 13 : un navigateur récent qui envoie le formulaire depuis le même site passe même sans `_token`)
5. `tokensMatch` : le jeton envoyé est égal au jeton de la session (`hash_equals`)

Un `GET` n'est jamais vérifié, parce qu'il est censé seulement lire des données et ne rien modifier.

Le `_token` est comparé à `$request->session()->token()`, le jeton stocké dans la session de l'utilisateur. `getTokenFromRequest` le cherche dans `_token`, puis dans le header `X-CSRF-TOKEN`, puis dans le cookie `X-XSRF-TOKEN`.

### C2 — Comment `_method=PUT` devient un PUT ?

`vendor/symfony/http-foundation/Request.php` → `getMethod`, `enableHttpMethodParameterOverride`

Le champ `_method` n'est lu que si :

- la vraie méthode est `POST`
- et `$httpMethodParameterOverride` est activé. Laravel l'active avec `enableHttpMethodParameterOverride()` dans `Illuminate/Foundation/Http/Kernel.php` → `handle`.

La valeur doit aussi être une méthode autorisée : `GET`, `HEAD`, `CONNECT` et `TRACE` sont refusées.

Un `GET` avec `_method=DELETE` reste un `GET` : la condition `'POST' !== $this->method` renvoie directement la vraie méthode. On ne peut donc pas supprimer avec un simple lien.

### C3 — Comment `{game}` devient un `Game` ?

`Illuminate/Routing/ImplicitRouteBinding.php` → `resolveForRoute`, puis `Illuminate/Database/Eloquent/Model.php` → `resolveRouteBinding`

- Laravel parcourt les paramètres de la méthode du contrôleur avec `signatureParameters(['subClass' => UrlRoutable::class])` : seuls les paramètres dont le **type** implémente `UrlRoutable` sont gardés, ce qui est le cas de `Model`. Le nom du paramètre (`$game`) doit correspondre à `{game}`.
- Il crée une instance vide du modèle (`$container->make(...)`) et appelle `resolveRouteBinding($value)`, qui fait `resolveRouteBindingQuery(...)->first()` (un `where id = ?`).
- Si rien n'est trouvé, il lance une `ModelNotFoundException`, que le gestionnaire d'exceptions transforme en `NotFoundHttpException`, d'où la 404.
