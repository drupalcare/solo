#!/usr/bin/env python3
"""Drupal core's CSS load order for a set of attached libraries: the one order model the Solo checkers share.

A port of core 11.4 (read 2026-12-10 in apex_git core 11.4.14):
- AssetResolver::getLibrariesToLoad() (AssetResolver.php:128-150): libraries with their dependencies, only those
  with CSS, sorted alphabetically, cut to the minimal representative subset, then expanded again with dependencies.
- LibraryDependencyResolver::getLibrariesWithDependencies() / doGetDependencies() (LibraryDependencyResolver.php:
  37-76): depth-first, every dependency before the library that needs it, each library once.
- AssetResolver::getCssAssets() (AssetResolver.php:240-285): files in library order, inside a library in
  definition order (category blocks as written, files as written, LibraryDiscoveryParser flattens them); weight =
  SMACSS category constant (common.inc:80-102) + the entry's own weight (0 when none, as in Drupal 11.5 data) +
  count/30000 to keep insertion order; a file already added is overwritten in place with the later weight.
- AssetResolver::sort() (AssetResolver.php:504-525): group, then weight.
Drupal 11.5 replaces the dependency walk with a graph sort plus before/after keys (owner decision 2026-12-10: no
before/after keys while ^11.3 is supported), so for data without those keys the 11.4 walk is the model.

Python 3.9+, standard library only. Imported by check-cascade.py and check-winners.py; changes nothing.
"""
from __future__ import annotations

CAT = {'base': -200, 'layout': -100, 'component': 0, 'state': 100, 'theme': 200}
THEME_GROUP = 100  # CSS_AGGREGATE_THEME: every stylesheet of a theme library (LibraryDiscoveryParser.php:163-165)


def info_libraries(info_yml):
    """The libraries a theme attaches on every page: the `libraries:` list of its .info.yml, as 'ext/name'."""
    out = []
    inside = False
    with open(info_yml, encoding='utf-8') as fh:
        for line in fh:
            if line.startswith('libraries:'):
                inside = True
                continue
            if inside:
                s = line.strip()
                if s.startswith('- '):
                    out.append(s[2:].strip().strip('\'"'))
                elif s and not line.startswith(' '):
                    break
    return out


class CssOrder:
    """Load order of one extension's library set, as core computes it for a page.

    libs: {name: definition} in the shape solo_libraries.libraries() returns ('css': {category: {file: options}},
    'dependencies': ['ext/name', ...]). Dependencies on other extensions are kept in the walk but carry no CSS here.
    """

    def __init__(self, libs, extension, page_libraries=()):
        self.libs = libs
        self.ext = extension
        self.page = list(page_libraries)
        self._deps = {}
        self._pos = {}

    def _definition(self, lib):
        ext, name = lib.split('/', 1)
        return self.libs.get(name, {}) if ext == self.ext else {}

    def _has_css(self, lib):
        return any((self._definition(lib).get('css') or {}).values())

    def _do_get_dependencies(self, todo, final):
        # LibraryDependencyResolver::doGetDependencies(): dependencies first, then the library.
        for lib in todo:
            if lib not in final:
                deps = self._definition(lib).get('dependencies') or []
                if deps:
                    final = self._do_get_dependencies(deps, final)
                final[lib] = lib
        return final

    def with_dependencies(self, libraries):
        out = {}
        for lib in libraries:
            if lib not in self._deps:
                self._deps[lib] = self._do_get_dependencies([lib], {})
            for k in self._deps[lib]:
                out.setdefault(k, k)
        return list(out)

    def minimal_subset(self, libraries):
        alldeps = set()
        for lib in libraries:
            alldeps |= set(self.with_dependencies([lib])) - {lib}
        return [lib for lib in libraries if lib not in alldeps]

    def libraries_to_load(self, attached):
        """AssetResolver::getLibrariesToLoad($assets, 'css') with nothing already loaded."""
        libs = [x for x in self.with_dependencies(list(dict.fromkeys(attached))) if self._has_css(x)]
        libs = sorted(libs)
        libs = [x for x in self.with_dependencies(self.minimal_subset(libs)) if self._has_css(x)]
        return libs

    def css_files(self, attached):
        """The attached page's stylesheets of this extension in final order: [(file, library, category)]."""
        css = {}
        for lib in self.libraries_to_load(attached):
            for category, files in (self._definition(lib).get('css') or {}).items():
                for f, options in files.items():
                    weight = CAT[category] + ((options or {}).get('weight') or 0) + len(css) / 30000
                    if f in css:
                        css[f] = (css[f][0], weight, lib, category)
                    else:
                        css[f] = (len(css), weight, lib, category)
        ranked = sorted(css.items(), key=lambda kv: (THEME_GROUP, kv[1][1]))  # stable, as uasort on equal keys
        return [(f, v[2], v[3]) for f, v in ranked]

    def position(self, f, attached):
        """Index of file f in the page made of the theme's page libraries plus `attached`; None when not loaded."""
        key = frozenset(attached)
        if key not in self._pos:
            page = self.page + ['%s/%s' % (self.ext, a) for a in sorted(key)]
            self._pos[key] = {name: i for i, (name, _, _) in enumerate(self.css_files(page))}
        return self._pos[key].get(f)

    def pair_positions(self, fa, la, fb, lb):
        """Positions of two files from libraries la and lb on the smallest page that loads both."""
        att = (la, lb)
        return self.position(fa, att), self.position(fb, att)

    def all_order(self):
        """file -> index when every library (aliases excluded) is attached: a fixed order for sorting and listing."""
        names = ['%s/%s' % (self.ext, n) for n, d in self.libs.items() if not d.get('deprecated')]
        return {name: i for i, (name, _, _) in enumerate(self.css_files(self.page + names))}


def self_test():
    """Known cases from the core code above; returns the number of failures."""
    fails = 0
    libs = {
        'aaa': {'css': {'theme': {'a.css': {}}}, 'dependencies': ['p/zzz']},
        'zzz': {'css': {'theme': {'z.css': {}}}},
        'mmm': {'css': {'base': {'m.css': {}}}},
        'www': {'css': {'base': {'w.css': {'weight': -5}}}},
    }
    o = CssOrder(libs, 'p')
    cases = [
        # dependency first even when it sorts later
        (o.css_files(['p/aaa']), ['z.css', 'a.css']),
        # category before library order: base files lead theme files
        (o.css_files(['p/aaa', 'p/mmm']), ['m.css', 'z.css', 'a.css']),
        # an explicit weight still counts (11.4 data at an older revision)
        (o.css_files(['p/mmm', 'p/www']), ['w.css', 'm.css']),
    ]
    libs2 = dict(libs, aaa={'css': {'theme': {'a.css': {}}}})
    cases.append((CssOrder(libs2, 'p').css_files(['p/aaa', 'p/zzz']), ['a.css', 'z.css']))  # no dependency: alphabetical
    for got, want in cases:
        got = [f for f, _, _ in got]
        if got != want:
            fails += 1
            print('drupal_css_order SELF-TEST FAIL want=%s got=%s' % (want, got))
    print('drupal_css_order self-test: %d cases, %d failures' % (len(cases), fails))
    return fails


if __name__ == '__main__':
    import sys
    sys.exit(1 if self_test() else 0)
