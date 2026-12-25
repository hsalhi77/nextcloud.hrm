<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\City;
use OCA\Hrm\Service\CityService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CityController extends Controller {
	private CityService $cityService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		CityService $cityService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->cityService = $cityService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			return $this->serializeCities($this->cityService->findAll());
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function show(): JSONResponse {
		return $this->handle(function () {
			$params = $this->getPayload();
			$id = (int)($params['id'] ?? 0);

			if ($id <= 0) {
				throw new \InvalidArgumentException('City id is required');
			}

			return $this->serializeCity($this->cityService->find($id));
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
			$city = $this->cityService->create($params, $user);
			return $this->serializeCity($city);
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
				throw new \InvalidArgumentException('City id is required');
			}

			return $this->serializeCity($this->cityService->update($id, $params, $user));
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
				throw new \InvalidArgumentException('City id is required');
			}

			$this->cityService->delete($id, $user);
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
				'debug_params' => array_keys($this->request->getParams()),
				'debug_raw' => file_get_contents('php://input'),
			], Http::STATUS_BAD_REQUEST);
		} catch (\OCP\AppFramework\Db\DoesNotExistException $e) {
			return new JSONResponse([
				'success' => false,
				'message' => 'City not found',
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

		if (empty($params)) {
			$input = file_get_contents('php://input');
			$decoded = json_decode($input, true);
			if (is_array($decoded)) {
				$params = $decoded;
			}
		}

		return $params;
	}

	private function serializeCity(City $city): array {
		return [
			'id' => $city->getId(),
			'oc_hr_country_id' => $city->getOcHrCountryId(),
			'title' => $city->getTitle(),
			'title_ar' => $city->getTitleAr(),
			'isactive' => $city->getIsactive(),
		];
	}

	/**
	 * @param City[] $cities
	 */
	private function serializeCities(array $cities): array {
		return array_map([$this, 'serializeCity'], $cities);
	}
}
