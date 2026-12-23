# QuestOrganizer

Page PHP locale (WampServer) pour reconstruire le chemin d'une quête ou d'un dialogue de PNJ à partir des **sources**,
et garder ses décisions (« cette réponse = telle étape ») dans `data/state.json`.

Tout est en **lecture seule** : la base n'est lue qu'avec des `SELECT`, les SWF et les scripts Lua ne sont que lus.

## Sources lues (et leur badge à l'écran)

| Badge | Source | Où est le chemin |
|---|---|---|
| SWF | Fichiers de langue du client : `dialog_fr` (questions `D.q`, réponses `D.a`), `quests_fr` (quêtes, étapes, objectifs), `npc_fr` (noms des PNJ) | `config/sources.txt` |
| Lua | Scripts StarLoco (`scripts_lua.zip` décompressé), triés « traité / partiel / inventorié » | `config/sources.txt` |
| Base | Tables `npc_questions`, `npc_reponses_actions`, `npc_template`, `quest_data`, `quest_etapes`, `quest_objectifs` | `config/config.txt` |
| — | `Action.java` du game, seulement pour donner un nom aux types d'action | `config/sources.txt` |
| Manuel | Ce que tu saisis (étape, objectif, segment, suite manuelle, note) | `data/state.json` |

Une source absente ou illisible est marquée en rouge en haut de la page, avec la raison. L'outil marche avec les autres ;
ce qu'elle aurait apporté n'apparaît simplement pas (rien n'est inventé à la place).

Vocabulaire inversé entre le client et la base : **étape du client = `quest_objectifs`**, **objectif du client = `quest_etapes`**.

## Ce que fait la page

- **Recherche** d'un mot (sans accents ni majuscules) ou d'un numéro dans toutes les sources. Résultats triés par sorte puis par numéro,
  chaque texte avec son badge, « écart » quand le SWF et la base diffèrent. Un numéro donne aussi tout ce qui le cite
  (question qui propose la réponse, réponse qui mène à la question, PNJ qui commence par elle, objectif qui a ce paramètre, script qui la pose…).
- **Fiche PNJ** et **fiche quête** : tout ce que les sources disent dessus, côte à côte.
- **Discussion** : l'arbre complet du dialogue à partir d'une question : toutes les réponses, la suite de chacune selon la base
  **et** selon les scripts, la question « si condition fausse » (`cond` / `ifFalse`), les actions avec leur nom, et les champs à remplir.
- **Copier en texte** une discussion (pour la donner telle quelle).
- **Chercher sur le web** une quête, un PNJ, une question ou une réponse : le bouton ouvre la recherche dans un nouvel onglet,
  avec « Dofus rétro » ajouté, sur tout le web ou seulement sur les sites de `config/web.txt` (choix sous la recherche). L'outil ne lit aucune page.

## Installation (WampServer)

1. Le dossier du dépôt doit être servi par Apache (par exemple dans `www`, ou un alias).
2. `config/config.txt` : connexion à la base (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`).
3. `config/sources.txt` : chemins des SWF, du dossier des scripts Lua et de `Action.java`.
   `config/web.txt` : moteur de recherche (`MOTEUR=`) et sites pour « Chercher sur le web » (un par ligne).
4. PHP 7.1 ou plus, avec les extensions `pdo_mysql` et `zlib` (actives par défaut dans WampServer).
5. Apache doit pouvoir écrire dans `data/` et `logs/`.

## Sauvegarde du travail (`data/state.json`)

- Enregistrement automatique à chaque modification.
- Un fichier abîmé n'est **jamais** remplacé : la page affiche l'erreur et n'écrit plus rien. La version précédente est dans `data/state.json.bak`.
- Deux onglets ouverts : le second qui enregistre est refusé (message « Rechargez la page ») au lieu d'écraser le travail du premier.
- Les fichiers d'avant cette version sont lus sans perte : les annotations des anciennes « séries » sont recopiées dans `annotations`,
  et les séries restent dans le fichier telles quelles.

## Pages d'API (JSON)

- `api/sources_status.php` : état de chaque source.
- `api/search.php?q=wabbit&mode=auto|mot|numero`
- `api/question_tree.php?id=386`, `api/npc.php?id=119`, `api/quest.php?id=184`, `api/lua_file.php?path=npcs/...`
- `api/state_read.php`, `api/state_write.php` (POST), `api/db_check.php`

Journal : `logs/questorganizer.log` (erreurs, avertissements et sauvegardes).
