<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method string getGid()
 * @method void setGid(string $gid)
 * @method string getCmTeamId()
 * @method void setCmTeamId(string $cmTeamId)
 * @method string|null getDescription()
 * @method void setDescription(?string $description)
 * @method string|null getLicenseNumber()
 * @method void setLicenseNumber(?string $licenseNumber)
 * @method int|null getOcHrCityId()
 * @method void setOcHrCityId(?int $ocHrCityId)
 * @method int|null getOcHrAuthoritylovId()
 * @method void setOcHrAuthoritylovId(?int $ocHrAuthoritylovId)
 * @method int|null getGroupFolderId()
 * @method void setGroupFolderId(?int $groupFolderId)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Company extends Entity {
	protected string $gid = '';
	protected string $cmTeamId = '';
	protected ?string $description = null;
	protected ?string $licenseNumber = null;
	protected ?int $ocHrCityId = null;
	protected ?int $ocHrAuthoritylovId = null;
	protected ?int $groupFolderId = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('gid', 'string');
		$this->addType('cmTeamId', 'string');
		$this->addType('description', 'string');
		$this->addType('licenseNumber', 'string');
		$this->addType('ocHrCityId', 'integer');
		$this->addType('ocHrAuthoritylovId', 'integer');
		$this->addType('groupFolderId', 'integer');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
