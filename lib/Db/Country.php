<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method string getName()
 * @method void setName(string $name)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Country extends Entity {
	protected string $name = '';
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('name', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
