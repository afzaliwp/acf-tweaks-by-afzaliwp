# Community Plan — ACF Tweaks by AfzaliWP

Niche: ACF data as a first-class source for Elementor Pro Loop Grid / Loop Carousel
(now: Repeater; roadmap: Flexible Content, nested repeaters, relationships).

Position: 100% free, no freemium, no upsell. Every competitor gates advanced
features behind a Pro tier.

## Competitors (wp.org, all ≤1k installs, all freemium)

| Plugin | Installs | Pro-gated features |
|---|---|---|
| Dynamic ACF Repeater for Elementor (wpluna) | 1,000+ | Nested repeaters, Flexible Content per-layout templates, relationship queries, taxonomy filters, search/sort/range, lightbox, accordion rows |
| Loop Grid Extender (Cool Plugins) | 1,000+ | Multilingual + multi-taxonomy filters |
| Repeaterly (Techimium) | 600+ | Repeater/Relationship/Flexible loops, nested repeaters, tabs, pagination/Load More |

Off-repo: JetEngine Listing Grid (Crocoblock, premium) — biggest feature set.

## Feature roadmap — priority order

Ship free what others charge for. Every item below is one `Feature` class in
`includes/features/` with its own switch on the ACF Tweaks screen.

1. **Nested repeaters** — biggest gap, everyone charges for it (enhances `Repeater_Loop`)
2. **Flexible Content as loop source** — #2 paid feature everywhere (new feature, reuses `Source`, `Row_Context`, dynamic tags)
3. **More field types** — WYSIWYG, gallery, file, email, date tags (Loop Grid Extender has these)
4. **AJAX pagination / Load More** for repeater loops
5. **Relationship field** as loop source

Items 1+2 alone make this the only free plugin in the niche doing it.

Shipped since the plan was written: **Serialized Group** field type (one meta row per
group). Next for it: validate advanced sub field types and a reversible
Group ⇄ Serialized Group migration command (see `docs/SERIALIZED-GROUP.md`).

## Audit of the original plugin → status in the addon

| Gap (original `afzaliwp-acf-repeater-loop`) | Status |
|---|---|
| No i18n, all strings hardcoded English | Done — text domain `acf-tweaks-by-afzaliwp`, `Domain Path: /languages`, complete `fa_IR` translation (`languages/acf-tweaks-by-afzaliwp-fa_IR.*`), `php bin/i18n.php` to regenerate |
| `readme.txt` missing FAQ / Changelog / Installation | Done — Screenshots still TODO |
| No banner / icon / screenshot assets (wp.org `assets/` folder, 1254×500 banner + 256×256 icon) | TODO |
| Run [Plugin Check](https://wordpress.org/plugins/plugin-check/) before submission | TODO |
| Legacy plugin conflict | Guarded — the feature refuses to boot while `AFZALIWP_ACF_REPEATER_LOOP_VERSION` is defined and the screen says why |

## Community participation

- Answer the wp.org support forum within 48h — competitor 5-star reviews praise support, not code.
- Public GitHub repo (`afzaliwp/acf-tweaks-by-afzaliwp`), accept PRs. One feature per class keeps PRs small.
- Ship `fa_IR` ourselves; let translate.wordpress.org handle the rest.
- Bump `Tested up to` every WP major release.
- Changelog entry every release, even small.

Fastest path: nested repeaters + i18n + responsive support forum. That combo
does not exist free anywhere.
