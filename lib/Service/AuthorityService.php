<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Authority;
use OCA\Hrm\Db\AuthorityMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class AuthorityService {
	private AuthorityMapper $authorityMapper;
	private PermissionService $permissionService;

	public function __construct(AuthorityMapper $authorityMapper, PermissionService $permissionService) {
		$this->authorityMapper = $authorityMapper;
		$this->permissionService = $permissionService;
	}

	/**
	 * @return Authority[]
	 */
	public function findAll(): array {
		return $this->authorityMapper->findAllActive();
	}

	public function find(int $id): Authority {
		$authority = $this->authorityMapper->find($id);

		if (!$authority->getIsactive()) {
			throw new DoesNotExistException('Authority not found');
		}

		return $authority;
	}

	/**
	 * @return Authority[]
	 */
	public function findByCity(int $cityId): array {
		return $this->authorityMapper->findByCity($cityId);
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	public function create(array $data, IUser $user): Authority {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$authority = new Authority();
		$authority->setOcHrCityId($this->validateCityId($data));
		$authority->setTitle($this->validateTitle($data));
		$authority->setTitleAr($this->sanitizeString($data['title_ar'] ?? null));
		$authority->setType($this->validateType($data));
		$authority->setIsactive(true);

		return $this->authorityMapper->insert($authority);
	}

	/**
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 */
	public function update(int $id, array $data, IUser $user): Authority {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$authority = $this->find($id);

		if (array_key_exists('oc_hr_city_id', $data)) {
			$authority->setOcHrCityId($this->validateCityId($data));
		}

		if (array_key_exists('title', $data)) {
			$authority->setTitle($this->validateTitle($data));
		}

		if (array_key_exists('title_ar', $data)) {
			$authority->setTitleAr($this->sanitizeString($data['title_ar'] ?? null));
		}

		if (array_key_exists('type', $data)) {
			$authority->setType($this->validateType($data));
		}

		$authority->setUpdated(new \DateTime());

		return $this->authorityMapper->update($authority);
	}

	/**
	 * @throws DoesNotExistException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$authority = $this->find($id);
		$authority->setIsactive(false);
		$authority->setDeleted(new \DateTime());
		$authority->setUpdated(new \DateTime());
		$this->authorityMapper->update($authority);

		return true;
	}

	private function validateCityId(array $data): int {
		$cityId = isset($data['oc_hr_city_id']) ? (int)$data['oc_hr_city_id'] : 0;

		if ($cityId <= 0) {
			throw new \InvalidArgumentException('City id is required');
		}

		return $cityId;
	}

	private function validateTitle(array $data): string {
		if (empty($data['title']) || !is_string($data['title'])) {
			throw new \InvalidArgumentException('Title is required');
		}

		$title = trim($data['title']);
		if ($title === '') {
			throw new \InvalidArgumentException('Title is required');
		}

		return $title;
	}

	private const ALLOWED_TYPES = ['mainland', 'freezone', 'offshore', 'freezone_offshore'];

	private function validateType(array $data): string {
		if (empty($data['type']) || !is_string($data['type'])) {
			throw new \InvalidArgumentException('Type is required');
		}

		$type = trim($data['type']);
		if (!in_array($type, self::ALLOWED_TYPES, true)) {
			throw new \InvalidArgumentException('Type must be one of: mainland, freezone, offshore, freezone_offshore');
		}

		return $type;
	}

	private function sanitizeString(?string $value): ?string {
		if ($value === null) {
			return null;
		}

		$value = trim($value);
		return $value === '' ? null : $value;
	}
}
