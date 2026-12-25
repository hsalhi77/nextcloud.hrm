<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Salary;
use OCA\Hrm\Service\PermissionDeniedException;
use OCA\Hrm\Service\SalaryService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class SalaryController extends Controller {
	private SalaryService $salaryService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		SalaryService $salaryService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->salaryService = $salaryService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$employeeId = (int)($params['employee_id'] ?? 0);

			if ($employeeId <= 0) {
				throw new \InvalidArgumentException('Employee id is required');
			}

			$records = $this->salaryService->findByEmployee($employeeId, $user);
			return $this->serializeSalaries($records);
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function show(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Salary id is required');
			}

			return $this->serializeSalary($this->salaryService->find($id, $user));
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function create(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();

			$salary = $this->salaryService->create(
				$this->mapSalaryData($params),
				$user
			);

			return $this->serializeSalary($salary);
		}, Http::STATUS_CREATED);
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function update(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Salary id is required');
			}

			$salary = $this->salaryService->update(
				$id,
				$this->mapSalaryData($params),
				$user
			);

			return $this->serializeSalary($salary);
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function delete(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('Salary id is required');
			}

			$this->salaryService->delete($id, $user);
			return ['deleted' => true];
		});
	}

	/**
	 * @return mixed
	 */
	private function handle(callable $callback, int $successStatus = Http::STATUS_OK) {
		try {
			$data = $callback();
			return new JSONResponse([
				'success' => true,
				'data' => $data,
			], $successStatus);
		} catch (\InvalidArgumentException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_BAD_REQUEST);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'Salary not found',
			], Http::STATUS_NOT_FOUND);
		} catch (PermissionDeniedException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => $e->getMessage(),
			], Http::STATUS_FORBIDDEN);
		} catch (\Throwable $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'An unexpected error occurred',
			], Http::STATUS_INTERNAL_SERVER_ERROR);
		}
	}

	private function getCurrentUser(): \OCP\IUser {
		$user = $this->userSession->getUser();
		if ($user === null) {
			throw new \RuntimeException('Not authenticated');
		}
		return $user;
	}

	private function getPayload(): array {
		$params = $this->request->getParams();

		if (!is_array($params)) {
			$params = [];
		}

		// Fallback for JSON payloads that are not automatically decoded.
		if (empty($params)) {
			$input = file_get_contents('php://input');
			$decoded = json_decode($input, true);
			if (is_array($decoded)) {
				$params = $decoded;
			}
		}

		return $params;
	}

	/**
	 * Map frontend payload keys to the data keys expected by the service.
	 * Only keys present in the input are included so that partial updates work.
	 */
	private function mapSalaryData(array $params): array {
		$map = [
			'oc_hr_employee_id' => ['oc_hr_employee_id', 'employee_id'],
			'type' => ['type'],
			'specific' => ['specific'],
			'amount' => ['amount'],
			'effective_date' => ['effective_date'],
		];

		return $this->buildMappedData($params, $map);
	}

	/**
	 * Build a data array containing only keys present in the input params.
	 * @param array<string, string[]> $map
	 */
	private function buildMappedData(array $params, array $map): array {
		$data = [];
		foreach ($map as $dataKey => $inputKeys) {
			foreach ($inputKeys as $inputKey) {
				if (array_key_exists($inputKey, $params)) {
					$data[$dataKey] = $params[$inputKey];
					break;
				}
			}
		}
		return $data;
	}

	private function serializeSalary(Salary $salary): array {
		return [
			'id' => $salary->getId(),
			'oc_hr_employee_id' => $salary->getOcHrEmployeeId(),
			'type' => $salary->getType(),
			'specific' => $salary->getSpecific(),
			'amount' => $salary->getAmount(),
			'effective_date' => $this->formatDate($salary->getEffectiveDate()),
			'created' => $this->formatDate($salary->getCreated()),
			'updated' => $this->formatDate($salary->getUpdated()),
			'deleted' => $this->formatDate($salary->getDeleted()),
			'isactive' => $salary->getIsactive(),
		];
	}

	/**
	 * @param Salary[] $salaries
	 */
	private function serializeSalaries(array $salaries): array {
		return array_map([$this, 'serializeSalary'], $salaries);
	}

	private function formatDate(?\DateTime $date): ?string {
		return $date === null ? null : $date->format('Y-m-d');
	}
}
