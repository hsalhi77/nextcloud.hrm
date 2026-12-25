<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrEmployeeId()
 * @method void setOcHrEmployeeId(int $ocHrEmployeeId)
 * @method string|null getDestination()
 * @method void setDestination(?string $destination)
 * @method \DateTime|null getFromDate()
 * @method void setFromDate(?\DateTime $fromDate)
 * @method \DateTime|null getToDate()
 * @method void setToDate(?\DateTime $toDate)
 * @method float|null getNumberOfDays()
 * @method void setNumberOfDays(?float $numberOfDays)
 * @method string|null getTicket()
 * @method void setTicket(?string $ticket)
 * @method string|null getBtw()
 * @method void setBtw(?string $btw)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Leave extends Entity {
	protected int $ocHrEmployeeId = 0;
	protected ?string $destination = null;
	protected ?\DateTime $fromDate = null;
	protected ?\DateTime $toDate = null;
	protected ?float $numberOfDays = null;
	protected ?string $ticket = null;
	protected ?string $btw = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrEmployeeId', 'integer');
		$this->addType('destination', 'string');
		$this->addType('fromDate', 'date');
		$this->addType('toDate', 'date');
		$this->addType('numberOfDays', 'float');
		$this->addType('ticket', 'string');
		$this->addType('btw', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
