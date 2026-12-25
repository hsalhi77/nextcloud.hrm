<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Salary;
use OCA\Hrm\Db\SalaryMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class SalaryService {
	private SalaryMapper $salaryMapper;
	private EmployeeService $employeeService;
	private PermissionService $permissionService;

	private const ALLOWED_TYPES = ['basic', 'allowance', 'increment', 'bonus', 'live_out'];

	public function __construct(
		SalaryMapper $salaryMapper,
		EmployeeService $employeeService,
		PermissionService $permissionService
	) {
		$this->salaryMapper = $salaryMapper;
		$this->employeeService = $employeeService;
		$this->permissionService = $permissionService;
	}

	/**
	 * Return active salary records for an employee the user can access.
	 *
	 * @return Salary[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByEmployee(int $employeeId, IUser $user): array {
		if ($employeeId <= 0) {
			throw new \InvalidArgumentException('Employee id is required');
		}

		$this->employeeService->find($employeeId, $user);

		$records = $this->salaryMapper->findByEmployee($employeeId);

		return array_values(array_filter(
			$records,
			static function (Salary $salary): bool {
				return $salary->getIsactive();
			}
		));
	}

	/**
	 * Fetch a single active salary record if the user can access its employee.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Salary {
		$salary = $this->salaryMapper->find($id);

		if (!$salary->getIsactive()) {
			throw new DoesNotExistException('Salary record not found');
		}

		$this->employeeService->find($salary->getOcHrEmployeeId(), $user);

		return $salary;
	}

	/**
	 * Create a new salary record for an employee.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Salary {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employeeId = $this->validateEmployeeId($data);
		$this->employeeService->find($employeeId, $user);

		$salary = new Salary();
		$salary->setOcHrEmployeeId($employeeId);
		$salary->setType($this->validateType($data));
		$salary->setSpecific($this->getOptionalString($data, 'specific'));
		$salary->setAmount($this->getOptionalString($data, 'amount'));
		$salary->setEffectiveDate($this->getOptionalDate($data, 'effective_date'));
		$salary->setIsactive(true);

		return $this->salaryMapper->insert($salary);
	}

	/**
	 * Update a salary record.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Salary {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$salary = $this->find($id, $user);

		if (array_key_exists('oc_hr_employee_id', $data)) {
			$employeeId = $this->validateEmployeeId($data);
			if ($employeeId !== $salary->getOcHrEmployeeId()) {
				$this->employeeService->find($employeeId, $user);
				$salary->setOcHrEmployeeId($employeeId);
			}
		}

		if (array_key_exists('type', $data)) {
			$salary->setType($this->validateType($data));
		}

		if (array_key_exists('specific', $data)) {
			$salary->setSpecific($this->getOptionalString($data, 'specific'));
		}

		if (array_key_exists('amount', $data)) {
			$salary->setAmount($this->getOptionalString($data, 'amount'));
		}

		if (array_key_exists('effective_date', $data)) {
			$salary->setEffectiveDate($this->getOptionalDate($data, 'effective_date'));
		}

		$salary->setUpdated(new \DateTime());

		return $this->salaryMapper->update($salary);
	}

	/**
	 * Soft-delete a salary record.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$salary = $this->find($id, $user);
		$salary->setIsactive(false);
		$salary->setDeleted(new \DateTime());
		$salary->setUpdated(new \DateTime());
		$this->salaryMapper->update($salary);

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
	 * Validate and return the salary type.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function validateType(array $data): string {
		if (empty($data['type']) || !is_string($data['type'])) {
			throw new \InvalidArgumentException('Salary type is required');
		}

		$type = $data['type'];
		if (!in_array($type, self::ALLOWED_TYPES, true)) {
			throw new \InvalidArgumentException('Invalid salary type');
		}

		return $type;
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
}
