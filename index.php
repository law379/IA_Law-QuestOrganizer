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
    <title>QuestOrganizer — Flux unique</title>
    <style>
        :root {
            font-family: "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            background: #f8fafc;
        }
        body {
            margin: 0;
            padding: 2rem;
        }
        main {
            max-width: 1100px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        h1 {
            margin: 0;
            font-size: 1.9rem;
        }
        h2 {
            margin: 0 0 1rem;
            font-size: 1.35rem;
        }
        h3 {
            margin: 0;
            font-size: 1.1rem;
        }
        .status {
            padding: 0.85rem 1rem;
            border-radius: 10px;
            border: 1px solid transparent;
            font-weight: 600;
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
        .status.warn {
            background: #fffbeb;
            border-color: #f59e0b;
            color: #92400e;
        }
        .panel {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.25rem;
            background: #f8fafc;
        }
        .panel + .panel {
            margin-top: 0.5rem;
        }
        .search-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            align-items: flex-end;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-weight: 600;
            min-width: 220px;
        }
        .field small {
            font-weight: 500;
            color: #475569;
        }
        input[type="text"],
        input[type="number"] {
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
            background: #ffffff;
        }
        input[type="text"]:focus,
        input[type="number"]:focus {
            outline: 2px solid #2563eb;
            outline-offset: 1px;
            border-color: #2563eb;
        }
        button {
            padding: 0.7rem 1.1rem;
            border-radius: 10px;
            border: none;
            background: #2563eb;
            color: #ffffff;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover {
            background: #1d4ed8;
        }
        button:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }
        #discussions {
            display: flex;
            flex-direction: column;
        }
        .discussion {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            padding: 1.5rem 0 0.5rem;
        }
        .discussion + .discussion {
            border-top: 4px solid #0f172a;
            margin-top: 1.75rem;
            padding-top: 2rem;
        }
        .discussion-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            align-items: end;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1rem 1.25rem 1.25rem;
            background: #f1f5f9;
        }
        .header-item {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .header-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #475569;
            font-weight: 700;
        }
        .header-value {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            min-height: 1.5rem;
        }
        .header-button {
            align-self: flex-end;
        }
        .discussion.collapsed .series,
        .discussion.collapsed .discussion-note {
            display: none;
        }
        .discussion.collapsed .header-item.hide-when-collapsed {
            display: none;
        }
        .toggle-row {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .toggle-control {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            font-weight: 700;
            color: #0f172a;
        }
        .toggle-control input {
            width: 1.1rem;
            height: 1.1rem;
        }
        .discussion-state {
            font-weight: 800;
            padding: 0.55rem 0.7rem;
            border-radius: 10px;
            text-align: center;
            border: 1px solid transparent;
        }
        .discussion-state.pending {
            background: #e0f2fe;
            border-color: #38bdf8;
            color: #0c4a6e;
        }
        .discussion-state.done {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
        }
        .series {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .series-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 0.75rem 1rem;
            align-items: center;
        }
        .series-title {
            font-weight: 800;
            color: #0f172a;
        }
        .series-meta {
            color: #475569;
            font-weight: 600;
        }
        .segment-display {
            font-weight: 700;
            color: #1e293b;
        }
        .segment-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.6rem;
        }
        .segment-fields label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-weight: 700;
            color: #0f172a;
        }
        .segment-fields select {
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
            background: #ffffff;
        }
        .segment-fields select:focus {
            outline: 2px solid #2563eb;
            outline-offset: 1px;
            border-color: #2563eb;
        }
        .missing-warning {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border: 1px solid #f59e0b;
            background: #fffbeb;
            color: #92400e;
            font-weight: 700;
        }
        .question-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.1rem 1.25rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .question-title {
            font-weight: 800;
            font-size: 1.05rem;
            color: #0f172a;
        }
        .raw-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 0.75rem;
        }
        .raw-box {
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 0.7rem 0.8rem;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .raw-label {
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #475569;
            font-weight: 800;
        }
        .raw-value {
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
            font-size: 0.95rem;
            color: #0f172a;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .responses {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .response-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.95rem 1.05rem 1.1rem;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
        }
        .response-title {
            font-weight: 800;
            color: #0f172a;
        }
        .actions-table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }
        .actions-table th,
        .actions-table td {
            padding: 0.55rem 0.65rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
        }
        .actions-table th {
            background: #e2e8f0;
            font-weight: 800;
            color: #0f172a;
        }
        .actions-table tr:last-child td {
            border-bottom: none;
        }
        .deduction-box {
            border: 1px solid #c7d2fe;
            background: #eef2ff;
            color: #3730a3;
            border-radius: 10px;
            padding: 0.65rem 0.75rem;
            font-weight: 700;
        }
        .manual-fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.75rem;
        }
        .manual-fields label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-weight: 700;
            color: #0f172a;
        }
        .manual-fields input {
            background: #ffffff;
        }
        .discussion-note {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.9rem 1rem 1rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .discussion-note label {
            font-weight: 700;
            color: #0f172a;
        }
        .discussion-note textarea {
            width: 100%;
            min-height: 90px;
            resize: none;
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
            background: #ffffff;
            font-family: inherit;
        }
        .discussion-note textarea:focus {
            outline: 2px solid #2563eb;
            outline-offset: 1px;
            border-color: #2563eb;
        }
        .empty {
            padding: 1.2rem;
            border-radius: 12px;
            border: 1px dashed #94a3b8;
            color: #475569;
            font-weight: 600;
            background: #f8fafc;
        }
        .pagination {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
            align-items: center;
            justify-content: space-between;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.8rem 1rem;
            background: #f1f5f9;
            margin: 0.75rem 0 0.25rem;
            font-weight: 700;
            color: #0f172a;
        }
        .pagination .controls {
            display: inline-flex;
            gap: 0.5rem;
        }
        .pagination button {
            padding: 0.55rem 0.85rem;
        }
    </style>
</head>
<body>
<main>
    <h1>QuestOrganizer — Flux unique</h1>

    <div class="status <?php echo $dbStatus['ok'] ? 'ok' : 'error'; ?>">
        <?php echo htmlspecialchars($dbStatus['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
    </div>

    <div id="state-status" class="status info">Chargement de l'état…</div>
    <div id="save-status" class="status info">Auto-save inactive.</div>

    <section class="panel" aria-labelledby="saved-search-title">
        <h2 id="saved-search-title">Recherche discussions sauvegardées</h2>
        <div class="search-row">
            <label class="field" for="saved-search-input">
                Recherche (DiscussionID / QuestionID racine / PNJ / QueteID)
                <small>Filtrage live sur les discussions déjà présentes dans le JSON</small>
                <input id="saved-search-input" type="text" placeholder="Ex: 12, 1001, Marchand, Q-15">
            </label>
        </div>
    </section>

    <section class="panel" aria-labelledby="bdd-search-title">
        <h2 id="bdd-search-title">Recherche BDD</h2>
        <form id="bdd-search-form" autocomplete="off">
            <div class="search-row">
                <label class="field" for="bdd-quest-id">
                    QuestID
                    <small>Entrée directe vers <code>npc_questions.ID</code></small>
                    <input id="bdd-quest-id" name="questId" type="text" inputmode="numeric" placeholder="Ex: 1001" required>
                </label>
                <button id="bdd-search-button" type="submit">Charger la discussion</button>
            </div>
        </form>
    </section>

    <section id="discussions" aria-live="polite">
        <div class="empty">Aucune discussion chargée pour le moment.</div>
    </section>
</main>

<script>
    const stateStatus = document.getElementById('state-status');
    const saveStatus = document.getElementById('save-status');
    const discussionsContainer = document.getElementById('discussions');
    const searchForm = document.getElementById('bdd-search-form');
    const questIdInput = document.getElementById('bdd-quest-id');
    const searchButton = document.getElementById('bdd-search-button');
    const savedSearchInput = document.getElementById('saved-search-input');

    let currentState = null;
    let saveTimer = null;
    const pendingSeriesTokens = new Map();
    const discussionStatus = new Map();
    const collapsedDiscussions = new Map();
    const viewState = {
        query: '',
        page: 0,
        pageSize: 10,
    };
	
	function asArray(value) {
    return Array.isArray(value) ? value : [];
}
    function setStatus(element, type, message) {
        element.className = `status ${type}`;
        element.textContent = message;
    }

    function normalizeState(state) {
        if (!state || typeof state !== 'object') {
            return {
                meta: { lastUpdatedAt: null },
                discussions: [],
                manualSeries: []
            };
        }

        if (!state.meta || typeof state.meta !== 'object') {
            state.meta = { lastUpdatedAt: null };
        }

        if (Array.isArray(state.discussions)) {
            return state;
        }

        if (!state.discussions || typeof state.discussions !== 'object') {
            state.discussions = [];
            return state;
        }

        const converted = [];
        Object.keys(state.discussions).forEach((key, index) => {
            const discussion = state.discussions[key];
            if (!discussion || typeof discussion !== 'object') {
                return;
            }
            converted.push({
                discussionId: typeof discussion.discussionId === 'number' ? discussion.discussionId : index + 1,
                rootQuestionId: discussion.banner?.questId ? Number.parseInt(discussion.banner.questId, 10) : null,
                infoId: key,
                pnj: discussion.banner?.pnj ?? '',
                enabled: discussion.banner?.enabled !== false,
                series: []
            });
        });

        state.discussions = converted;
        return state;
    }

    function nextDiscussionId(discussions) {
        return discussions.reduce((maxId, discussion) => {
            const id = typeof discussion.discussionId === 'number' ? discussion.discussionId : 0;
            return Math.max(maxId, id);
        }, 0) + 1;
    }

    function ensureDiscussionShape(discussion) {
        if (!discussion.series || !Array.isArray(discussion.series)) {
            discussion.series = [];
        }
        if (typeof discussion.pnj !== 'string') {
            discussion.pnj = '';
        }
        if (typeof discussion.map !== 'string') {
            discussion.map = '';
        }
        if (typeof discussion.queteId !== 'string') {
            discussion.queteId = '';
        }
        if (typeof discussion.note !== 'string') {
            discussion.note = '';
        }
        if (typeof discussion.enabled !== 'boolean') {
            discussion.enabled = true;
        }
        if (!Object.prototype.hasOwnProperty.call(discussion, 'infoId')) {
            discussion.infoId = null;
        }
        discussion.series.forEach(series => {
            ensureSeriesShape(series);
        });
        return discussion;
    }

    function ensureSeriesShape(series) {
        if (!Object.prototype.hasOwnProperty.call(series, 'segmentNumber')) {
            series.segmentNumber = null;
        }
        if (!Object.prototype.hasOwnProperty.call(series, 'segmentTitle')) {
            series.segmentTitle = '';
        }
        return series;
    }

    function parseSegmentNumber(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }
        const parsed = Number.parseInt(String(value), 10);
        if (Number.isNaN(parsed) || parsed < 1) {
            return null;
        }
        return parsed;
    }

    function discussionMatchesQuery(discussion, query) {
        if (query === '') {
            return true;
        }

        const normalizedQuery = query.toLowerCase();
        const candidates = [
            discussion.discussionId,
            discussion.rootQuestionId,
            discussion.pnj,
            discussion.queteId,
            discussion.infoId,
        ];

        return candidates.some(value => {
            if (value === null || value === undefined) {
                return false;
            }
            return String(value).toLowerCase().includes(normalizedQuery);
        });
    }

    function computeDiscussionState(discussion) {
        const isDone = discussionStatus.get(discussion.discussionId) === true;
        return isDone ? 'Terminée' : 'À finir';
    }

    function seriesLabel(series) {
        if (series.sourceKey === 'root') {
            return 'Entrée BDD racine';
        }
        return `Suite manuelle (${series.sourceKey})`;
    }

    function describeDeduction(deduction) {
        if (!deduction) {
            return 'Aucune déduction disponible.';
        }
        if (deduction.endsDialogue) {
            return 'Fin de dialogue détectée (type=1, args=DV).';
        }
        if (deduction.finalQuestionId !== null) {
            return `Question finale détectée → QuestionID ${deduction.finalQuestionId}.`;
        }
        if (deduction.nextQuestionId !== null) {
            return `Question suivante détectée → QuestionID ${deduction.nextQuestionId}.`;
        }
        if (deduction.hasDv) {
            return 'Signal DV détecté.';
        }
        return 'Pas de suite déductible.';
    }

    function scheduleSave() {
        if (!currentState) {
            return;
        }
        setStatus(saveStatus, 'info', 'Sauvegarde en cours…');
        if (saveTimer !== null) {
            window.clearTimeout(saveTimer);
        }
        saveTimer = window.setTimeout(() => {
            void saveState();
        }, 250);
    }

    async function saveState() {
        if (!currentState) {
            return;
        }

        try {
            const response = await fetch('api/state_write.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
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

    async function loadState() {
        try {
            const response = await fetch('api/state_read.php', { cache: 'no-store' });
            const payload = await response.json();
            if (!payload.success) {
                throw new Error(payload.error || 'Lecture état impossible.');
            }
            currentState = normalizeState(payload.state);
            renderDiscussions();
            setStatus(stateStatus, 'ok', 'État chargé.');
            setStatus(saveStatus, 'info', 'Auto-save prête.');
        } catch (error) {
            setStatus(stateStatus, 'error', `Erreur chargement état: ${error.message}`);
            setStatus(saveStatus, 'error', 'Auto-save désactivée tant que l\'état n\'est pas chargé.');
        }
    }

    function findDiscussionByRoot(rootQuestionId) {
        if (!currentState) {
            return null;
        }
        return currentState.discussions.find(discussion => discussion.rootQuestionId === rootQuestionId) ?? null;
    }

    function upsertSeries(discussion, series) {
        const existingIndex = discussion.series.findIndex(item => item.sourceKey === series.sourceKey);
        if (existingIndex === -1) {
            discussion.series.push(ensureSeriesShape(series));
        } else {
            const existing = discussion.series[existingIndex];
            ensureSeriesShape(existing);
            ensureSeriesShape(series);
            const existingNumber = parseSegmentNumber(existing.segmentNumber);
            const incomingNumber = parseSegmentNumber(series.segmentNumber);
            if (incomingNumber === null && existingNumber !== null) {
                series.segmentNumber = existing.segmentNumber;
            }
            const incomingTitle = typeof series.segmentTitle === 'string' ? series.segmentTitle.trim() : '';
            const existingTitle = typeof existing.segmentTitle === 'string' ? existing.segmentTitle.trim() : '';
            if (incomingTitle === '' && existingTitle !== '') {
                series.segmentTitle = existing.segmentTitle;
            }
            discussion.series.splice(existingIndex, 1, ensureSeriesShape(series));
        }
    }

    function removeSeries(discussion, sourceKey) {
        const index = discussion.series.findIndex(series => series.sourceKey === sourceKey);
        if (index !== -1) {
            discussion.series.splice(index, 1);
        }
    }

    async function fetchSeries(questId, sourceKey) {
        const token = Symbol(sourceKey);
        pendingSeriesTokens.set(sourceKey, token);

        const response = await fetch(`api/db_lookup.php?questId=${encodeURIComponent(String(questId))}`, {
            cache: 'no-store'
        });
        const text = await response.text();
		let payload;
		try {
			payload = JSON.parse(text);
		} catch (e) {
			throw new Error(text.slice(0, 500));
		}

        if (pendingSeriesTokens.get(sourceKey) !== token) {
            return null;
        }

        if (!payload.success && response.status !== 404) {
            throw new Error(payload.error || 'Recherche BDD impossible.');
        }

        const series = payload.series;
        series.sourceKey = sourceKey;
        series.entryQuestionId = questId;
        ensureSeriesShape(series);
        return series;
    }

    function renderManualFields(response) {
        const manual = response.manual ?? { stepId: '', objectifId: '' };
        response.manual = manual;

        const wrapper = document.createElement('div');
        wrapper.className = 'manual-fields';

        const fields = [
            { key: 'stepId', label: 'ÉtapeID' },
            { key: 'objectifId', label: 'ObjectifID' }
        ];

        fields.forEach(field => {
            const label = document.createElement('label');
            label.textContent = field.label;

            const input = document.createElement('input');
            input.type = 'text';
            input.value = manual[field.key] ?? '';

            input.addEventListener('input', event => {
                const value = event.target.value.trim();
                manual[field.key] = value;
                scheduleSave();
            });

            label.appendChild(input);
            wrapper.appendChild(label);
        });

        return wrapper;
    }

    function isFinalResponse(response) {
        const actions = Array.isArray(response.actions) ? response.actions : [];
        if (actions.length !== 1) {
            return false;
        }
        const action = actions[0];
        return action?.type === 1 && action?.args === 'DV';
    }

    function renderSuiteQuestionField(discussion, node) {
        const wrapper = document.createElement('div');
        wrapper.className = 'manual-fields';

        const label = document.createElement('label');
        label.textContent = 'QuestionID suite';

        const input = document.createElement('input');
        input.type = 'text';
        input.inputMode = 'numeric';
        input.placeholder = 'Ex: 2002';
        input.value = node.manualSuiteQuestionId ?? '';

        input.addEventListener('input', event => {
            const value = event.target.value.trim();
            node.manualSuiteQuestionId = value;
            scheduleSave();

            const sourceKey = `manual:${node.question.id}`;

            if (value === '') {
                removeSeries(discussion, sourceKey);
                renderDiscussions();
                scheduleSave();
                return;
            }

            if (!/^\d+$/.test(value)) {
                setStatus(saveStatus, 'warn', 'QuestionID suite invalide (numérique attendu).');
                return;
            }

            const suiteId = Number.parseInt(value, 10);
            setStatus(saveStatus, 'info', `Chargement suite manuelle ${suiteId}…`);

            void fetchSeries(suiteId, sourceKey)
                .then(series => {
                    if (!series) {
                        return;
                    }
                    upsertSeries(discussion, series);
                    renderDiscussions();
                    scheduleSave();
                })
                .catch(error => {
                    setStatus(saveStatus, 'error', `Erreur suite manuelle: ${error.message}`);
                });
        });

        label.appendChild(input);
        wrapper.appendChild(label);
        return wrapper;
    }

    function renderResponses(discussion, node) {
        const responsesWrapper = document.createElement('div');
        responsesWrapper.className = 'responses';

        if (!Array.isArray(node.responses) || node.responses.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'empty';
            empty.textContent = 'Aucune réponse trouvée pour cette question.';
            responsesWrapper.appendChild(empty);
            return responsesWrapper;
        }

        const responses = Array.isArray(node.responses) ? node.responses : [];
		responses.forEach(response => {
            const card = document.createElement('article');
            card.className = 'response-card';

            const title = document.createElement('div');
            title.className = 'response-title';
            title.textContent = `[${response.id}] ${response.nom}`;
            card.appendChild(title);

            const table = document.createElement('table');
            table.className = 'actions-table';

            const thead = document.createElement('thead');
            const headRow = document.createElement('tr');
            ['type', 'args'].forEach(label => {
                const th = document.createElement('th');
                th.textContent = label;
                headRow.appendChild(th);
            });
            thead.appendChild(headRow);
            table.appendChild(thead);

            const tbody = document.createElement('tbody');
            const actions = Array.isArray(response.actions) ? response.actions : [];
			actions.forEach(action => {
                const row = document.createElement('tr');
                const typeCell = document.createElement('td');
                typeCell.textContent = action.type === null ? '' : String(action.type);
                const argsCell = document.createElement('td');
                argsCell.textContent = action.args ?? '';
                row.appendChild(typeCell);
                row.appendChild(argsCell);
                tbody.appendChild(row);
            });
            table.appendChild(tbody);
            card.appendChild(table);

            const deduction = document.createElement('div');
            deduction.className = 'deduction-box';
            deduction.textContent = describeDeduction(response.deduction);
            card.appendChild(deduction);

            card.appendChild(renderManualFields(response));

            if (isFinalResponse(response)) {
                card.appendChild(renderSuiteQuestionField(discussion, node));
            }
            responsesWrapper.appendChild(card);
        });

        return responsesWrapper;
    }

    function renderQuestionCard(discussion, node) {
        const card = document.createElement('article');
        card.className = 'question-card';

        const title = document.createElement('div');
        title.className = 'question-title';
        title.textContent = `[${node.question.id}] ${node.question.description}`;
        card.appendChild(title);

        const rawGrid = document.createElement('div');
        rawGrid.className = 'raw-grid';

        const rawFields = [
            ['responses', node.question.raw.responses],
            ['params', node.question.raw.params],
            ['cond', node.question.raw.cond],
            ['ifFalse', node.question.raw.ifFalse]
        ];

        rawFields.forEach(([label, value]) => {
            const box = document.createElement('div');
            box.className = 'raw-box';

            const rawLabel = document.createElement('div');
            rawLabel.className = 'raw-label';
            rawLabel.textContent = label;

            const rawValue = document.createElement('div');
            rawValue.className = 'raw-value';
            rawValue.textContent = value ?? '';

            box.appendChild(rawLabel);
            box.appendChild(rawValue);
            rawGrid.appendChild(box);
        });

        card.appendChild(rawGrid);
        card.appendChild(renderResponses(discussion, node));

        if (!Array.isArray(node.responses) || node.responses.length === 0) {
            card.appendChild(renderSuiteQuestionField(discussion, node));
        }
        return card;
    }

    function renderSeries(discussion, series) {
        const seriesWrapper = document.createElement('section');
        seriesWrapper.className = 'series';

        const header = document.createElement('div');
        header.className = 'series-header';

        const title = document.createElement('div');
        title.className = 'series-title';
        title.textContent = seriesLabel(series);

        const meta = document.createElement('div');
        meta.className = 'series-meta';
        meta.textContent = `Entrée QuestionID ${series.entryQuestionId}`;

        const segmentDisplay = document.createElement('div');
        segmentDisplay.className = 'segment-display';

        const updateSegmentDisplay = () => {
            const parts = [];
            const numberValue = parseSegmentNumber(series.segmentNumber);
            if (numberValue !== null) {
                parts.push(`N° ${numberValue}`);
            }
            const titleValue = typeof series.segmentTitle === 'string' ? series.segmentTitle.trim() : '';
            if (titleValue !== '') {
                parts.push(titleValue);
            }
            segmentDisplay.textContent = parts.length > 0 ? parts.join(' · ') : 'Segment';
        };

        const segmentFields = document.createElement('div');
        segmentFields.className = 'segment-fields';

        const numberLabel = document.createElement('label');
        numberLabel.textContent = 'N° segment';
        const numberInput = document.createElement('input');
        numberInput.type = 'number';
        numberInput.min = '1';
        numberInput.step = '1';
        numberInput.inputMode = 'numeric';
        numberInput.placeholder = 'Ex: 1';
        numberInput.value = series.segmentNumber ?? '';
        numberInput.addEventListener('input', event => {
            const raw = event.target.value.trim();
            if (raw === '') {
                series.segmentNumber = null;
                updateSegmentDisplay();
                scheduleSave();
                return;
            }
            if (!/^\d+$/.test(raw)) {
                setStatus(saveStatus, 'warn', 'Numéro de segment invalide (entier positif attendu).');
                return;
            }
            const parsed = Number.parseInt(raw, 10);
            if (parsed < 1) {
                setStatus(saveStatus, 'warn', 'Numéro de segment invalide (>= 1).');
                return;
            }
            series.segmentNumber = parsed;
            updateSegmentDisplay();
            scheduleSave();
        });
        numberLabel.appendChild(numberInput);

        const titleLabel = document.createElement('label');
        titleLabel.textContent = 'Titre segment';
        const titleSelect = document.createElement('select');
        const titleOptions = [
            { value: '', label: '—' },
            { value: 'Première question', label: 'Première question' },
            { value: 'Suite question', label: 'Suite question' },
            { value: 'Question d’attente', label: 'Question d’attente' },
            { value: 'Question validation', label: 'Question validation' },
            { value: 'Question finale', label: 'Question finale' },
        ];
        titleOptions.forEach(option => {
            const optionEl = document.createElement('option');
            optionEl.value = option.value;
            optionEl.textContent = option.label;
            titleSelect.appendChild(optionEl);
        });
        titleSelect.value = series.segmentTitle ?? '';
        titleSelect.addEventListener('change', event => {
            series.segmentTitle = event.target.value;
            updateSegmentDisplay();
            scheduleSave();
        });
        titleLabel.appendChild(titleSelect);

        segmentFields.appendChild(numberLabel);
        segmentFields.appendChild(titleLabel);

        header.appendChild(title);
        header.appendChild(meta);
        header.appendChild(segmentDisplay);
        header.appendChild(segmentFields);
        seriesWrapper.appendChild(header);

        updateSegmentDisplay();

        if (series.missingQuestionId !== null) {
            const warning = document.createElement('div');
            warning.className = 'missing-warning';
            warning.textContent = `QuestionID ${series.missingQuestionId} introuvable en BDD.`;
            seriesWrapper.appendChild(warning);
        }

        series.nodes.forEach(node => {
            seriesWrapper.appendChild(renderQuestionCard(discussion, node));
        });

        return seriesWrapper;
    }

    function renderDiscussionHeader(discussion) {
        const header = document.createElement('div');
        header.className = 'discussion-header';

        const infoItem = document.createElement('div');
        infoItem.className = 'header-item';
        const infoLabel = document.createElement('div');
        infoLabel.className = 'header-label';
        infoLabel.textContent = 'ID Discussion';
        const infoValue = document.createElement('div');
        infoValue.className = 'header-value';
        infoValue.textContent = discussion.discussionId ?? '';
        infoItem.appendChild(infoLabel);
        infoItem.appendChild(infoValue);

        const rootItem = document.createElement('div');
        rootItem.className = 'header-item';
        const rootLabel = document.createElement('div');
        rootLabel.className = 'header-label';
        rootLabel.textContent = 'QuestionID racine';
        const rootValue = document.createElement('div');
        rootValue.className = 'header-value';
        rootValue.textContent = discussion.rootQuestionId === null ? '' : String(discussion.rootQuestionId);
        rootItem.appendChild(rootLabel);
        rootItem.appendChild(rootValue);

        const pnjItem = document.createElement('div');
        pnjItem.className = 'header-item';
        const pnjLabel = document.createElement('div');
        pnjLabel.className = 'header-label';
        pnjLabel.textContent = 'PNJ';
        const pnjInput = document.createElement('input');
        pnjInput.type = 'text';
        pnjInput.value = discussion.pnj ?? '';
        pnjInput.placeholder = 'Nom du PNJ';
        pnjInput.addEventListener('input', event => {
            discussion.pnj = event.target.value.trim();
            scheduleSave();
        });
        pnjItem.appendChild(pnjLabel);
        pnjItem.appendChild(pnjInput);

        const mapItem = document.createElement('div');
        mapItem.className = 'header-item';
        const mapLabel = document.createElement('div');
        mapLabel.className = 'header-label';
        mapLabel.textContent = 'MAP';
        const mapInput = document.createElement('input');
        mapInput.type = 'text';
        mapInput.value = discussion.map ?? '';
        mapInput.placeholder = 'Nom de la map';
        mapInput.addEventListener('input', event => {
            discussion.map = event.target.value.trim();
            scheduleSave();
        });
        mapItem.appendChild(mapLabel);
        mapItem.appendChild(mapInput);

        const queteItem = document.createElement('div');
        queteItem.className = 'header-item';
        const queteLabel = document.createElement('div');
        queteLabel.className = 'header-label';
        queteLabel.textContent = 'QueteID';
        const queteInput = document.createElement('input');
        queteInput.type = 'text';
        queteInput.value = discussion.queteId ?? '';
        queteInput.placeholder = 'ID manuel';
        queteInput.addEventListener('input', event => {
            discussion.queteId = event.target.value.trim();
            scheduleSave();
        });
        queteItem.appendChild(queteLabel);
        queteItem.appendChild(queteInput);

        const collapseItem = document.createElement('div');
        collapseItem.className = 'header-item header-button';
        const collapseLabel = document.createElement('div');
        collapseLabel.className = 'header-label';
        collapseLabel.textContent = 'Affichage';
        const collapseButton = document.createElement('button');
        collapseButton.type = 'button';
        const isCollapsed = collapsedDiscussions.get(discussion.discussionId) === true;
        collapseButton.textContent = isCollapsed ? 'Ouvrir' : 'Réduire';
        collapseButton.addEventListener('click', () => {
            const nextState = !(collapsedDiscussions.get(discussion.discussionId) === true);
            collapsedDiscussions.set(discussion.discussionId, nextState);
            renderDiscussions();
        });
        collapseItem.appendChild(collapseLabel);
        collapseItem.appendChild(collapseButton);

        const toggleItem = document.createElement('div');
        toggleItem.className = 'toggle-row header-item hide-when-collapsed';
        const toggleLabel = document.createElement('div');
        toggleLabel.className = 'header-label';
        toggleLabel.textContent = 'Switch ON/OFF';
        const toggleControl = document.createElement('label');
        toggleControl.className = 'toggle-control';
        const toggleInput = document.createElement('input');
        toggleInput.type = 'checkbox';
        toggleInput.checked = discussionStatus.get(discussion.discussionId) === true;
        const toggleText = document.createElement('span');
        toggleText.textContent = toggleInput.checked ? 'Terminée' : 'À finir';
        toggleInput.addEventListener('change', () => {
            discussionStatus.set(discussion.discussionId, toggleInput.checked);
            renderDiscussions();
        });
        toggleControl.appendChild(toggleInput);
        toggleControl.appendChild(toggleText);
        toggleItem.appendChild(toggleLabel);
        toggleItem.appendChild(toggleControl);

        const stateItem = document.createElement('div');
        stateItem.className = 'header-item hide-when-collapsed';
        const stateLabel = document.createElement('div');
        stateLabel.className = 'header-label';
        stateLabel.textContent = 'État';
        const stateValue = document.createElement('div');
        const stateText = computeDiscussionState(discussion);
        stateValue.className = `discussion-state ${stateText === 'Terminée' ? 'done' : 'pending'}`;
        stateValue.textContent = stateText;
        stateItem.appendChild(stateLabel);
        stateItem.appendChild(stateValue);

        const deleteItem = document.createElement('div');
        deleteItem.className = 'header-item hide-when-collapsed';
        const deleteLabel = document.createElement('div');
        deleteLabel.className = 'header-label';
        deleteLabel.textContent = 'Suppression';
        const deleteButton = document.createElement('button');
        deleteButton.type = 'button';
        deleteButton.textContent = 'Supprimer';
        deleteButton.addEventListener('click', () => {
            if (!currentState) {
                return;
            }
            currentState.discussions = currentState.discussions.filter(
                item => item.discussionId !== discussion.discussionId
            );
            discussionStatus.delete(discussion.discussionId);
            renderDiscussions();
            scheduleSave();
        });
        deleteItem.appendChild(deleteLabel);
        deleteItem.appendChild(deleteButton);

        header.appendChild(infoItem);
        header.appendChild(rootItem);
        header.appendChild(pnjItem);
        header.appendChild(mapItem);
        header.appendChild(queteItem);
        header.appendChild(collapseItem);
        header.appendChild(toggleItem);
        header.appendChild(stateItem);
        header.appendChild(deleteItem);

        return header;
    }

    function renderDiscussionNote(discussion) {
        const wrapper = document.createElement('div');
        wrapper.className = 'discussion-note';

        const label = document.createElement('label');
        label.textContent = 'Note';

        const textarea = document.createElement('textarea');
        textarea.value = discussion.note ?? '';
        textarea.placeholder = 'Note libre';

        const resize = () => {
            textarea.style.height = 'auto';
            textarea.style.height = `${textarea.scrollHeight}px`;
        };

        textarea.addEventListener('input', event => {
            discussion.note = event.target.value;
            resize();
            scheduleSave();
        });

        resize();

        wrapper.appendChild(label);
        wrapper.appendChild(textarea);
        return wrapper;
    }

    function renderPagination(totalCount, page, pageSize) {
        const totalPages = Math.max(1, Math.ceil(totalCount / pageSize));
        const wrapper = document.createElement('div');
        wrapper.className = 'pagination';

        const info = document.createElement('div');
        info.textContent = `Affichage ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, totalCount)} sur ${totalCount}`;

        const controls = document.createElement('div');
        controls.className = 'controls';

        const prevButton = document.createElement('button');
        prevButton.type = 'button';
        prevButton.textContent = '10 précédentes';
        prevButton.disabled = page === 0;
        prevButton.addEventListener('click', () => {
            viewState.page = Math.max(0, viewState.page - 1);
            renderDiscussions();
        });

        const nextButton = document.createElement('button');
        nextButton.type = 'button';
        nextButton.textContent = '10 suivantes';
        nextButton.disabled = page >= totalPages - 1;
        nextButton.addEventListener('click', () => {
            viewState.page = Math.min(totalPages - 1, viewState.page + 1);
            renderDiscussions();
        });

        controls.appendChild(prevButton);
        controls.appendChild(nextButton);

        wrapper.appendChild(info);
        wrapper.appendChild(controls);
        return wrapper;
    }

    function renderDiscussions() {
        if (!currentState) {
            return;
        }

        discussionsContainer.innerHTML = '';

        if (!Array.isArray(currentState.discussions) || currentState.discussions.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'empty';
            empty.textContent = 'Aucune discussion chargée pour le moment.';
            discussionsContainer.appendChild(empty);
            return;
        }

        const sorted = [...currentState.discussions]
            .map(ensureDiscussionShape)
            .sort((a, b) => b.discussionId - a.discussionId);

        const filtered = sorted.filter(discussion => discussionMatchesQuery(discussion, viewState.query));

        if (filtered.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'empty';
            empty.textContent = 'Aucune discussion ne correspond à la recherche.';
            discussionsContainer.appendChild(empty);
            return;
        }

        let visible = filtered;
        if (viewState.query === '') {
            const totalPages = Math.max(1, Math.ceil(filtered.length / viewState.pageSize));
            if (viewState.page > totalPages - 1) {
                viewState.page = totalPages - 1;
            }
            const start = viewState.page * viewState.pageSize;
            visible = filtered.slice(start, start + viewState.pageSize);
            discussionsContainer.appendChild(renderPagination(filtered.length, viewState.page, viewState.pageSize));
        } else {
            viewState.page = 0;
        }

        visible.forEach(discussion => {
            ensureDiscussionShape(discussion);
            if (!collapsedDiscussions.has(discussion.discussionId)) {
                collapsedDiscussions.set(discussion.discussionId, true);
            }
            const isCollapsed = collapsedDiscussions.get(discussion.discussionId) === true;

            const discussionEl = document.createElement('section');
            discussionEl.className = 'discussion';
            discussionEl.id = `discussion-${discussion.discussionId}`;
            if (isCollapsed) {
                discussionEl.classList.add('collapsed');
            }

            discussionEl.appendChild(renderDiscussionHeader(discussion));

            const seriesWithIndex = discussion.series.map((series, index) => ({ series, index }));
            const orderedSeries = seriesWithIndex
                .sort((a, b) => {
                    const aNumber = parseSegmentNumber(a.series.segmentNumber);
                    const bNumber = parseSegmentNumber(b.series.segmentNumber);
                    if (aNumber !== null && bNumber !== null) {
                        if (aNumber !== bNumber) {
                            return aNumber - bNumber;
                        }
                        return a.index - b.index;
                    }
                    if (aNumber !== null) {
                        return -1;
                    }
                    if (bNumber !== null) {
                        return 1;
                    }
                    return a.index - b.index;
                })
                .map(item => item.series);

            orderedSeries.forEach(series => {
                discussionEl.appendChild(renderSeries(discussion, series));
            });

            discussionEl.appendChild(renderDiscussionNote(discussion));

            discussionsContainer.appendChild(discussionEl);
        });
    }

    async function handleRootSearch(event) {
        event.preventDefault();
        if (!currentState) {
            return;
        }

        const questIdRaw = questIdInput.value.trim();
        if (!/^\d+$/.test(questIdRaw)) {
            setStatus(stateStatus, 'warn', 'Veuillez saisir un QuestID numérique.');
            return;
        }

        const questId = Number.parseInt(questIdRaw, 10);
        searchButton.disabled = true;
        setStatus(stateStatus, 'info', `Recherche BDD en cours pour ${questId}…`);

        try {
            const series = await fetchSeries(questId, 'root');
            if (!series || !Array.isArray(series.nodes) || series.nodes.length === 0) {
                throw new Error(`Aucune question trouvée pour QuestID ${questId}.`);
            }

            let discussion = findDiscussionByRoot(questId);
            const isNewDiscussion = !discussion;

            if (!discussion) {
                discussion = ensureDiscussionShape({
                    discussionId: nextDiscussionId(currentState.discussions),
                    rootQuestionId: questId,
                    infoId: null,
                    pnj: '',
                    map: '',
                    queteId: '',
                    note: '',
                    enabled: true,
                    series: []
                });
                currentState.discussions.push(discussion);
            }

            upsertSeries(discussion, series);
            renderDiscussions();
            scheduleSave();

            setStatus(stateStatus, 'ok', isNewDiscussion
                ? `Discussion créée pour QuestID ${questId}.`
                : `Discussion mise à jour pour QuestID ${questId}.`);

            const discussionEl = document.getElementById(`discussion-${discussion.discussionId}`);
            if (discussionEl) {
                discussionEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (error) {
            setStatus(stateStatus, 'error', `Erreur recherche BDD: ${error.message}`);
        } finally {
            searchButton.disabled = false;
        }
    }

    savedSearchInput.addEventListener('input', event => {
        viewState.query = event.target.value.trim();
        viewState.page = 0;
        renderDiscussions();
    });

    searchForm.addEventListener('submit', handleRootSearch);

    loadState();
</script>
</body>
</html>
