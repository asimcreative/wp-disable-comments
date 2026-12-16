/**
 * WP Disable Comments: settings screen helpers. No dependencies.
 */
( function () {
	'use strict';

	// Show the post type list only when "Only on selected post types" is chosen.
	var modes = document.querySelectorAll( '.wpdc-mode input[type="radio"]' );
	var row = document.querySelector( '.wpdc-post-types-row' );

	function syncPostTypes() {
		if ( ! row ) {
			return;
		}
		var selected = document.querySelector( '.wpdc-mode input[type="radio"]:checked' );
		row.hidden = ! selected || 'post_types' !== selected.value;
	}

	Array.prototype.forEach.call( modes, function ( input ) {
		input.addEventListener( 'change', syncPostTypes );
	} );
	syncPostTypes();
}() );
