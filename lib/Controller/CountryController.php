<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Country;
use OCA\Hrm\Service\CountryService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class CountryController extends Controller {
	private CountryService $countryService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		CountryService $countryService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->countryService = $countryService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			return $this->serializeCountries($this->countryService->findAll());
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
				throw new \InvalidArgumentException('Country id is required');
			}

			return $this->serializeCountry($this->countryService->find($id));
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function populate(): JSONResponse {
		return $this->handle(function () {
			$user = $this->getCurrentUser();
			return ['added' => $this->countryService->populateAll($user)];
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
			$country = $this->countryService->create($params, $user);
			return $this->serializeCountry($country);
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
				throw new \InvalidArgumentException('Country id is required');
			}

			return $this->serializeCountry($this->countryService->update($id, $params, $user));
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
				throw new \InvalidArgumentException('Country id is required');
			}

			$this->countryService->delete($id, $user);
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
				'message' => 'Country not found',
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

	private function serializeCountry(Country $country): array {
		return [
			'id' => $country->getId(),
			'name' => $country->getName(),
			'isactive' => $country->getIsactive(),
		];
	}

	/**
	 * @param Country[] $countries
	 */
	private function serializeCountries(array $countries): array {
		return array_map([$this, 'serializeCountry'], $countries);
	}
}
