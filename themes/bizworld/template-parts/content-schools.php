<?php
/**
 * Template part for displaying page content in dashboard
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package BZW_Theme
 */


// Get all schools
$schools = get_bzw_schools();

// Initialize counters
$regular_schools_count = 0;
$programs_count = 0;

// Loop through schools to count regular schools and programs
foreach ($schools as $school) {
    if (is_regular_school($school['id'])) {
        $regular_schools_count++;
    } elseif (is_program($school['id'])) {
        $programs_count++;
    }
}

$schools_count = $regular_schools_count;

?>

<div id="tabs" class='bzw-schools-navigation'>
	<ul class="component-navigation groups-nav">
		<li>
			<a href="#schools-tab">
				<div class="nav-item"><?php _e('Schools', 'bzw-theme'); ?></div>
				<span class="count"><?php echo esc_html($schools_count) ?></span>			
			</a>
		</li>
		<li>
			<a href="#programs-tab">
				<div class="nav-item"><?php _e('Programs', 'bzw-theme'); ?></div>
				<span class="count"><?php echo esc_html($programs_count) ?></span>			
			</a>
		</li>
		<li>
			<a href="#stats-tab">
				<div class="nav-item"><?php _e('Stats', 'bzw-theme'); ?></div>		
			</a>
		</li>
	</ul>

	<div id="schools-tab">
		<div id="bp-ajax-loader"><?php bp_nouveau_user_feedback('schools_feedback_message');?></div>
	</div>

	<div id="programs-tab">
		<div id="bp-ajax-loader"><?php bp_nouveau_user_feedback('programs_feedback_message');?></div>
	</div>

	<div id="stats-tab">
		<div id="bp-ajax-loader"><?php bp_nouveau_user_feedback('stats_feedback_message');?></div>
	</div>

</div>

<?php


