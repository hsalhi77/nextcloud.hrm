<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\City;
use OCA\Hrm\Db\CityMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class CityService {
	private CityMapper $cityMapper;
	private PermissionService $permissionService;

	public function __construct(CityMapper $cityMapper, PermissionService $permissionService) {
		$this->cityMapper = $cityMapper;
		$this->permissionService = $permissionService;
	}

	/**
	 * @return City[]
	 */
	public function findAll(): array {
		return $this->cityMapper->findAllActive();
	}

	public function find(int $id): City {
		$city = $this->cityMapper->find($id);

		if (!$city->getIsactive()) {
			throw new DoesNotExistException('City not found');
		}

		return $city;
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	public function create(array $data, IUser $user): City {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$city = new City();
		$city->setOcHrCountryId($this->validateCountryId($data));
		$city->setTitle($this->validateTitle($data));
		$city->setTitleAr($this->sanitizeString($data['title_ar'] ?? null));
		$city->setIsactive(true);

		return $this->cityMapper->insert($city);
	}

	/**
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 */
	public function update(int $id, array $data, IUser $user): City {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$city = $this->find($id);

		if (array_key_exists('oc_hr_country_id', $data)) {
			$city->setOcHrCountryId($this->validateCountryId($data));
		}

		if (array_key_exists('title', $data)) {
			$city->setTitle($this->validateTitle($data));
		}

		if (array_key_exists('title_ar', $data)) {
			$city->setTitleAr($this->sanitizeString($data['title_ar'] ?? null));
		}

		$city->setUpdated(new \DateTime());

		return $this->cityMapper->update($city);
	}

	/**
	 * @throws DoesNotExistException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$city = $this->find($id);
		$city->setIsactive(false);
		$city->setDeleted(new \DateTime());
		$city->setUpdated(new \DateTime());
		$this->cityMapper->update($city);

		return true;
	}

	private function validateCountryId(array $data): int {
		if (!isset($data['oc_hr_country_id']) || $data['oc_hr_country_id'] === null || $data['oc_hr_country_id'] === '') {
			throw new \InvalidArgumentException('Country is required');
		}

		$countryId = (int)$data['oc_hr_country_id'];
		if ($countryId <= 0) {
			throw new \InvalidArgumentException('Invalid country id');
		}

		return $countryId;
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

	private function sanitizeString(?string $value): ?string {
		if ($value === null) {
			return null;
		}

		$value = trim($value);
		return $value === '' ? null : $value;
	}
}
