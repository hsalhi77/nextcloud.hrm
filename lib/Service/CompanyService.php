<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Circles\CirclesManager;
use OCA\Circles\Model\Member;
use OCA\Hrm\Db\Company;
use OCA\Hrm\Db\CompanyMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;

class CompanyService {
	private CompanyMapper $companyMapper;
	private PermissionService $permissionService;
	private IGroupManager $groupManager;
	private CirclesManager $circlesManager;
	private IUserSession $userSession;
	private LoggerInterface $logger;
	private ?\OCA\GroupFolders\Folder\FolderManager $folderManager = null;

	private const TITLE_MAX_LENGTH = 255;
	private const GROUP_PREFIX = 'HRM Company';

	public function __construct(
		CompanyMapper $companyMapper,
		PermissionService $permissionService,
		IGroupManager $groupManager,
		CirclesManager $circlesManager,
		IUserSession $userSession,
		LoggerInterface $logger,
		$folderManager = null
	) {
		$this->companyMapper = $companyMapper;
		$this->permissionService = $permissionService;
		$this->groupManager = $groupManager;
		$this->circlesManager = $circlesManager;
		$this->userSession = $userSession;
		$this->logger = $logger;

		if ($folderManager instanceof \OCA\GroupFolders\Folder\FolderManager) {
			$this->folderManager = $folderManager;
		} elseif (class_exists(\OCA\GroupFolders\Folder\FolderManager::class)) {
			try {
				$this->folderManager = \OCP\Server::get(\OCA\GroupFolders\Folder\FolderManager::class);
			} catch (\Throwable $e) {
				$this->logger->warning('HRM: Could not resolve Group Folders FolderManager: ' . $e->getMessage(), ['app' => 'hrm']);
			}
		}
	}

	/**
	 * Check whether the Group Folders app is available.
	 */
	public function isGroupFoldersAvailable(): bool {
		return $this->folderManager !== null;
	}

	/**
	 * Return all companies the current user can access.
	 *
	 * @return Company[]
	 */
	public function findAllAccessible(IUser $user): array {
		$allCompanies = $this->companyMapper->findAllActive();
		return $this->permissionService->getAccessibleCompanies($user, $allCompanies);
	}

	/**
	 * Fetch a single company if the user can access it.
	 *
	 * @throws DoesNotExistException
	 */
	public function find(int $id, IUser $user): Company {
		$company = $this->companyMapper->find($id);

		if (!$company->getIsactive() || $company->getDeleted() !== null) {
			throw new DoesNotExistException('Company not found');
		}

		if (!$this->permissionService->canAccessCompany($user, $id)) {
			throw new PermissionDeniedException('Company not accessible');
		}

		return $company;
	}

	/**
	 * Create a new company, its Nextcloud group, Circles circle and optional group folder.
	 *
	 * @throws \InvalidArgumentException
	 * @throws \RuntimeException
	 */
	public function create(array $data, IUser $user): Company {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$title = $this->validateTitle($data);
		$description = $this->sanitizeDescription($data['description'] ?? null);
		$licenseNumber = $this->sanitizeOptionalString($data['license_number'] ?? null);
		$cityId = $this->getOptionalInt($data, 'oc_hr_city_id');
		$authorityLovId = $this->getOptionalInt($data, 'oc_hr_authoritylov_id');

		$groupName = $this->generateUniqueGroupName($title);
		$group = $this->groupManager->createGroup($groupName);
		if ($group === null) {
			throw new \RuntimeException('Failed to create company group');
		}

		$circleName = self::GROUP_PREFIX . ' ' . $title;
		$circleId = $this->createCompanyCircle($circleName, $user);
		if ($circleId === null) {
			throw new \RuntimeException('Failed to create company circle');
		}

		$folderId = $this->createCompanyFolder($title, $groupName);

		$company = new Company();
		$company->setGid($groupName);
		$company->setCmTeamId($circleId);
		$company->setDescription($description);
		$company->setLicenseNumber($licenseNumber);
		$company->setOcHrCityId($cityId);
		$company->setOcHrAuthoritylovId($authorityLovId);
		$company->setGroupFolderId($folderId);
		$company->setIsactive(true);

		return $this->companyMapper->insert($company);
	}

	/**
	 * Update a company's description.
	 *
	 * @throws DoesNotExistException
	 * @throws \RuntimeException
	 */
	public function update(int $id, array $data, IUser $user): Company {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$company = $this->companyMapper->find($id);
		if (!$company->getIsactive() || $company->getDeleted() !== null) {
			throw new DoesNotExistException('Company not found');
		}

		// Title is encoded in the Nextcloud group ID (gid) and is immutable in v1.
		if (array_key_exists('description', $data)) {
			$company->setDescription($this->sanitizeDescription($data['description'] ?? null));
		}

		if (array_key_exists('license_number', $data)) {
			$company->setLicenseNumber($this->sanitizeOptionalString($data['license_number'] ?? null));
		}

		if (array_key_exists('oc_hr_city_id', $data)) {
			$company->setOcHrCityId($this->getOptionalInt($data, 'oc_hr_city_id'));
		}

		if (array_key_exists('oc_hr_authoritylov_id', $data)) {
			$company->setOcHrAuthoritylovId($this->getOptionalInt($data, 'oc_hr_authoritylov_id'));
		}

		$company->setUpdated(new \DateTime());

		return $this->companyMapper->update($company);
	}

	/**
	 * Soft-delete a company. Admin only. Also removes the company group folder.
	 *
	 * @throws DoesNotExistException
	 * @throws \RuntimeException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->isAdmin($user)) {
			throw new PermissionDeniedException('Only admins can delete companies');
		}

		$company = $this->companyMapper->find($id);
		if (!$company->getIsactive() || $company->getDeleted() !== null) {
			throw new DoesNotExistException('Company not found');
		}

		$this->deleteCompanyFolder($company->getGroupFolderId());

		$company->setDeleted(new \DateTime());
		$company->setIsactive(false);
		$this->companyMapper->update($company);

		return true;
	}

	/**
	 * Validate and return the company title.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function validateTitle(array $data): string {
		if (empty($data['title']) || !is_string($data['title'])) {
			throw new \InvalidArgumentException('Title is required');
		}

		$title = trim($data['title']);
		if ($title === '') {
			throw new \InvalidArgumentException('Title is required');
		}

		if (mb_strlen($title) > self::TITLE_MAX_LENGTH) {
			throw new \InvalidArgumentException('Title exceeds maximum length of ' . self::TITLE_MAX_LENGTH);
		}

		return $title;
	}

	private function sanitizeDescription(?string $description): ?string {
		if ($description === null) {
			return null;
		}

		$description = trim($description);
		return $description === '' ? null : $description;
	}

	/**
	 * Generate a unique Nextcloud group name, appending a numeric suffix if necessary.
	 */
	private function generateUniqueGroupName(string $title, ?int $excludeCompanyId = null): string {
		$baseName = self::GROUP_PREFIX . ' ' . $title;
		$name = $baseName;
		$suffix = 1;

		while ($this->groupManager->groupExists($name) || $this->isGroupNameUsedByAnotherCompany($name, $excludeCompanyId)) {
			$suffix++;
			$name = $baseName . ' (' . $suffix . ')';
		}

		return $name;
	}

	private function isGroupNameUsedByAnotherCompany(string $name, ?int $excludeCompanyId): bool {
		$existing = $this->companyMapper->findByGid($name);
		foreach ($existing as $company) {
			if ($excludeCompanyId === null || $company->getId() !== $excludeCompanyId) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Create a Circles circle and return its single/unique id.
	 */
	private function createCompanyCircle(string $name, IUser $owner): ?string {
		try {
			$federatedUser = $this->circlesManager->getLocalFederatedUser($owner->getUID());
			$this->circlesManager->startSession($federatedUser);

			$circle = $this->circlesManager->createCircle($name, $federatedUser);
			return $circle->getSingleId();
		} catch (\Throwable $e) {
			$this->logger->error('HRM: Failed to create company circle: ' . $e->getMessage(), ['app' => 'hrm']);
			return null;
		} finally {
			try {
				$this->circlesManager->stopSession();
			} catch (\Throwable $e) {
				// ignored
			}
		}
	}

	/**
	 * Create the company group folder and grant the company group full access.
	 */
	private function createCompanyFolder(string $title, string $groupName): ?int {
		if ($this->folderManager === null) {
			return null;
		}

		try {
			$folderName = 'HRM/' . $this->sanitizeFolderSegment($title);
			$folderId = $this->folderManager->createFolder($folderName);
			$this->folderManager->addApplicableGroup($folderId, $groupName);
			return $folderId;
		} catch (\Throwable $e) {
			$this->logger->warning('HRM: Failed to create company group folder: ' . $e->getMessage(), ['app' => 'hrm']);
			return null;
		}
	}

	/**
	 * Remove the company's group folder, if it has one.
	 */
	private function deleteCompanyFolder(?int $folderId): void {
		if ($this->folderManager === null || $folderId === null) {
			return;
		}

		try {
			$this->folderManager->removeFolder($folderId);
		} catch (\Throwable $e) {
			$this->logger->warning('HRM: Failed to remove company group folder: ' . $e->getMessage(), ['app' => 'hrm']);
		}
	}

	private function sanitizeFolderSegment(string $name): string {
		$clean = preg_replace('/[\/:?"<>|\\\\]/', '', trim($name));
		return $clean ?: 'Company';
	}

	private function sanitizeOptionalString(?string $value): ?string {
		if ($value === null) {
			return null;
		}

		$value = trim($value);
		return $value === '' ? null : $value;
	}

	private function getOptionalInt(array $data, string $key): ?int {
		if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
			return null;
		}

		if (!is_numeric($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a number');
		}

		$value = (int)$data[$key];
		return $value === 0 ? null : $value;
	}
}
