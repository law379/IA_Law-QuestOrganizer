# QuestOrganizer — Socle PHP minimal

Ce dépôt implémente un socle **simple et robuste** pour :
- lire la configuration BDD depuis `config/config.txt`,
- tester la connexion BDD,
- lire/écrire l'état de travail dans `data/state.json`,
- journaliser systématiquement tous les événements importants dans `logs/questorganizer.log`.

Le JSON ne contient **que de l'état de travail** (aucune logique métier, aucune donnée BDD complète).

## Arborescence attendue

- `index.php`
- `config/config.txt`
- `data/state.json`
- `logs/questorganizer.log`
- `api/state_read.php`
- `api/state_write.php`
- `api/db_check.php`
- `lib/*.php`

## Exemple de `config/config.txt`

Format : une clé par ligne, `CLE=valeur`.

```txt
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=quest_db
DB_USER=quest_user
DB_PASSWORD=quest_password
```

## Exemple de `data/state.json` initial

```json
{
  "meta": {
    "lastUpdatedAt": null
  },
  "discussions": {
    "manualTest": {
      "discussionId": 1,
      "banner": {
        "questId": "",
        "pnj": "",
        "mapId": "",
        "enabled": true
      },
      "status": "NOK",
      "manualAdds": {
        "stepIds": [],
        "objectifIds": [],
        "notes": [],
        "suiteQuestionIds": []
      }
    }
  },
  "manualSeries": []
}
```

> Si `data/state.json` est absent, il est recréé automatiquement avec une structure par défaut.

## Lancement rapide en local (serveur PHP intégré)

Depuis la racine du projet :

```bash
php -S 0.0.0.0:8080 -t /workspace/IA_Law-QuestOrganizer
```

Puis ouvrir :

- Page principale : `http://localhost:8080/index.php`
- Lecture état : `http://localhost:8080/api/state_read.php`
- Test BDD : `http://localhost:8080/api/db_check.php`

## Tests rapides (JSON + logs)

### 1) Lecture de l'état

```bash
curl http://127.0.0.1:8080/api/state_read.php
```

### 2) Écriture de l'état

```bash
curl -X POST http://127.0.0.1:8080/api/state_write.php \
  -H "Content-Type: application/json" \
  -d '{"meta":{"lastUpdatedAt":null},"discussions":{},"manualSeries":[]}'
```

### 3) Vérifier les logs

```bash
tail -n 50 logs/questorganizer.log
```

## Notes Linux (droits d'écriture)

Le serveur web (Apache/Nginx + PHP-FPM) doit pouvoir écrire dans :

- `data/`
- `logs/`

Exemple typique (à adapter à l'utilisateur du serveur web) :

```bash
chmod -R 775 data logs
```

Ou en fixant le propriétaire/groupe adéquat :

```bash
chown -R www-data:www-data data logs
chmod -R 775 data logs
```

## Endpoints disponibles

- `GET api/state_read.php`
  - Retourne le contenu de `data/state.json`.
  - Crée un état par défaut si le fichier est absent/invalide.

- `POST api/state_write.php`
  - Reçoit un JSON complet d'état.
  - Valide qu'il s'agit d'un JSON valide.
  - Écrit dans `data/state.json` avec horodatage `meta.lastUpdatedAt`.

- `GET api/db_check.php`
  - Charge la config et tente une connexion PDO MySQL.
  - Retourne un statut clair côté client.

## Journalisation centralisée

Tous les événements importants sont logués dans :

- `logs/questorganizer.log`

Format :

```text
[YYYY-MM-DD HH:MM:SS] [LEVEL] Message {"context":"optionnel"}
```

Sont logués :
- lecture config (succès/échec),
- paramètres manquants/vides,
- connexion BDD (succès/échec),
- lecture/écriture JSON,
- JSON invalide reçu,
- erreurs de droits/accès fichiers/dossiers.
