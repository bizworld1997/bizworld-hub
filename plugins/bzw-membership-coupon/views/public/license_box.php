<?php 

$kmc_helper = bzw_membership_helper::get_instance();
$english_flag = bzw_MEM_CO_IMG . 'en-flag.svg'; 
$french_flag = bzw_MEM_CO_IMG . 'fr-flag.svg';

$student_id = get_current_user_id();

/* if(is_active_student(get_current_user_id())){
	echo 'active student';
}else{
	echo 'not active student';
} */

?>

<div class="box-header">
<h2 class="srctitle" id="welcome-text"><?php _e('Welcome to your Bizworld account activation space.','bzw-membership-coupon');?></h2>
<div class="language-switcher">
    <span class="language-switch" data-language="en"><img src="<?= esc_attr($english_flag)?>" alt="English"></span>
    <span class="language-switch" data-language="fr"><img src="<?= esc_attr($french_flag)?>" alt="French"></span>
</div>
</div>

<div class="box-container">
        <div class="box bzw-access">
            <h3 class="bzw-access-desc" id="bzw-access-desc">          
            <?php _e('To fully enjoy this educational resource, we invite you to activate your account by clicking on the « Activate Now » button and proceed with the online payment.' , 'bzw-membership-coupon') ?>
            </h3>
            <?php
            $access_product_id = $kmc_helper->bzw_multilang_product()[$kmc_helper->current_lang]['access'];
           ?> <span id="activate-btn"> <?php  echo do_shortcode('[add_to_cart_form id="' . $access_product_id . '" text="' . __("Activate now","bzw-membership-coupon") . '" ]');?>
           </span>
        </div>

        <div class="box bzw-license">
            <form method="POST" class="bzwFormLicense" action="">
                <input type="hidden" name="subId" value="<?php echo esc_attr($subscriptionID);?>" />
                <input type="hidden" name="prId" value="<?php echo esc_attr($access_product_id);?>" />
                <input type="hidden" name="sId" value="<?php echo esc_attr($student_id);?>" />
                <h3 class="bzw-license-desc" id="license-desc"><?php _e('If you have a license acquired on our platform or from a partner library, please activate it by entering the license code in the field below.','bzw-membership-coupon');?></h3>
                <div class="bzwErros" id="bzwErros"></div>
                <div class="formwrapbzw">
                    <div class="license-paste">
                        <input class="licenseinpt" type="text" placeholder="<?php esc_attr_e('License Code','bzw-membership-coupon');?>" id="license-placeholder">
                        <i class="bb-icon-l bb-icon-paste"></i>
                    </div>
                    <input class="licensebtn" type="submit" value="<?php esc_attr_e('Activate','bzw-membership-coupon');?>" id="activate-license-btn">
                </div>
                <div>
                    <a href="<?php echo home_url('/contact-it/') ?>" target="_blank" class="licenceperdu" id="lost-license-link"><?php _e('I have lost my license code.','bzw-membership-coupon');?></a>
                </div>
            </form>
        </div>
</div>


