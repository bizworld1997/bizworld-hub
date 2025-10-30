<?php
/**
 * License Options
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$license_class = $GLOBALS['Learndash_Advanced_Quiz_Options']->get_license_class();
?>
<div id="wlaq_license_options">
    <form method="post">
        <h2><?php _e( 'License Configuration', 'learndash-advanced-quizzes' ); ?></h2>
        <h3><?php _e( 'Please enter the license key for this product to get automatic updates. You were emailed the license key when you purchased this item', 'learndash-advanced-quizzes' ); ?>
        </h3>
        <table class="form-table">
            <tr>
                <th style="width:100px;"><label
                        for="<?php echo $license_class->get_license_key_field(); ?>"><?php _e( 'License Key', 'learndash-advanced-quizzes' ); ?></label>
                </th>
                <td>
                    <input class="regular-text" type="text" id="<?php echo $license_class->get_license_key_field(); ?>"
                        placeholder="<?php _e('Enter license key provided with plugin','learndash-advanced-quizzes'); ?>"
                        name="<?php echo $license_class->get_license_key_field(); ?>"
                        value="<?php echo get_option( 'wn_wlaq_license_key' ); ?>"
                        <?php echo ( $license_class->get_license_handler()->is_active() ) ? 'readonly' : ''; ?>>
                </td>
            </tr>
        </table>
        <p class="submit">
            <?php if( ! $license_class->get_license_handler()->is_active() ) : ?>
            <input type="submit" name="wlaq_activate_license"
                value="<?php _e( 'Activate', 'learndash-advanced-quizzes' ); ?>" class="button-primary" />
            <?php endif; ?>

            <?php if( $license_class->get_license_handler()->is_active() ) : ?>
            <input type="submit" name="wlaq_deactivate_license"
                value="<?php _e( 'Deactivate', 'learndash-advanced-quizzes' ); ?>" class="button-primary" />
            <?php endif; ?>
        </p>
    </form>
</div>