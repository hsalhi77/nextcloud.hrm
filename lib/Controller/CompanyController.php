<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Service\CompanyService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CompanyController extends Controller {
	private CompanyService $companyService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		CompanyService $companyService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->companyService = $companyService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			$companies = $this->companyService->findAllAccessible($user);
			return $this->serializeCompanies($companies);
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
				throw new \InvalidArgumentException('Company id is required');
			}

			$company = $this->companyService->find($id, $user);
			return $this->serializeCompany($company);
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

			$company = $this->companyService->create([
				'title' => $params['title'] ?? null,
				'description' => $params['description'] ?? null,
				'license_number' => $params['license_number'] ?? null,
				'oc_hr_city_id' => $params['oc_hr_city_id'] ?? null,
				'oc_hr_authoritylov_id' => $params['oc_hr_authoritylov_id'] ?? null,
			], $user);

			return $this->serializeCompany($company);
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
				throw new \InvalidArgumentException('Company id is required');
			}

			$company = $this->companyService->update($id, [
				'title' => $params['title'] ?? null,
				'description' => $params['description'] ?? null,
				'license_number' => $params['license_number'] ?? null,
				'oc_hr_city_id' => $params['oc_hr_city_id'] ?? null,
				'oc_hr_authoritylov_id' => $params['oc_hr_authoritylov_id'] ?? null,
			], $user);

			return $this->serializeCompany($company);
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
				throw new \InvalidArgumentException('Company id is required');
			}

			$this->companyService->delete($id, $user);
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
				'message' => 'Company not found',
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

	private function serializeCompany(\OCA\Hrm\Db\Company $company): array {
		return [
			'id' => $company->getId(),
			'gid' => $company->getGid(),
			'title' => $this->extractTitleFromGid($company->getGid()),
			'description' => $company->getDescription(),
			'license_number' => $company->getLicenseNumber(),
			'oc_hr_city_id' => $company->getOcHrCityId(),
			'oc_hr_authoritylov_id' => $company->getOcHrAuthoritylovId(),
			'cmTeamId' => $company->getCmTeamId(),
			'groupFolderId' => $company->getGroupFolderId(),
			'isactive' => $company->getIsactive(),
			'created' => $company->getCreated()?->format(\DateTime::ATOM),
			'updated' => $company->getUpdated()?->format(\DateTime::ATOM),
			'deleted' => $company->getDeleted()?->format(\DateTime::ATOM),
		];
	}

	/**
	 * @param \OCA\Hrm\Db\Company[] $companies
	 */
	private function serializeCompanies(array $companies): array {
		return array_map([$this, 'serializeCompany'], $companies);
	}

	private function extractTitleFromGid(string $gid): string {
		$prefix = 'HRM Company ';
		if (str_starts_with($gid, $prefix)) {
			return substr($gid, strlen($prefix));
		}
		return $gid;
	}
}
