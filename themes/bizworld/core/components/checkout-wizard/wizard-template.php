<?php
/**
 * Checkout Wizard Template
 * 
 * This template displays the multi-step checkout wizard.
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main">
        <div class="container">
            <article class="post-entry">
                <header class="entry-header">
                    <h1 class="entry-title"><?php the_title(); ?></h1>
                </header>

                <div class="entry-content">
                    <?php
                    // Display the checkout wizard
                    echo do_shortcode('[checkout_wizard]');
                    ?>
                </div>
            </article>
        </div>
    </main>
</div>
