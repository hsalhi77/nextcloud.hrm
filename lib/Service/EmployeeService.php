<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Employee;
use OCA\Hrm\Db\EmployeeMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;
use OCP\IUserSession;

class EmployeeService {
	private EmployeeMapper $employeeMapper;
	private CompanyService $companyService;
	private DepartmentService $departmentService;
	private PermissionService $permissionService;
	private IUserSession $userSession;

	private const TITLE_MAX_LENGTH = 255;
	private const ALLOWED_GENDERS = ['male', 'female'];
	private const ALLOWED_CIVIL_STATUSES = ['single', 'married'];
	private const ALLOWED_RELIGIONS = ['muslim', 'christian', 'hindu', 'sikh', 'other'];
	private const ALLOWED_ACCOMMODATIONS = ['shared_accommodation', 'live_out'];
	private const ALLOWED_TICKETS = ['annual', 'bi_annual'];

	public function __construct(
		EmployeeMapper $employeeMapper,
		CompanyService $companyService,
		DepartmentService $departmentService,
		PermissionService $permissionService,
		IUserSession $userSession
	) {
		$this->employeeMapper = $employeeMapper;
		$this->companyService = $companyService;
		$this->departmentService = $departmentService;
		$this->permissionService = $permissionService;
		$this->userSession = $userSession;
	}

	/**
	 * Return active employees for a company the user can access.
	 *
	 * @return Employee[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByCompany(int $companyId, IUser $user): array {
		if ($companyId <= 0) {
			throw new \InvalidArgumentException('Company id is required');
		}

		// Verify company access.
		$this->companyService->find($companyId, $user);

		return $this->employeeMapper->findByCompany($companyId);
	}

	/**
	 * Fetch a single active employee if the user can access its company.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Employee {
		$employee = $this->employeeMapper->find($id);

		if (!$employee->getIsactive()) {
			throw new DoesNotExistException('Employee not found');
		}

		$this->companyService->find($employee->getOcHrCompaniesId(), $user);

		return $employee;
	}

	/**
	 * Create a new employee inside a company.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Employee {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$companyId = $this->validateCompanyId($data);

		// Verify company access.
		$this->companyService->find($companyId, $user);

		$employee = new Employee();
		$employee->setOcHrCompaniesId($companyId);
		$employee->setCreatedBy($user->getUID());
		$employee->setTitle($this->validateTitle($data));
		$employee->setIsactive(true);

		$employee->setOcHrCountryId($this->getOptionalInt($data, 'oc_hr_country_id'));
		$employee->setUid($this->getOptionalString($data, 'uid'));
		$employee->setPosition($this->getOptionalString($data, 'position'));
		$employee->setDepartmentId($this->validateDepartment(
			$this->getOptionalInt($data, 'department_id'),
			$companyId,
			$user
		));
		$employee->setInductionDate($this->getOptionalDate($data, 'induction_date'));
		$employee->setBirthdate($this->getOptionalDate($data, 'birthdate'));
		$employee->setGender($this->getOptionalEnum($data, 'gender', self::ALLOWED_GENDERS));
		$employee->setCivilStatus($this->getOptionalEnum($data, 'civil_status', self::ALLOWED_CIVIL_STATUSES));
		$employee->setReligion($this->getOptionalEnum($data, 'religion', self::ALLOWED_RELIGIONS));
		$employee->setMotherLanguage($this->getOptionalString($data, 'mother_language'));
		$employee->setOtherLanguage($this->getOptionalString($data, 'other_language'));
		$employee->setLocalAddress($this->getOptionalString($data, 'local_address'));
		$employee->setContactNo($this->getOptionalString($data, 'contact_no'));
		$employee->setHomeTownAddress($this->getOptionalString($data, 'home_town_address'));
		$employee->setAccommodation($this->getOptionalEnum($data, 'accommodation', self::ALLOWED_ACCOMMODATIONS));
		$employee->setTicket($this->getOptionalEnum($data, 'ticket', self::ALLOWED_TICKETS));

		return $this->employeeMapper->insert($employee);
	}

	/**
	 * Update an employee.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Employee {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employee = $this->find($id, $user);

		if (!empty($data['oc_hr_companies_id'])) {
			$companyId = $this->validateCompanyId($data);
			if ($companyId !== $employee->getOcHrCompaniesId()) {
				$this->companyService->find($companyId, $user);
				$employee->setOcHrCompaniesId($companyId);
			}
		}

		$companyId = $employee->getOcHrCompaniesId();

		if (array_key_exists('title', $data)) {
			$employee->setTitle($this->validateTitle($data));
		}

		if (array_key_exists('oc_hr_country_id', $data)) {
			$employee->setOcHrCountryId($this->getOptionalInt($data, 'oc_hr_country_id'));
		}

		if (array_key_exists('uid', $data)) {
			$employee->setUid($this->getOptionalString($data, 'uid'));
		}

		if (array_key_exists('position', $data)) {
			$employee->setPosition($this->getOptionalString($data, 'position'));
		}

		if (array_key_exists('department_id', $data)) {
			$employee->setDepartmentId($this->validateDepartment(
				$this->getOptionalInt($data, 'department_id'),
				$companyId,
				$user
			));
		}

		if (array_key_exists('induction_date', $data)) {
			$employee->setInductionDate($this->getOptionalDate($data, 'induction_date'));
		}

		if (array_key_exists('birthdate', $data)) {
			$employee->setBirthdate($this->getOptionalDate($data, 'birthdate'));
		}

		if (array_key_exists('gender', $data)) {
			$employee->setGender($this->getOptionalEnum($data, 'gender', self::ALLOWED_GENDERS));
		}

		if (array_key_exists('civil_status', $data)) {
			$employee->setCivilStatus($this->getOptionalEnum($data, 'civil_status', self::ALLOWED_CIVIL_STATUSES));
		}

		if (array_key_exists('religion', $data)) {
			$employee->setReligion($this->getOptionalEnum($data, 'religion', self::ALLOWED_RELIGIONS));
		}

		if (array_key_exists('mother_language', $data)) {
			$employee->setMotherLanguage($this->getOptionalString($data, 'mother_language'));
		}

		if (array_key_exists('other_language', $data)) {
			$employee->setOtherLanguage($this->getOptionalString($data, 'other_language'));
		}

		if (array_key_exists('local_address', $data)) {
			$employee->setLocalAddress($this->getOptionalString($data, 'local_address'));
		}

		if (array_key_exists('contact_no', $data)) {
			$employee->setContactNo($this->getOptionalString($data, 'contact_no'));
		}

		if (array_key_exists('home_town_address', $data)) {
			$employee->setHomeTownAddress($this->getOptionalString($data, 'home_town_address'));
		}

		if (array_key_exists('accommodation', $data)) {
			$employee->setAccommodation($this->getOptionalEnum($data, 'accommodation', self::ALLOWED_ACCOMMODATIONS));
		}

		if (array_key_exists('ticket', $data)) {
			$employee->setTicket($this->getOptionalEnum($data, 'ticket', self::ALLOWED_TICKETS));
		}

		$employee->setUpdated(new \DateTime());

		return $this->employeeMapper->update($employee);
	}

	/**
	 * Soft-delete an employee.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employee = $this->find($id, $user);
		$employee->setIsactive(false);
		$employee->setDeleted(new \DateTime());
		$employee->setUpdated(new \DateTime());
		$this->employeeMapper->update($employee);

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
	 * Validate and return the employee title.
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

	/**
	 * Return an optional integer field, treating 0 as null.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalInt(array $data, string $key): ?int {
		if (!array_key_exists($key, $data) || $data[$key] === null) {
			return null;
		}

		if (!is_numeric($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a number');
		}

		$value = (int)$data[$key];
		return $value === 0 ? null : $value;
	}

	/**
	 * Return an optional string field, normalizing empty strings to null.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalString(array $data, string $key): ?string {
		if (!array_key_exists($key, $data) || $data[$key] === null) {
			return null;
		}

		if (!is_string($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a string');
		}

		$value = trim($data[$key]);
		return $value === '' ? null : $value;
	}

	/**
	 * Parse an optional date field into a DateTime.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalDate(array $data, string $key): ?\DateTime {
		if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
			return null;
		}

		$value = $data[$key];
		if ($value instanceof \DateTime) {
			return $value;
		}

		if (!is_string($value)) {
			throw new \InvalidArgumentException($key . ' must be a valid date');
		}

		$date = \DateTime::createFromFormat('Y-m-d', $value);
		if ($date === false || $date->format('Y-m-d') !== $value) {
			throw new \InvalidArgumentException($key . ' must be a valid date (Y-m-d)');
		}

		return $date;
	}

	/**
	 * Validate an optional enum field.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function getOptionalEnum(array $data, string $key, array $allowed): ?string {
		if (!array_key_exists($key, $data) || $data[$key] === null || $data[$key] === '') {
			return null;
		}

		if (!is_string($data[$key])) {
			throw new \InvalidArgumentException($key . ' must be a string');
		}

		$value = $data[$key];
		if (!in_array($value, $allowed, true)) {
			throw new \InvalidArgumentException($key . ' has an invalid value');
		}

		return $value;
	}

	/**
	 * Validate that a department id belongs to the given company.
	 *
	 * @throws \InvalidArgumentException
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	private function validateDepartment(?int $departmentId, int $companyId, IUser $user): ?int {
		if ($departmentId === null) {
			return null;
		}

		$department = $this->departmentService->find($departmentId, $user);

		if ($department->getOcHrCompaniesId() !== $companyId) {
			throw new \InvalidArgumentException('Department does not belong to the company');
		}

		return $departmentId;
	}
}
