#!/usr/bin/env python3
"""
Regenerate the translation files without WP-CLI.

    python3 bin/make-translations.py

1. languages/taxonomy-showcase-woocommerce.pot from the PHP, the editor
   scripts and block.json (xgettext, msgcat).
2. Each languages/*.po is updated from it (msgmerge).
3. For each .po: the .mo (msgfmt), the .l10n.php WordPress 6.5+ reads first,
   and one JSON file per built editor script, named the way
   load_script_textdomain() looks for it: <domain>-<locale>-<md5 of path>.json.

Needs GNU gettext (msgfmt, msgmerge, xgettext, msgcat) and a built build/.
With WP-CLI, `wp i18n make-pot / make-mo / make-php / make-json` do the same.
"""

import hashlib
import json
import os
import re
import subprocess
import sys
import tempfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DOMAIN = 'taxonomy-showcase-woocommerce'
LANG = os.path.join(ROOT, 'languages')
POT = os.path.join(LANG, DOMAIN + '.pot')
BLOCKS = ('taxonomy-grid', 'taxonomy-showcase')
PHP_KEYWORDS = ['__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_n:1,2', '_x:1,2c', '_nx:1,2,4c']
JS_KEYWORDS = ['__', '_n:1,2', '_x:1,2c', '_nx:1,2,4c']


def run(*args):
    subprocess.run(args, check=True, cwd=ROOT)


def files(*patterns):
    out = []
    for base, exts in patterns:
        for dirpath, _, names in os.walk(os.path.join(ROOT, base)):
            for name in sorted(names):
                if name.endswith(exts):
                    out.append(os.path.relpath(os.path.join(dirpath, name), ROOT))
    return sorted(out)


def quote(text):
    return '"' + text.replace('\\', '\\\\').replace('"', '\\"') + '"'


def version():
    with open(os.path.join(ROOT, DOMAIN + '.php'), encoding='utf-8') as fh:
        return re.search(r'^ \* Version:\s*(\S+)', fh.read(), re.M).group(1)


def make_pot(tmp):
    php = ['taxonomy-showcase-woocommerce.php', 'uninstall.php'] + files(('includes', '.php'))
    js = files(('src', ('.js', '.mjs')))
    run('xgettext', '--from-code=UTF-8', '--language=PHP', '--add-comments=translators:', '--no-wrap',
        *['-k' + k for k in PHP_KEYWORDS], '-o', os.path.join(tmp, 'php.pot'), *php)
    run('xgettext', '--from-code=UTF-8', '--language=JavaScript', '--add-comments=translators:', '--no-wrap',
        *['-k' + k for k in JS_KEYWORDS], '-o', os.path.join(tmp, 'js.pot'), *js)

    # block.json: title, description and keywords, with the contexts WordPress uses.
    seen = set()
    entries = ['msgid ""\nmsgstr ""\n"Content-Type: text/plain; charset=UTF-8\\n"\n']
    for block in BLOCKS:
        ref = 'src/%s/block.json' % block
        with open(os.path.join(ROOT, ref), encoding='utf-8') as fh:
            meta = json.load(fh)
        items = [('block title', meta['title']), ('block description', meta['description'])]
        items += [('block keyword', k) for k in meta.get('keywords', [])]
        for ctx, text in items:
            if (ctx, text) in seen:
                continue
            seen.add((ctx, text))
            entries.append('#: %s\nmsgctxt %s\nmsgid %s\nmsgstr ""\n' % (ref, quote(ctx), quote(text)))
    with open(os.path.join(tmp, 'block.pot'), 'w', encoding='utf-8') as fh:
        fh.write('\n'.join(entries))

    # The plugin header, which the Plugins screen translates.
    with open(os.path.join(ROOT, DOMAIN + '.php'), encoding='utf-8') as fh:
        source = fh.read()
    for field in ('Plugin Name', 'Description', 'Author'):
        m = re.search(r'^ \* %s:\s*(.+)$' % field, source, re.M)
        if m:
            entries.append('#. %s of the plugin\n#: %s.php\nmsgid %s\nmsgstr ""\n' % (field, DOMAIN, quote(m.group(1).strip())))
    with open(os.path.join(tmp, 'block.pot'), 'w', encoding='utf-8') as fh:
        fh.write('\n'.join(entries))

    merged = os.path.join(tmp, 'all.pot')
    run('msgcat', '--use-first', '--no-wrap', '--sort-by-file', '-o', merged,
        os.path.join(tmp, 'php.pot'), os.path.join(tmp, 'js.pot'), os.path.join(tmp, 'block.pot'))
    with open(merged, encoding='utf-8') as fh:
        body = fh.read()
    body = body[body.index('\n\n') + 2:]
    header = (
        '# Copyright (C) 2026 Open WP Club\n'
        '# This file is distributed under the GPL v2 or later.\n'
        'msgid ""\nmsgstr ""\n'
        '"Project-Id-Version: Taxonomy Showcase for WooCommerce %s\\n"\n'
        '"Report-Msgid-Bugs-To: https://github.com/Open-WP-Club/taxonomy-showcase-WooCommerce/issues\\n"\n'
        '"MIME-Version: 1.0\\n"\n'
        '"Content-Type: text/plain; charset=UTF-8\\n"\n'
        '"Content-Transfer-Encoding: 8bit\\n"\n'
        '"X-Domain: %s\\n"\n\n'
    ) % (version(), DOMAIN)
    with open(POT, 'w', encoding='utf-8') as fh:
        fh.write(header + body)


def parse_po(path):
    """The translated entries of a .po: list of dicts with ctx, id, plural, strs, refs."""
    with open(path, encoding='utf-8') as fh:
        text = fh.read()
    entries = []
    for block in re.split(r'\n\s*\n', text):
        lines = block.strip().splitlines()
        if not lines or any(l.startswith('#~') for l in lines):
            continue
        entry = {'ctx': None, 'id': None, 'plural': None, 'strs': {}, 'refs': [], 'fuzzy': False}
        key = None
        for line in lines:
            if line.startswith('#:'):
                entry['refs'] += line[2:].split()
                continue
            if line.startswith('#,') and 'fuzzy' in line:
                entry['fuzzy'] = True
                continue
            if line.startswith('#'):
                continue
            m = re.match(r'^(msgctxt|msgid_plural|msgid|msgstr(?:\[(\d+)\])?)\s+(".*")$', line)
            if m:
                key = (m.group(1), m.group(2))
                value = json.loads(m.group(3))
            else:
                value = json.loads(line)
            name, index = key
            if name == 'msgctxt':
                entry['ctx'] = (entry['ctx'] or '') + value
            elif name == 'msgid':
                entry['id'] = (entry['id'] or '') + value
            elif name == 'msgid_plural':
                entry['plural'] = (entry['plural'] or '') + value
            else:
                i = int(index) if index is not None else 0
                entry['strs'][i] = entry['strs'].get(i, '') + value
        if entry['id'] is not None:
            entries.append(entry)
    return entries


def php_string(text):
    return "'" + text.replace('\\', '\\\\').replace("'", "\\'") + "'"


def make_outputs(po):
    locale = os.path.basename(po)[len(DOMAIN) + 1:-3]
    base = os.path.join(LANG, '%s-%s' % (DOMAIN, locale))
    run('msgfmt', '--check', '-o', base + '.mo', po)

    entries = parse_po(po)
    header = next(e for e in entries if e['id'] == '')
    meta = dict(
        line.split(': ', 1) for line in header['strs'][0].split('\n') if ': ' in line
    )
    plural_forms = meta.get('Plural-Forms', 'nplurals=2; plural=(n != 1);')
    translated = [e for e in entries if e['id'] and not e['fuzzy'] and any(e['strs'].values())]

    def key(e):
        return (e['ctx'] + '\x04' if e['ctx'] else '') + e['id']

    def value(e):
        if e['plural'] is None:
            return e['strs'][0]
        return '\x00'.join(e['strs'][i] for i in sorted(e['strs']))

    # .l10n.php, as `wp i18n make-php` writes it.
    lines = ['<?php', 'return [', "'domain'=>%s," % php_string(DOMAIN),
             "'plural-forms'=>%s," % php_string(plural_forms), "'language'=>%s," % php_string(locale),
             "'project-id-version'=>%s," % php_string(meta.get('Project-Id-Version', '')), "'messages'=>["]
    for e in translated:
        lines.append('%s=>%s,' % (php_string(key(e)), php_string(value(e))))
    lines += [']', '];', '']
    with open(base + '.l10n.php', 'w', encoding='utf-8') as fh:
        fh.write('\n'.join(lines))

    # One JSON per built editor script, with the strings of the sources bundled in it.
    for block in BLOCKS:
        script = 'build/%s/index.js' % block
        sources = ('src/%s/' % block, 'src/shared/')
        messages = {'': {'domain': 'messages', 'lang': locale, 'plural-forms': plural_forms}}
        for e in translated:
            if any(r.split(':')[0].startswith(sources) and r.split(':')[0].endswith(('.js', '.mjs')) for r in e['refs']):
                messages[key(e)] = [e['strs'][i] for i in sorted(e['strs'])]
        data = {
            'translation-revision-date': meta.get('PO-Revision-Date', ''),
            'generator': 'bin/make-translations.py',
            'source': script,
            'domain': 'messages',
            'locale_data': {'messages': messages},
        }
        name = '%s-%s.json' % (base, hashlib.md5(script.encode()).hexdigest())
        with open(name, 'w', encoding='utf-8') as fh:
            json.dump(data, fh, ensure_ascii=False, separators=(',', ':'))
    return locale, len(translated)


def main():
    with tempfile.TemporaryDirectory() as tmp:
        make_pot(tmp)
    for name in sorted(os.listdir(LANG)):
        if name.endswith('.po'):
            po = os.path.join(LANG, name)
            run('msgmerge', '--quiet', '--update', '--backup=none', '--no-wrap', '--no-fuzzy-matching', po, POT)
            locale, count = make_outputs(po)
            print('%s: %d strings' % (locale, count))
    return 0


if __name__ == '__main__':
    sys.exit(main())
