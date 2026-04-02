/**
 * Admin Pilot — Admin JS
 * Sidebar toggle + color picker init
 */
/* global jQuery */
( function ( $ ) {
	'use strict';

	/* ------------------------------------------------------------------
	   Sidebar: submenu toggle with custom arrow
	------------------------------------------------------------------ */
	function initSidebarToggle() {
		$( '#adminmenu > li.wp-has-submenu' ).each( function () {
			var $li   = $( this );
			var $link = $li.children( 'a.menu-top' );

			if ( $link.find( '.ap773-arrow' ).length ) { return; }

			$link.append( '<span class="ap773-arrow" aria-hidden="true"></span>' );

			if ( $li.hasClass( 'wp-has-current-submenu' ) || $li.hasClass( 'current' ) ) {
				$li.addClass( 'ap773-open' );
			}

			$link.find( '.ap773-arrow' ).on( 'click keydown', function ( e ) {
				if ( e.type === 'keydown' && e.which !== 13 && e.which !== 32 ) { return; }
				e.preventDefault();
				e.stopPropagation();
				$li.toggleClass( 'ap773-open' );
			} );
		} );
	}

	/* ------------------------------------------------------------------
	   Color pickers
	------------------------------------------------------------------ */
	function initColorPickers() {
		if ( typeof $.fn.wpColorPicker !== 'function' ) { return; }
		$( '.ap773-color-input' ).wpColorPicker();
	}

	/* ------------------------------------------------------------------
	   Init
	------------------------------------------------------------------ */
	$( document ).ready( function () {
		initSidebarToggle();
		initColorPickers();
	} );

}( jQuery ) );
