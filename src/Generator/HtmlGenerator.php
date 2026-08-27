<?php

declare(strict_types=1);

/*
 * This file is part of the smnandre/twigdoc package.
 *
 * (c) Simon Andre <smn.andre@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace TwigDoc\Generator;

use TwigDoc\Parser\TemplateDefinition;
use TwigDoc\Parser\Variable;

final class HtmlGenerator
{
    /**
     * @param array<TemplateDefinition> $definitions
     */
    public function generate(array $definitions, string $outputDir): void
    {
        // 1. Prepare data structure
        $data = array_map(function (TemplateDefinition $def) {
            return [
                'path' => $def->path,
                'description' => $def->description,
                'variables' => array_map(
                    static fn (Variable $v) => [
                        'name' => $v->name,
                        'type' => $v->type,
                        'required' => $v->required,
                        'description' => $v->description,
                    ],
                    array_values($def->variables)
                ),
                'blocks' => $this->documentationList($def->blocks),
                'macros' => $this->documentationList($def->macros),
            ];
        }, $definitions);

        // 2. Write data.js (assigning to global window object avoids CORS issues with file://)
        $json = json_encode($data, JSON_PRETTY_PRINT);
        file_put_contents($outputDir.'/twigdoc_data.js', "window.TWIGDOC_DATA = {$json};");

        // 3. Write index.html
        file_put_contents($outputDir.'/index.html', $this->getHtmlTemplate());
    }

    /**
     * Keeps the JSON payload a list of objects, like the variables it sits next to.
     *
     * @param array<string, string> $documented
     *
     * @return array<int, array{name: string, documentation: string}>
     */
    private function documentationList(array $documented): array
    {
        $list = [];
        foreach ($documented as $name => $documentation) {
            $list[] = ['name' => $name, 'documentation' => $documentation];
        }

        return $list;
    }

    private function getHtmlTemplate(): string
    {
        return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TwigDoc</title>
    <script src="twigdoc_data.js"></script>
    <style>
        :root {
            --bg-body: #ffffff;
            --bg-sidebar: #f8f9fa;
            --bg-card: #ffffff;
            --bg-input: #ffffff;
            --border-color: #e4e4e7;
            --text-primary: #18181b;
            --text-secondary: #71717a;
            --accent: #4f46e5;
            --accent-light: #e0e7ff;
            --code-bg: #f4f4f5;
            --success: #22c55e;
            --warning: #eab308;
            --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg-body: #09090b;
                --bg-sidebar: #18181b;
                --bg-card: #18181b;
                --bg-input: #27272a;
                --border-color: #27272a;
                --text-primary: #f4f4f5;
                --text-secondary: #a1a1aa;
                --accent: #6366f1;
                --accent-light: #312e81;
                --code-bg: #27272a;
            }
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font-sans);
            background: var(--bg-body);
            color: var(--text-primary);
            height: 100vh;
            display: flex;
            overflow: hidden;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Sidebar */
        aside {
            width: 320px;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
        }

        .search-container {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .search-input {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            background: var(--bg-input);
            color: var(--text-primary);
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s;
        }

        .search-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 2px var(--accent-light);
        }

        .nav-tree {
            flex: 1;
            overflow-y: auto;
            padding: 1rem 0;
        }

        .nav-item {
            padding: 0.35rem 1rem;
            cursor: pointer;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            user-select: none;
            text-decoration: none;
            border-radius: 6px;
        }

        .nav-item:hover { color: var(--text-primary); background: var(--bg-body); }
        .nav-item.active {
            color: var(--accent);
            background: var(--accent-light);
            font-weight: 500;
        }

        .tree-root,
        .tree-branch {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .tree-folder,
        .tree-file {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        summary {
            list-style: none;
        }
        summary::-webkit-details-marker {
            display: none;
        }

        .folder-row {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.35rem 1rem;
            color: var(--text-secondary);
            border-radius: 6px;
            cursor: pointer;
            user-select: none;
        }

        details[open] > summary .folder-name {
            color: var(--text-primary);
        }

        .folder-row:hover {
            color: var(--text-primary);
            background: var(--bg-body);
        }

        .caret {
            width: 0;
            height: 0;
            border-style: solid;
            border-width: 4px 0 4px 6px;
            border-color: transparent transparent transparent var(--text-secondary);
            transition: transform 0.2s ease;
        }

        details[open] > summary .caret {
            transform: rotate(90deg);
        }

        .tree-icon {
            font-size: 12px;
            width: 1rem;
            text-align: center;
            opacity: 0.7;
        }

        .file-row {
            gap: 0.4rem;
        }

        .folder-label {
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            padding: 1rem 1rem 0.5rem;
            margin-top: 0.5rem;
        }

        /* Main Content */
        main {
            flex: 1;
            overflow-y: auto;
            padding: 2rem 3rem;
            max-width: 1200px;
        }

        h1 { font-size: 1.5rem; font-weight: 600; margin: 0 0 0.5rem 0; }
        .subtitle { color: var(--text-secondary); margin-bottom: 2rem; }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .card-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 0.75rem 1.5rem; color: var(--text-secondary); font-weight: 500; font-size: 12px; border-bottom: 1px solid var(--border-color); }
        td { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        tr:last-child td { border-bottom: none; }

        code {
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            background: var(--code-bg);
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-size: 12px;
            color: var(--accent);
        }

        .badge {
            display: inline-block;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 500;
        }
        .badge-req { background: #fee2e2; color: #ef4444; }
        .badge-opt { background: #dcfce7; color: #16a34a; }

        @media (prefers-color-scheme: dark) {
            .badge-req { background: #451a1a; color: #f87171; }
            .badge-opt { background: #052e16; color: #4ade80; }
        }

        /* Utility */
        .empty-state {
            text-align: center;
            color: var(--text-secondary);
            margin-top: 4rem;
        }
        
        .type-col { width: 15%; }
        .req-col { width: 10%; }
        .name-col { width: 20%; font-weight: 500; }
    </style>
</head>
<body>

<aside>
    <div class="search-container">
        <input type="text" id="searchInput" class="search-input" placeholder="Search templates... (Cmd+K)">
    </div>
    <div id="navTree" class="nav-tree">
        <!-- JS Generated -->
    </div>
</aside>

<main id="mainContent">
    <div class="empty-state">Select a template to view documentation</div>
</main>

<script>
    // State
    const templates = window.TWIGDOC_DATA || [];
    let activeTemplate = null;

    // DOM Elements
    const navTreeEl = document.getElementById('navTree');
    const mainContentEl = document.getElementById('mainContent');
    const searchInput = document.getElementById('searchInput');

    // Init
    renderTree(templates);
    
    // Hash routing for reload persistence
    window.addEventListener('hashchange', handleHash);
    if(window.location.hash) handleHash();

    // Search
    searchInput.addEventListener('input', (e) => {
        const term = e.target.value.toLowerCase();
        const filtered = templates.filter(t => 
            t.path.toLowerCase().includes(term) || 
            (t.description && t.description.toLowerCase().includes(term))
        );
        renderTree(filtered, true);
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            searchInput.focus();
        }
    });

    function handleHash() {
        const path = window.location.hash.slice(1);
        const template = templates.find(t => t.path === path);
        if (template) loadTemplate(template);
    }

    function renderTree(items, isFlat = false) {
        navTreeEl.innerHTML = '';
        const sorted = [...items].sort((a, b) => a.path.localeCompare(b.path));

        if (isFlat) {
            const list = document.createElement('ul');
            list.className = 'tree-root flat';
            sorted.forEach(t => list.appendChild(createFileRow(t, 0)));
            navTreeEl.appendChild(list);
            return;
        }

        const tree = buildTree(sorted);
        const treeList = createTreeList(tree, 0);
        navTreeEl.appendChild(treeList);
    }

    function buildTree(items) {
        const createNode = () => ({ templates: [], folders: new Map() });
        const root = createNode();

        items.forEach(item => {
            const parts = item.path.split('/');
            let node = root;

            while (parts.length > 1) {
                const segment = parts.shift();
                if (!segment) {
                    break;
                }
                if (!node.folders.has(segment)) {
                    node.folders.set(segment, createNode());
                }
                node = node.folders.get(segment);
            }

            node.templates.push(item);
        });

        return root;
    }

    function createTreeList(node, depth) {
        const list = document.createElement('ul');
        list.className = depth === 0 ? 'tree-root' : 'tree-branch';

        const folderEntries = Array.from(node.folders.entries()).sort((a, b) => a[0].localeCompare(b[0]));
        folderEntries.forEach(([name, child]) => {
            const li = document.createElement('li');
            li.className = 'tree-folder';

            const details = document.createElement('details');
            details.open = depth < 1;

            const summary = document.createElement('summary');
            summary.className = 'folder-row';
            summary.style.paddingLeft = indentForDepth(depth);

            const caret = document.createElement('span');
            caret.className = 'caret';
            const icon = document.createElement('span');
            icon.className = 'tree-icon folder';
            icon.textContent = '📁';
            const label = document.createElement('span');
            label.className = 'folder-name';
            label.textContent = name;

            summary.appendChild(caret);
            summary.appendChild(icon);
            summary.appendChild(label);

            details.appendChild(summary);
            details.appendChild(createTreeList(child, depth + 1));

            li.appendChild(details);
            list.appendChild(li);
        });

        const files = [...node.templates].sort((a, b) => a.path.localeCompare(b.path));
        files.forEach(template => {
            list.appendChild(createFileRow(template, depth));
        });

        return list;
    }

    function createFileRow(template, depth) {
        const li = document.createElement('li');
        li.className = 'tree-file';
        const link = createNavItem(template, depth);
        link.classList.add('file-row');

        const icon = document.createElement('span');
        icon.className = 'tree-icon file';
        icon.textContent = '📄';
        link.prepend(icon);

        li.appendChild(link);
        return li;
    }

    function createNavItem(template, depth = 0) {
        const a = document.createElement('a');
        a.className = 'nav-item';
        a.dataset.path = template.path;
        a.style.paddingLeft = indentForDepth(depth);
        a.textContent = template.path.split('/').pop();
        a.onclick = () => {
            window.location.hash = template.path;
            loadTemplate(template);
        };
        if (activeTemplate && activeTemplate.path === template.path) {
            a.classList.add('active');
        }
        return a;
    }

    function indentForDepth(depth) {
        const base = 16;
        const step = 14;
        return `${base + Math.max(depth, 0) * step}px`;
    }

    function loadTemplate(template) {
        activeTemplate = template;
        
        // Update Active State in Nav
        document.querySelectorAll('.nav-item').forEach(el => {
            el.classList.toggle('active', el.dataset.path === template.path);
        });

        const varsHtml = template.variables.length > 0 
            ? `
            <div class="card">
                <div class="card-header">
                    <span>Variables</span>
                    <span class="badge" style="background: var(--code-bg); color: var(--text-secondary)">${template.variables.length} defined</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="name-col">Name</th>
                            <th class="type-col">Type</th>
                            <th class="req-col">Required</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${template.variables.map(v => `
                        <tr>
                            <td><code>$${escapeHtml(v.name)}</code></td>
                            <td><code>${escapeHtml(v.type)}</code></td>
                            <td>
                                <span class="badge ${v.required ? 'badge-req' : 'badge-opt'}">
                                    ${v.required ? 'Required' : 'Optional'}
                                </span>
                            </td>
                            <td>${escapeHtml(v.description || '-')}</td>
                        </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>` 
            : `<div class="card"><div class="card-header">Variables</div><div style="padding:1.5rem; color:var(--text-secondary)">No documented variables.</div></div>`;

        mainContentEl.innerHTML = `
            <div>
                <h1>${escapeHtml(template.path)}</h1>
                <div class="subtitle">${escapeHtml(template.description || 'No description provided.')}</div>
                ${varsHtml}
                ${renderDocumentationCard('Blocks', 'Block', template.blocks)}
                ${renderDocumentationCard('Macros', 'Macro', template.macros)}
            </div>
        `;
    }

    function renderDocumentationCard(title, header, entries) {
        if (!entries || entries.length === 0) return '';

        return `
            <div class="card">
                <div class="card-header">
                    <span>${title}</span>
                    <span class="badge" style="background: var(--code-bg); color: var(--text-secondary)">${entries.length} documented</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th class="name-col">${header}</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${entries.map(e => `
                        <tr>
                            <td><code>${escapeHtml(e.name)}</code></td>
                            <td>${escapeHtml(e.documentation).replace(/\n/g, '<br>')}</td>
                        </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>`;
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>
</body>
</html>
HTML;
    }
}
