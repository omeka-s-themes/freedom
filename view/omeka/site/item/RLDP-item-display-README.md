# RLDP Custom Item Display Overrides

**Robbins Library Digital Projects (RLDP)**  
**Current architecture documented:** September 30, 2026

This directory contains the custom Omeka S item-display logic used by RLDP. The code began as a single working `show.phtml` override and was later split into item-type-specific display files so that each display can be maintained and tested independently.

The basic design is intentionally straightforward:

1. `show.phtml` performs the standard Omeka item-page setup.
2. It determines the relevant RLDP item set for the current item.
3. It loads shared helper functions from `helpers.php`.
4. It dispatches the request to the appropriate file in `item-display/`.
5. The item-specific file handles the metadata and presentation logic for that item type.

The refactor from the original monolithic `show.phtml` is deliberately conservative in approach. Shared code is moved into helpers when there is a clear maintenance benefit, while item-specific metadata logic remains explicit in the relevant display file.

---

## Directory structure

```text
item/
├── show.phtml
├── helpers.php
└── item-display/
    ├── creator.phtml
    ├── genre.phtml
    ├── publication.phtml
    ├── text.phtml
    └── theme.phtml
```

Note: While there are some explanations of the CSS used by these displays included below, that CSS is **not stored in this directory**. It is currently maintained through the Omeka S administrative theme/CSS editor.

---

## `show.phtml`: setup and dispatcher

`show.phtml` remains the Omeka theme override for an individual item page. It retains the normal Omeka setup code and the `view.show.before` / `view.show.after` triggers, then routes RLDP items to the appropriate display file.  This means that the header/footer/wrapper parts of the item pages are not overridden at all; only the actual item metadata display is affected by this code.

### Current item-set routing

| Item type | Omeka item set ID | Display file |
| --- | ---: | --- |
| Creator | `130293` | `item-display/creator.phtml` |
| Publication | `131186` | `item-display/publication.phtml` |
| Text | `125485` | `item-display/text.phtml` |
| Character | `131185` | `item-display/theme.phtml` |
| Creature | `130155` | `item-display/theme.phtml` |
| Motif | `126439` | `item-display/theme.phtml` |
| Place | `125643` | `item-display/theme.phtml` |
| Genre | `125486` | `item-display/genre.phtml` |

Characters, Creatures, Motifs, and Places share `theme.phtml` because their display structures are substantially the same even though they are maintained as separate item sets in Omeka.

The current routing code identifies the relevant older RLDP item set by selecting item-set IDs below `150000`. This is a project-specific shortcut and is already marked in the code as a possible future cleanup point. If the item-set structure changes, this logic should be reviewed.

`show.phtml` loads the shared helper file once with:

```php
require_once __DIR__ . '/helpers.php';
```

The individual display files therefore do **not** need to load `helpers.php` themselves.

---

## `helpers.php`: shared reusable logic

`helpers.php` contains small functions for operations that are genuinely repeated across multiple display files. The goal is to reduce meaningful duplication without hiding project-specific display logic behind unnecessary abstraction (essentially, allowing future selves to more easily troubleshoot display code after potentially long stints that don't require any code maintenance). These functions are:

### `rldp_format_display_date($date)`

Converts the ISO-style dates used in RLDP metadata into human-readable display dates:

- `YYYY-MM` → `September, 2026`
- `YYYY-MM-DD` → `September 10, 2026`
- other values are returned unchanged

This is used in Publication, Text, Genre, and Theme display logic.

The helper only controls **formatting**. Logic about *where a date comes from* remains in the item-specific file. For example, a Text first checks its own `dcterms:date` and, if that is empty, may inherit the date from its parent Publication before sending the resulting value to the helper.

### `rldp_display_linked_resource_row($values, $label, $separator = ' ')`

Displays an Omeka metadata row whose values are linked resources. The helper:

- checks whether values exist;
- resolves each value with `valueResource()`;
- builds links using the resource URL and display title;
- outputs the labeled metadata row only when at least one valid resource is available;
- joins multiple links with the supplied separator.

The default separator is a single space. A different separator can be supplied where needed, for example:

```php
rldp_display_linked_resource_row(
    $genres,
    'Genre(s):',
    '; '
    );
```

This helper replaces a large amount of formerly repeated Author / Editor / Translator / Artist / Composer / Photographer and indexing-term display code.

### `rldp_get_reverse_item_ids($reverse_items)`

Extracts numeric Omeka item IDs from the `@id` values returned in an `@reverse` array.

This helper is **currently retained but not in active use**. It did not provide enough code reduction to justify replacing the existing explicit loops solely for abstraction's sake. It can be used later if a stronger reuse case emerges, or removed if it remains unnecessary.

---

## Item-specific display files

### `creator.phtml`

Handles Creator/Person records. Major responsibilities include:

- Creator title and name information;
- birth/death dates and active/flourished dates;
- name variants and pseudonyms;
- primary image;
- biography and bibliography;
- essay attribution;
- related Texts and Publications discovered through reverse relationships;
- role-aware display of related works (Author, Editor, Translator, Composer, Artist, Photographer);
- sorting related Texts by `rcl:sortTitle` and Publications by `rcl:sortingTitle`;
- identifying essays authored by the Creator across Creator and Theme item sets.

Creator date construction is intentionally kept in this file because the birth/death/active-date rules are specific to Creator records and are not the same operation as the generic date-formatting helper.

There is currently transitional/test logic for the Alan Lupack / David Gareth pseudonym use case. My near-term plan is to more formally handle Pseudonym/Main Creator connection logic when the Pseudonym stub records are imported into this Omeka S site. See **Known transitional logic** below before changing that behavior.

### `publication.phtml`

Handles Publication records. Major responsibilities include:

- checking `bibo:uri` and redirecting to a valid external METS URL when present;
- title, alternate title, publication date, image, and publication metadata;
- contributor rows for Authors, Editors, Translators, Artists, Composers, and Photographers;
- construction of publication information from place, publisher, and date in an approximate Chicago-style;
- related Text lookup through `@reverse['rcl:publication']`;
- alphabetical sorting of related Texts by `rcl:sortTitle`.

Publication uses both shared helper functions that are currently active: date formatting and linked-resource-row display.

### `text.phtml`

Handles Text records. Major responsibilities include:

- checking `bibo:uri` and redirecting to a valid external METS URL when present;
- parent Publication resolution through `rcl:publication`;
- date inheritance from the parent Publication when the Text has no direct `dcterms:date`;
- contributor display;
- parent Publication and page information;
- indexing metadata such as Genre, Character, Creature, Place, and Motif;
- optional primary image;
- full-text/transcription display.

The Text layout separates bibliographic metadata from indexing metadata and moves the full text below that header area.

### `theme.phtml`

Shared display for Character, Creature, Motif, and Place records (all formerly just 'Themes' in the original Drupal site; split into separate item sets for Omeka S migration). Major responsibilities include:

- title and alternate names;
- primary image, including linked-image handling through `rcl:image` where applicable;
- description/essay;
- essay attribution through `rcl:creator`;
- footnotes and bibliography;
- reverse lookup of related resources using the relationship appropriate to the current Theme type (`rcl:character`, `rcl:creature`, `rcl:motif`, or `rcl:place`);
- related Text and Publication display;
- Text date fallback to parent Publication when necessary;
- sorting of related resources.

### `genre.phtml`

Handles Genre records. It is intentionally simpler than `theme.phtml` and focuses primarily on discovering and displaying related Texts and Publications through `@reverse['rcl:genreCategory']`.

For related Texts it gathers:

- title;
- author(s);
- date, with parent-Publication fallback when necessary;
- `rcl:sortTitle` for sorting.

For related Publications it gathers:

- title;
- author(s);
- date;
- `rcl:sortingTitle` for sorting.

(Genre was also used as a low-risk working file during the refactor because its behavior could be separated, modified, and regression-tested independently.)

---

## Omeka patterns used throughout the code

### Direct metadata access

Single-value properties generally use:

```php
$item->value('dcterms:title');
```

Multi-value properties use:

```php
$item->value(
    'rcl:author',
    array('all' => true)
    );
```

### Linked resources

Resource-valued metadata is resolved with:

```php
$resource = $value->valueResource();
```

Once resolved, the code can use methods such as:

```php
$resource->displayTitle();
$resource->url();
$resource->primaryMedia();
```

### Reverse relationships

Several displays need to answer questions such as:

- Which Texts belong to this Publication?
- Which Texts or Publications belong to this Genre?
- Which works are connected to this Creator in a contributor role?

For these cases, the complete Omeka item representation is read through the internal API and converted to an array so its `@reverse` relationships can be inspected:

```php
$resource = $this->api()->read('items', $item_id)->getContent();
$resource_info = json_decode(json_encode($resource), true);
```

An `@reverse` entry often contains only a lightweight item reference, so the numeric item ID is extracted from its `@id` and the complete item is then read through the Omeka API when more metadata is needed.

This uses Omeka's internal API rather than making a separate HTTP request back to the same server.

### Sorting

The project currently uses two different sort-title properties:

- Texts: `rcl:sortTitle`
- Publications: `rcl:sortingTitle`

#### Notes:
- We should not silently standardize these without first reconciling the metadata model.
- Several lists also fall back to the normal display title when a sort title is missing.

---

## CSS and presentation

The custom CSS currently lives in the Omeka S administrative theme/CSS editor rather than in this PHP directory. Much of that stylesheet is inherited site-wide styling and is unrelated to these item overrides.

The main item-display-specific CSS groups are:

### Shared Creator / Publication / Theme presentation

```text
.theme-content
.person-content
.pub-content

.theme-primary-image
.person-primary-image
.pub-primary-image

.person-metadata-label
.pub-metadata-label
.theme-metadata-label
.metadata-section-label
.essay-attribution
```

These rules control the main content flow, floated primary images, labels, section headings, and essay attribution.

### Text presentation

```text
.text-header-grid
.text-image-column
.text-metadata-grid
.text-bibliographic-metadata
.text-indexing-metadata
.text-metadata-row
.text-metadata-label
.text-content
```

The Text display uses a grid for the optional image/header area and a second grid to separate bibliographic metadata from indexing metadata. Responsive rules collapse those grids to a single column on narrower screens.

### Creator presentation

```text
.person-dates
.person-alt-names
.person-header-grid
.person-image-column
.person-metadata-column
```

### Publication presentation

```text
.pub-dates
.pub-alt-names
.pub-header-grid
.pub-image-column
.pub-metadata-column
```

There are also site-wide rules that affect resource pages generally, including `.resource .blocks` and resource-page blockquote styling. Those should be considered when debugging a visual issue, but they are not specific to this custom item-display architecture.

Faceted Browse CSS also exists in the same administrative stylesheet, but it is separate from the item-display code documented here.

---

## Maintenance approach

The current structure was produced in phases to reduce risk of issues popping up in regression testing:

1. Start from the known-working monolithic `show.phtml`.
2. Move each item-type branch into its own file **without changing behavior**.
3. Regression-test the now-split display files.
4. Extract only clear, repeated responsibilities into `helpers.php`.
5. Regression-test again after each helper refactor.

This remains the recommended approach for future work.

The guiding principle is:

> Reduce duplication when doing so makes the code easier to understand and maintain, but do not reduce explicitness merely for the sake of abstraction.

In practice, that means a helper is a good candidate when it replaces substantial repeated code or centralizes one shared rule. Item-specific metadata decisions should remain visible in the item-specific display file whenever that makes the behavior easier to understand later.

---

## Adding or changing an item display

When adding a new item type:

1. Identify the Omeka item set that determines the display.
2. Add a dispatcher branch in `show.phtml`.
3. Create a new `.phtml` file in `item-display/`.
4. Keep the item-specific metadata lookup and display logic in that file.
5. Use an existing helper only when it matches the required behavior exactly.
6. Add a new helper only when there is a clear repeated responsibility.
7. Add or update CSS in the Omeka S administrative CSS editor as needed.
8. Regression-test representative records with both complete and sparse metadata.

When changing an existing display, prefer small changes that can be tested independently rather than simultaneously changing routing, file structure, metadata logic, and presentation.

---

## Suggested regression checks

After changes, test at least one representative item of every affected type and verify:

- page loads without PHP errors;
- title and expected metadata appear;
- missing optional metadata does not create empty labels or warnings;
- linked resources point to the correct Omeka items;
- multi-value resources use the intended separators;
- dates display correctly for `YYYY-MM`, `YYYY-MM-DD`, and nonstandard values;
- Text date inheritance still works when the Text itself has no date;
- related Text/Publication lists remain sorted correctly;
- primary-image and no-image layouts both work;
- responsive layout still behaves reasonably at narrow widths;
- METS redirects still work for valid `bibo:uri` values;
- Creator pseudonym behavior still works for the records currently using the transitional logic.

---

## Known transitional logic / future cleanup points

### Pseudonym handling

`show.phtml` currently contains a manual test override for item `295740`, substituting Creator item `256884`. `creator.phtml` also contains project-specific pseudonym logic associated with this work.

This should be treated as transitional code rather than a general pseudonym architecture. I'll be refactoring this once all of the pseudonyms are imported and connections to them are made.

### Item-set selection

The current `< 150000` item-set filter in `show.phtml` works with the present RLDP item-set structure but is intentionally pragmatic. If new item sets are added or IDs no longer fit that assumption, replace it with a more explicit selection strategy.

### Catch-all display

There is currently no final catch-all branch for RLDP items that do not match one of the dispatcher item sets. I plan to implement a default Omeka-style display or a simpler custom fallback before launch.

### Image item display

`show.phtml` currently includes a comment marking a future location for dedicated Image display logic. This is still on the to-do list.

### Unused helper

`rldp_get_reverse_item_ids()` is currently unused. Its presence is intentional for now, but future maintainers should not feel obligated to use it unless it produces a real readability or maintenance gain.

---

## Summary

The important architectural boundary is simple:

```text
show.phtml
    │
    ├── loads helpers.php
    │
    └── dispatches by item set
            │
            ├── creator.phtml
            ├── publication.phtml
            ├── text.phtml
            ├── theme.phtml
            └── genre.phtml
```

`show.phtml` handles routing, `helpers.php` handles genuinely shared operations, and each item-specific file remains responsible for the domain logic that makes that resource type different.
