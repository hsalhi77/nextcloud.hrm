<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Department;
use OCA\Hrm\Service\DepartmentService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class DepartmentController extends Controller {
	private DepartmentService $departmentService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		DepartmentService $departmentService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->departmentService = $departmentService;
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
			$companyId = (int)($params['company_id'] ?? 0);

			if ($companyId <= 0) {
				throw new \InvalidArgumentException('Company id is required');
			}

			$departments = $this->departmentService->findByCompany($companyId, $user);
			return $this->serializeDepartments($departments);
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
				throw new \InvalidArgumentException('Department id is required');
			}

			return $this->serializeDepartment($this->departmentService->find($id, $user));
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

			$department = $this->departmentService->create([
				'oc_hr_companies_id' => $params['company_id'] ?? null,
				'title' => $params['title'] ?? null,
			], $user);

			return $this->serializeDepartment($department);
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
				throw new \InvalidArgumentException('Department id is required');
			}

			$department = $this->departmentService->update($id, [
				'oc_hr_companies_id' => $params['company_id'] ?? null,
				'title' => $params['title'] ?? null,
			], $user);

			return $this->serializeDepartment($department);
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
				throw new \InvalidArgumentException('Department id is required');
			}

			$this->departmentService->delete($id, $user);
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
				'message' => 'Department not found',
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

	private function serializeDepartment(Department $department): array {
		return [
			'id' => $department->getId(),
			'oc_hr_companies_id' => $department->getOcHrCompaniesId(),
			'title' => $department->getTitle(),
			'isactive' => $department->getIsactive(),
		];
	}

	/**
	 * @param Department[] $departments
	 */
	private function serializeDepartments(array $departments): array {
		return array_map([$this, 'serializeDepartment'], $departments);
	}
}
