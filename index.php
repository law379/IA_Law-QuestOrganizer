<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/logger.php';

$dbStatus = [
    'ok' => false,
    'message' => 'Connexion BDD non testée.',
];

try {
    $config = qo_load_config();
    qo_connect_db($config);
    $dbStatus = [
        'ok' => true,
        'message' => 'Connexion BDD établie.',
    ];
} catch (RuntimeException $exception) {
    qo_log('ERROR', 'Database status check failed on index load.', ['error' => $exception->getMessage()]);
    $dbStatus = [
        'ok' => false,
        'message' => $exception->getMessage(),
    ];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QuestOrganizer — Socle minimal</title>
    <style>
        :root {
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            color: #1f2937;
            background: #f9fafb;
        }
        body {
            margin: 0;
            padding: 2rem;
        }
        main {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        h1 {
            margin-top: 0;
        }
        .status {
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 1px solid transparent;
        }
        .status.ok {
            background: #ecfdf5;
            border-color: #10b981;
            color: #065f46;
        }
        .status.error {
            background: #fef2f2;
            border-color: #ef4444;
            color: #991b1b;
        }
        .status.info {
            background: #eff6ff;
            border-color: #3b82f6;
            color: #1d4ed8;
        }
        form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-weight: 600;
        }
        input {
            padding: 0.6rem 0.7rem;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-size: 1rem;
        }
        .hint {
            margin-top: 1.5rem;
            font-size: 0.95rem;
            color: #4b5563;
        }
        code {
            background: #f3f4f6;
            padding: 0.15rem 0.35rem;
            border-radius: 6px;
        }
    </style>
</head>
<body>
<main>
    <h1>QuestOrganizer — Socle PHP minimal</h1>

    <div class="status <?php echo $dbStatus['ok'] ? 'ok' : 'error'; ?>">
        <?php echo htmlspecialchars($dbStatus['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
    </div>

    <div id="state-status" class="status info">Chargement de l'état…</div>
    <div id="save-status" class="status info">Auto-save inactive.</div>

    <form id="manual-form" autocomplete="off">
        <label>
            QuestID (manuel)
            <input id="questId" name="questId" type="text" placeholder="Ex: 1001">
        </label>
        <label>
            PNJ (manuel)
            <input id="pnj" name="pnj" type="text" placeholder="Nom du PNJ">
        </label>
        <label>
            MapID (manuel)
            <input id="mapId" name="mapId" type="text" placeholder="Ex: 42">
        </label>
    </form>

    <p class="hint">
        Les modifications sont sauvegardées immédiatement dans <code>QuestOrganizer/data/state.json</code> via
        l'endpoint <code>api/state_write.php</code>.
    </p>
</main>

<script>
    const stateStatus = document.getElementById('state-status');
    const saveStatus = document.getElementById('save-status');
    const questIdInput = document.getElementById('questId');
    const pnjInput = document.getElementById('pnj');
    const mapIdInput = document.getElementById('mapId');

    let currentState = null;

    function setStatus(element, type, message) {
        element.className = `status ${type}`;
        element.textContent = message;
    }

    function ensureManualDiscussion(state) {
        if (!state.discussions || typeof state.discussions !== 'object') {
            state.discussions = {};
        }

        if (!state.discussions.manualTest) {
            state.discussions.manualTest = {
                discussionId: 1,
                banner: {
                    questId: '',
                    pnj: '',
                    mapId: '',
                    enabled: true
                },
                status: 'NOK',
                manualAdds: {
                    stepIds: [],
                    objectifIds: [],
                    notes: [],
                    suiteQuestionIds: []
                }
            };
        }

        return state.discussions.manualTest;
    }

    function populateFormFromState(state) {
        const discussion = ensureManualDiscussion(state);
        questIdInput.value = discussion.banner.questId ?? '';
        pnjInput.value = discussion.banner.pnj ?? '';
        mapIdInput.value = discussion.banner.mapId ?? '';
    }

    async function loadState() {
        try {
            const response = await fetch('api/state_read.php', {cache: 'no-store'});
            const payload = await response.json();
            if (!payload.success) {
                throw new Error(payload.error || 'Lecture état impossible.');
            }
            currentState = payload.state;
            populateFormFromState(currentState);
            setStatus(stateStatus, 'ok', 'État chargé.');
            setStatus(saveStatus, 'info', 'Auto-save prête.');
        } catch (error) {
            setStatus(stateStatus, 'error', `Erreur chargement état: ${error.message}`);
            setStatus(saveStatus, 'error', 'Auto-save désactivée tant que l\'état n\'est pas chargé.');
        }
    }

    async function saveState() {
        if (!currentState) {
            return;
        }

        const discussion = ensureManualDiscussion(currentState);
        discussion.banner.questId = questIdInput.value.trim();
        discussion.banner.pnj = pnjInput.value.trim();
        discussion.banner.mapId = mapIdInput.value.trim();

        setStatus(saveStatus, 'info', 'Sauvegarde en cours…');

        try {
            const response = await fetch('api/state_write.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(currentState)
            });
            const payload = await response.json();
            if (!payload.success) {
                throw new Error(payload.error || 'Sauvegarde refusée.');
            }
            setStatus(saveStatus, 'ok', 'Auto-save effectuée.');
        } catch (error) {
            setStatus(saveStatus, 'error', `Erreur auto-save: ${error.message}`);
        }
    }

    questIdInput.addEventListener('input', saveState);
    pnjInput.addEventListener('input', saveState);
    mapIdInput.addEventListener('input', saveState);

    loadState();
</script>
</body>
</html>
