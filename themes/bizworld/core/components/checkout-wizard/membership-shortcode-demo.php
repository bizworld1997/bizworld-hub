<?php
/**
 * Membership Shortcode Demo
 * 
 * Demonstrates the usage of the membership table shortcode
 * 
 * @package BizWorld
 * @subpackage Checkout_Wizard
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="bzw-shortcode-demo">
    <h2>BizWorld Membership Table Shortcode</h2>
    
    <div class="bzw-shortcode-usage">
        <h3>Usage</h3>
        <p>Use the following shortcode to display the membership table on any page or post:</p>
        <pre><code>[bzw_membership_table]</code></pre>
        
        <h3>Options</h3>
        <ul>
            <li><strong>user_id</strong> - (optional) The ID of the user to show memberships for. Default: current user</li>
            <li><strong>show_expired</strong> - (optional) Whether to show expired memberships. Values: 'yes' or 'no'. Default: 'yes'</li>
            <li><strong>debug</strong> - (optional) Whether to show debugging information. Values: 'yes' or 'no'. Default: 'no'</li>
        </ul>
        
        <h3>Examples</h3>
        <p>Show memberships for current user, including expired:</p>
        <pre><code>[bzw_membership_table]</code></pre>
        
        <p>Show memberships for current user, excluding expired:</p>
        <pre><code>[bzw_membership_table show_expired="no"]</code></pre>
        
        <p>Show memberships for a specific user (admin only):</p>
        <pre><code>[bzw_membership_table user_id="123"]</code></pre>
        
        <p>Show memberships with debugging information:</p>
        <pre><code>[bzw_membership_table debug="yes"]</code></pre>
    </div>
    
    <div class="bzw-shortcode-preview">
        <h3>Preview</h3>
        <p>Here's a preview of how the shortcode looks with your current memberships:</p>
        
        <?php echo do_shortcode('[bzw_membership_table]'); ?>
    </div>
</div>
