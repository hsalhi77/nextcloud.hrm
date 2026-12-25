<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Leave;
use OCA\Hrm\Service\LeaveService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class LeaveController extends Controller {
	private LeaveService $leaveService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		LeaveService $leaveService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->leaveService = $leaveService;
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

			$records = $this->leaveService->findByEmployee($employeeId, $user);
			return $this->serializeLeaves($records);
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
				throw new \InvalidArgumentException('Leave id is required');
			}

			return $this->serializeLeave($this->leaveService->find($id, $user));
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

			$leave = $this->leaveService->create(
				$this->mapLeaveData($params),
				$user
			);

			return $this->serializeLeave($leave);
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
				throw new \InvalidArgumentException('Leave id is required');
			}

			$leave = $this->leaveService->update(
				$id,
				$this->mapLeaveData($params),
				$user
			);

			return $this->serializeLeave($leave);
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
				throw new \InvalidArgumentException('Leave id is required');
			}

			$this->leaveService->delete($id, $user);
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
				'message' => 'Leave not found',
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
	private function mapLeaveData(array $params): array {
		$map = [
			'oc_hr_employee_id' => ['oc_hr_employee_id', 'employee_id'],
			'destination' => ['destination'],
			'from_date' => ['from_date'],
			'to_date' => ['to_date'],
			'ticket' => ['ticket'],
			'btw' => ['btw'],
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

	private function serializeLeave(Leave $leave): array {
		return [
			'id' => $leave->getId(),
			'oc_hr_employee_id' => $leave->getOcHrEmployeeId(),
			'destination' => $leave->getDestination(),
			'from_date' => $this->formatDate($leave->getFromDate()),
			'to_date' => $this->formatDate($leave->getToDate()),
			'number_of_days' => $leave->getNumberOfDays(),
			'ticket' => $leave->getTicket(),
			'btw' => $leave->getBtw(),
			'created' => $this->formatDate($leave->getCreated()),
			'updated' => $this->formatDate($leave->getUpdated()),
			'deleted' => $this->formatDate($leave->getDeleted()),
			'isactive' => $leave->getIsactive(),
		];
	}

	/**
	 * @param Leave[] $leaves
	 */
	private function serializeLeaves(array $leaves): array {
		return array_map([$this, 'serializeLeave'], $leaves);
	}

	private function formatDate(?\DateTime $date): ?string {
		return $date === null ? null : $date->format('Y-m-d');
	}
}
