<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/web.php';
$qoWebConfig = qo_web_config();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>QuestOrganizer</title>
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
        main {
            max-width: 1250px;
        }
        select {
            padding: 0.65rem 0.75rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 1rem;
            background: #ffffff;
        }
        button.small {
            padding: 0.35rem 0.65rem;
            font-size: 0.85rem;
            border-radius: 8px;
        }
        button.secondary {
            background: #475569;
        }
        button.secondary:hover {
            background: #334155;
        }
        button.danger {
            background: #b91c1c;
        }
        button.danger:hover {
            background: #991b1b;
        }
        .sources-list {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            margin-top: 0.6rem;
            font-weight: 600;
        }
        .sources-list .source-line {
            padding: 0.4rem 0.6rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .sources-list .source-line.ko {
            border-color: #ef4444;
            background: #fef2f2;
            color: #991b1b;
        }
        .sources-list .source-path {
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
            font-size: 0.82rem;
            color: #475569;
            font-weight: 500;
        }
        .badge {
            display: inline-block;
            padding: 0.05rem 0.45rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            margin-right: 0.35rem;
            vertical-align: middle;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .badge.swf { background: #dbeafe; color: #1e40af; border-color: #93c5fd; }
        .badge.base { background: #fef3c7; color: #92400e; border-color: #fcd34d; }
        .badge.lua { background: #ede9fe; color: #5b21b6; border-color: #c4b5fd; }
        .badge.manuel { background: #dcfce7; color: #166534; border-color: #86efac; }
        .badge.ecart { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .badge.absent { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .badge.traite { background: #dcfce7; color: #166534; border-color: #86efac; }
        .badge.partiel { background: #ffedd5; color: #9a3412; border-color: #fdba74; }
        .badge.inventorie { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.75rem;
            font-size: 0.93rem;
        }
        .results-table th, .results-table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 0.45rem 0.5rem;
            text-align: left;
            vertical-align: top;
        }
        .results-table th {
            background: #e2e8f0;
        }
        .results-table td.num {
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
            font-weight: 700;
            white-space: nowrap;
        }
        .origin-line {
            margin-bottom: 0.25rem;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .origin-line.clamp {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            cursor: pointer;
        }
        .relation {
            color: #475569;
            font-size: 0.85rem;
        }
        .sheet {
            border: 2px solid #2563eb;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        .sheet-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }
        .sheet table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }
        .sheet th, .sheet td {
            border: 1px solid #e2e8f0;
            padding: 0.4rem 0.5rem;
            text-align: left;
            vertical-align: top;
        }
        .sheet th {
            background: #f1f5f9;
        }
        pre.script {
            background: #0f172a;
            color: #e2e8f0;
            padding: 0.75rem;
            border-radius: 10px;
            overflow-x: auto;
            font-size: 0.85rem;
            max-height: 480px;
        }
        .note-small {
            color: #475569;
            font-size: 0.88rem;
            font-weight: 600;
        }
        details.qnode {
            border-left: 4px solid #2563eb;
            padding-left: 0.8rem;
            margin: 0.4rem 0;
        }
        details.qnode > summary {
            cursor: pointer;
            font-weight: 800;
            padding: 0.35rem 0;
        }
        details.qnode.iffalse {
            border-left-color: #f59e0b;
        }
        details.qnode.manual {
            border-left-color: #16a34a;
        }
        .children {
            margin-left: 0.6rem;
        }
        .child-label {
            font-weight: 700;
            color: #334155;
            margin-top: 0.4rem;
        }
        .ref-node {
            padding: 0.45rem 0.7rem;
            border: 1px dashed #94a3b8;
            border-radius: 10px;
            margin: 0.3rem 0;
            color: #334155;
            font-weight: 600;
        }
        .text-block {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .highlight {
            outline: 3px solid #f59e0b;
            outline-offset: 2px;
        }
        textarea.export {
            width: 100%;
            min-height: 220px;
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
            font-size: 0.85rem;
        }
        .npc-hint {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            font-weight: 600;
        }
    </style>
</head>
<body>
<main>
    <h1>QuestOrganizer</h1>

    <section class="panel" aria-labelledby="sources-title">
        <h2 id="sources-title">Sources</h2>
        <div id="sources-summary" class="status info">Lecture des sources…</div>
        <details id="sources-details">
            <summary class="note-small">Détail des sources (chemins dans config/config.txt et config/sources.txt)</summary>
            <div id="sources-list" class="sources-list"></div>
        </details>
    </section>

    <div id="state-status" class="status info">Chargement de l'état…</div>
    <div id="save-status" class="status info">Auto-save inactive.</div>

    <section class="panel" aria-labelledby="search-title">
        <h2 id="search-title">Recherche dans les sources</h2>
        <form id="search-form" autocomplete="off">
            <div class="search-row">
                <label class="field" for="search-input">
                    Mot ou numéro
                    <small>Ex : wabbit, potion, Otomaï, 397, 184. Sans tenir compte des accents ni des majuscules.</small>
                    <input id="search-input" type="text" placeholder="Ex: wabbit ou 397" required>
                </label>
                <label class="field" for="search-mode">
                    Chercher
                    <small>Auto : un nombre = numéro, sinon mot</small>
                    <select id="search-mode">
                        <option value="auto">Auto</option>
                        <option value="mot">Un mot (dans les textes)</option>
                        <option value="numero">Un numéro (et ce qui le cite)</option>
                    </select>
                </label>
                <button id="search-button" type="submit">Chercher</button>
                <label class="field" for="web-mode">
                    Bouton « Chercher sur le web »
                    <small>« Dofus rétro » est toujours ajouté. Sites : config/web.txt</small>
                    <select id="web-mode">
                        <option value="web">Sur tout le web</option>
                        <option value="sites">Sur mes sites</option>
                    </select>
                </label>
            </div>
        </form>
        <div id="web-status"></div>
        <div id="search-results"></div>
    </section>

    <section id="sheet-area" aria-live="polite"></section>

    <section class="panel" aria-labelledby="saved-search-title">
        <h2 id="saved-search-title">Discussions enregistrées</h2>
        <div class="search-row">
            <label class="field" for="saved-search-input">
                Filtrer (DiscussionID / QuestionID racine / PNJ / MAP / QueteID)
                <small>Filtrage live sur les discussions déjà présentes dans le JSON</small>
                <input id="saved-search-input" type="text" placeholder="Ex: 12, 1001, Marchand, Q-15">
            </label>
            <label class="field" for="bdd-quest-id">
                Ouvrir une discussion par son QuestionID
                <small>Numéro d'une question PNJ (npc_questions.ID = D.q du SWF)</small>
                <input id="bdd-quest-id" type="text" inputmode="numeric" placeholder="Ex: 386">
            </label>
            <button id="bdd-search-button" type="button">Ouvrir la discussion</button>
        </div>
    </section>

    <section id="discussions" aria-live="polite">
        <div class="empty">Aucune discussion chargée pour le moment.</div>
    </section>
</main>

<script>
    'use strict';

    /*
     * QuestOrganizer — page unique.
     * Sources (lecture seule) : SWF du client, scripts Lua, base du game. Chaque texte affiché porte son origine.
     * Travail de Law379 (annotations) : data/state.json, enregistré automatiquement.
     */

    const sourcesSummary = document.getElementById('sources-summary');
    const sourcesList = document.getElementById('sources-list');
    const stateStatus = document.getElementById('state-status');
    const saveStatus = document.getElementById('save-status');
    const searchForm = document.getElementById('search-form');
    const searchInput = document.getElementById('search-input');
    const searchMode = document.getElementById('search-mode');
    const searchButton = document.getElementById('search-button');
    const searchResults = document.getElementById('search-results');
    const sheetArea = document.getElementById('sheet-area');
    const discussionsContainer = document.getElementById('discussions');
    const questIdInput = document.getElementById('bdd-quest-id');
    const openButton = document.getElementById('bdd-search-button');
    const savedSearchInput = document.getElementById('saved-search-input');
    const webMode = document.getElementById('web-mode');
    const webStatus = document.getElementById('web-status');
    const WEB_CONFIG = <?= json_encode($qoWebConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    let currentState = null;
    let saveTimer = null;
    let saveInFlight = false;
    let saveAgain = false;
    let saveBlocked = false;
    const treeCache = new Map();      // racine -> réponse de api/question_tree.php
    const treeErrors = new Map();     // racine -> message d'erreur
    const collapsedDiscussions = new Map();
    const viewState = { query: '', page: 0, pageSize: 10 };

    const SEGMENT_TITLES = ['', 'Première question', 'Suite question', 'Question d’attente', 'Question validation', 'Question finale'];
    const KIND_LABELS = {
        quete: 'Quête', etape: 'Étape (client)', objectif: 'Objectif (client)', pnj: 'PNJ',
        question: 'Question', reponse: 'Réponse', lua: 'Script Lua'
    };
    const SOURCE_LABELS = { swf: 'SWF', base: 'Base', lua: 'Lua', manuel: 'Manuel' };

    /* ---------- Outils ---------- */

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined && text !== null) {
            node.textContent = text;
        }
        return node;
    }

    function badge(kind, text) {
        return el('span', `badge ${kind}`, text ?? SOURCE_LABELS[kind] ?? kind);
    }

    function statusBadge(status) {
        const cls = { 'traité': 'traite', 'partiel': 'partiel', 'inventorié': 'inventorie' }[status] ?? 'absent';
        return badge(cls, status);
    }

    function button(label, onClick, className) {
        const b = el('button', `small ${className ?? ''}`.trim(), label);
        b.type = 'button';
        b.addEventListener('click', onClick);
        return b;
    }

    /* ---------- Recherche sur le web (ouvre seulement la recherche, ne lit aucune page) ---------- */

    /** Texte du jeu → mots de recherche : sans #1, #2… ni balises, 20 mots au plus. */
    function webWords(text) {
        if (text === null || text === undefined) {
            return '';
        }
        const words = String(text)
            .replace(/<[^>]*>/g, ' ')
            .replace(/#\d+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim()
            .split(' ')
            .filter(Boolean);
        return words.slice(0, 20).join(' ');
    }

    function openWebSearch(words) {
        webStatus.innerHTML = '';
        if (!WEB_CONFIG.ok) {
            webStatus.appendChild(el('div', 'status error', WEB_CONFIG.error));
            return;
        }
        let query = `Dofus rétro ${words}`;
        if (webMode.value === 'sites') {
            if (WEB_CONFIG.sites.length === 0) {
                webStatus.appendChild(el('div', 'status error', 'Aucun site dans config/web.txt : choisissez « Sur tout le web » ou ajoutez un site.'));
                webStatus.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            query += ' (' + WEB_CONFIG.sites.map(site => `site:${site}`).join(' OR ') + ')';
        }
        window.open(WEB_CONFIG.engine + encodeURIComponent(query), '_blank', 'noopener');
    }

    /** Bouton « Chercher sur le web », ou rien si le texte ne donne aucun mot. */
    function webButtons(text) {
        const words = webWords(text);
        return words === '' ? [] : [button('Chercher sur le web', () => openWebSearch(words), 'secondary')];
    }

    /** Le bouton seul sur sa ligne (dans une fiche ou l'arbre), à sa taille. */
    function webLine(text) {
        const line = el('div', 'origin-line');
        webButtons(text).forEach(b => line.appendChild(b));
        return line;
    }

    function setStatus(element, type, message) {
        element.className = `status ${type}`;
        element.textContent = message;
    }

    function fileName(path) {
        return String(path ?? '').split('/').pop();
    }

    async function getJson(url) {
        const response = await fetch(url, { cache: 'no-store' });
        const text = await response.text();
        let payload;
        try {
            payload = JSON.parse(text);
        } catch (e) {
            throw new Error(`Réponse illisible du serveur : ${text.slice(0, 400)}`);
        }
        if (!payload.success) {
            throw new Error(payload.error || 'Erreur inconnue.');
        }
        return payload;
    }

    /** Une ligne « [SWF] texte » ; texte absent = la source n'a rien. */
    function originLine(source, text, extraBadges) {
        const line = el('div', 'origin-line');
        line.appendChild(badge(source));
        (extraBadges ?? []).forEach(b => line.appendChild(b));
        if (text === null || text === undefined) {
            line.appendChild(badge('absent', 'absent'));
        } else {
            line.appendChild(document.createTextNode(text === '' ? '(texte vide)' : text));
        }
        return line;
    }

    /** Bloc « SWF / Base » avec la comparaison. */
    function textsBlock(swf, swfAvailable, base, baseAvailable, compare) {
        const block = el('div', 'text-block');
        if (!swfAvailable) {
            block.appendChild(originLine('swf', null, [badge('absent', 'source SWF indisponible')]));
        } else {
            block.appendChild(originLine('swf', swf));
        }
        if (!baseAvailable) {
            block.appendChild(originLine('base', null, [badge('absent', 'base indisponible')]));
        } else if (base === null) {
            block.appendChild(originLine('base', null));
        } else if (compare === 'identique') {
            const line = el('div', 'origin-line');
            line.appendChild(badge('base'));
            line.appendChild(document.createTextNode('identique au SWF'));
            block.appendChild(line);
        } else {
            block.appendChild(originLine('base', base, compare === 'different' && swf !== null ? [badge('ecart', 'écart avec le SWF')] : []));
        }
        return block;
    }

    /* ---------- Sources ---------- */

    async function loadSources() {
        try {
            const payload = await getJson('api/sources_status.php');
            sourcesList.innerHTML = '';
            let ko = 0;
            payload.sources.forEach(source => {
                const line = el('div', `source-line ${source.ok ? '' : 'ko'}`);
                line.appendChild(el('span', null, `${source.ok ? '✔' : '✖'} ${source.label} : ${source.message}`));
                if (source.path) {
                    line.appendChild(el('div', 'source-path', source.path));
                }
                sourcesList.appendChild(line);
                if (!source.ok) {
                    ko++;
                }
            });
            if (ko === 0) {
                setStatus(sourcesSummary, 'ok', `Toutes les sources sont lues (${payload.sources.length}).`);
            } else {
                setStatus(sourcesSummary, 'warn', `${ko} source(s) indisponible(s) sur ${payload.sources.length} : ce qu'elles contiennent n'apparaîtra pas. Voir le détail.`);
                document.getElementById('sources-details').open = true;
            }
        } catch (error) {
            setStatus(sourcesSummary, 'error', `Lecture des sources impossible : ${error.message}`);
        }
    }

    /* ---------- Recherche ---------- */

    async function runSearch(query, mode) {
        searchInput.value = query;
        searchMode.value = mode;
        searchButton.disabled = true;
        searchResults.innerHTML = '';
        searchResults.appendChild(el('div', 'status info', `Recherche de « ${query} »…`));
        try {
            const payload = await getJson(`api/search.php?q=${encodeURIComponent(query)}&mode=${encodeURIComponent(mode)}`);
            renderSearch(payload.search);
        } catch (error) {
            searchResults.innerHTML = '';
            searchResults.appendChild(el('div', 'status error', `Erreur de recherche : ${error.message}`));
        } finally {
            searchButton.disabled = false;
        }
    }

    function renderSearch(search) {
        searchResults.innerHTML = '';
        const head = el('div', 'status info',
            `${search.total} résultat(s) pour ${search.mode === 'numero' ? 'le numéro' : 'le mot'} « ${search.query} », triés par sorte puis par numéro.`
            + (search.truncated ? ` Seuls les ${search.max} premiers sont affichés : précisez la recherche.` : ''));
        searchResults.appendChild(head);
        if (search.results.length === 0) {
            searchResults.appendChild(el('div', 'empty', 'Rien trouvé dans les sources disponibles. Ce qui manque reste à chercher à la main (sites, base…).'));
            return;
        }
        // Filtre par sorte (Quête, Question…), avec le nombre de résultats de chacune.
        const counts = {};
        search.results.forEach(r => { counts[r.kind] = (counts[r.kind] ?? 0) + 1; });
        const filterRow = el('div', 'npc-hint');
        filterRow.appendChild(el('span', 'note-small', 'Afficher :'));
        const applyFilter = kind => {
            table.querySelectorAll('tbody tr').forEach(tr => {
                tr.style.display = kind === null || tr.dataset.kind === kind ? '' : 'none';
            });
        };
        filterRow.appendChild(button(`Tout (${search.results.length})`, () => applyFilter(null), 'secondary'));
        Object.keys(KIND_LABELS).filter(kind => counts[kind]).forEach(kind => {
            filterRow.appendChild(button(`${KIND_LABELS[kind]} (${counts[kind]})`, () => applyFilter(kind), 'secondary'));
        });
        searchResults.appendChild(filterRow);

        const table = el('table', 'results-table');
        const headRow = el('tr');
        ['Sorte', 'N°', 'Ce que disent les sources', 'Lien avec la recherche', ''].forEach(label => headRow.appendChild(el('th', null, label)));
        const thead = el('thead');
        thead.appendChild(headRow);
        table.appendChild(thead);
        const tbody = el('tbody');
        search.results.forEach(result => {
            const row = el('tr');
            row.dataset.kind = result.kind;
            row.appendChild(el('td', null, KIND_LABELS[result.kind] ?? result.kind));
            row.appendChild(el('td', 'num', result.kind === 'lua' ? (result.id || '') : String(result.id)));

            const texts = el('td');
            result.origins.forEach(origin => {
                const extra = [];
                if (origin.source === 'base' && result.compare === 'identique') {
                    const same = el('div', 'origin-line');
                    same.appendChild(badge('base'));
                    same.appendChild(document.createTextNode('identique au SWF'));
                    texts.appendChild(same);
                    return;
                }
                if (origin.source === 'base' && result.compare === 'different' && result.origins.some(o => o.source === 'swf')) {
                    extra.push(badge('ecart', 'écart'));
                }
                const line = originLine(origin.source, origin.text, extra);
                line.classList.add('clamp');
                line.title = 'Cliquer pour voir tout le texte';
                line.addEventListener('click', () => line.classList.toggle('clamp'));
                texts.appendChild(line);
            });
            if (result.foundIn && result.kind !== 'lua') {
                texts.appendChild(el('div', 'relation', `trouvé dans : ${result.foundIn.map(s => SOURCE_LABELS[s] ?? s).join(', ')}`));
            }
            row.appendChild(texts);

            const relations = el('td', 'relation', (result.relations ?? []).join(' ; '));
            row.appendChild(relations);

            const actions = el('td');
            actionButtonsFor(result).forEach(b => actions.appendChild(b));
            row.appendChild(actions);
            tbody.appendChild(row);
        });
        table.appendChild(tbody);
        searchResults.appendChild(table);
    }

    function actionButtonsFor(result) {
        const buttons = [];
        switch (result.kind) {
            case 'question':
                buttons.push(button('Ouvrir le dialogue', () => openDiscussion(result.id)));
                break;
            case 'pnj':
                buttons.push(button('Fiche PNJ', () => showNpcSheet(result.id)));
                break;
            case 'quete':
                buttons.push(button('Fiche quête', () => showQuestSheet(result.id)));
                break;
            case 'lua':
                buttons.push(button('Voir le script', () => showLuaSheet(result.path)));
                break;
            default:
                break;
        }
        if (result.kind !== 'lua') {
            buttons.push(button(`Tout sur ${result.id}`, () => runSearch(String(result.id), 'numero'), 'secondary'));
        }
        if (['quete', 'pnj', 'question', 'reponse'].includes(result.kind)) {
            // Le nom ou le texte du client d'abord ; pour un PNJ, la base ne donne pas de nom.
            const swf = result.origins.find(o => o.source === 'swf' && o.text);
            const base = result.kind === 'pnj' ? null : result.origins.find(o => o.source === 'base' && o.text);
            buttons.push(...webButtons((swf ?? base)?.text));
        }
        return buttons;
    }

    /* ---------- Fiches (PNJ, quête, script) ---------- */

    function openSheet(title) {
        sheetArea.innerHTML = '';
        const sheet = el('div', 'sheet');
        const header = el('div', 'sheet-header');
        header.appendChild(el('h2', null, title));
        header.appendChild(button('Fermer', () => { sheetArea.innerHTML = ''; }, 'secondary'));
        sheet.appendChild(header);
        sheetArea.appendChild(sheet);
        sheet.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return sheet;
    }

    function luaFilesBlock(files) {
        const wrapper = el('div');
        if (files.length === 0) {
            wrapper.appendChild(originLine('lua', null));
            return wrapper;
        }
        files.forEach(file => {
            const line = el('div', 'origin-line');
            line.appendChild(badge('lua'));
            line.appendChild(statusBadge(file.status));
            line.appendChild(document.createTextNode(`${file.path}${file.reasons.length ? ' — ' + file.reasons.join(', ') : ''} `));
            line.appendChild(button('Voir le script', () => showLuaSheet(file.path), 'secondary'));
            wrapper.appendChild(line);
        });
        return wrapper;
    }

    function scriptPre(text) {
        const lines = String(text ?? '').split('\n');
        const width = String(lines.length).length;
        return el('pre', 'script', lines.map((line, index) => `${String(index + 1).padStart(width, ' ')}  ${line}`).join('\n'));
    }

    async function showLuaSheet(path) {
        const sheet = openSheet(`Script Lua : ${fileName(path)}`);
        try {
            const payload = await getJson(`api/lua_file.php?path=${encodeURIComponent(path)}`);
            const file = payload.file;
            const info = el('div', 'origin-line');
            info.appendChild(statusBadge(file.status));
            info.appendChild(document.createTextNode(`${file.path}${file.reasons.length ? ' — ' + file.reasons.join(', ') : ''}`));
            sheet.appendChild(info);
            sheet.appendChild(el('div', 'note-small', '« traité » = le fichier ne montre aucun signe d’inachevé (pas de TODO, rangé, chaque réponse a sa suite), pas « vérifié en jeu ». Le texte ci-dessous fait foi.'));
            if (file.asks.length) {
                const list = el('div', 'note-small', 'Questions posées : ' + file.asks.map(a => `${a.question}${a.dynamic ? ' (liste calculée)' : a.responses.length ? ' → réponses ' + a.responses.join(', ') : ''} (l.${a.line})`).join(' ; '));
                sheet.appendChild(list);
            }
            sheet.appendChild(scriptPre(file.text));
        } catch (error) {
            sheet.appendChild(el('div', 'status error', error.message));
        }
    }

    async function showNpcSheet(id) {
        const sheet = openSheet(`PNJ ${id}`);
        try {
            const npc = (await getJson(`api/npc.php?id=${id}`)).npc;
            sheet.appendChild(el('h3', null, 'Nom et actions (client)'));
            if (!npc.swfAvailable) {
                sheet.appendChild(originLine('swf', null, [badge('absent', 'source SWF indisponible')]));
            } else if (npc.swf === null) {
                sheet.appendChild(originLine('swf', null));
            } else {
                const nameLine = originLine('swf', `${npc.swf.name} — actions : ${npc.swf.actions.map(a => a.name ?? a.id).join(', ') || 'aucune'} `);
                webButtons(npc.swf.name).forEach(b => nameLine.appendChild(b));
                sheet.appendChild(nameLine);
            }

            sheet.appendChild(el('h3', null, 'Première question (base, npc_template.initQuestion)'));
            if (!npc.baseAvailable) {
                sheet.appendChild(originLine('base', null, [badge('absent', 'base indisponible')]));
            } else if (npc.base === null) {
                sheet.appendChild(originLine('base', null));
            } else {
                sheet.appendChild(originLine('base', `initQuestion « ${npc.base.initQuestionRaw} » ; quêtes « ${npc.base.questsRaw} »`));
                npc.base.initQuestions.forEach(init => {
                    if (init.question <= 0) {
                        return;
                    }
                    const line = el('div', 'origin-line');
                    line.appendChild(document.createTextNode(`Question ${init.question}${init.map === null ? '' : init.map === -1 ? ' (sur les autres cartes)' : ' (sur la carte ' + init.map + ')'} `));
                    line.appendChild(button('Ouvrir le dialogue', () => openDiscussion(init.question, { pnj: npc.swf ? `${npc.swf.name} (${id})` : String(id) })));
                    sheet.appendChild(line);
                });
                npc.base.quests.forEach(questId => {
                    const line = el('div', 'origin-line', `Porte la quête ${questId} `);
                    line.appendChild(button('Fiche quête', () => showQuestSheet(questId)));
                    sheet.appendChild(line);
                });
            }

            sheet.appendChild(el('h3', null, 'Scripts Lua'));
            sheet.appendChild(luaFilesBlock(npc.lua));
            npc.lua.forEach(file => {
                const first = file.asks.find(a => true);
                if (first) {
                    const line = el('div', 'origin-line');
                    line.appendChild(badge('lua'));
                    line.appendChild(document.createTextNode(`${fileName(file.path)} commence par la question ${first.question} `));
                    line.appendChild(button('Ouvrir le dialogue', () => openDiscussion(first.question, { pnj: npc.swf ? `${npc.swf.name} (${id})` : String(id) })));
                    sheet.appendChild(line);
                }
            });

            sheet.appendChild(el('h3', null, 'Quêtes et objectifs liés'));
            if (npc.questsBase.length) {
                npc.questsBase.forEach(q => {
                    const line = el('div', 'origin-line');
                    line.appendChild(badge('base'));
                    line.appendChild(document.createTextNode(`quest_data.npc = ${id} : quête ${q.id} « ${q.name} » `));
                    line.appendChild(button('Fiche quête', () => showQuestSheet(q.id)));
                    sheet.appendChild(line);
                });
            }
            if (npc.objectivesBase.length) {
                sheet.appendChild(originLine('base', `quest_etapes.npc = ${id} : objectifs ${npc.objectivesBase.join(', ')}`));
            }
            npc.objectivesSwf.forEach(o => sheet.appendChild(originLine('swf', `Objectif ${o.id} : ${o.text}`)));
            if (!npc.questsBase.length && !npc.objectivesBase.length && !npc.objectivesSwf.length) {
                sheet.appendChild(el('div', 'note-small', 'Aucune quête ni aucun objectif ne cite ce PNJ dans les sources disponibles.'));
            }
        } catch (error) {
            sheet.appendChild(el('div', 'status error', error.message));
        }
    }

    function rewardsText(rewards) {
        if (!rewards) {
            return '';
        }
        const parts = [];
        if (rewards.xp) parts.push(`${rewards.xp} XP`);
        if (rewards.kamas) parts.push(`${rewards.kamas} kamas`);
        if (rewards.items) parts.push(`objets ${JSON.stringify(rewards.items)}`);
        if (rewards.emotes) parts.push(`émotes ${JSON.stringify(rewards.emotes)}`);
        if (rewards.jobs) parts.push(`métiers ${JSON.stringify(rewards.jobs)}`);
        if (rewards.spells) parts.push(`sorts ${JSON.stringify(rewards.spells)}`);
        return parts.length ? 'Récompense : ' + parts.join(', ') : 'Pas de récompense affichée';
    }

    async function showQuestSheet(id) {
        const sheet = openSheet(`Quête ${id}`);
        try {
            const quest = (await getJson(`api/quest.php?id=${id}`)).quest;
            sheet.appendChild(el('h3', null, 'Nom'));
            sheet.appendChild(textsBlock(quest.swfName, quest.swfAvailable, quest.base ? quest.base.name : null, quest.baseAvailable,
                quest.base && quest.swfName !== null ? (quest.swfName.trim() === quest.base.name.trim() ? 'identique' : 'different') : 'absent'));
            sheet.appendChild(webLine(quest.swfName ?? quest.base?.name));
            if (quest.base) {
                sheet.appendChild(originLine('base', `quest_data : étapes (colonne objectif) « ${quest.base.stepsRaw} », objectifs (colonne etapes) « ${quest.base.objectivesRaw} », PNJ ${quest.base.npc}${quest.base.npcName ? ' (' + quest.base.npcName + ')' : ''}, action « ${quest.base.action} », args « ${quest.base.args} », condition « ${quest.base.condition} », deleteFinish ${quest.base.deleteFinish}`));
            }
            sheet.appendChild(el('div', 'note-small', 'Le client ne dit pas quelles étapes et quels objectifs vont avec une quête : ce lien vient de la base (et des scripts Lua). Attention, les mots sont inversés : étape du client = quest_objectifs, objectif du client = quest_etapes.'));

            sheet.appendChild(el('h3', null, `Étapes (${quest.steps.length})`));
            if (quest.steps.length === 0) {
                sheet.appendChild(el('div', 'note-small', 'Aucune étape liée à cette quête dans la base ni dans les scripts.'));
            } else {
                const table = el('table');
                const head = el('tr');
                ['N°', 'Liée par', 'SWF (client)', 'Base (quest_objectifs)'].forEach(t => head.appendChild(el('th', null, t)));
                table.appendChild(head);
                quest.steps.forEach(step => {
                    const row = el('tr');
                    row.appendChild(el('td', null, String(step.id)));
                    const by = el('td');
                    if (step.inBaseQuest) by.appendChild(badge('base'));
                    if (step.inLua) by.appendChild(badge('lua'));
                    row.appendChild(by);
                    row.appendChild(el('td', null, step.swf ? `${step.swf.name} — ${step.swf.description ?? ''}\n${rewardsText(step.swf.rewards)}` : 'absente'));
                    row.appendChild(el('td', null, step.base ? `${step.base.name} — ${step.base.description}\n${step.base.xp} XP, ${step.base.kamas} kamas, objets « ${step.base.item} », action « ${step.base.action} »` : 'absente'));
                    table.appendChild(row);
                });
                sheet.appendChild(table);
            }

            sheet.appendChild(el('h3', null, `Objectifs (${quest.objectives.length})`));
            if (quest.objectives.length === 0) {
                sheet.appendChild(el('div', 'note-small', 'Aucun objectif lié à cette quête dans la base.'));
            } else {
                const table = el('table');
                const head = el('tr');
                ['N°', 'SWF (client)', 'Base (quest_etapes)'].forEach(t => head.appendChild(el('th', null, t)));
                table.appendChild(head);
                quest.objectives.forEach(objective => {
                    const row = el('tr');
                    row.appendChild(el('td', null, String(objective.id)));
                    row.appendChild(el('td', null, objective.swf ? `${objective.swf.text ?? '(type ' + objective.swf.type + ' sans gabarit)'}` : 'absent'));
                    const b = objective.base;
                    row.appendChild(el('td', null, b ? `type ${b.type}, étape ${b.objectif}, objet « ${b.item} », PNJ ${b.npc}, monstre « ${b.monster} », conditions « ${b.conditions} », validation ${b.validationType}` : 'absent'));
                    table.appendChild(row);
                });
                sheet.appendChild(table);
            }
            sheet.appendChild(el('div', 'note-small', 'Noms des objets et des monstres : pas de source fournie (items_fr / monsters_fr), seuls leurs numéros sont affichés.'));

            sheet.appendChild(el('h3', null, 'Où la base parle de cette quête'));
            if (!quest.npcs.length && !quest.responses.length && !quest.conditions.length) {
                sheet.appendChild(el('div', 'note-small', 'Aucun PNJ (npc_template.quests), aucune réponse « Donner une quête » (type 40), aucune condition de question.'));
            }
            quest.npcs.forEach(npc => {
                const line = el('div', 'origin-line');
                line.appendChild(badge('base'));
                line.appendChild(document.createTextNode(`PNJ ${npc.id}${npc.name ? ' (' + npc.name + ')' : ''} porte la quête (npc_template.quests) `));
                line.appendChild(button('Fiche PNJ', () => showNpcSheet(npc.id)));
                sheet.appendChild(line);
            });
            quest.responses.forEach(r => {
                const line = el('div', 'origin-line');
                line.appendChild(badge('base'));
                line.appendChild(document.createTextNode(`Réponse ${r.id} : action ${r.type} « ${r.name ?? ''} » args « ${r.args} » `));
                line.appendChild(button(`Tout sur ${r.id}`, () => runSearch(String(r.id), 'numero'), 'secondary'));
                sheet.appendChild(line);
            });
            quest.conditions.forEach(c => {
                const line = el('div', 'origin-line');
                line.appendChild(badge('base'));
                line.appendChild(document.createTextNode(`Question ${c.question} : condition « ${c.cond} », si fausse « ${c.ifFalse} » `));
                line.appendChild(button('Ouvrir le dialogue', () => openDiscussion(c.question)));
                sheet.appendChild(line);
            });

            sheet.appendChild(el('h3', null, 'Scripts Lua'));
            sheet.appendChild(luaFilesBlock(quest.lua));
        } catch (error) {
            sheet.appendChild(el('div', 'status error', error.message));
        }
    }

    /* ---------- État (data/state.json) ---------- */

    function emptyAnnotations() {
        return { questions: {}, responses: {} };
    }

    /**
     * Met l'état chargé à la forme attendue SANS rien perdre :
     * - ancien format (objet « manualTest ») : converti, l'original est gardé dans « ancienFormat » ;
     * - annotations des anciennes séries (ÉtapeID, ObjectifID, QuestionID suite, segments) recopiées dans « annotations » ;
     *   les séries elles-mêmes restent dans le fichier, intactes.
     */
    function normalizeState(state) {
        if (!state || typeof state !== 'object') {
            throw new Error('État illisible.');
        }
        if (!state.meta || typeof state.meta !== 'object') {
            state.meta = { lastUpdatedAt: null };
        }
        if (typeof state.meta.revision !== 'number') {
            state.meta.revision = 0;
        }
        if (!Array.isArray(state.manualSeries)) {
            state.manualSeries = state.manualSeries ?? [];
        }

        if (!Array.isArray(state.discussions)) {
            const converted = [];
            const source = state.discussions && typeof state.discussions === 'object' ? state.discussions : {};
            Object.keys(source).forEach((key, index) => {
                const discussion = source[key];
                if (!discussion || typeof discussion !== 'object') {
                    return;
                }
                converted.push({
                    discussionId: typeof discussion.discussionId === 'number' ? discussion.discussionId : index + 1,
                    rootQuestionId: discussion.banner?.questId ? Number.parseInt(discussion.banner.questId, 10) : null,
                    infoId: key,
                    pnj: discussion.banner?.pnj ?? '',
                    map: discussion.banner?.mapId ?? '',
                    enabled: discussion.banner?.enabled !== false,
                    series: [],
                    ancienFormat: discussion
                });
            });
            state.discussions = converted;
        }

        state.discussions.forEach(ensureDiscussionShape);
        return state;
    }

    function ensureDiscussionShape(discussion) {
        ['pnj', 'map', 'queteId', 'note'].forEach(key => {
            if (typeof discussion[key] !== 'string') {
                discussion[key] = discussion[key] === null || discussion[key] === undefined ? '' : String(discussion[key]);
            }
        });
        if (typeof discussion.enabled !== 'boolean') {
            discussion.enabled = true;
        }
        if (typeof discussion.done !== 'boolean') {
            discussion.done = false;
        }
        if (!Array.isArray(discussion.series)) {
            discussion.series = [];
        }
        if (!Object.prototype.hasOwnProperty.call(discussion, 'infoId')) {
            discussion.infoId = null;
        }
        if (!discussion.annotations || typeof discussion.annotations !== 'object') {
            discussion.annotations = migrateSeriesAnnotations(discussion.series);
        }
        // PHP relit un objet vide « {} » comme une liste vide « [] » : on remet un objet (sinon les numéros créeraient des cases vides).
        ['questions', 'responses'].forEach(key => {
            const value = discussion.annotations[key];
            if (!value || typeof value !== 'object' || Array.isArray(value)) {
                discussion.annotations[key] = Object.assign({}, Array.isArray(value) ? value.reduce((acc, item, index) => {
                    if (item !== null && item !== undefined) acc[index] = item;
                    return acc;
                }, {}) : {});
            }
        });
        return discussion;
    }

    function migrateSeriesAnnotations(seriesList) {
        const annotations = emptyAnnotations();
        seriesList.forEach(series => {
            if (!series || typeof series !== 'object') {
                return;
            }
            const entry = Number.parseInt(series.entryQuestionId, 10);
            if (!Number.isNaN(entry) && (series.segmentNumber || series.segmentTitle)) {
                const q = annotations.questions[entry] ?? (annotations.questions[entry] = {});
                if (series.segmentNumber) q.segmentNumber = series.segmentNumber;
                if (series.segmentTitle) q.segmentTitle = series.segmentTitle;
            }
            (Array.isArray(series.nodes) ? series.nodes : []).forEach(node => {
                const qid = node?.question?.id;
                if (qid !== undefined && node.manualSuiteQuestionId) {
                    const q = annotations.questions[qid] ?? (annotations.questions[qid] = {});
                    if (!q.suiteQuestionId) q.suiteQuestionId = String(node.manualSuiteQuestionId);
                }
                (Array.isArray(node?.responses) ? node.responses : []).forEach(response => {
                    const manual = response?.manual;
                    if (!manual || response.id === undefined) {
                        return;
                    }
                    const r = annotations.responses[response.id] ?? (annotations.responses[response.id] = {});
                    if (manual.stepId && !r.stepId) r.stepId = manual.stepId;
                    if (manual.objectifId && !r.objectifId) r.objectifId = manual.objectifId;
                });
            });
        });
        return annotations;
    }

    function scheduleSave() {
        if (!currentState || saveBlocked) {
            return;
        }
        setStatus(saveStatus, 'info', 'Sauvegarde en attente…');
        if (saveTimer !== null) {
            window.clearTimeout(saveTimer);
        }
        saveTimer = window.setTimeout(() => {
            saveTimer = null;
            void saveState();
        }, 700);
    }

    async function saveState() {
        if (!currentState || saveBlocked) {
            return;
        }
        if (saveInFlight) {
            saveAgain = true;
            return;
        }
        saveInFlight = true;
        try {
            const response = await fetch('api/state_write.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(currentState)
            });
            const payload = await response.json();
            if (payload.conflict) {
                saveBlocked = true;
                setStatus(saveStatus, 'error', `Sauvegarde refusée : ${payload.error}`);
                return;
            }
            if (!payload.success) {
                throw new Error(payload.error || 'Sauvegarde refusée.');
            }
            currentState.meta.revision = payload.revision;
            setStatus(saveStatus, 'ok', `Auto-save effectuée (révision ${payload.revision}).`);
        } catch (error) {
            setStatus(saveStatus, 'error', `Erreur auto-save : ${error.message}`);
        } finally {
            saveInFlight = false;
            if (saveAgain && !saveBlocked) {
                saveAgain = false;
                void saveState();
            }
        }
    }

    async function loadState() {
        try {
            const payload = await getJson('api/state_read.php');
            currentState = normalizeState(payload.state);
            renderDiscussions();
            setStatus(stateStatus, 'ok', `État chargé (${currentState.discussions.length} discussion(s)).`);
            setStatus(saveStatus, 'info', 'Auto-save prête.');
        } catch (error) {
            setStatus(stateStatus, 'error', `Erreur chargement état : ${error.message}`);
            setStatus(saveStatus, 'error', 'Auto-save désactivée tant que l\'état n\'est pas chargé.');
        }
    }

    /* ---------- Discussions ---------- */

    function nextDiscussionId(discussions) {
        return discussions.reduce((maxId, d) => Math.max(maxId, typeof d.discussionId === 'number' ? d.discussionId : 0), 0) + 1;
    }

    function findDiscussionByRoot(rootQuestionId) {
        return currentState?.discussions.find(d => d.rootQuestionId === rootQuestionId) ?? null;
    }

    function openDiscussion(questionId, prefill) {
        if (!currentState) {
            setStatus(stateStatus, 'error', 'L\'état n\'est pas chargé : impossible d\'ouvrir une discussion.');
            return;
        }
        let discussion = findDiscussionByRoot(questionId);
        const isNew = !discussion;
        if (!discussion) {
            discussion = ensureDiscussionShape({
                discussionId: nextDiscussionId(currentState.discussions),
                rootQuestionId: questionId,
                infoId: null,
                pnj: prefill?.pnj ?? '',
                map: '',
                queteId: '',
                note: '',
                enabled: true,
                done: false,
                series: [],
                annotations: emptyAnnotations()
            });
            currentState.discussions.push(discussion);
            scheduleSave();
        }
        collapsedDiscussions.set(discussion.discussionId, false);
        viewState.query = '';
        savedSearchInput.value = '';
        const sorted = [...currentState.discussions].sort((a, b) => b.discussionId - a.discussionId);
        viewState.page = Math.floor(sorted.findIndex(d => d.discussionId === discussion.discussionId) / viewState.pageSize);
        renderDiscussions();
        setStatus(stateStatus, 'ok', isNew ? `Discussion créée pour la question ${questionId}.` : `Discussion de la question ${questionId} ouverte.`);
        const discussionEl = document.getElementById(`discussion-${discussion.discussionId}`);
        if (discussionEl) {
            discussionEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    async function loadTree(rootId, force) {
        if (!force && (treeCache.has(rootId) || treeErrors.has(rootId))) {
            return;
        }
        treeErrors.delete(rootId);
        try {
            const payload = await getJson(`api/question_tree.php?id=${rootId}`);
            treeCache.set(rootId, payload.tree);
        } catch (error) {
            treeErrors.set(rootId, error.message);
        }
    }

    function discussionMatchesQuery(discussion, query) {
        if (query === '') {
            return true;
        }
        const q = query.toLowerCase();
        return [discussion.discussionId, discussion.rootQuestionId, discussion.pnj, discussion.map, discussion.queteId, discussion.infoId]
            .some(value => value !== null && value !== undefined && String(value).toLowerCase().includes(q));
    }

    function renderPagination(totalCount, page, pageSize) {
        const totalPages = Math.max(1, Math.ceil(totalCount / pageSize));
        const wrapper = el('div', 'pagination');
        wrapper.appendChild(el('div', null, `Affichage ${page * pageSize + 1}–${Math.min((page + 1) * pageSize, totalCount)} sur ${totalCount}`));
        const controls = el('div', 'controls');
        const prev = button('10 précédentes', () => { viewState.page = Math.max(0, viewState.page - 1); renderDiscussions(); });
        prev.disabled = page === 0;
        const next = button('10 suivantes', () => { viewState.page = Math.min(totalPages - 1, viewState.page + 1); renderDiscussions(); });
        next.disabled = page >= totalPages - 1;
        controls.appendChild(prev);
        controls.appendChild(next);
        wrapper.appendChild(controls);
        return wrapper;
    }

    function renderDiscussions() {
        if (!currentState) {
            return;
        }
        discussionsContainer.innerHTML = '';
        if (currentState.discussions.length === 0) {
            discussionsContainer.appendChild(el('div', 'empty', 'Aucune discussion pour le moment. Cherchez un mot ou un numéro, puis « Ouvrir le dialogue ».'));
            return;
        }
        const sorted = [...currentState.discussions].sort((a, b) => b.discussionId - a.discussionId);
        const filtered = sorted.filter(d => discussionMatchesQuery(d, viewState.query));
        if (filtered.length === 0) {
            discussionsContainer.appendChild(el('div', 'empty', 'Aucune discussion ne correspond au filtre.'));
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
        }
        visible.forEach(discussion => discussionsContainer.appendChild(renderDiscussion(discussion)));
    }

    function renderDiscussion(discussion) {
        if (!collapsedDiscussions.has(discussion.discussionId)) {
            collapsedDiscussions.set(discussion.discussionId, true);
        }
        const isCollapsed = collapsedDiscussions.get(discussion.discussionId) === true;
        const section = el('section', `discussion${isCollapsed ? ' collapsed' : ''}`);
        section.id = `discussion-${discussion.discussionId}`;
        section.appendChild(renderDiscussionHeader(discussion));

        if (!isCollapsed) {
            const body = el('div', 'series');
            section.appendChild(body);
            renderDiscussionBody(discussion, body);
            section.appendChild(renderDiscussionNote(discussion));
        }
        return section;
    }

    function headerInput(label, value, placeholder, onInput) {
        const item = el('div', 'header-item');
        item.appendChild(el('div', 'header-label', label));
        const input = el('input');
        input.type = 'text';
        input.value = value ?? '';
        input.placeholder = placeholder;
        input.addEventListener('input', event => onInput(event.target.value.trim()));
        item.appendChild(input);
        return item;
    }

    function headerValue(label, value) {
        const item = el('div', 'header-item');
        item.appendChild(el('div', 'header-label', label));
        item.appendChild(el('div', 'header-value', value));
        return item;
    }

    function renderDiscussionHeader(discussion) {
        const header = el('div', 'discussion-header');
        header.appendChild(headerValue('ID Discussion', String(discussion.discussionId ?? '')));
        header.appendChild(headerValue('QuestionID racine', discussion.rootQuestionId === null ? '' : String(discussion.rootQuestionId)));
        header.appendChild(headerInput('PNJ', discussion.pnj, 'Nom du PNJ', value => { discussion.pnj = value; scheduleSave(); }));
        header.appendChild(headerInput('MAP', discussion.map, 'Nom ou numéro de la map', value => { discussion.map = value; scheduleSave(); }));
        header.appendChild(headerInput('QueteID', discussion.queteId, 'ID manuel', value => { discussion.queteId = value; scheduleSave(); }));

        const collapseItem = el('div', 'header-item header-button');
        collapseItem.appendChild(el('div', 'header-label', 'Affichage'));
        const isCollapsed = collapsedDiscussions.get(discussion.discussionId) === true;
        collapseItem.appendChild(button(isCollapsed ? 'Ouvrir' : 'Réduire', () => {
            collapsedDiscussions.set(discussion.discussionId, !isCollapsed);
            renderDiscussions();
        }));
        header.appendChild(collapseItem);

        const toggleItem = el('div', 'toggle-row header-item hide-when-collapsed');
        toggleItem.appendChild(el('div', 'header-label', 'État'));
        const toggleControl = el('label', 'toggle-control');
        const toggleInput = el('input');
        toggleInput.type = 'checkbox';
        toggleInput.checked = discussion.done === true;
        const toggleText = el('span', `discussion-state ${discussion.done ? 'done' : 'pending'}`, discussion.done ? 'Terminée' : 'À finir');
        toggleInput.addEventListener('change', () => {
            discussion.done = toggleInput.checked;
            toggleText.textContent = discussion.done ? 'Terminée' : 'À finir';
            toggleText.className = `discussion-state ${discussion.done ? 'done' : 'pending'}`;
            scheduleSave();
        });
        toggleControl.appendChild(toggleInput);
        toggleControl.appendChild(toggleText);
        toggleItem.appendChild(toggleControl);
        header.appendChild(toggleItem);

        const toolsItem = el('div', 'header-item hide-when-collapsed');
        toolsItem.appendChild(el('div', 'header-label', 'Outils'));
        const tools = el('div', 'npc-hint');
        tools.appendChild(button('Recharger les sources', async () => {
            treeCache.delete(discussion.rootQuestionId);
            treeErrors.delete(discussion.rootQuestionId);
            renderDiscussions();
        }, 'secondary'));
        tools.appendChild(button('Copier en texte', () => exportDiscussion(discussion), 'secondary'));
        tools.appendChild(button('Supprimer', () => {
            const label = `la discussion ${discussion.discussionId} (question ${discussion.rootQuestionId})`;
            if (!window.confirm(`Supprimer ${label} et toutes ses annotations ?`)) {
                return;
            }
            currentState.discussions = currentState.discussions.filter(item => item.discussionId !== discussion.discussionId);
            renderDiscussions();
            scheduleSave();
            setStatus(stateStatus, 'info', `Discussion ${discussion.discussionId} supprimée (la version d'avant reste dans data/state.json.bak jusqu'à la prochaine sauvegarde).`);
        }, 'danger'));
        toolsItem.appendChild(tools);
        header.appendChild(toolsItem);
        return header;
    }

    function renderDiscussionNote(discussion) {
        const wrapper = el('div', 'discussion-note');
        wrapper.appendChild(el('label', null, 'Note'));
        const textarea = el('textarea');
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
        wrapper.appendChild(textarea);
        window.requestAnimationFrame(resize);
        return wrapper;
    }

    function renderDiscussionBody(discussion, body) {
        const rootId = discussion.rootQuestionId;
        if (rootId === null || Number.isNaN(rootId)) {
            body.appendChild(el('div', 'missing-warning', 'Cette discussion n\'a pas de QuestionID racine (ancien format) : ses données d\'origine sont gardées dans le fichier (ancienFormat).'));
            return;
        }
        if (treeErrors.has(rootId)) {
            body.appendChild(el('div', 'status error', `Arbre du dialogue impossible à charger : ${treeErrors.get(rootId)}`));
            return;
        }
        if (!treeCache.has(rootId)) {
            body.appendChild(el('div', 'status info', 'Lecture du dialogue dans les sources…'));
            void loadTree(rootId).then(() => renderDiscussions());
            return;
        }
        const tree = treeCache.get(rootId);

        const info = el('div', 'npc-hint');
        info.appendChild(el('span', null, `${tree.questionCount} question(s) dans l'arbre.`));
        if (tree.npcs.length) {
            info.appendChild(el('span', null, 'Commence le dialogue de :'));
            tree.npcs.forEach(npc => {
                const label = `${npc.name ?? 'PNJ'} (${npc.id})`;
                const holder = el('span');
                holder.appendChild(badge(npc.source));
                holder.appendChild(button(label, () => showNpcSheet(npc.id), 'secondary'));
                if (discussion.pnj === '') {
                    holder.appendChild(button('→ champ PNJ', () => { discussion.pnj = label; scheduleSave(); renderDiscussions(); }));
                }
                info.appendChild(holder);
            });
        } else {
            info.appendChild(el('span', 'note-small', 'Aucun PNJ ne commence par cette question (base et scripts).'));
        }
        body.appendChild(info);
        if (tree.truncated) {
            body.appendChild(el('div', 'missing-warning', `Arbre coupé à ${tree.maxQuestions} questions : les branches marquées « coupé » ne sont pas dépliées.`));
        }
        body.appendChild(el('div', 'note-small', 'Légende : SWF = texte du client ; Base = notre base ; Lua = scripts StarLoco ; Manuel = ce que tu as saisi. « écart » = les textes diffèrent (un « ? » de la base compte comme une lettre accentuée).'));
        body.appendChild(renderNode(discussion, tree.tree, 'root'));
    }

    function questionAnchor(discussion, qid) {
        return `d${discussion.discussionId}-q${qid}`;
    }

    function renderNode(discussion, node, kind) {
        if (node.ref !== undefined) {
            const ref = el('div', 'ref-node', `Question ${node.ref} : déjà affichée plus haut. `);
            ref.appendChild(button('Y aller', () => {
                const target = document.getElementById(questionAnchor(discussion, node.ref));
                if (target) {
                    target.open = true;
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    target.classList.add('highlight');
                    window.setTimeout(() => target.classList.remove('highlight'), 1500);
                }
            }, 'secondary'));
            return ref;
        }
        if (node.cut !== undefined) {
            return el('div', 'ref-node', `Question ${node.cut} : arbre coupé ici (trop de questions). Ouvrez-la dans sa propre discussion.`);
        }

        const q = node.question;
        const details = el('details', `qnode${kind === 'iffalse' ? ' iffalse' : ''}${kind === 'manual' ? ' manual' : ''}`);
        details.open = true;
        details.id = questionAnchor(discussion, q.id);
        const qAnn = discussion.annotations.questions[q.id] ?? {};
        const summary = el('summary');
        const segment = [qAnn.segmentNumber ? `N° ${qAnn.segmentNumber}` : '', qAnn.segmentTitle ?? ''].filter(Boolean).join(' · ');
        summary.textContent = `Question ${q.id}${segment ? ' — ' + segment : ''} : ${(q.swf ?? q.base?.text ?? '(aucun texte)').slice(0, 90)}`;
        if (q.compare === 'different') {
            summary.appendChild(badge('ecart', 'écart'));
        }
        if (q.base === null && q.baseAvailable) {
            summary.appendChild(badge('absent', 'absente de la base'));
        }
        details.appendChild(summary);

        const card = el('article', 'question-card');
        card.appendChild(textsBlock(q.swf, q.swfAvailable, q.base?.text ?? null, q.baseAvailable, q.compare));
        card.appendChild(webLine(q.swf ?? q.base?.text));

        if (q.base) {
            const rawGrid = el('div', 'raw-grid');
            [['responses', q.base.responses], ['params', q.base.params], ['cond', q.base.cond], ['ifFalse', q.base.ifFalse]].forEach(([label, value]) => {
                const box = el('div', 'raw-box');
                box.appendChild(el('div', 'raw-label', `${label} (base)`));
                box.appendChild(el('div', 'raw-value', value ?? ''));
                rawGrid.appendChild(box);
            });
            card.appendChild(rawGrid);
        }

        // Ce que disent les scripts de cette question.
        const byScript = new Map();
        q.lua.forEach(ask => {
            if (!byScript.has(ask.path)) {
                byScript.set(ask.path, ask);
            }
        });
        if (byScript.size === 0) {
            card.appendChild(originLine('lua', null, [badge('absent', 'aucun script ne pose cette question')]));
        }
        byScript.forEach(ask => {
            const line = el('div', 'origin-line');
            line.appendChild(badge('lua'));
            line.appendChild(statusBadge(ask.status));
            let text = `${fileName(ask.path)} l.${ask.line} : `;
            if (ask.dynamic) {
                text += 'liste de réponses calculée par le code';
            } else {
                text += ask.responses.length ? `propose ${ask.responses.join(', ')}` : 'sans réponse proposée';
                const baseIds = q.base ? q.base.responseIds : [];
                const missingInScript = baseIds.filter(id => !ask.responses.includes(id));
                const missingInBase = ask.responses.filter(id => !baseIds.includes(id));
                if (q.base && missingInScript.length) text += ` — dans la base mais pas dans ce script : ${missingInScript.join(', ')}`;
                if (q.base && missingInBase.length) text += ` — dans ce script mais pas dans la base : ${missingInBase.join(', ')}`;
            }
            line.appendChild(document.createTextNode(text + ' '));
            line.appendChild(button('Voir le script', () => showLuaSheet(ask.path), 'secondary'));
            card.appendChild(line);
        });

        card.appendChild(renderSegmentFields(discussion, q.id));

        const responsesWrapper = el('div', 'responses');
        if (node.responses.length === 0) {
            responsesWrapper.appendChild(el('div', 'empty', 'Aucune réponse dans la base ni dans les scripts : la question ferme le dialogue.'));
        }
        node.responses.forEach(response => responsesWrapper.appendChild(renderResponse(discussion, q, response)));
        card.appendChild(responsesWrapper);

        if (node.ifFalse) {
            const label = el('div', 'child-label', `Condition « ${node.ifFalse.cond} » (base). Si elle est fausse, le jeu montre à la place (ifFalse « ${node.ifFalse.raw} ») :`);
            card.appendChild(label);
            if (node.ifFalse.node) {
                const holder = el('div', 'children');
                holder.appendChild(renderNode(discussion, node.ifFalse.node, 'iffalse'));
                card.appendChild(holder);
            } else {
                card.appendChild(el('div', 'missing-warning', 'ifFalse ne donne aucune question : le jeu affiche une erreur (« question si faux introuvable »).'));
            }
        }

        const manualId = Number.parseInt(qAnn.suiteQuestionId ?? '', 10);
        if (!Number.isNaN(manualId)) {
            card.appendChild(el('div', 'child-label', `Suite saisie à la main (QuestionID suite ${manualId}) :`));
            const holder = el('div', 'children');
            card.appendChild(holder);
            renderManualSuite(discussion, manualId, holder);
        }

        details.appendChild(card);
        return details;
    }

    function renderManualSuite(discussion, questionId, holder) {
        if (treeErrors.has(questionId)) {
            holder.appendChild(el('div', 'status error', `Suite manuelle ${questionId} : ${treeErrors.get(questionId)}`));
            return;
        }
        if (!treeCache.has(questionId)) {
            holder.appendChild(el('div', 'status info', `Lecture de la question ${questionId}…`));
            void loadTree(questionId).then(() => renderDiscussions());
            return;
        }
        holder.appendChild(renderNode(discussion, treeCache.get(questionId).tree, 'manual'));
    }

    function renderSegmentFields(discussion, qid) {
        const wrapper = el('div', 'segment-fields');
        const ann = () => discussion.annotations.questions[qid] ?? (discussion.annotations.questions[qid] = {});
        const current = discussion.annotations.questions[qid] ?? {};

        const numberLabel = el('label', null, 'N° segment');
        const numberInput = el('input');
        numberInput.type = 'number';
        numberInput.min = '1';
        numberInput.step = '1';
        numberInput.placeholder = 'Ex: 1';
        numberInput.value = current.segmentNumber ?? '';
        numberInput.addEventListener('input', event => {
            const raw = event.target.value.trim();
            if (raw !== '' && (!/^\d+$/.test(raw) || Number.parseInt(raw, 10) < 1)) {
                setStatus(saveStatus, 'warn', 'Numéro de segment invalide (entier positif attendu) : non enregistré.');
                return;
            }
            ann().segmentNumber = raw === '' ? null : Number.parseInt(raw, 10);
            scheduleSave();
        });
        numberLabel.appendChild(numberInput);

        const titleLabel = el('label', null, 'Titre segment');
        const select = el('select');
        SEGMENT_TITLES.forEach(title => {
            const option = el('option', null, title === '' ? '—' : title);
            option.value = title;
            select.appendChild(option);
        });
        select.value = current.segmentTitle ?? '';
        select.addEventListener('change', event => {
            ann().segmentTitle = event.target.value;
            scheduleSave();
        });
        titleLabel.appendChild(select);

        const suiteLabel = el('label', null, 'QuestionID suite (lien manuel)');
        const suiteInput = el('input');
        suiteInput.type = 'text';
        suiteInput.inputMode = 'numeric';
        suiteInput.placeholder = 'Ex: 2002';
        suiteInput.value = current.suiteQuestionId ?? '';
        suiteInput.addEventListener('change', event => {
            const value = event.target.value.trim();
            if (value !== '' && !/^\d+$/.test(value)) {
                setStatus(saveStatus, 'warn', 'QuestionID suite invalide (numérique attendu) : non enregistré.');
                return;
            }
            ann().suiteQuestionId = value;
            scheduleSave();
            renderDiscussions();
        });
        suiteLabel.appendChild(suiteInput);

        wrapper.appendChild(numberLabel);
        wrapper.appendChild(titleLabel);
        wrapper.appendChild(suiteLabel);
        return wrapper;
    }

    function renderResponse(discussion, question, response) {
        const card = el('article', 'response-card');
        const title = el('div', 'response-title', `Réponse ${response.id}`);
        if (response.compare === 'different') {
            title.appendChild(badge('ecart', 'écart'));
        }
        card.appendChild(title);

        const offered = el('div', 'origin-line');
        offered.appendChild(document.createTextNode('Proposée par : '));
        if (response.offeredByBase) offered.appendChild(badge('base'));
        response.offeredByLua.forEach(path => offered.appendChild(badge('lua', `Lua ${fileName(path)}`)));
        if (response.offeredByBase && response.base === null && response.baseAvailable) {
            offered.appendChild(badge('ecart', 'citée par la question mais absente de npc_reponses_actions'));
        }
        card.appendChild(offered);

        card.appendChild(textsBlock(response.swf, response.swfAvailable, response.base?.text ?? null, response.baseAvailable, response.compare));
        card.appendChild(webLine(response.swf ?? response.base?.text));
        if (response.base && response.base.texts.length > 1) {
            card.appendChild(el('div', 'missing-warning', `Plusieurs textes en base pour cette réponse : ${response.base.texts.join(' | ')}`));
        }

        if (response.base && response.base.actions.length) {
            const table = el('table', 'actions-table');
            const head = el('tr');
            ['type', 'nom (commentaire Action.java)', 'args'].forEach(label => head.appendChild(el('th', null, label)));
            table.appendChild(head);
            response.base.actions.forEach(action => {
                const row = el('tr');
                row.appendChild(el('td', null, String(action.type)));
                row.appendChild(el('td', null, action.name === null ? '(nom inconnu)' : action.name === '' ? '(pas de commentaire)' : action.name));
                row.appendChild(el('td', null, action.args));
                table.appendChild(row);
            });
            card.appendChild(table);
        }

        response.lua.forEach(branch => {
            const line = el('div', 'origin-line');
            line.appendChild(badge('lua'));
            let text = `${fileName(branch.path)} l.${branch.line} (« ${branch.condition} ») : `;
            text += branch.nextQuestion !== null ? `→ question ${branch.nextQuestion}` : branch.endsDialog ? 'fin du dialogue' : 'pas de question posée (voir le script)';
            if (branch.calls.length) text += ` ; autres appels : ${branch.calls.join(', ')}`;
            line.appendChild(document.createTextNode(text));
            card.appendChild(line);
        });

        // Suite(s).
        if (response.children.length === 0) {
            const end = response.baseEndsDialogue || response.lua.some(b => b.endsDialog);
            card.appendChild(el('div', 'note-small', end ? 'Fin du dialogue.' : 'Pas de question suivante dans les sources.'));
        }
        response.children.forEach(child => {
            const from = [];
            if (child.byBase) from.push('la base');
            if (child.byLua.length) from.push(`le script ${child.byLua.map(fileName).join(', ')}`);
            const label = el('div', 'child-label', `Suite selon ${from.join(' et ')} :`);
            if (child.byBase !== (child.byLua.length > 0) && response.offeredByBase && response.offeredByLua.length) {
                label.appendChild(badge('ecart', child.byBase ? 'le script ne va pas ici' : 'la base ne va pas ici'));
            }
            card.appendChild(label);
            const holder = el('div', 'children');
            holder.appendChild(renderNode(discussion, child.node, 'child'));
            card.appendChild(holder);
        });

        card.appendChild(renderResponseAnnotations(discussion, response.id));
        return card;
    }

    function renderResponseAnnotations(discussion, rid) {
        const wrapper = el('div', 'manual-fields');
        const current = discussion.annotations.responses[rid] ?? {};
        [{ key: 'stepId', label: 'ÉtapeID' }, { key: 'objectifId', label: 'ObjectifID' }].forEach(field => {
            const label = el('label', null, field.label);
            const input = el('input');
            input.type = 'text';
            input.value = current[field.key] ?? '';
            input.addEventListener('input', event => {
                const ann = discussion.annotations.responses[rid] ?? (discussion.annotations.responses[rid] = {});
                ann[field.key] = event.target.value.trim();
                scheduleSave();
            });
            label.appendChild(input);
            wrapper.appendChild(label);
        });
        return wrapper;
    }

    /* ---------- Export texte ---------- */

    function exportDiscussion(discussion) {
        const tree = treeCache.get(discussion.rootQuestionId);
        const lines = [];
        lines.push(`Discussion ${discussion.discussionId} — question racine ${discussion.rootQuestionId}`);
        lines.push(`PNJ : ${discussion.pnj} | MAP : ${discussion.map} | QueteID : ${discussion.queteId} | État : ${discussion.done ? 'Terminée' : 'À finir'}`);
        if (!tree) {
            lines.push('(arbre non chargé : ouvrez la discussion d\'abord)');
        } else {
            exportNode(discussion, tree.tree, '', lines, new Set());
        }
        if (discussion.note) {
            lines.push('', 'Note :', discussion.note);
        }
        const text = lines.join('\n');
        const sheet = openSheet(`Discussion ${discussion.discussionId} en texte`);
        const area = el('textarea', 'export');
        area.value = text;
        sheet.appendChild(area);
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(
                () => sheet.insertBefore(el('div', 'status ok', 'Texte copié dans le presse-papiers.'), area),
                () => sheet.insertBefore(el('div', 'status warn', 'Copie automatique refusée par le navigateur : sélectionnez le texte (Ctrl+A, Ctrl+C).'), area)
            );
        }
    }

    function exportNode(discussion, node, indent, lines, seen) {
        if (node.ref !== undefined) {
            lines.push(`${indent}(question ${node.ref} : voir plus haut)`);
            return;
        }
        if (node.cut !== undefined) {
            lines.push(`${indent}(question ${node.cut} : arbre coupé)`);
            return;
        }
        const q = node.question;
        const ann = discussion.annotations.questions[q.id] ?? {};
        const seg = [ann.segmentNumber ? `segment ${ann.segmentNumber}` : '', ann.segmentTitle ?? ''].filter(Boolean).join(', ');
        lines.push(`${indent}Q${q.id}${seg ? ' [' + seg + ']' : ''} [SWF] ${q.swf ?? '(absente)'}`);
        if (q.base === null) {
            lines.push(`${indent}     [Base] (absente)`);
        } else if (q.compare !== 'identique') {
            lines.push(`${indent}     [Base ≠] ${q.base.text}`);
        }
        if (q.base && q.base.cond) {
            lines.push(`${indent}     condition « ${q.base.cond} », si fausse « ${q.base.ifFalse} »`);
        }
        node.responses.forEach(r => {
            const rAnn = discussion.annotations.responses[r.id] ?? {};
            const by = [r.offeredByBase ? 'base' : '', ...r.offeredByLua.map(p => 'lua ' + fileName(p))].filter(Boolean).join(', ');
            const actions = r.base ? r.base.actions.map(a => `${a.type}(${a.args})`).join(' ') : '';
            const marks = [rAnn.stepId ? `ÉtapeID ${rAnn.stepId}` : '', rAnn.objectifId ? `ObjectifID ${rAnn.objectifId}` : ''].filter(Boolean).join(', ');
            lines.push(`${indent}  R${r.id} [SWF] ${r.swf ?? '(absente)'}${r.compare === 'different' ? ' [Base ≠] ' + (r.base?.text ?? '') : ''} — proposée par ${by}${actions ? ' — actions ' + actions : ''}${marks ? ' — ' + marks : ''}`);
            r.lua.forEach(b => lines.push(`${indent}     [Lua ${fileName(b.path)} l.${b.line}] ${b.nextQuestion !== null ? '→ Q' + b.nextQuestion : b.endsDialog ? 'fin' : 'autre'}${b.calls.length ? ' (' + b.calls.join(', ') + ')' : ''}`));
            r.children.forEach(child => exportNode(discussion, child.node, indent + '    ', lines, seen));
        });
        if (node.ifFalse && node.ifFalse.node) {
            lines.push(`${indent}  (si condition fausse)`);
            exportNode(discussion, node.ifFalse.node, indent + '    ', lines, seen);
        }
        const manualId = Number.parseInt(ann.suiteQuestionId ?? '', 10);
        if (!Number.isNaN(manualId)) {
            lines.push(`${indent}  (suite manuelle → Q${manualId})`);
            const manualTree = treeCache.get(manualId);
            if (manualTree && !seen.has(manualId)) {
                seen.add(manualId);
                exportNode(discussion, manualTree.tree, indent + '    ', lines, seen);
            }
        }
    }

    /* ---------- Événements ---------- */

    searchForm.addEventListener('submit', event => {
        event.preventDefault();
        const query = searchInput.value.trim();
        if (query !== '') {
            void runSearch(query, searchMode.value);
        }
    });

    openButton.addEventListener('click', () => {
        const raw = questIdInput.value.trim();
        if (!/^\d+$/.test(raw)) {
            setStatus(stateStatus, 'warn', 'Veuillez saisir un QuestionID numérique.');
            return;
        }
        openDiscussion(Number.parseInt(raw, 10));
    });

    savedSearchInput.addEventListener('input', event => {
        viewState.query = event.target.value.trim();
        viewState.page = 0;
        renderDiscussions();
    });

    void loadSources();
    void loadState();
</script>
</body>
</html>
