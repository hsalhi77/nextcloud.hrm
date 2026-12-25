<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrEmployeeId()
 * @method void setOcHrEmployeeId(int $ocHrEmployeeId)
 * @method string getType()
 * @method void setType(string $type)
 * @method string|null getSpecific()
 * @method void setSpecific(?string $specific)
 * @method string|null getAmount()
 * @method void setAmount(?string $amount)
 * @method \DateTime|null getEffectiveDate()
 * @method void setEffectiveDate(?\DateTime $effectiveDate)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Salary extends Entity {
	protected int $ocHrEmployeeId = 0;
	protected string $type = '';
	protected ?string $specific = null;
	protected ?string $amount = null;
	protected ?\DateTime $effectiveDate = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrEmployeeId', 'integer');
		$this->addType('type', 'string');
		$this->addType('specific', 'string');
		$this->addType('amount', 'decimal');
		$this->addType('effectiveDate', 'date');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
