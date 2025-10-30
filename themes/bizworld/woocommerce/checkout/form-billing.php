<?php
/**
 * Checkout billing information form
 *
 * This template has been customized for BizWorld theme
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-billing-fields">
	<?php if ( wc_ship_to_billing_address_only() && WC()->cart->needs_shipping() ) : ?>

		<h3><?php esc_html_e( 'Billing &amp; Shipping', 'woocommerce' ); ?></h3>

	<?php else : ?>

		<h3><?php esc_html_e( 'Billing details', 'woocommerce' ); ?></h3>

	<?php endif; ?>

	<?php do_action( 'woocommerce_before_checkout_billing_form', $checkout ); ?>

	<div class="woocommerce-billing-fields__field-wrapper">
		<?php
		$fields = $checkout->get_checkout_fields( 'billing' );

		// Group fields for better layout
		$standard_fields = array();
		$custom_fields = array();
		
		foreach ( $fields as $key => $field ) {
			if ( in_array( $key, array( 'billing_access_type', 'billing_school_name', 'billing_teaching_location', 'billing_organization_details' ) ) ) {
				$custom_fields[ $key ] = $field;
			} else {
				$standard_fields[ $key ] = $field;
			}
		}

		// Render custom fields FIRST with special layout
		if ( ! empty( $custom_fields ) ) : ?>
			<div class="bizworld-custom-fields">
				<?php
				// Access Type Field (if present) - this should appear first
				if ( isset( $custom_fields['billing_access_type'] ) ) {
					echo '<div class="access-fields-row">';
					woocommerce_form_field( 'billing_access_type', $custom_fields['billing_access_type'], $checkout->get_value( 'billing_access_type' ) );
					echo '</div>';
				}

				// School Name field (no classroom name here anymore)
				if ( isset( $custom_fields['billing_school_name'] ) ) {
					echo '<div class="access-fields-row">';
					woocommerce_form_field( 'billing_school_name', $custom_fields['billing_school_name'], $checkout->get_value( 'billing_school_name' ) );
					echo '</div>';
				}

				// Teaching Location Field
				if ( isset( $custom_fields['billing_teaching_location'] ) ) {
					woocommerce_form_field( 'billing_teaching_location', $custom_fields['billing_teaching_location'], $checkout->get_value( 'billing_teaching_location' ) );
				}

				// Organization Details Field (hidden by default)
				if ( isset( $custom_fields['billing_organization_details'] ) ) {
					woocommerce_form_field( 'billing_organization_details', $custom_fields['billing_organization_details'], $checkout->get_value( 'billing_organization_details' ) );
				}
				?>

				<!-- Classroom Management Section -->
				<div class="classroom-manager" id="classroom-manager" style="display: block;">
					<h4 style="color: #fff; margin-bottom: 15px; font-size: 16px;">Manage Classrooms</h4>
					<div class="classroom-list" id="classroom-list">
						<!-- Classroom items will be dynamically added here -->
					</div>
					<!-- <button type="button" class="add-classroom-btn" id="add-classroom-btn">
						Add Another Classroom
					</button> -->
				</div>
			</div>
		<?php endif; ?>

		<?php
		// Render standard fields after custom fields, but skip billing_classroom_name as it's handled by the classroom manager
		foreach ( $standard_fields as $key => $field ) {
			if ( $key !== 'billing_classroom_name' ) {
				woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
			}
		}
		?>
		
		<!-- Hidden field for billing_classroom_name to satisfy WooCommerce validation -->
		<input type="hidden" id="billing_classroom_name" name="billing_classroom_name" value="<?php echo esc_attr( $checkout->get_value( 'billing_classroom_name' ) ); ?>" />
	</div>

	<?php do_action( 'woocommerce_after_checkout_billing_form', $checkout ); ?>
</div>

<?php if ( ! is_user_logged_in() && $checkout->is_registration_enabled() ) : ?>
	<div class="woocommerce-account-fields">
		<?php if ( ! $checkout->is_registration_required() ) : ?>

			<p class="form-row form-row-wide create-account">
				<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
					<input class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" id="createaccount" <?php checked( ( true === $checkout->get_value( 'createaccount' ) || ( true === apply_filters( 'woocommerce_create_account_default_checked', false ) ) ), true ); ?> type="checkbox" name="createaccount" value="1" /> <span><?php esc_html_e( 'Create an account?', 'woocommerce' ); ?></span>
				</label>
			</p>

		<?php endif; ?>

		<?php do_action( 'woocommerce_before_checkout_registration_form', $checkout ); ?>

		<?php if ( $checkout->get_checkout_fields( 'account' ) ) : ?>

			<div class="create-account">
				<?php foreach ( $checkout->get_checkout_fields( 'account' ) as $key => $field ) : ?>
					<?php woocommerce_form_field( $key, $field, $checkout->get_value( $key ) ); ?>
				<?php endforeach; ?>
				<div class="clear"></div>
			</div>

		<?php endif; ?>

		<?php do_action( 'woocommerce_after_checkout_registration_form', $checkout ); ?>
	</div>
<?php endif; ?>
