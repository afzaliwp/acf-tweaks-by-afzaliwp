# ACF Tweaks by AfzaliWP

> Formerly **AfzaliWP ACF Addon** (until 1.2.0). The rename keeps every feature; switches saved by the old version are migrated on activation.

Modular extensions for Advanced Custom Fields, switched on or off from one
screen under the ACF menu (**ACF → ACF Tweaks**). Disabled features are
never loaded.

- **ACF Repeater Loop** — use ACF Repeater rows as the source of Elementor Pro
  Loop Grid / Loop Carousel, with Text, Image and URL dynamic tags for each subfield.
- **Serialized Group** — an ACF Group field that stores every sub field value in
  one meta row instead of one row per sub field. Same editor and template tags.
  Details: [docs/SERIALIZED-GROUP.md](docs/SERIALIZED-GROUP.md).
- English (default) and Farsi (`fa_IR`) translations.
- Requires WordPress 6.5+, PHP 8.0+; Advanced Custom Fields (free or PRO) is a
  hard dependency declared through the `Requires Plugins` header.

## Architecture

```
acf-tweaks-by-afzaliwp.php            Constants, autoloader, Plugin::instance()
includes/
  plugin.php                      Boot sequence + ACF guard (plugins_loaded, 20)
  traits/singleton.php            Singleton trait (protected constructor)
  features/
    feature.php                   Feature contract
    abstract-feature.php          Defaults for bundled features
    manager.php                   Registry + on/off state (one autoloaded option)
    serialized-group.php          Feature definition: registers the ACF field type
    serialized-group/field.php    The field type (extends ACF's native Group)
    repeater-loop.php             Feature definition (cheap; defers Elementor work)
    repeater-loop/                Elementor-facing classes (loaded only when enabled)
      loop-skin.php  source.php  row-context.php  field-registry.php
      repeater-tag.php  repeater-text-tag.php  repeater-image-tag.php  repeater-url-tag.php
  admin/
    menu.php                      Submenu under ACF + assets on that screen only
    page.php                      Tabs (?tab=…), feature rows, script data
    developer.php                 Filterable developer profile for the About tab
    views/                        page.php · tab-features.php · tab-about.php
  rest/features-controller.php    GET/PUT /acf-tweaks-by-afzaliwp/v1/features/{id}
assets/
  images/logo-colored-small.png   Brand mark (purple #611dd0 → blue #1f47e4)
  css/admin.css                   Logical properties only, RTL needs no extra file
  js/admin.js                     Tabs + switches, no dependencies
languages/                        acf-tweaks-by-afzaliwp.pot + acf-tweaks-by-afzaliwp-fa_IR.po/.mo/.l10n.php
bin/i18n.php                      POT / merge / compile without wp-cli
tests/                            Standalone PHP tests, static page preview,
                                  integration test + benchmark (wp eval-file)
docs/COMMUNITY-PLAN.md            Positioning and roadmap
docs/SERIALIZED-GROUP.md          Serialized Group: technical plan, API matrix
```

Autoloader rule: `AfzaliWP\ACF_Tweaks\Foo\Bar_Baz` → `includes/foo/bar-baz.php`
(lowercase, `_` → `-`, `\` → `/`), one class per file.

Page wrapper: `<div class="afza">` — deliberately **not** a `.wrap` and without
`hr.wp-header-end`. WordPress core moves every admin notice after that marker, or
after the first `.wrap h1 / .wrap h2` when it is missing; with neither on the page,
notices stay where WordPress printed them: above the header. Never add a `.wrap`
container or a top-level `wp-header-end` to this screen.

### Dependency on ACF

The `Requires Plugins: advanced-custom-fields` header uses WordPress' built-in
plugin dependency check: activation is refused while ACF is missing or inactive,
and the addon is deactivated together with ACF. WordPress resolves dependencies by
plugin **folder slug**, so the header matches `advanced-custom-fields/` (wp.org and
PRO installed over it); official ACF PRO maps the slug to `advanced-custom-fields-pro/`
itself. A translated or nulled ACF copy in a different folder (e.g.
`advanced-custom-fields-pro-old/`) does not resolve — rename the folder or add
`add_filter( 'wp_plugin_dependencies_slug', fn( $s ) => 'advanced-custom-fields' === $s ? 'your-folder-name' : $s );`
to an mu-plugin. `Plugin::boot()` keeps a runtime guard for the remaining edge cases.

### Adding a feature

1. Create `includes/features/thing.php` extending `Abstract_Feature`:
   `id()`, `title()`, `description()`, optional `icon()`, `missing_requirements()`,
   `in_use()`, and `register()` where the hooks are wired. Keep heavy
   dependencies out of the class body so the definition stays cheap.
2. Add the class to `Manager::DEFAULT_FEATURES` (or filter
   `afzaliwp_acf_tweaks_features`).
3. Run `php bin/i18n.php` and translate the new strings in `languages/acf-tweaks-by-afzaliwp-fa_IR.po`.
4. Add a test in `tests/`.

### Hooks

| Filter | Purpose |
|---|---|
| `afzaliwp_acf_tweaks_features` | Feature class list (add/remove/reorder) |
| `afzaliwp_acf_tweaks_capability` | Capability for the screen and the REST route (default `manage_options`) |
| `afzaliwp_acf_tweaks_tabs` | Extra tabs: `id => [label, render]` |
| `afzaliwp_acf_tweaks_developer_profile` | About-tab profile: website, github, project, donate, email, contact, links |

### Translations

Translations load just in time through the `Domain Path` header (WP 6.5+).
Regenerate after string changes:

```sh
php bin/i18n.php          # pot + merge + compile (needs gettext tools)
```

### Tests

```sh
php tests/bootstrap-timing.php   # deferred boot + dependency guards
php tests/context.php            # repeater row context stack
php tests/dynamic-tags.php       # tags, preview controls, carousel bridge
php tests/features.php           # registry, REST toggles, page render
php tests/serialized-group.php   # Serialized Group storage logic (ACF stubs)

# Against a real WordPress + ACF site (both clean up after themselves):
wp eval-file tests/integration/serialized-group.php
wp eval-file tests/benchmark/serialized-group.php 10 20 20
php tests/preview.php /tmp/afza  # static HTML of the settings page for visual checks
```

## License

GPL-2.0-or-later. © Mohammad Afzali — [afzaliwp.com](https://afzaliwp.com)
