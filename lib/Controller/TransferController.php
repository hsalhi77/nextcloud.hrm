<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Transfer;
use OCA\Hrm\Service\PermissionDeniedException;
use OCA\Hrm\Service\TransferService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class TransferController extends Controller {
	private TransferService $transferService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		TransferService $transferService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->transferService = $transferService;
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

			$transfers = $this->transferService->findByEmployee($employeeId, $user);
			return $this->serializeTransfers($transfers);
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
				throw new \InvalidArgumentException('Transfer id is required');
			}

			return $this->serializeTransfer($this->transferService->find($id, $user));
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

			$transfer = $this->transferService->create(
				$this->mapTransferData($params),
				$user
			);

			return $this->serializeTransfer($transfer);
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
				throw new \InvalidArgumentException('Transfer id is required');
			}

			$transfer = $this->transferService->update(
				$id,
				$this->mapTransferData($params),
				$user
			);

			return $this->serializeTransfer($transfer);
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
				throw new \InvalidArgumentException('Transfer id is required');
			}

			$this->transferService->delete($id, $user);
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
				'message' => 'Transfer not found',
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
	private function mapTransferData(array $params): array {
		$map = [
			'oc_hr_employee_id' => ['oc_hr_employee_id', 'employee_id'],
			'from_hr_departments_id' => ['from_hr_departments_id', 'from_department_id'],
			'to_hr_departments_id' => ['to_hr_departments_id', 'to_department_id'],
			'designation' => ['designation'],
			'effective_date' => ['effective_date'],
			'leave_salary' => ['leave_salary'],
			'amount' => ['amount'],
			'due_date' => ['due_date'],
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

	private function serializeTransfer(Transfer $transfer): array {
		return [
			'id' => $transfer->getId(),
			'oc_hr_employee_id' => $transfer->getOcHrEmployeeId(),
			'from_hr_departments_id' => $transfer->getFromHrDepartmentsId(),
			'to_hr_departments_id' => $transfer->getToHrDepartmentsId(),
			'designation' => $transfer->getDesignation(),
			'effective_date' => $this->formatDate($transfer->getEffectiveDate()),
			'leave_salary' => $transfer->getLeaveSalary(),
			'amount' => $transfer->getAmount(),
			'due_date' => $this->formatDate($transfer->getDueDate()),
			'created' => $this->formatDate($transfer->getCreated()),
			'updated' => $this->formatDate($transfer->getUpdated()),
			'deleted' => $this->formatDate($transfer->getDeleted()),
			'isactive' => $transfer->getIsactive(),
		];
	}

	/**
	 * @param Transfer[] $transfers
	 */
	private function serializeTransfers(array $transfers): array {
		return array_map([$this, 'serializeTransfer'], $transfers);
	}

	private function formatDate(?\DateTime $date): ?string {
		return $date === null ? null : $date->format('Y-m-d');
	}
}
