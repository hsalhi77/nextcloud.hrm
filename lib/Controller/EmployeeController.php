<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Employee;
use OCA\Hrm\Service\EmployeeService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class EmployeeController extends Controller {
	private EmployeeService $employeeService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		EmployeeService $employeeService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->employeeService = $employeeService;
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

			$employees = $this->employeeService->findByCompany($companyId, $user);
			return $this->serializeEmployees($employees);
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
				throw new \InvalidArgumentException('Employee id is required');
			}

			return $this->serializeEmployee($this->employeeService->find($id, $user));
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

			$employee = $this->employeeService->create(
				$this->mapEmployeeData($params),
				$user
			);

			return $this->serializeEmployee($employee);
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
				throw new \InvalidArgumentException('Employee id is required');
			}

			$employee = $this->employeeService->update(
				$id,
				$this->mapEmployeeData($params),
				$user
			);

			return $this->serializeEmployee($employee);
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
				throw new \InvalidArgumentException('Employee id is required');
			}

			$this->employeeService->delete($id, $user);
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
				'message' => 'Employee not found',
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
	private function mapEmployeeData(array $params): array {
		$map = [
			'oc_hr_companies_id' => ['oc_hr_companies_id', 'company_id'],
			'oc_hr_country_id' => ['oc_hr_country_id', 'country_id'],
			'uid' => ['uid'],
			'title' => ['title'],
			'position' => ['position'],
			'department_id' => ['department_id'],
			'induction_date' => ['induction_date'],
			'birthdate' => ['birthdate'],
			'gender' => ['gender'],
			'civil_status' => ['civil_status'],
			'religion' => ['religion'],
			'mother_language' => ['mother_language'],
			'other_language' => ['other_language'],
			'local_address' => ['local_address'],
			'contact_no' => ['contact_no'],
			'home_town_address' => ['home_town_address'],
			'accommodation' => ['accommodation'],
			'ticket' => ['ticket'],
		];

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

	private function serializeEmployee(Employee $employee): array {
		return [
			'id' => $employee->getId(),
			'oc_hr_companies_id' => $employee->getOcHrCompaniesId(),
			'oc_hr_country_id' => $employee->getOcHrCountryId(),
			'created_by' => $employee->getCreatedBy(),
			'uid' => $employee->getUid(),
			'title' => $employee->getTitle(),
			'position' => $employee->getPosition(),
			'department_id' => $employee->getDepartmentId(),
			'induction_date' => $this->formatDate($employee->getInductionDate()),
			'birthdate' => $this->formatDate($employee->getBirthdate()),
			'gender' => $employee->getGender(),
			'civil_status' => $employee->getCivilStatus(),
			'religion' => $employee->getReligion(),
			'mother_language' => $employee->getMotherLanguage(),
			'other_language' => $employee->getOtherLanguage(),
			'local_address' => $employee->getLocalAddress(),
			'contact_no' => $employee->getContactNo(),
			'home_town_address' => $employee->getHomeTownAddress(),
			'accommodation' => $employee->getAccommodation(),
			'ticket' => $employee->getTicket(),
			'created' => $this->formatDate($employee->getCreated()),
			'updated' => $this->formatDate($employee->getUpdated()),
			'deleted' => $this->formatDate($employee->getDeleted()),
			'isactive' => $employee->getIsactive(),
		];
	}

	/**
	 * @param Employee[] $employees
	 */
	private function serializeEmployees(array $employees): array {
		return array_map([$this, 'serializeEmployee'], $employees);
	}

	private function formatDate(?\DateTime $date): ?string {
		return $date === null ? null : $date->format('Y-m-d');
	}
}
