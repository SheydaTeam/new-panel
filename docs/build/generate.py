"""Build the local developer reference from runtime schemas and public source guides."""
import argparse
import html
import json
from pathlib import Path
import re
import subprocess

import markdown

HERE = Path(__file__).resolve().parent
DOCS = HERE.parent
ROOT = DOCS.parent
GUIDES = ('core-api', 'panel-engine', 'component-engine', 'additional-features', 'extensibility')
TOPICS = (
    ('Framework initialization and registration', 'initialize-and-register'),
    ('Panel settings', 'panel-settings'),
    ('Page settings and ownership', 'registration-and-lookup'),
    ('Automatic and Custom Pages', 'render-a-mixed-panel'),
    ('Sections, Pages and Page Parts', 'registration-and-lookup'),
    ('Sidebar and templates', 'template-overrides'),
    ('Component types and attributes', 'builder'),
    ('Component Interface and extensions', 'component-interface'),
    ('Values, defaults, sanitization and validation', 'processing-and-conditions'),
    ('Conditions, groups and row paths', 'conditions-and-paths'),
    ('Assets and lazy initialization', 'browser-and-asset-lifecycle'),
    ('CSS Compiler', 'css-output'),
    ('Hooks, arguments and timing', 'wordpress-dispatch'),
    ('JSON transfer and URL conversion', 'export-backup-preview-and-apply'),
    ('Schema versions and Migration', 'settings-versions-and-update-providers'),
    ('Languages, direction and Multisite', 'language-and-site-isolation'),
    ('Standalone Components and Form consumers', 'standalone-field'),
)


def render_markdown(source):
    return markdown.markdown(source, extensions=['fenced_code', 'tables', 'toc', 'sane_lists'])


def specification(section, heading, anchor):
    source = (ROOT / 'TDD.md').read_text()
    pattern = rf'^### {re.escape(section)}\. [^\n]+\n(.*?)(?=^#{{2,3}} )'
    body = re.search(pattern, source, re.M | re.S).group(1)
    return f'<section id="{anchor}"><h2>{heading}</h2>' + render_markdown(body.strip()) + '</section>'


def generate(php):
    reference = json.loads(subprocess.check_output([php, str(HERE / 'reference.php')]))
    catalog = reference['catalog']
    articles = []
    for guide in GUIDES:
        source = (DOCS / (guide + '.md')).read_text()
        source = re.sub(r'^# [^\n]+', '', source, count=1)
        article = render_markdown(source)
        for target in GUIDES:
            article = article.replace('href="' + target + '.md#', 'href="#')
            article = article.replace('href="' + target + '.md"', 'href="#' + target + '"')
        articles.append(f'<article id="{guide}">{article}</article>')
    articles.extend((
        specification('5.2', 'Panel settings', 'panel-settings'),
        specification('10.2', 'Component Interface', 'component-interface'),
        '<section id="conditions-and-paths"><h2>Condition groups and row paths</h2>' +
        specification('11.3', 'Combining Conditions', 'condition-groups') +
        specification('11.4', 'Path resolution', 'condition-paths') + '</section>',
    ))
    api = []
    for name, methods in reference['api'].items():
        entries = []
        for method in methods.values():
            entries.append('<pre><code>' + html.escape(method['signature']) + '</code></pre>')
            if method['doc']:
                entries.append('<p>' + html.escape(method['doc']).replace('\n', '<br>') + '</p>')
        api.append(f'<details><summary>{html.escape(name)}</summary>' + ''.join(entries) + '</details>')
    articles.append('<section id="signatures"><h2>Public method signatures</h2>' + ''.join(api) + '</section>')
    examples = []
    for filename in ('MixedPanel.php', 'ReadingDensity.php', 'BrandInput.php', 'PluginPanel.php', 'PostCredit.php'):
        source = (ROOT / 'Examples' / filename).read_text()
        examples.append(f'<details><summary>{filename}</summary><pre><code>{html.escape(source)}</code></pre></details>')
    links = ''.join(f'<li><a href="#{anchor}">{html.escape(label)}</a></li>' for label, anchor in TOPICS)
    values = {'TOPICS': '<ol>' + links + '</ol>', 'GUIDES': '\n'.join(articles),
              'EXAMPLES': '\n'.join(examples)}
    page = re.sub('@(TOPICS|GUIDES|EXAMPLES)@', lambda match: values[match[1]], (HERE / 'template.html').read_text())
    data = json.dumps(catalog, separators=(',', ':'))
    return {DOCS / 'index.html': page, ROOT / 'tools/component-catalog.js':
            '/* Generated from registered PHP Component schemas. */\nwindow.SheydaComponentCatalog = ' + data + ';\n'}


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--check', action='store_true')
    parser.add_argument('--php', default='php')
    args = parser.parse_args()
    for output, content in generate(args.php).items():
        if args.check:
            if not output.exists() or output.read_text() != content:
                raise SystemExit(f'{output.name} is stale. Run python3 docs/build/generate.py.')
        else:
            output.write_text(content)
