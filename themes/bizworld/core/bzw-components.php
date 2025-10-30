<?php 

/**
 * Bizworld
 * Ce fichier contient les actions, les filters et leurs implémentations
 * @author : Yassine Idrissi
 */

// require_once BZW_COMPONENT . '/core/components/menu-manager/vendor/autoload.php';


/* 
* *** global component and helpers ***
*/

require_once BZW_COMPONENT . 'global.php';


/*
* *** cohorts component ***
*/

require_once BZW_COMPONENT . 'cohorts/cohorts.php';

/* 
* *** admin plugins component ***
*/

require_once BZW_COMPONENT . 'admin.php';

/* 
* *** Users & roles functions component ***
*/

require_once BZW_COMPONENT . 'users-roles.php';

/* 
* *** Menus and title component ***
*/

// require_once BZW_COMPONENT . 'menus-title.php';

/* 
* *** redirection and wpml component ***
*/

require_once BZW_COMPONENT . 'redirection.php';

/* 
* *** login component ***
*/

require_once BZW_COMPONENT . 'login.php';

/* 
* *** resources component ***
*/

require_once BZW_COMPONENT . 'educator-resources.php';

/* 
* *** educators component ***
*/

require_once BZW_COMPONENT . 'manage-educators.php';

/* 
* *** students component ***
*/

require_once BZW_COMPONENT . 'manage-students.php';

/* 
* *** classes component ***
*/

require_once BZW_COMPONENT . 'manage-classrooms.php';

/* 
* *** Courses component ***
*/

require_once BZW_COMPONENT . 'manage-courses.php';

/* 
* *** final quiz component ***
*/

require_once BZW_COMPONENT . 'final-quiz.php';


/* 
* *** schools stats component ***
*/

require_once BZW_COMPONENT . 'stats-schools.php';


/* 
* *** checkout wizard component ***
*/
require_once BZW_COMPONENT . 'checkout-wizard/index.php';

/* 
* *** profile avatars component ***
*/

require_once BZW_COMPONENT . 'profile-avatars/profile-avatars.php';