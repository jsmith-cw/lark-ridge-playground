# Section Sets

An editor-only **Add a section** box that offers the patterns in one pattern category, one click each, plus **Previous** and **Next** buttons in a placed section's toolbar that swap it for its neighbor in the set. The box saves nothing to the live page.

A set is a core pattern category. Nothing here stores which patterns belong to it:

- **Theme and plugin patterns** join a set with their `Categories:` header (or `categories` in `register_block_pattern()`).
- **A content manager's pattern** joins when they pick the category in Appearance > Editor > Patterns, or in the editor's Create pattern dialog. Core saves the pick as a `wp_pattern_category` term with the registered category's slug, so the editor lists the pattern in that category.

## Declaring a set

The category must be registered (`register_block_pattern_category()`). Then declare it as a set:

```php
add_filter( 'section_sets', function ( array $sets ): array {
	$sets['my-sections'] = array(
		'title'        => __( 'Add a section' ),            // Shown on the box and in the inserter.
		'instructions' => __( 'Pick a section to add it.' ), // Optional.
	);
	return $sets;
} );
```

Each set becomes a variation of the `section-sets/picker` block, so editors insert it by name. To place a box from code, such as in a starter pattern or a sync, use `\SectionSets\Sets::markup( 'my-sections' )`. It returns an empty string when the plugin's block isn't registered.

## Behavior

- Theme and plugin patterns come first, in registration order, then the content team's.
- Synced patterns show with "(synced)" after their title, and are placed as a reference to the shared pattern.
- The Previous and Next buttons recognize a placed section the way core's Change design does, by the pattern name and categories core saves on it.

## Build

```bash
npm install && npm run build
```

`build/` is committed, so the plugin works without a build step.
