<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Department;
use OCA\Hrm\Db\DepartmentMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;
use OCP\IUserSession;

class DepartmentService {
	private DepartmentMapper $departmentMapper;
	private CompanyService $companyService;
	private PermissionService $permissionService;
	private IUserSession $userSession;

	private const TITLE_MAX_LENGTH = 255;

	public function __construct(
		DepartmentMapper $departmentMapper,
		CompanyService $companyService,
		PermissionService $permissionService,
		IUserSession $userSession
	) {
		$this->departmentMapper = $departmentMapper;
		$this->companyService = $companyService;
		$this->permissionService = $permissionService;
		$this->userSession = $userSession;
	}

	/**
	 * Return active departments for a company the user can access.
	 *
	 * @return Department[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByCompany(int $companyId, IUser $user): array {
		if ($companyId <= 0) {
			throw new \InvalidArgumentException('Company id is required');
		}

		// Verify company access.
		$this->companyService->find($companyId, $user);

		return $this->departmentMapper->findByCompany($companyId);
	}

	/**
	 * Fetch a single department if the user can access its company.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Department {
		$department = $this->departmentMapper->find($id);

		if (!$department->getIsactive()) {
			throw new DoesNotExistException('Department not found');
		}

		$this->companyService->find($department->getOcHrCompaniesId(), $user);

		return $department;
	}

	/**
	 * Create a department inside a company.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Department {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$companyId = $this->validateCompanyId($data);
		$title = $this->validateTitle($data);

		// Verify company access.
		$this->companyService->find($companyId, $user);

		$department = new Department();
		$department->setOcHrCompaniesId($companyId);
		$department->setTitle($title);
		$department->setIsactive(true);

		return $this->departmentMapper->insert($department);
	}

	/**
	 * Update a department's title.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Department {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$department = $this->find($id, $user);

		if (array_key_exists('oc_hr_companies_id', $data)) {
			$department->setOcHrCompaniesId($this->validateCompanyId($data));
		}

		if (array_key_exists('title', $data)) {
			$department->setTitle($this->validateTitle($data));
		}

		return $this->departmentMapper->update($department);
	}

	/**
	 * Soft-delete a department.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$department = $this->find($id, $user);
		$department->setIsactive(false);
		$this->departmentMapper->update($department);

		return true;
	}

	/**
	 * Validate and return the company id.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function validateCompanyId(array $data): int {
		$companyId = isset($data['oc_hr_companies_id']) ? (int)$data['oc_hr_companies_id'] : 0;

		if ($companyId <= 0) {
			throw new \InvalidArgumentException('Company id is required');
		}

		return $companyId;
	}

	/**
	 * Validate and return the department title.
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
}
