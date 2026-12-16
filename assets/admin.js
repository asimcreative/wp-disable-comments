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

( function () {
	'use strict';

	// Last chance before the bulk delete runs.
	var form = document.querySelector( 'form.wpdc-purge' );
	if ( ! form ) {
		return;
	}

	form.addEventListener( 'submit', function ( event ) {
		var button = form.querySelector( '.wpdc-purge-submit' );
		var message = button ? button.getAttribute( 'data-confirm' ) : '';
		if ( message && ! window.confirm( message ) ) {
			event.preventDefault();
		}
	} );

	// Ticking a post type selects the matching scope.
	var scope = form.querySelector( 'input[name="scope"][value="post_types"]' );
	Array.prototype.forEach.call( form.querySelectorAll( 'input[name="post_types[]"]' ), function ( box ) {
		box.addEventListener( 'change', function () {
			if ( box.checked && scope ) {
				scope.checked = true;
			}
		} );
	} );
}() );
