<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Transfer;
use OCA\Hrm\Db\TransferMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class TransferService {
	private TransferMapper $transferMapper;
	private EmployeeService $employeeService;
	private DepartmentService $departmentService;
	private PermissionService $permissionService;

	public function __construct(
		TransferMapper $transferMapper,
		EmployeeService $employeeService,
		DepartmentService $departmentService,
		PermissionService $permissionService
	) {
		$this->transferMapper = $transferMapper;
		$this->employeeService = $employeeService;
		$this->departmentService = $departmentService;
		$this->permissionService = $permissionService;
	}

	/**
	 * Return active transfers for an employee the user can access.
	 *
	 * @return Transfer[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByEmployee(int $employeeId, IUser $user): array {
		if ($employeeId <= 0) {
			throw new \InvalidArgumentException('Employee id is required');
		}

		$this->employeeService->find($employeeId, $user);

		$transfers = $this->transferMapper->findByEmployee($employeeId);

		return array_values(array_filter(
			$transfers,
			static function (Transfer $transfer): bool {
				return $transfer->getIsactive();
			}
		));
	}

	/**
	 * Fetch a single active transfer if the user can access its employee.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Transfer {
		$transfer = $this->transferMapper->find($id);

		if (!$transfer->getIsactive()) {
			throw new DoesNotExistException('Transfer not found');
		}

		$this->employeeService->find($transfer->getOcHrEmployeeId(), $user);

		return $transfer;
	}

	/**
	 * Create a new transfer for an employee.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Transfer {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employeeId = $this->validateEmployeeId($data);
		$employee = $this->employeeService->find($employeeId, $user);
		$companyId = $employee->getOcHrCompaniesId();

		$fromDepartmentId = $this->getOptionalInt($data, 'from_hr_departments_id');
		$toDepartmentId = $this->getOptionalInt($data, 'to_hr_departments_id');

		$this->validateDepartmentCompany($fromDepartmentId, $companyId, $user, 'from_hr_departments_id');
		$this->validateDepartmentCompany($toDepartmentId, $companyId, $user, 'to_hr_departments_id');

		$transfer = new Transfer();
		$transfer->setOcHrEmployeeId($employeeId);
		$transfer->setFromHrDepartmentsId($fromDepartmentId);
		$transfer->setToHrDepartmentsId($toDepartmentId);
		$transfer->setDesignation($this->getOptionalString($data, 'designation'));
		$transfer->setEffectiveDate($this->getOptionalDate($data, 'effective_date'));
		$transfer->setLeaveSalary($this->getOptionalBool($data, 'leave_salary'));
		$transfer->setAmount($this->getOptionalString($data, 'amount'));
		$transfer->setDueDate($this->getOptionalDate($data, 'due_date'));
		$transfer->setIsactive(true);

		return $this->transferMapper->insert($transfer);
	}

	/**
	 * Update a transfer.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Transfer {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$transfer = $this->find($id, $user);
		$employee = $this->employeeService->find($transfer->getOcHrEmployeeId(), $user);
		$companyId = $employee->getOcHrCompaniesId();

		if (array_key_exists('oc_hr_employee_id', $data)) {
			$employeeId = $this->validateEmployeeId($data);
			if ($employeeId !== $transfer->getOcHrEmployeeId()) {
				$employee = $this->employeeService->find($employeeId, $user);
				$companyId = $employee->getOcHrCompaniesId();
				$transfer->setOcHrEmployeeId($employeeId);
			}
		}

		if (array_key_exists('from_hr_departments_id', $data)) {
			$fromDepartmentId = $this->getOptionalInt($data, 'from_hr_departments_id');
			$this->validateDepartmentCompany($fromDepartmentId, $companyId, $user, 'from_hr_departments_id');
			$transfer->setFromHrDepartmentsId($fromDepartmentId);
		}

		if (array_key_exists('to_hr_departments_id', $data)) {
			$toDepartmentId = $this->getOptionalInt($data, 'to_hr_departments_id');
			$this->validateDepartmentCompany($toDepartmentId, $companyId, $user, 'to_hr_departments_id');
			$transfer->setToHrDepartmentsId($toDepartmentId);
		}

		if (array_key_exists('designation', $data)) {
			$transfer->setDesignation($this->getOptionalString($data, 'designation'));
		}

		if (array_key_exists('effective_date', $data)) {
			$transfer->setEffectiveDate($this->getOptionalDate($data, 'effective_date'));
		}

		if (array_key_exists('leave_salary', $data)) {
			$transfer->setLeaveSalary($this->getOptionalBool($data, 'leave_salary'));
		}

		if (array_key_exists('amount', $data)) {
			$transfer->setAmount($this->getOptionalString($data, 'amount'));
		}

		if (array_key_exists('due_date', $data)) {
			$transfer->setDueDate($this->getOptionalDate($data, 'due_date'));
		}

		$transfer->setUpdated(new \DateTime());

		return $this->transferMapper->update($transfer);
	}

	/**
	 * Soft-delete a transfer.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$transfer = $this->find($id, $user);
		$transfer->setIsactive(false);
		$transfer->setDeleted(new \DateTime());
		$transfer->setUpdated(new \DateTime());
		$this->transferMapper->update($transfer);

		return true;
	}

	/**
	 * Validate and return the employee id.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function validateEmployeeId(array $data): int {
		$employeeId = isset($data['oc_hr_employee_id']) ? (int)$data['oc_hr_employee_id'] : 0;

		if ($employeeId <= 0) {
			throw new \InvalidArgumentException('Employee id is required');
		}

		return $employeeId;
	}

	/**
	 * Validate that a department belongs to the given company.
	 *
	 * @throws \InvalidArgumentException
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	private function validateDepartmentCompany(?int $departmentId, int $companyId, IUser $user, string $field): void {
		if ($departmentId === null) {
			return;
		}

		$department = $this->departmentService->find($departmentId, $user);

		if ($department->getOcHrCompaniesId() !== $companyId) {
			throw new \InvalidArgumentException($field . ' does not belong to the employee company');
		}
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
	 * Return an optional boolean field.
	 */
	private function getOptionalBool(array $data, string $key): bool {
		if (!array_key_exists($key, $data) || $data[$key] === null) {
			return false;
		}

		return (bool)$data[$key];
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
}
