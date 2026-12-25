<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int|null getOcHrEmployeeId()
 * @method void setOcHrEmployeeId(?int $ocHrEmployeeId)
 * @method int|null getOcHrCompanyId()
 * @method void setOcHrCompanyId(?int $ocHrCompanyId)
 * @method string getType()
 * @method void setType(string $type)
 * @method string|null getDetails()
 * @method void setDetails(?string $details)
 * @method \DateTime|null getIssueDate()
 * @method void setIssueDate(?\DateTime $issueDate)
 * @method \DateTime|null getExpiryDate()
 * @method void setExpiryDate(?\DateTime $expiryDate)
 * @method string|null getRemarks()
 * @method void setRemarks(?string $remarks)
 * @method int|null getAttachmentId()
 * @method void setAttachmentId(?int $attachmentId)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Document extends Entity {
	protected ?int $ocHrEmployeeId = null;
	protected ?int $ocHrCompanyId = null;
	protected string $type = '';
	protected ?string $details = null;
	protected ?\DateTime $issueDate = null;
	protected ?\DateTime $expiryDate = null;
	protected ?string $remarks = null;
	protected ?int $attachmentId = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrEmployeeId', 'integer');
		$this->addType('ocHrCompanyId', 'integer');
		$this->addType('type', 'string');
		$this->addType('details', 'string');
		$this->addType('issueDate', 'date');
		$this->addType('expiryDate', 'date');
		$this->addType('remarks', 'string');
		$this->addType('attachmentId', 'integer');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
