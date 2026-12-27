<?php
/**
 * Minimal classic theme comments template for tests.
 *
 * @package PerfdcClassic
 */

// phpcs:ignoreFile
?>
<div id="perfdc-theme-comments" data-have-comments="<?php echo have_comments() ? '1' : '0'; ?>" data-open="<?php echo comments_open() ? '1' : '0'; ?>">
<?php
if ( have_comments() ) {
	wp_list_comments();
}
comment_form();
?>
</div>
