<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the string package kinds CPT UI exposes to WPML.
 *
 * `kind` is the name stored on every package. WPML derives the package kind
 * slug from it with sanitize_title_with_dashes() whenever it looks a package up
 * by name and kind - which is what `wpml_delete_package` does - so `kind` has
 * to stay spelled such that it sanitizes back to `kind_slug`. "CPTUI Post Type"
 * gives "cptui-post-type"; spelling it "CPT UI Post Type" would give
 * "cpt-ui-post-type" and package deletion would silently stop working.
 *
 * For the same reason `kind` is not translatable. `title` and `plural` are the
 * display names WPML shows in its own screens and are safe to translate.
 *
 * @since 1.19.4
 *
 * @return array
 */
function cptui_wpml_get_kinds() {
	return [
		'cptui-post-type' => [
			'kind'   => 'CPTUI Post Type',
			'title'  => __( 'CPT UI Post Type', 'custom-post-type-ui' ),
			'plural' => __( 'CPT UI Post Types', 'custom-post-type-ui' ),
		],
		'cptui-taxonomy'  => [
			'kind'   => 'CPTUI Taxonomy',
			'title'  => __( 'CPT UI Taxonomy', 'custom-post-type-ui' ),
			'plural' => __( 'CPT UI Taxonomies', 'custom-post-type-ui' ),
		],
	];
}

/**
 * Register string package kinds for CPTUI.
 *
 * WPML expects every entry to be an array holding `title`, `plural` and `slug`.
 *
 * @since 1.19.3
 * @since 1.19.4 Return the array shape WPML expects instead of a plain string.
 *
 * @param array $kinds Package kinds registered so far.
 * @return array
 */
function cptui_register_string_package_kinds( $kinds ) {
	if ( ! is_array( $kinds ) ) {
		$kinds = [];
	}

	foreach ( cptui_wpml_get_kinds() as $kind_slug => $kind ) {
		$kinds[ $kind_slug ] = [
			'title'  => $kind['title'],
			'plural' => $kind['plural'],
			'slug'   => $kind_slug,
		];
	}

	return $kinds;
}
add_filter( 'wpml_active_string_package_kinds', 'cptui_register_string_package_kinds' );

/**
 * Builds a WPML package for a post type.
 *
 * @since 1.19.3
 * @since 1.19.4 The edit link opens the post type itself.
 *
 * @param string $slug Slug to register package for.
 * @return array
 */
function cptui_wpml_pkg_build_post_type_package( $slug ) {
	$kinds = cptui_wpml_get_kinds();

	return [
		'kind'      => $kinds['cptui-post-type']['kind'],
		'kind_slug' => 'cptui-post-type',
		'name'      => $slug,
		'title'     => sprintf(
			// translators: placeholder holds content name.
			__( 'Post Type: %s', 'custom-post-type-ui' ),
			$slug
		),
		'edit_link' => add_query_arg(
			[
				'page'            => 'cptui_manage_post_types',
				'action'          => 'edit',
				'cptui_post_type' => $slug,
			],
			admin_url( 'admin.php' )
		),
	];
}

/**
 * Builds a WPML package for a taxonomy.
 *
 * @since 1.19.3
 * @since 1.19.4 The edit link opens the taxonomy itself.
 *
 * @param string $slug Slug to register package for.
 * @return array
 */
function cptui_wpml_pkg_build_taxonomy_package( $slug ) {
	$kinds = cptui_wpml_get_kinds();

	return [
		'kind'      => $kinds['cptui-taxonomy']['kind'],
		'kind_slug' => 'cptui-taxonomy',
		'name'      => $slug,
		'title'     => sprintf(
			// translators: placeholder holds content name.
			__( 'Taxonomy: %s', 'custom-post-type-ui' ),
			$slug
		),
		'edit_link' => add_query_arg(
			[
				'page'           => 'cptui_manage_taxonomies',
				'action'         => 'edit',
				'cptui_taxonomy' => $slug,
			],
			admin_url( 'admin.php' )
		),
	];
}

/**
 * Returns the description WPML shows next to a label in the translation editor.
 *
 * @since 1.19.4
 *
 * @param string $key Label key.
 * @return string
 */
function cptui_wpml_get_string_description( $key ) {
	if ( 'name' === $key ) {
		return __( 'Name (plural)', 'custom-post-type-ui' );
	}
	if ( 'singular_name' === $key ) {
		return __( 'Singular name', 'custom-post-type-ui' );
	}

	return $key;
}

/**
 * Collects the translatable labels of a saved post type or taxonomy.
 *
 * @since 1.19.4
 *
 * @param array $settings Post type or taxonomy settings from the saved option.
 * @return array
 */
function cptui_wpml_get_translatable_labels( $settings ) {
	$labels = [];

	if ( ! empty( $settings['label'] ) ) {
		$labels['name'] = $settings['label'];
	}
	if ( ! empty( $settings['singular_label'] ) ) {
		$labels['singular_name'] = $settings['singular_label'];
	}
	if ( ! empty( $settings['labels'] ) && is_array( $settings['labels'] ) ) {
		foreach ( $settings['labels'] as $key => $value ) {
			if ( is_string( $value ) && '' !== $value ) {
				$labels[ $key ] = $value;
			}
		}
	}

	// Post types save the "Parent" label as "parent" and register it as "parent_item_colon".
	if ( isset( $labels['parent'] ) ) {
		if ( ! isset( $labels['parent_item_colon'] ) ) {
			$labels['parent_item_colon'] = $labels['parent'];
		}
		unset( $labels['parent'] );
	}

	return $labels;
}

/**
 * Registers a label set as the strings of a WPML package.
 *
 * @since 1.19.4
 *
 * @param array $package Package descriptor from one of the builders above.
 * @param array $labels  Label set from cptui_wpml_get_translatable_labels().
 */
function cptui_wpml_register_package( $package, $labels ) {
	do_action( 'wpml_start_string_package_registration', $package );

	foreach ( $labels as $key => $value ) {
		do_action( 'wpml_register_string', $value, $key, $package, cptui_wpml_get_string_description( $key ), 'LINE' );
	}

	do_action( 'wpml_delete_unused_package_strings', $package );
}

/**
 * Keeps the WPML packages in sync with the saved post types and taxonomies.
 *
 * Reads the saved settings rather than submitted form data, so every write path
 * produces the same packages: the add/edit screens, the Tools importer, WP-CLI,
 * and an upgrade from a version that had no packages at all. Runs in the admin
 * only and short circuits on a hash of the two options, so a site whose types
 * have not changed pays one option read.
 *
 * @since 1.19.4
 */
function cptui_wpml_sync_string_packages() {
	$post_types = (array) cptui_get_post_type_data();
	$taxonomies = (array) cptui_get_taxonomy_data();

	$hash = md5( (string) wp_json_encode( [ $post_types, $taxonomies ] ) );
	if ( get_option( 'cptui_wpml_packages_hash' ) === $hash ) {
		return;
	}

	foreach ( $post_types as $slug => $post_type ) {
		cptui_wpml_register_package(
			cptui_wpml_pkg_build_post_type_package( $slug ),
			cptui_wpml_get_translatable_labels( $post_type )
		);
	}
	foreach ( $taxonomies as $slug => $taxonomy ) {
		cptui_wpml_register_package(
			cptui_wpml_pkg_build_taxonomy_package( $slug ),
			cptui_wpml_get_translatable_labels( $taxonomy )
		);
	}

	cptui_wpml_delete_stale_packages( array_keys( $post_types ), array_keys( $taxonomies ) );

	update_option( 'cptui_wpml_packages_hash', $hash );
}
add_action( 'admin_init', 'cptui_wpml_sync_string_packages' );

/**
 * Deletes the packages of post types and taxonomies that are no longer saved.
 *
 * Tracks what was registered in an option of our own rather than reading
 * WPML's tables, so a type dropped by an import or removed outside the admin
 * screens does not leave a package behind.
 *
 * @since 1.19.4
 *
 * @param array $post_type_slugs Slugs of the currently saved post types.
 * @param array $taxonomy_slugs  Slugs of the currently saved taxonomies.
 */
function cptui_wpml_delete_stale_packages( $post_type_slugs, $taxonomy_slugs ) {
	$kinds   = cptui_wpml_get_kinds();
	$current = [
		'cptui-post-type' => $post_type_slugs,
		'cptui-taxonomy'  => $taxonomy_slugs,
	];

	$registered = (array) get_option( 'cptui_wpml_registered_packages', [] );
	foreach ( $current as $kind_slug => $slugs ) {
		$previous = isset( $registered[ $kind_slug ] ) ? (array) $registered[ $kind_slug ] : [];
		foreach ( array_diff( $previous, $slugs ) as $stale_slug ) {
			do_action( 'wpml_delete_package', $stale_slug, $kinds[ $kind_slug ]['kind'] );
		}
	}

	update_option( 'cptui_wpml_registered_packages', $current, false );
}

/**
 * Register and save translateable content to WPML after settings save of post type.
 *
 * @since 1.19.3
 * @since 1.19.4 Read the saved settings instead of the submitted form data.
 */
function cptui_register_post_type_string_packages() {
	cptui_wpml_sync_string_packages();
}
add_action( 'cptui_after_update_post_type', 'cptui_register_post_type_string_packages' );

/**
 * Register and save translateable content to WPML after settings save of taxonomy.
 *
 * @since 1.19.3
 * @since 1.19.4 Read the saved settings instead of the submitted form data.
 */
function cptui_register_taxonomy_string_packages() {
	cptui_wpml_sync_string_packages();
}
add_action( 'cptui_after_update_taxonomy', 'cptui_register_taxonomy_string_packages' );

/**
 * Remove post type package after deletion of post type.
 *
 * @since 1.19.3
 *
 * @param array $data Post type data.
 */
function cptui_delete_post_type_string_packages( $data ) {
	if ( empty( $data['name'] ) ) {
		return;
	}

	$kinds = cptui_wpml_get_kinds();
	do_action( 'wpml_delete_package', $data['name'], $kinds['cptui-post-type']['kind'] );
	cptui_wpml_sync_string_packages();
}
add_action( 'cptui_after_delete_post_type', 'cptui_delete_post_type_string_packages' );

/**
 * Remove taxonomy package after deletion of taxonomy.
 *
 * @since 1.19.3
 *
 * @param array $data Taxonomy data.
 */
function cptui_delete_taxonomy_string_packages( $data ) {
	if ( empty( $data['name'] ) ) {
		return;
	}

	$kinds = cptui_wpml_get_kinds();
	do_action( 'wpml_delete_package', $data['name'], $kinds['cptui-taxonomy']['kind'] );
	cptui_wpml_sync_string_packages();
}
add_action( 'cptui_after_delete_taxonomy', 'cptui_delete_taxonomy_string_packages' );

/**
 * Translates the labels CPT UI is about to register.
 *
 * Labels the user filled in are looked up in the package by the key they were
 * registered under. Labels left blank were generated by CPT UI from the
 * untranslated singular or plural name, so they are generated again here from
 * the translated names.
 *
 * @since 1.19.4
 *
 * @param array  $labels   Labels about to be registered.
 * @param array  $settings Saved post type or taxonomy settings.
 * @param array  $package  Package descriptor.
 * @param string $type     Either "post_types" or "taxonomies".
 * @return array
 */
function cptui_wpml_translate_labels( $labels, $settings, $package, $type ) {
	$saved     = cptui_wpml_get_translatable_labels( $settings );
	$preserved = cptui_get_preserved_labels();
	$preserved = isset( $preserved[ $type ] ) ? $preserved[ $type ] : [];

	$plural   = isset( $labels['name'] ) ? apply_filters( 'wpml_translate_string', $labels['name'], 'name', $package ) : '';
	$singular = isset( $labels['singular_name'] ) ? apply_filters( 'wpml_translate_string', $labels['singular_name'], 'singular_name', $package ) : '';

	foreach ( $labels as $key => $value ) {
		if ( 'name' === $key ) {
			$labels[ $key ] = $plural;
			continue;
		}
		if ( 'singular_name' === $key ) {
			$labels[ $key ] = $singular;
			continue;
		}

		if ( isset( $saved[ $key ] ) ) {
			$labels[ $key ] = apply_filters( 'wpml_translate_string', $value, $key, $package );
		} elseif ( isset( $preserved['plural'][ $key ] ) && '' !== $plural ) {
			$labels[ $key ] = sprintf( $preserved['plural'][ $key ], $plural );
		} elseif ( isset( $preserved['singular'][ $key ] ) && '' !== $singular ) {
			$labels[ $key ] = sprintf( $preserved['singular'][ $key ], $singular );
		}
	}

	return $labels;
}

/**
 * Filter in translated strings before post type registration.
 *
 * @since 1.19.3
 * @since 1.19.4 Also translate the labels CPT UI generates from the names.
 *
 * @param array  $args      Post type registration args.
 * @param string $slug      Post type slug being registered.
 * @param array  $post_type CPTUI individual post type settings.
 *
 * @return array
 */
function cptui_wpml_apply_post_type_translations( $args, $slug, $post_type ) {
	if ( empty( $args['labels'] ) || ! is_array( $args['labels'] ) ) {
		return $args;
	}

	$args['labels'] = cptui_wpml_translate_labels(
		$args['labels'],
		(array) $post_type,
		cptui_wpml_pkg_build_post_type_package( $slug ),
		'post_types'
	);

	return $args;
}
add_filter( 'cptui_pre_register_post_type', 'cptui_wpml_apply_post_type_translations', 20, 3 );

/**
 * Filter in translated strings before taxonomy registration.
 *
 * @since 1.19.3
 * @since 1.19.4 Also translate the labels CPT UI generates from the names.
 *
 * @param array  $args     Taxonomy registration args.
 * @param string $slug     Taxonomy slug being registered.
 * @param array  $taxonomy CPTUI individual taxonomy settings.
 *
 * @return array
 */
function cptui_wpml_apply_taxonomy_translations( $args, $slug, $taxonomy ) {
	if ( empty( $args['labels'] ) || ! is_array( $args['labels'] ) ) {
		return $args;
	}

	$args['labels'] = cptui_wpml_translate_labels(
		$args['labels'],
		(array) $taxonomy,
		cptui_wpml_pkg_build_taxonomy_package( $slug ),
		'taxonomies'
	);

	return $args;
}
add_filter( 'cptui_pre_register_taxonomy', 'cptui_wpml_apply_taxonomy_translations', 20, 3 );
