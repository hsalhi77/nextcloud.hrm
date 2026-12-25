<?php

declare(strict_types=1);

namespace OCA\Hrm\Controller;

use OCA\Hrm\Db\Authority;
use OCA\Hrm\Service\AuthorityService;
use OCA\Hrm\Service\PermissionDeniedException;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AuthorityController extends Controller {
	private AuthorityService $authorityService;
	private IUserSession $userSession;

	public function __construct(
		string $appName,
		IRequest $request,
		AuthorityService $authorityService,
		IUserSession $userSession
	) {
		parent::__construct($appName, $request);
		$this->authorityService = $authorityService;
		$this->userSession = $userSession;
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getAll(): JSONResponse {
		return $this->handle(function () {
			return $this->serializeAuthorities($this->authorityService->findAll());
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
				throw new \InvalidArgumentException('Authority id is required');
			}

			return $this->serializeAuthority($this->authorityService->find($id));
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
			$authority = $this->authorityService->create($params, $user);
			return $this->serializeAuthority($authority);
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
				throw new \InvalidArgumentException('Authority id is required');
			}

			return $this->serializeAuthority($this->authorityService->update($id, $params, $user));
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
				throw new \InvalidArgumentException('Authority id is required');
			}

			$this->authorityService->delete($id, $user);
			return ['deleted' => true];
		});
	}

	/**
	 * @NoAdminRequired
	 * @NoCSRFRequired
	 */
	public function getByCity(): JSONResponse {
		return $this->handle(function () {
			$params = $this->getPayload();
			$cityId = (int)($params['city_id'] ?? 0);

			if ($cityId <= 0) {
				throw new \InvalidArgumentException('City id is required');
			}

			$authorities = $this->authorityService->findByCity($cityId);
			return $this->serializeAuthorities($authorities);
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
				'message' => 'Authority not found',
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

	private function serializeAuthority(Authority $authority): array {
		return [
			'id' => $authority->getId(),
			'oc_hr_city_id' => $authority->getOcHrCityId(),
			'title' => $authority->getTitle(),
			'title_ar' => $authority->getTitleAr(),
			'type' => $authority->getType(),
			'isactive' => $authority->getIsactive(),
		];
	}

	/**
	 * @param Authority[] $authorities
	 */
	private function serializeAuthorities(array $authorities): array {
		return array_map([$this, 'serializeAuthority'], $authorities);
	}
}
