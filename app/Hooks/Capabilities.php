<?php

declare(strict_types=1);

namespace OWC\MijnOmgeving\Hooks;

use WP_User;
use Yard\Hook\Filter;

class Capabilities
{
	#[Filter('owcms::settings/allowed_settings_capability')]
	public function filterAllowedInformatieobjecttypenCapability(string $capability): string
	{
		return 'yard_superuser';
	}

	#[Filter('owcgfzgw::form_settings/cache_capability')]
	public function filterCacheCapability(string $capability): string
	{
		return 'yard_superuser';
	}

	#[Filter('owc_zgw_transaction_roles_to_grant_capabilities', 20)]
	public function rolesToGrantTransactionCapabilities(array $roles): array
	{
		$roles[] = 'superuser';

		return $roles;
	}

	#[Filter('owc_activity_log_admin_page_overview_cap')]
	public function filterActivityLogAdminPageOverviewCap(string $capability): string
	{
		return 'yard_superuser';
	}

	/**
	 * The superuser role may manage users, but must not be able to assign the administrator role.
	 */
	#[Filter('editable_roles')]
	public function preventAssigningAdministratorRole(array $roles): array
	{
		if ($this->currentUserIsAdministrator()) {
			return $roles;
		}

		unset($roles['administrator']);

		return $roles;
	}

	/**
	 * The superuser role may manage users, but must not be able to edit, delete or demote administrators.
	 */
	#[Filter('map_meta_cap', 10, 4)]
	public function preventManagingAdministrators(array $caps, string $cap, int $userId, array $args): array
	{
		if (! in_array($cap, ['edit_user', 'delete_user', 'remove_user', 'promote_user'], true)) {
			return $caps;
		}

		$targetUserId = (int) ($args[0] ?? 0);

		if (0 === $targetUserId || $targetUserId === $userId) {
			return $caps;
		}

		if ($this->isAdministrator($userId) || ! $this->isAdministrator($targetUserId)) {
			return $caps;
		}

		$caps[] = 'do_not_allow';

		return $caps;
	}

	private function currentUserIsAdministrator(): bool
	{
		return $this->isAdministrator(get_current_user_id());
	}

	/**
	 * Checks the role instead of a capability, a capability check would run map_meta_cap again.
	 */
	private function isAdministrator(int $userId): bool
	{
		if (is_multisite() && is_super_admin($userId)) {
			return true;
		}

		$user = get_userdata($userId);

		return $user instanceof WP_User && in_array('administrator', $user->roles, true);
	}
}
