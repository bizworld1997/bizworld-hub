<?php
/**
 * Class for group match for user
 *
 * @package    BuddyPress_Auto_Join_Groups
 * @subpackage Core
 * @copyright  Copyright (c) 2020, Brajesh Singh
 * @license    https://www.gnu.org/licenses/gpl.html GNU Public License
 * @author     Ravi Sharma, Brajesh Singh
 * @since      1.0.0
 */

namespace BuddyPress_Auto_Join_Groups\Core;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Class Group_List_Matcher
 */
class Group_List_Matcher {

	/**
	 * Get matching group lists
	 *
	 * @param int $user_id user id.
	 *
	 * @return array
	 */
	public function get_matching_list_ids( $user_id ) {
		$active_lists = bpajg_get_active_lists();

		if ( empty( $active_lists ) ) {
			return array();
		}

		$matching_list_ids = array();

		foreach ( $active_lists as $list ) {

			if ( $this->is_match( $user_id, $list->ID ) ) {
				$matching_list_ids[] = $list->ID;
			}
		}

		return $matching_list_ids;
	}

	/**
	 * Check weather user match all conditions or not
	 *
	 * @param int $user_id user id.
	 * @param int $list_id List id.
	 *
	 * @return bool
	 */
	public function is_match( $user_id, $list_id ) {
		$conditions = bpajg_get_list_conditions( $list_id );

		// A list without any condition is a match.
		if ( empty( $conditions ) ) {
			return true;
		}

		// By default, we assume the list to be a match.
		$is_match = true;

		foreach ( $conditions as $condition ) {

			if ( ! isset( $condition['id'], $condition['op'], $condition['value'] ) ) {
				$is_match = false;
				break;
			}

			// Checking for first occurrence.
			if ( strpos( $condition['id'], 'xprofile_' ) === 0 ) {
				$is_match = $this->is_match_for_xprofile( $user_id, $condition );
			} elseif ( 'member_type' === $condition['id'] ) {
				$is_match = $this->is_match_for_member_type( $user_id, $condition );
			} elseif ( 'role' === $condition['id'] ) {
				$is_match = $this->match_for_role( $user_id, $condition );
			} elseif ( strpos( $condition['id'], 'core_' ) === 0 ) {
				$is_match = $this->is_match_for_core_fields( $user_id, $condition );
			} else {
				$is_match = false;
			}

			// if it is not a match, one of our conditions from this list does not match. let us skip this list.
			if ( ! $is_match ) {
				break;
			}
		}

		return $is_match;
	}

	/**
	 * Checks if string starts with prefix
	 *
	 * @param string $str Matching against string.
	 * @param string $prefix String need to match.
	 *
	 * @return bool
	 */
	private function str_starts_with( $str, $prefix ) {
		$prefix = strtolower( trim( (string) $prefix ) );
		$str    = strtolower( trim( (string) $str ) );

		$prefix_length = strlen( $prefix );

		if ( strlen( $str ) < $prefix_length ) {
			return false;
		}

		return ( substr( $str, 0, $prefix_length ) === $prefix );
	}

	/**
	 * Checks if string ends with suffix
	 *
	 * @param string $str Matching against string.
	 * @param string $suffix String need to match.
	 *
	 * @return bool
	 */
	private function str_ends_with( $str, $suffix ) {
		$suffix = strtolower( trim( (string) $suffix ) );
		$str    = strtolower( trim( (string) $str ) );

		$suffix_length = strlen( $suffix );

		if ( strlen( $str ) < $suffix_length ) {
			return false;
		}

		return ( substr( $str, - 1 * $suffix_length ) === $suffix );
	}

	/**
	 * Match value
	 *
	 * @param mixed  $from_data Match from data.
	 * @param mixed  $value Value to be matched.
	 * @param string $operator Operator.
	 *
	 * @return bool
	 *
	 * @todo recheck for IN and NOT IN check.
	 */
	private function match_value( $from_data, $value, $operator ) {
		$is_match = false;

		// Note: we are using loose comparision operator intentionally, please do not change.
		switch ( $operator ) {
			case '=':
				$from_data = is_array( $from_data ) ? join( ',', $from_data ) : $from_data;
				$is_match = strtolower( $from_data ) == strtolower( $value );
				break;

			case '!=':
				$from_data = is_array( $from_data ) ? join( ',', $from_data ) : $from_data;
				$is_match = strtolower( $from_data ) != strtolower( $value );
				break;

			case 'NOT IN':
				$value = array_map( 'trim', explode( ',', $value ) );

				if ( is_array( $from_data ) ) {
					$is_match = array_intersect( $from_data, $value ) ? false : true;
				} else {
					$is_match = ! in_array( $from_data, $value );
				}

				break;

			case 'IN':
				$value = array_map( 'trim', explode( ',', $value ) );

				if ( is_array( $from_data ) ) {
					$is_match = array_intersect( $from_data, $value ) ? true : false;
				} else {
					$is_match = in_array( $from_data, $value );
				}

				break;

			case 'starts_with':
				$from_data = is_array( $from_data ) ? join( ',', $from_data ) : $from_data;
				$is_match  = $this->str_starts_with( $from_data, $value );

				break;

			case 'ends_with':
				$from_data = is_array( $from_data ) ? join( ',', $from_data ) : $from_data;
				$is_match  = $this->str_ends_with( $from_data, $value );

				break;

			default:
				$is_match = false;
				break;
		}

		return $is_match;
	}

	/**
	 * Get parsed gender value for buddyboss
	 *
	 * @param int    $field_id Field id.
	 * @param string $condition_value Field value.
	 *
	 * @return string
	 */
	private function get_parsed_gender_field_value( $field_id, $condition_value ) {

		if ( ! defined( 'BP_PLATFORM_VERSION' ) ) {
			return $condition_value;
		}

		$field = xprofile_get_field( $field_id );

		if ( 'gender' != $field->type ) {
			return $condition_value;
		}

		$match_value = strtolower( $condition_value );

		if ( 'male' == $match_value ) {
			$condition_value = 'his_Male';
		} elseif ( 'female' == $match_value ) {
			$condition_value = 'her_Female';
		}

		return $condition_value;
	}

	/**
	 * Prepares field data
	 *
	 * @param int          $field_id Field id.
	 * @param string|array $field_data Field data.
	 *
	 * @return string|array
	 */
	private function prepare_data( $field_id, $field_data ) {

		if ( ! defined( 'BP_PLATFORM_VERSION' ) ) {
			return $field_data;
		}

		$field = xprofile_get_field( $field_id );

		if ( $field && 'membertypes' === $field->type && is_numeric( $field_data ) ) {
			// Buddyboss stores post_id as field value for membertypes field type.
			$field_data = get_post_meta( absint( $field_data ), '_bp_member_type_key', true );
		}

		return $field_data;
	}

	/**
	 * Match xprofile condition
	 *
	 * @param int   $user_id user id.
	 * @param array $condition Condition array.
	 *
	 * @return bool
	 */
	private function is_match_for_xprofile( $user_id,  $condition ) {

		if ( empty( $condition['value'] ) ) {
			return false;
		}

		$field_id = str_replace( 'xprofile_', '', $condition['id'] );

		$field_data = bpajg_get_raw_profile_data( $field_id, $user_id );
		$field_data = $this->prepare_data( $field_id, $field_data );

		if ( '0' !== $field_data && empty( $field_data ) ) {
			return false;
		}

		$condition_value = $this->get_parsed_gender_field_value( $field_id, $condition['value'] );

		return $this->match_value( $field_data, $condition_value, $condition['op'] );
	}

	/**
	 * Match user core fields provided by WordPress
	 *
	 * @param int   $user_id   User id.
	 * @param array $condition Condition array.
	 *
	 * @return bool
	 */
	private function is_match_for_core_fields( $user_id, $condition ) {
		$user = get_user_by( 'id', $user_id );

		if ( ! $user || empty( $condition['value'] ) ) {
			return false;
		}

		// Currently supporting user_email only for future user_email, first_name, last_name.
		$field_name = str_replace( 'core_', '', $condition['id'] );

		$field_data = empty( $user->{$field_name} ) ? '' : $user->{$field_name};

		if ( empty( $field_data ) ) {
			return false;
		}

		return $this->match_value( $field_data, $condition['value'], $condition['op'] );
	}

	/**
	 * Matches list for member type based condition.
	 *
	 * @param int   $user_id user id.
	 * @param array $condition Condition array.
	 *
	 * @return bool
	 */
	private function is_match_for_member_type( $user_id, $condition ) {

		if ( empty( $condition['value'] ) ) {
			return false;
		}

		$single = $this->needs_scalar_operand( $condition['op'] );

		$member_types = bp_get_member_type( $user_id, $single );

		if ( empty( $member_types ) ) {
			return false;
		}

		return $this->match_value( $member_types, $condition['value'], $condition['op'] );
	}

	/**
	 * Matches list for member type based condition.
	 *
	 * @param int   $user_id user id.
	 * @param array $condition Condition array.
	 *
	 * @return bool
	 */
	private function match_for_role( $user_id, $condition ) {

		if ( empty( $condition['value'] ) ) {
			return false;
		}
		$user = get_user_by( 'id', $user_id );

		if ( ! $user ) {
			return false;
		}

		$roles = $user->roles;

		if ( $roles && $this->needs_scalar_operand( $condition['op'] ) ) {
			$roles = array_pop( $roles );
		}

		return $this->match_value( $roles, $condition['value'], $condition['op'] );
	}

	/**
	 * Does this operator needs single valued.
	 *
	 * @param string $op operator.
	 *
	 * @return bool
	 */
	private function needs_scalar_operand( $op ) {
		return in_array( $op, array( '=', '!=', 'starts_with', 'ends_with' ) );
	}
}
