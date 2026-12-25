<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Leave;
use OCA\Hrm\Db\LeaveMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class LeaveService {
	private LeaveMapper $leaveMapper;
	private EmployeeService $employeeService;
	private PermissionService $permissionService;

	public function __construct(
		LeaveMapper $leaveMapper,
		EmployeeService $employeeService,
		PermissionService $permissionService
	) {
		$this->leaveMapper = $leaveMapper;
		$this->employeeService = $employeeService;
		$this->permissionService = $permissionService;
	}

	/**
	 * Return active leave records for an employee the user can access.
	 *
	 * @return Leave[]
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function findByEmployee(int $employeeId, IUser $user): array {
		if ($employeeId <= 0) {
			throw new \InvalidArgumentException('Employee id is required');
		}

		$this->employeeService->find($employeeId, $user);

		$records = $this->leaveMapper->findByEmployee($employeeId);

		return array_values(array_filter(
			$records,
			static function (Leave $leave): bool {
				return $leave->getIsactive();
			}
		));
	}

	/**
	 * Fetch a single active leave record if the user can access its employee.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function find(int $id, IUser $user): Leave {
		$leave = $this->leaveMapper->find($id);

		if (!$leave->getIsactive()) {
			throw new DoesNotExistException('Leave record not found');
		}

		$this->employeeService->find($leave->getOcHrEmployeeId(), $user);

		return $leave;
	}

	/**
	 * Create a new leave record for an employee.
	 *
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 * @throws DoesNotExistException
	 */
	public function create(array $data, IUser $user): Leave {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$employeeId = $this->validateEmployeeId($data);
		$this->employeeService->find($employeeId, $user);

		$fromDate = $this->getOptionalDate($data, 'from_date');
		$toDate = $this->getOptionalDate($data, 'to_date');

		$leave = new Leave();
		$leave->setOcHrEmployeeId($employeeId);
		$leave->setDestination($this->getOptionalString($data, 'destination'));
		$leave->setFromDate($fromDate);
		$leave->setToDate($toDate);
		$leave->setNumberOfDays($this->calculateNumberOfDays($fromDate, $toDate));
		$leave->setTicket($this->getOptionalString($data, 'ticket'));
		$leave->setBtw($this->getOptionalString($data, 'btw'));
		$leave->setIsactive(true);

		return $this->leaveMapper->insert($leave);
	}

	/**
	 * Update a leave record.
	 *
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 * @throws PermissionDeniedException
	 */
	public function update(int $id, array $data, IUser $user): Leave {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$leave = $this->find($id, $user);

		if (array_key_exists('oc_hr_employee_id', $data)) {
			$employeeId = $this->validateEmployeeId($data);
			if ($employeeId !== $leave->getOcHrEmployeeId()) {
				$this->employeeService->find($employeeId, $user);
				$leave->setOcHrEmployeeId($employeeId);
			}
		}

		if (array_key_exists('destination', $data)) {
			$leave->setDestination($this->getOptionalString($data, 'destination'));
		}

		$fromDate = $leave->getFromDate();
		$toDate = $leave->getToDate();

		if (array_key_exists('from_date', $data)) {
			$fromDate = $this->getOptionalDate($data, 'from_date');
			$leave->setFromDate($fromDate);
		}

		if (array_key_exists('to_date', $data)) {
			$toDate = $this->getOptionalDate($data, 'to_date');
			$leave->setToDate($toDate);
		}

		if (array_key_exists('from_date', $data) || array_key_exists('to_date', $data)) {
			$leave->setNumberOfDays($this->calculateNumberOfDays($fromDate, $toDate));
		}

		if (array_key_exists('ticket', $data)) {
			$leave->setTicket($this->getOptionalString($data, 'ticket'));
		}

		if (array_key_exists('btw', $data)) {
			$leave->setBtw($this->getOptionalString($data, 'btw'));
		}

		$leave->setUpdated(new \DateTime());

		return $this->leaveMapper->update($leave);
	}

	/**
	 * Soft-delete a leave record.
	 *
	 * @throws DoesNotExistException
	 * @throws PermissionDeniedException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$leave = $this->find($id, $user);
		$leave->setIsactive(false);
		$leave->setDeleted(new \DateTime());
		$leave->setUpdated(new \DateTime());
		$this->leaveMapper->update($leave);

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
	 * Calculate inclusive number of days between two dates.
	 *
	 * @throws \InvalidArgumentException
	 */
	private function calculateNumberOfDays(?\DateTime $fromDate, ?\DateTime $toDate): ?float {
		if ($fromDate === null || $toDate === null) {
			return null;
		}

		if ($toDate < $fromDate) {
			throw new \InvalidArgumentException('To date must be on or after from date');
		}

		$diff = $fromDate->diff($toDate);
		return (float)($diff->days + 1);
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
