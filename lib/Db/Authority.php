<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrCityId()
 * @method void setOcHrCityId(int $ocHrCityId)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method string|null getTitleAr()
 * @method void setTitleAr(?string $titleAr)
 * @method string|null getType()
 * @method void setType(?string $type)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Authority extends Entity {
	protected int $ocHrCityId = 0;
	protected string $title = '';
	protected ?string $titleAr = null;
	protected ?string $type = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrCityId', 'integer');
		$this->addType('title', 'string');
		$this->addType('titleAr', 'string');
		$this->addType('type', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
