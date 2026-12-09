# Serialized Group (`serialized_group`)

Technical plan and compatibility notes for the Serialized Group field type.
Implementation: `includes/features/serialized-group/field.php`.

## What it is

A drop-in alternative to the native ACF **Group** field. Same editor (sub fields,
drag-and-drop, layouts, conditional logic), same template tags, same REST schema.
The only difference is storage: every sub field value lives inside **one meta row**
(the parent field name) instead of one row per sub field.

```text
Native Group "hero" with 5 sub fields      Serialized Group "hero"
─────────────────────────────────────      ─────────────────────────
hero            = ''                        hero            = [ title => 'Welcome', subtitle => '…', image => 123, … ]
_hero           = 'field_hero'              _hero           = 'field_hero'
hero_title      = 'Welcome'
_hero_title     = 'field_…'
… (10 rows)
```

WordPress serializes the array itself (`maybe_serialize`); nothing is encoded by hand.
`get_post_meta( $post_id, 'hero', true )` returns the raw array, keyed by sub field names.

## ACF internals this build is based on (verified: ACF 6.3.6 and 6.8.10)

| Fact | Consequence |
|---|---|
| The form posts `$_POST['acf'][field_group_key][field_sub_key]`; `acf_save_post()` → `acf_update_values()` → `acf_update_value()` per top-level key | Only `update_value()` of the parent runs; sub fields are never saved on their own through the form |
| `acf_update_value()`: `acf/pre_update_value` → `acf/update_value` filter chain (type/name/key variations) → `acf_update_metadata()` → reference row → `acf_flush_value_cache()` | `update_value()` can simply *return* the array: ACF persists it with one write, writes `_hero`, flushes its cache |
| Each field type applies its storage logic through `acf/update_value/type=…` (and `acf/load_value/type=…`) | Running the same chains for sub fields reproduces native raw values (number, select, image ID, link array, …) without the meta write |
| Native `acf_field__group` handles render, settings, validation, REST, export/import | Inherited unchanged; only persistence methods are overridden |
| Repeater / Flexible Content persist a row counter **plus per-cell meta** (`{name}_0_{sub}`), Clone aliases another field | They cannot live inside the array → explicitly refused (see below) |
| ACF 6.4+ routes meta through `acf_*_metadata_by_field()` + `MetaLocation` classes; 6.3 uses `acf_*_metadata()` | Version-aware wrappers in the field class |
| `get_field( 'hero_title' )` by DB-style name resolves through a `_hero_title` reference row | The serialized layout has none → a per-request name→key map fills the gap |

## Lifecycle map

| Method | Native Group | Serialized Group |
|---|---|---|
| `initialize()` | name/label/category, export-import filters | same, under its own type name, plus the interception hooks below |
| `render_field()`, `render_field_settings()`, `validate_value()`, `format_value()`, `get_rest_schema()`, `format_value_for_rest()`, export/import | inherited | inherited (`render_field_settings` adds a notice for unsupported sub field types; `validate_value` blocks them) |
| `load_value()` | one meta read per sub field | reads the array; rebuilds `[ sub_key => value ]`; runs each sub field's `acf/load_value` chain; nested groups convert recursively |
| `update_value()` | one `acf_update_value()` per sub field | builds `[ sub_name => value ]` running each sub field's `acf/update_value` chain; sub fields missing from the input keep their stored value; keys of removed sub fields are dropped; flushes the sub fields' formatted-value caches (ACF only flushes the parent); returns the array for ACF to persist |
| `delete_value()` | deletes each sub field's meta | forwards `acf/delete_value` to leaf sub fields (type cleanup) with DB-style names; ACF then deletes the two rows |
| `intercept_sub_update` (`acf/pre_update_value`) | — | direct writes to a sub field (`update_field( 'field_key' )`, `update_field( 'hero_title' )`) are merged into the parent array; blocked types are refused |
| `intercept_sub_delete` (`acf/delete_value`, priority 5) | — | `delete_field( 'hero_title' )` / `delete_sub_field()` removes the key, cleanup still runs |
| `intercept_load_reference` (`acf/load_reference`) | — | resolves DB-style sub field names to keys |
| `intercept_sub_load` (`acf/pre_load_value`) | — | `get_field( 'hero_title' )` reads from the array |

All hooks return immediately for fields without a `parent`, and for sub fields
whose ancestors contain no Serialized Group (one in-memory `acf_get_field()` lookup).
No metadata API is wrapped.

## API compatibility

| API | Status |
|---|---|
| `get_field( 'hero' )`, `get_field( 'field_hero' )` | Formatted array keyed by sub field names (image return format, select arrays, …) |
| `get_field( 'hero', $post_id, false )` | Raw values, keyed by field keys (same as native) |
| `get_post_meta( $post_id, 'hero', true )` | Raw stored array keyed by names |
| `update_field( 'hero', […] )` / `update_field( 'field_hero', […] )` | Works with sub field keys **or** names; partial arrays keep untouched sub fields |
| `get_field( 'hero_title' )`, `update_field( 'hero_title' )`, `delete_field( 'hero_title' )` | Works by DB-style name (request map) and by field key |
| `update_sub_field()`, `delete_sub_field()` | Repeater-only in ACF itself (needs a row index). For groups use `update_field( 'hero_title', … )` / `delete_field( 'hero_title' )` |
| `have_rows( 'hero' )` / `the_row()` / `get_sub_field()` | Works (one iteration, like native) |
| `get_fields()`, `get_field_object()` | Works |
| `acf_form()` | Same save pipeline as the admin form |
| REST API | Inherited schema + formatting; reads and writes go through ACF's value functions |
| Options pages / users / terms | Uses ACF's meta helpers (`options_hero` + `_options_hero`) |
| Revisions | ACF copies all meta rows to the revision; the array and its reference are copied like any row |
| Local JSON / PHP registration / import / export | Inherited group export-import filters registered under `serialized_group` |

## Sub field types

**Validated (Phase 1):** text, textarea, number, range, email, url, password,
true_false, select, checkbox, radio, button_group, image, file, gallery,
color_picker, date_picker, date_time_picker, time_picker, wysiwyg, link, oembed,
plus **nested native Group** and **nested Serialized Group** (stored inside the same row).

**Saved but not validated yet:** post_object, relationship, taxonomy, user,
google_map. They go through the generic path (their own update/load logic runs),
but side effects such as taxonomy sync and bidirectional relationships have not
been tested with the array layout. The field editor shows an informational notice.

**Blocked:** repeater, flexible_content, clone. They persist their own rows and
cannot be stored inside the array. Forms fail validation with a clear message,
`update_value()` refuses them with a `_doing_it_wrong()` notice and never writes
rows for them, and the field editor lists them.

## Storage decisions and trade-offs

- **Keys are sub field names**, matching the `get_post_meta()` example in the brief
  and ACF's own repeater rows. Renaming a sub field therefore means a new, empty
  value (the old key is dropped on the next save). Rename only together with a data migration.
- **Raw value types** are whatever the field type's update logic returns (image ID
  as `int`, select as array of strings). Meta columns are always strings; inside the
  array PHP types are kept. `acf_format_value()` handles both.
- **Absent sub fields keep their value** (conditional logic hides inputs; partial
  programmatic updates), exactly like the native Group leaves untouched inputs alone.
- **Querying**: sub fields cannot be used in `WP_Query` `meta_query`, ordered or
  filtered at the database level. Use individual meta for searchable/sortable data.

## Performance notes

- Saving: one meta write + one reference write instead of 2 × sub fields.
- Reading: one meta read for the whole group instead of one per sub field. When
  WordPress has already primed the post's meta (single post pages), both layouts
  read from cache; the saving is in rows, memory and write volume, not in reads.
- No extra tables, no extra front-end assets. Field type registration is the only
  global hook added; every callback has an O(1) fast path for unrelated fields.

Benchmark on a dev site (creates and removes temporary posts):

```sh
wp eval-file tests/benchmark/serialized-group.php 10 20 20
```

## Testing

```sh
php tests/serialized-group.php                       # storage logic against ACF stubs
wp eval-file tests/integration/serialized-group.php  # real WordPress + ACF, cleans up after itself
```

## Roadmap

1. Validate post_object, relationship (bidirectional), taxonomy and user sub fields.
2. Migration tool native Group ⇄ Serialized Group (dry-run, reversible, WP-CLI).
3. Repeater / Flexible Content support through a serialized rows layout.
