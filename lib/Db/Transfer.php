<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrEmployeeId()
 * @method void setOcHrEmployeeId(int $ocHrEmployeeId)
 * @method int|null getFromHrDepartmentsId()
 * @method void setFromHrDepartmentsId(?int $fromHrDepartmentsId)
 * @method int|null getToHrDepartmentsId()
 * @method void setToHrDepartmentsId(?int $toHrDepartmentsId)
 * @method string|null getDesignation()
 * @method void setDesignation(?string $designation)
 * @method \DateTime|null getEffectiveDate()
 * @method void setEffectiveDate(?\DateTime $effectiveDate)
 * @method bool getLeaveSalary()
 * @method void setLeaveSalary(bool $leaveSalary)
 * @method string|null getAmount()
 * @method void setAmount(?string $amount)
 * @method \DateTime|null getDueDate()
 * @method void setDueDate(?\DateTime $dueDate)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Transfer extends Entity {
	protected int $ocHrEmployeeId = 0;
	protected ?int $fromHrDepartmentsId = null;
	protected ?int $toHrDepartmentsId = null;
	protected ?string $designation = null;
	protected ?\DateTime $effectiveDate = null;
	protected bool $leaveSalary = false;
	protected ?string $amount = null;
	protected ?\DateTime $dueDate = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrEmployeeId', 'integer');
		$this->addType('fromHrDepartmentsId', 'integer');
		$this->addType('toHrDepartmentsId', 'integer');
		$this->addType('designation', 'string');
		$this->addType('effectiveDate', 'date');
		$this->addType('leaveSalary', 'boolean');
		$this->addType('amount', 'decimal');
		$this->addType('dueDate', 'date');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
