<?php
/**
 * Remove the plugin's stored correction backups and custom dictionary.
 *
 * @package Tanik_Spell_Checker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Keep all temporary variables local to the cleanup routine.
( static function () {
	$tanik_spell_checker_ids = get_option( 'tanik_spell_checker_history_ids', array() );
	foreach ( $tanik_spell_checker_ids as $tanik_spell_checker_id ) {
		delete_post_meta( absint( $tanik_spell_checker_id ), '_tanik_spell_checker_backup' );
	}
	delete_option( 'tanik_spell_checker_history_ids' );
	delete_option( 'tanik_spell_checker_ignored' );
	// Also clean up data from pre-0.3.5 installations that did not open the dashboard.
	$tanik_spell_checker_legacy_ids = get_option( 'tpc_history_ids', array() );
	foreach ( (array) $tanik_spell_checker_legacy_ids as $tanik_spell_checker_legacy_id ) {
		delete_post_meta( absint( $tanik_spell_checker_legacy_id ), '_tpc_backup' );
	}
	delete_option( 'tpc_history_ids' );
	delete_option( 'tpc_ignored' );
} )();
