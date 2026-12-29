# Lexicon Exercises

Practical art exercises linked to Lexicon art terms.

Version **1.2.0**. Repository: https://github.com/alexrighetto/Lexicon-Exercises

## 1.2.0 — Practice library and Learning Paths integration

Lexicon Exercises 1.2.0 adds a dedicated Practice library page and read access for Atlas Learning Paths.

- Add `[lexicon_practice]` to a dedicated WordPress page. The shortcode renders exercise cards with title, thumbnail (featured image or first allowed reference image), short description, difficulty and estimated duration. Cards link to individual exercise pages.
- Search uses only readable exercise summary fields. Filters use terms discovered dynamically from the mapped Subject, Exercise Type, Difficulty, Medium and Skill taxonomies. No taxonomy values are hardcoded and no WordPress page is created automatically.
- The responsive layout uses existing Lexicon Design System tokens through `assets/exercises.css` and the `lx-scope`, `lx-grid` and `lx-grid--3` classes.
- Membership and field authorization apply to the library, search, single exercise pages, REST responses and caches. Denied fields are removed from REST responses; visitors who cannot view any field receive only a minimal baseline. Personalized exercise and practice pages request no-cache headers, and policy saves clear LiteSpeed caches.
- `Exercises::for_terms()` and `Exercises::for_term()` are reused by Atlas Learning Paths (Atlas 0.12.0) to show related exercises through art term relationships without duplicating content. Each exercise is stored once and returned once per path.
- The ACF post type JSON now adds `thumbnail` support for cards. Re-import `post_type_lexicon_exercise.json` manually in ACF. Existing URLs, field definitions and content are preserved. No automatic ACF change or content migration occurs.
- Tests: `php tests/plugin.test.php` (294 checks).

## 1.1.0 — ACF taxonomies and Core type mapping

Lexicon Exercises 1.1.0 adds ACF JSON taxonomies and resolves its post type and taxonomies through Lexicon Core 0.7.0 when available (canonical fallbacks: `lexicon_exercise`, `exercise_*`, `subject`).

- Importable ACF JSON files:
  - [Post type: lexicon_exercise](acf-json/post_type_lexicon_exercise.json)
  - [Exercise Type](acf-json/taxonomy_exercise_type.json)
  - [Difficulty](acf-json/taxonomy_exercise_difficulty.json)
  - [Medium](acf-json/taxonomy_exercise_medium.json)
  - [Skill](acf-json/taxonomy_exercise_skill.json)
  - [Exercise field group](acf-json/group_lexicon_exercises.json)
- The existing `subject` taxonomy is reused through the post type definition and a Subject taxonomy field. No duplicate Subject taxonomy JSON exists.
- The Difficulty select field is replaced by a Difficulty taxonomy field. Its ACF field key is preserved; the legacy `difficulty` post meta stays stored until migration or removal is explicitly approved, and templates read it as a fallback.
- Exercise queries accept taxonomy filters (`exercise_type`, `difficulty`, `medium`, `skill`, `subject`) and the shortcode accepts the same attributes. The single template shows taxonomy terms.

### Installation

1. Keep Lexicon Core 0.7.0 or newer active for Post Type Mapping and Taxonomy Mapping in **Lexicon Settings → Field Setup**.
2. In ACF → Tools → Import, import `post_type_lexicon_exercise.json`, then the four `taxonomy_exercise_*.json` files, then `group_lexicon_exercises.json`. Importing only the field group does not register the taxonomies.
3. Confirm **Field Setup** shows the mapped post type and all five taxonomies as Mapped. Map the exercise field requirements if they are not mapped yet.
4. No content migration, URL change or automatic meta deletion occurs.

## Requirements

- WordPress 6.2 or newer, PHP 7.4 or newer.
- Advanced Custom Fields (ACF PRO for Core Field Setup validation).
- Lexicon Core 0.5.0 or newer (Field Setup integration needs 0.6.9+; centralized field policies need 0.6.11+).
- Lexicon Art Term Data for the `art_term` post type.
- ACF PRO Post Types & Taxonomies UI enabled (ACF 6.1+; the interface setting is in ACF → Settings → Features in ACF 6.8.12+).

## ACF-first architecture

ACF is the authoritative source for editorial data structures across the Lexicon ecosystem. Editorial custom post types, taxonomies, field groups and editorial relationships are defined and managed through ACF administration or importable ACF JSON. Individual Lexicon plugins do not permanently register editorial custom post types, taxonomies or field groups in PHP. Plugins provide runtime services such as field requirements, membership authorization, query services, shortcodes, rendering and updater integration.

Lexicon Exercises 1.2.0 follows this rule:

- The `lexicon_exercise` custom post type is defined by the ACF post type JSON file.
- The twelve exercise fields and the **Related art terms** relationship are defined by the ACF field group JSON file.
- The plugin registers no custom post type, taxonomy or local ACF field group in PHP.
- Existing `lexicon_exercise` posts, post meta, slugs and URLs are preserved. No content is migrated or deleted.

## What it provides

- ACF-managed Custom Post Type `lexicon_exercise` with title, featured image, short description, learning objective, materials, instructions, reference images, estimated duration, taxonomy terms (Subject, Exercise Type, Difficulty, Medium, Skill) and **Related art terms** (ACF relationship to one or more `art_term` posts, multiple).
- Twelve Field Setup requirements with one shared membership policy ID each:

| Requirement ID | ACF field | Type |
| --- | --- | --- |
| `exercise.short_description` | `short_description` | textarea |
| `exercise.learning_objective` | `learning_objective` | textarea |
| `exercise.materials` | `materials` | textarea |
| `exercise.instructions` | `instructions` | wysiwyg |
| `exercise.reference_images` | `reference_images` | gallery |
| `exercise.estimated_duration` | `estimated_duration` | text |
| `exercise.difficulty` | `difficulty_term` | taxonomy (`exercise_difficulty`); legacy `difficulty` meta is a fallback |
| `exercise.exercise_type` | `exercise_type` | taxonomy (`exercise_type`) |
| `exercise.medium` | `exercise_medium` | taxonomy (`exercise_medium`) |
| `exercise.skill` | `exercise_skill` | taxonomy (`exercise_skill`) |
| `exercise.subject` | `subject` | shared taxonomy (`subject`) |
| `exercise.related_terms` | `related_terms` | relationship to `art_term`, multiple |

- `[lexicon_practice]` shortcode for a dedicated Practice library page with search, dynamic mapped taxonomy filters and responsive exercise cards.
- `[lexicon_exercises]` shortcode for art term pages. It lists all published exercises related to the current art term, shows title, short description, duration and difficulty, links to each individual exercise page and hides the section when no accessible exercise exists. Optional attribute: `term_id="123"`.
- Simple individual exercise page rendered on the `lexicon_exercise` singular view; empty or unauthorized fields and sections are hidden.
- `LexiconExercises\Exercises::for_term( $term_id )` and `for_terms( array $term_ids )` read services, plus the `lexicon_exercises_for_term` filter, used by Atlas Learning Paths integration.
- Core module registration: `lexicon-exercises`, order 70, shared updater with release asset `lexicon-exercises.zip`, optional token constant `LEXICON_EXERCISES_GITHUB_TOKEN`.
- One exercise can be related to many art terms without duplicating content. The relationship is stored on the exercise post.

## ACF JSON definitions

Importable ACF JSON files:

- Post type `lexicon_exercise`: https://github.com/alexrighetto/Lexicon-Exercises/blob/main/acf-json/post_type_lexicon_exercise.json
- Field group `group_lexicon_exercises`: https://github.com/alexrighetto/Lexicon-Exercises/blob/main/acf-json/group_lexicon_exercises.json

The post type definition preserves the `lexicon_exercise` key, labels, public single pages, REST exposure, `title`, `page-attributes` and `thumbnail` support, standard `post`/`posts` capabilities, no archive, rewrite slug `exercise` with `with_front` disabled and menu icon `dashicons-hammer`.

## WordPress setup and safe transition

1. Back up the database before changing the definition source.
2. Install and activate ACF PRO, Lexicon Core 0.8.0+, and Lexicon Art Term Data. Keep Lexicon Exercises active while you import the JSON definitions.
3. Open **ACF → Tools → Import**. Import `post_type_lexicon_exercise.json`, the four `taxonomy_exercise_*.json` files and `group_lexicon_exercises.json` (or re-import the post type JSON to add featured image support). ACF reads the existing content and registers the structures; do not edit the JSON files into PHP or add another registration layer.
4. Update Lexicon Exercises to 1.2.0 (`lexicon-exercises.zip` from the GitHub release).
5. Verify in **ACF → Post Types** that **Exercises** (`lexicon_exercise`) is active. Confirm the URL slug is `exercise`, archive is disabled, REST is enabled, supports include title, page attributes and featured image, and existing exercise posts remain visible and editable. Open an existing exercise URL and an art term page with `[lexicon_exercises]` to confirm the existing content and shortcode still work.
6. Open **Lexicon Settings → Field Setup**, confirm the `exercise.*` requirements are mapped to the ACF field keys, and set membership policies if required.
7. Add exercises under **Exercises → Add New**, fill the ACF fields, select one or more **Related art terms** and set a featured image if desired.
8. Add `[lexicon_exercises]` to the art term layout or a shortcode block on art term pages. Create a dedicated page with `[lexicon_practice]` for the Practice library. The plugin does not create pages automatically.
9. Existing `premium_exercises` content is preserved without migration or deletion. Atlas 0.12.0 no longer renders that legacy section; move or recreate content manually if you decide to use the new exercise posts.

If the plugin update runs before the JSON import, existing content remains in the database. The **Exercises** post type and its URLs return as soon as `post_type_lexicon_exercise.json` is imported. Flush permalinks if the `exercise` URLs do not resolve immediately.

Protected reference images use the existing Atlas `la_private_media` infrastructure when available; no global Premium Media protection is enabled by this plugin.

## Release workflow

The GitHub workflow `.github/workflows/build-release.yml` runs PHP lint, tests and JSON validation on pushes, then on tag `v*` builds `lexicon-exercises.zip` with the single root folder `lexicon-exercises/` and publishes a standard GitHub Release. The Core updater reads that release asset. Use tag `v1.2.0` for this version.

## Tests

```bash
php tests/plugin.test.php
```

Live WordPress, ACF PRO, PMPro and browser verification are pending in the development environment.
