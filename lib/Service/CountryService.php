<?php

declare(strict_types=1);

namespace OCA\Hrm\Service;

use OCA\Hrm\Db\Country;
use OCA\Hrm\Db\CountryMapper;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\IUser;

class CountryService {
	/** ISO 3166-1 English short names. */
	private const STANDARD_COUNTRIES = [
		'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda',
		'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain',
		'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan',
		'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria',
		'Burkina Faso', 'Burundi', 'Cabo Verde', 'Cambodia', 'Cameroon', 'Canada',
		'Central African Republic', 'Chad', 'Chile', 'China', 'Colombia', 'Comoros',
		'Congo', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czechia',
		'Democratic Republic of the Congo', 'Denmark', 'Djibouti', 'Dominica',
		'Dominican Republic', 'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea',
		'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia', 'Fiji', 'Finland', 'France', 'Gabon',
		'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala',
		'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hungary', 'Iceland',
		'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Italy', 'Ivory Coast',
		'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati', 'Kuwait',
		'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya',
		'Liechtenstein', 'Lithuania', 'Luxembourg', 'Madagascar', 'Malawi', 'Malaysia',
		'Maldives', 'Mali', 'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius',
		'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco',
		'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands',
		'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia',
		'Norway', 'Oman', 'Pakistan', 'Palau', 'Palestine', 'Panama',
		'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal',
		'Qatar', 'Romania', 'Russia', 'Rwanda', 'Saint Kitts and Nevis', 'Saint Lucia',
		'Saint Vincent and the Grenadines', 'Samoa', 'San Marino',
		'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles',
		'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia',
		'South Africa', 'South Korea', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan',
		'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania',
		'Thailand', 'Timor-Leste', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia',
		'Turkey', 'Turkmenistan', 'Tuvalu', 'Uganda', 'Ukraine',
		'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan',
		'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe',
	];

	private CountryMapper $countryMapper;
	private PermissionService $permissionService;

	public function __construct(CountryMapper $countryMapper, PermissionService $permissionService) {
		$this->countryMapper = $countryMapper;
		$this->permissionService = $permissionService;
	}

	/**
	 * @return Country[]
	 */
	public function findAll(): array {
		return $this->countryMapper->findAllActive();
	}

	public function find(int $id): Country {
		$country = $this->countryMapper->find($id);

		if (!$country->getIsactive()) {
			throw new DoesNotExistException('Country not found');
		}

		return $country;
	}

	/**
	 * Insert the standard country list, skipping names that already exist.
	 * Admin only. Returns the number of countries added.
	 *
	 * @throws PermissionDeniedException
	 */
	public function populateAll(IUser $user): int {
		if (!$this->permissionService->isAdmin($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$existing = [];
		foreach ($this->countryMapper->findAll() as $country) {
			$existing[mb_strtolower($country->getName())] = true;
		}

		$added = 0;
		foreach (self::STANDARD_COUNTRIES as $name) {
			if (isset($existing[mb_strtolower($name)])) {
				continue;
			}
			$country = new Country();
			$country->setName($name);
			$country->setIsactive(true);
			$this->countryMapper->insert($country);
			$added++;
		}

		return $added;
	}

	/**
	 * @throws \InvalidArgumentException
	 */
	public function create(array $data, IUser $user): Country {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$country = new Country();
		$country->setName($this->validateName($data));
		$country->setIsactive(true);

		return $this->countryMapper->insert($country);
	}

	/**
	 * @throws DoesNotExistException
	 * @throws \InvalidArgumentException
	 */
	public function update(int $id, array $data, IUser $user): Country {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$country = $this->find($id);

		if (array_key_exists('name', $data)) {
			$country->setName($this->validateName($data));
		}

		$country->setUpdated(new \DateTime());

		return $this->countryMapper->update($country);
	}

	/**
	 * @throws DoesNotExistException
	 */
	public function delete(int $id, IUser $user): bool {
		if (!$this->permissionService->canEdit($user)) {
			throw new PermissionDeniedException('Permission denied');
		}

		$country = $this->find($id);
		$country->setIsactive(false);
		$country->setDeleted(new \DateTime());
		$country->setUpdated(new \DateTime());
		$this->countryMapper->update($country);

		return true;
	}

	private function validateName(array $data): string {
		if (empty($data['name']) || !is_string($data['name'])) {
			throw new \InvalidArgumentException('Name is required');
		}

		$name = trim($data['name']);
		if ($name === '') {
			throw new \InvalidArgumentException('Name is required');
		}

		return $name;
	}
}
