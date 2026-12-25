<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Circles\CirclesManager;
use OCA\Circles\Model\Member;
use OCA\Hrm\AppInfo\Application;
use OCA\Hrm\Db\CompanyMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IGroupManager;
use OCP\IUser;

class PermissionService {
	private IGroupManager $groupManager;
	private CirclesManager $circlesManager;
	private CompanyMapper $companyMapper;

	public function __construct(IGroupManager $groupManager, CirclesManager $circlesManager, CompanyMapper $companyMapper) {
		$this->groupManager = $groupManager;
		$this->circlesManager = $circlesManager;
		$this->companyMapper = $companyMapper;
	}

	/**
	 * Check whether the user is a global Nextcloud admin.
	 */
	public function isAdmin(IUser $user): bool {
		return $this->groupManager->isAdmin($user->getUID());
	}

	/**
	 * Check whether the user is an HRM Admin.
	 */
	public function isHrAdmin(IUser $user): bool {
		return $this->groupManager->isInGroup($user->getUID(), Application::HR_ADMIN_GROUP);
	}

	/**
	 * Check whether the user can edit HRM records.
	 */
	public function canEdit(IUser $user): bool {
		return $this->isAdmin($user) || $this->isHrAdmin($user);
	}

	/**
	 * Check whether the user can access a specific company.
	 */
	public function canAccessCompany(IUser $user, int $companyId): bool {
		if ($this->isAdmin($user) || $this->isHrAdmin($user)) {
			return true;
		}

		try {
			$company = $this->companyMapper->find($companyId);
		} catch (DoesNotExistException $e) {
			return false;
		}

		$teamId = $company->getCmTeamId();
		if ($teamId === '') {
			return false;
		}

		return $this->isMemberOfCircle($user, $teamId);
	}

	/**
	 * Filter a list of companies to those the user can access.
	 *
	 * @param \OCA\Hrm\Db\Company[] $allCompanies
	 * @return \OCA\Hrm\Db\Company[]
	 */
	public function getAccessibleCompanies(IUser $user, array $allCompanies): array {
		return array_values(array_filter(
			$allCompanies,
			function ($company) use ($user): bool {
				return $this->canAccessCompany($user, $company->getId());
			}
		));
	}

	/**
	 * Check whether the user is a member of the given circle.
	 */
	public function isMemberOfCircle(IUser $user, string $circleId): bool {
		if ($circleId === '') {
			return false;
		}

		$this->circlesManager->startSuperSession();

		try {
			$circle = $this->circlesManager->getCircle($circleId);
			$members = $circle->getMembers();

			foreach ($members as $member) {
				if ($member->getUserType() !== Member::TYPE_USER) {
					continue;
				}
				if ($member->getUserId() === $user->getUID()) {
					return true;
				}
			}
		} catch (\Throwable $e) {
			// Circle missing or not accessible -> treat as non-member.
		} finally {
			$this->circlesManager->stopSession();
		}

		return false;
	}
}
