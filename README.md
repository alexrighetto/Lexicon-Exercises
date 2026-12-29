# Lexicon Exercises

Practical art exercises linked to Lexicon art terms.

Version **1.0.0**. Repository: https://github.com/alexrighetto/Lexicon-Exercises

## Requirements

- WordPress 6.2 or newer, PHP 7.4 or newer.
- Advanced Custom Fields (ACF PRO for Core Field Setup validation).
- Lexicon Core 0.5.0 or newer (Field Setup integration needs 0.6.9+; centralized field policies need 0.6.11+).
- Lexicon Art Term Data for the `art_term` post type.

## What it provides

- Custom Post Type `lexicon_exercise` with title, short description, learning objective, materials, instructions, reference images, estimated duration, difficulty and **Related art terms** (ACF relationship to one or more `art_term` posts, multiple).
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

## ACF JSON and WordPress configuration

Optional importable ACF export:

- https://github.com/alexrighetto/Lexicon-Exercises/blob/main/acf-json/group_lexicon_exercises.json

Steps:

1. Install and activate ACF PRO, Lexicon Core 0.6.14+, Lexicon Art Term Data and Lexicon Exercises 1.0.0 (`lexicon-exercises.zip` from the GitHub release).
2. Open **ACF → Field Groups → Import**, choose `group_lexicon_exercises.json` and import it. Alternatively add the fields manually to a field group located on the `lexicon_exercise` post type. Do not import automatically; field definitions remain administrator-managed in ACF.
3. Open **Lexicon Settings → Field Setup**, confirm the eight `exercise.*` requirements are mapped to the ACF fields, and set membership policies if required.
4. Add exercises under **Exercises → Add New**, fill the ACF fields and select one or more **Related art terms**.
5. Add `[lexicon_exercises]` to the art term layout or a shortcode block on art term pages.
6. Existing `premium_exercises` content is preserved without migration or deletion. Move or recreate content manually if you decide to use the new exercise posts.

Protected reference images use the existing Atlas `la_private_media` infrastructure when available; no global Premium Media protection is enabled by this plugin.

## Release workflow

The GitHub workflow `.github/workflows/build-release.yml` runs PHP lint, tests and JSON validation on pushes, then on tag `v*` builds `lexicon-exercises.zip` with the single root folder `lexicon-exercises/` and publishes a standard GitHub Release. The Core updater reads that release asset. Use tag `v1.0.0` for this version.

## Tests

```bash
php tests/plugin.test.php
```

Live WordPress, ACF PRO, PMPro and browser verification are pending in the development environment.
