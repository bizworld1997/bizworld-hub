<!-- <a href="#manage-mentor-businesses-<?php echo esc_attr($mentor_id); ?>" 
    class="manage-mentor-businesses-btn" 
    data-mentor_id="<?php echo esc_attr($mentor_id); ?>"
    data-mentor_name="<?php echo esc_attr($mentor_name); ?>">
      <span class="bb-icon-exchange"></span> <?php _e('Manage Businesses', 'bzw-theme'); ?>
</a>
<button class="button" data-mentor-id="<?php echo esc_attr($mentor_id); ?>" data-nonce="<?php echo wp_create_nonce('remove_mentor_nonce'); ?>"><?php _e('Remove', 'bzw-theme'); ?></button> -->
<div class="educator-actions-icons">
    <!-- Send Message Icon -->
    <a data-balloon-pos="up" 
        data-balloon="Send a message"
        href="#">
        <span class="bb-icon-l bb-icon-envelope" ></span>
    </a>

    <!-- Manage Classrooms Icon -->
    <!-- <a data-balloon-pos="up"
       data-balloon="Manage Classrooms for this educator"
       href="#">
        <span class="bb-icon-exchange"></span>
    </a> -->

    <!-- Edit Educator Icon -->
    <!-- <a data-balloon-pos="up"
       data-balloon="Edit Educator Details"
       href="#">
        <span class="bb-icon-user-edit"></span>
    </a> -->

    <!-- Delete Educator Icon -->
    <a data-balloon-pos="up"
       data-balloon="Delete this educator">
        <span class="bb-icon-trash"></span>
    </a>
</div> 