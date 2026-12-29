# Lexicon Exercises

Practical art exercises linked to Lexicon art terms.

Version **1.0.1**. Repository: https://github.com/alexrighetto/Lexicon-Exercises

## Requirements

- WordPress 6.2 or newer, PHP 7.4 or newer.
- Advanced Custom Fields (ACF PRO for Core Field Setup validation).
- Lexicon Core 0.5.0 or newer (Field Setup integration needs 0.6.9+; centralized field policies need 0.6.11+).
- Lexicon Art Term Data for the `art_term` post type.
- ACF PRO Post Types & Taxonomies UI enabled (ACF 6.1+; the interface setting is in ACF → Settings → Features in ACF 6.8.12+).

## ACF-first architecture

ACF is the authoritative source for editorial data structures across the Lexicon ecosystem. Editorial custom post types, taxonomies, field groups and editorial relationships are defined and managed through ACF administration or importable ACF JSON. Individual Lexicon plugins do not permanently register editorial custom post types, taxonomies or field groups in PHP. Plugins provide runtime services such as field requirements, membership authorization, query services, shortcodes, rendering and updater integration.

Lexicon Exercises 1.0.1 follows this rule:

- The `lexicon_exercise` custom post type is defined by the ACF post type JSON file.
- The eight exercise fields and the **Related art terms** relationship are defined by the ACF field group JSON file.
- The plugin registers no custom post type, taxonomy or local ACF field group in PHP.
- Existing `lexicon_exercise` posts, post meta, slugs and URLs are preserved. No content is migrated or deleted.

## What it provides

- ACF-managed Custom Post Type `lexicon_exercise` with title, short description, learning objective, materials, instructions, reference images, estimated duration, difficulty and **Related art terms** (ACF relationship to one or more `art_term` posts, multiple).
- Eight Field Setup requirements with one shared membership policy ID each:

| Requirement ID | ACF field | Type |
| --- | --- | --- |
| `exercise.short_description` | `short_description` | textarea |
| `exercise.learning_objective` | `learning_objective` | textarea |
| `exercise.materials` | `materials` | textarea |
| `exercise.instructions` | `instructions` | wysiwyg |
| `exercise.reference_images` | `reference_images` | gallery |
| `exercise.estimated_duration` | `estimated_duration` | text |
| `exercise.difficulty` | `difficulty` | select (`beginner`, `intermediate`, `advanced`) |
| `exercise.related_terms` | `related_terms` | relationship to `art_term`, multiple |

- `[lexicon_exercises]` shortcode for art term pages. It lists all published exercises related to the current art term, shows title, short description, duration and difficulty, links to each individual exercise page and hides the section when no accessible exercise exists. Optional attribute: `term_id="123"`.
- Simple individual exercise page rendered on the `lexicon_exercise` singular view; empty or unauthorized fields and sections are hidden.
- `LexiconExercises\Exercises::for_term( $term_id )` and `for_terms( array $term_ids )` read services, plus the `lexicon_exercises_for_term` filter, for future Learning Paths integration.
- Core module registration: `lexicon-exercises`, order 70, shared updater with release asset `lexicon-exercises.zip`, optional token constant `LEXICON_EXERCISES_GITHUB_TOKEN`.
- One exercise can be related to many art terms without duplicating content. The relationship is stored on the exercise post.

## ACF JSON definitions

Importable ACF JSON files:

- Post type `lexicon_exercise`: https://github.com/alexrighetto/Lexicon-Exercises/blob/main/acf-json/post_type_lexicon_exercise.json
- Field group `group_lexicon_exercises`: https://github.com/alexrighetto/Lexicon-Exercises/blob/main/acf-json/group_lexicon_exercises.json

The post type definition preserves the `lexicon_exercise` key, labels, public single pages, REST exposure, `title` and `page-attributes` support, standard `post`/`posts` capabilities, no archive, rewrite slug `exercise` with `with_front` disabled and menu icon `dashicons-hammer`.

## WordPress setup and safe transition

1. Back up the database before changing the definition source.
2. Install and activate ACF PRO, Lexicon Core 0.6.14+, and Lexicon Art Term Data. Keep Lexicon Exercises 1.0.0 active while you import the JSON definitions.
3. Open **ACF → Tools → Import**. Import `post_type_lexicon_exercise.json` and `group_lexicon_exercises.json`. ACF reads the existing content and registers the post type; ACF does not create a duplicate post type key. Do not edit the JSON files into PHP or add another registration layer.
4. Update Lexicon Exercises to 1.0.1 (`lexicon-exercises.zip` from the GitHub release). The transitional PHP post type and field group registration is removed in 1.0.1, so ACF becomes the only registration source.
5. Verify in **ACF → Post Types** that **Exercises** (`lexicon_exercise`) is active. Confirm the URL slug is `exercise`, archive is disabled, REST is enabled, supports are title and page attributes, and existing exercise posts remain visible and editable. Open an existing exercise URL and an art term page with `[lexicon_exercises]` to confirm the existing content and shortcode still work.
6. Open **Lexicon Settings → Field Setup**, confirm the eight `exercise.*` requirements are mapped to the ACF field keys, and set membership policies if required.
7. Add exercises under **Exercises → Add New**, fill the ACF fields and select one or more **Related art terms**.
8. Add `[lexicon_exercises]` to the art term layout or a shortcode block on art term pages.
9. Existing `premium_exercises` content is preserved without migration or deletion. Move or recreate content manually if you decide to use the new exercise posts.

If the plugin update runs before the JSON import, existing content remains in the database. The **Exercises** post type and its URLs return as soon as `post_type_lexicon_exercise.json` is imported. Flush permalinks if the `exercise` URLs do not resolve immediately.

Protected reference images use the existing Atlas `la_private_media` infrastructure when available; no global Premium Media protection is enabled by this plugin.

## Release workflow

The GitHub workflow `.github/workflows/build-release.yml` runs PHP lint, tests and JSON validation on pushes, then on tag `v*` builds `lexicon-exercises.zip` with the single root folder `lexicon-exercises/` and publishes a standard GitHub Release. The Core updater reads that release asset. Use tag `v1.0.1` for this version.

## Tests

```bash
php tests/plugin.test.php
```

Live WordPress, ACF PRO, PMPro and browser verification are pending in the development environment.
