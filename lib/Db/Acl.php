<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method string getObjectType()
 * @method void setObjectType(string $objectType)
 * @method int getObjectId()
 * @method void setObjectId(int $objectId)
 * @method string getPermissionType()
 * @method void setPermissionType(string $permissionType)
 * @method string getPermissionActor()
 * @method void setPermissionActor(string $permissionActor)
 * @method string|null getPermissionMask()
 * @method void setPermissionMask(?string $permissionMask)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Acl extends Entity {
	protected string $objectType = '';
	protected int $objectId = 0;
	protected string $permissionType = '';
	protected string $permissionActor = '';
	protected ?string $permissionMask = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('objectType', 'string');
		$this->addType('objectId', 'integer');
		$this->addType('permissionType', 'string');
		$this->addType('permissionActor', 'string');
		$this->addType('permissionMask', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
