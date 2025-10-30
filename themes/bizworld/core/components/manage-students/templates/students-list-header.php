
<div class="manage-students-header">
	<div class="student_avatar <?php echo $is_school ? 'school' : ''; ?>">
		<div class="bzw-checkbox">
			<div class="round">
				<input type="checkbox" id="check-all-students" />
				<label for="check-all-students"></label>
			</div>
		</div>
	</div>
	<div class="student_name">
		<?php _e('Name', 'bzw-theme') ?>
	</div>
	<div class="student_login">
		<?php _e('Login', 'bzw-theme') ?>
	</div>
	<div class="student_password">
		<?php _e('Password', 'bzw-theme') ?>
	</div>
    <?php
    if ($is_school) { ?>
	<div class="student_classroom">
		<?php _e('Classroom', 'bzw-theme') ?>
	</div>
    <?php  }
    ?>	
	<div class="student_actions">
		<?php _e('Actions', 'bzw-theme') ?>
	</div>
</div>