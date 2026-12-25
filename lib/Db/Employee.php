<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrCompaniesId()
 * @method void setOcHrCompaniesId(int $ocHrCompaniesId)
 * @method int|null getOcHrCountryId()
 * @method void setOcHrCountryId(?int $ocHrCountryId)
 * @method string|null getCreatedBy()
 * @method void setCreatedBy(?string $createdBy)
 * @method string|null getUid()
 * @method void setUid(?string $uid)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method string|null getPosition()
 * @method void setPosition(?string $position)
 * @method int|null getDepartmentId()
 * @method void setDepartmentId(?int $departmentId)
 * @method \DateTime|null getInductionDate()
 * @method void setInductionDate(?\DateTime $inductionDate)
 * @method \DateTime|null getBirthdate()
 * @method void setBirthdate(?\DateTime $birthdate)
 * @method string|null getGender()
 * @method void setGender(?string $gender)
 * @method string|null getCivilStatus()
 * @method void setCivilStatus(?string $civilStatus)
 * @method string|null getReligion()
 * @method void setReligion(?string $religion)
 * @method string|null getMotherLanguage()
 * @method void setMotherLanguage(?string $motherLanguage)
 * @method string|null getOtherLanguage()
 * @method void setOtherLanguage(?string $otherLanguage)
 * @method string|null getLocalAddress()
 * @method void setLocalAddress(?string $localAddress)
 * @method string|null getContactNo()
 * @method void setContactNo(?string $contactNo)
 * @method string|null getHomeTownAddress()
 * @method void setHomeTownAddress(?string $homeTownAddress)
 * @method string|null getAccommodation()
 * @method void setAccommodation(?string $accommodation)
 * @method string|null getTicket()
 * @method void setTicket(?string $ticket)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Employee extends Entity {
	protected int $ocHrCompaniesId = 0;
	protected ?int $ocHrCountryId = null;
	protected ?string $createdBy = null;
	protected ?string $uid = null;
	protected string $title = '';
	protected ?string $position = null;
	protected ?int $departmentId = null;
	protected ?\DateTime $inductionDate = null;
	protected ?\DateTime $birthdate = null;
	protected ?string $gender = null;
	protected ?string $civilStatus = null;
	protected ?string $religion = null;
	protected ?string $motherLanguage = null;
	protected ?string $otherLanguage = null;
	protected ?string $localAddress = null;
	protected ?string $contactNo = null;
	protected ?string $homeTownAddress = null;
	protected ?string $accommodation = null;
	protected ?string $ticket = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrCompaniesId', 'integer');
		$this->addType('ocHrCountryId', 'integer');
		$this->addType('createdBy', 'string');
		$this->addType('uid', 'string');
		$this->addType('title', 'string');
		$this->addType('position', 'string');
		$this->addType('departmentId', 'integer');
		$this->addType('inductionDate', 'date');
		$this->addType('birthdate', 'date');
		$this->addType('gender', 'string');
		$this->addType('civilStatus', 'string');
		$this->addType('religion', 'string');
		$this->addType('motherLanguage', 'string');
		$this->addType('otherLanguage', 'string');
		$this->addType('localAddress', 'string');
		$this->addType('contactNo', 'string');
		$this->addType('homeTownAddress', 'string');
		$this->addType('accommodation', 'string');
		$this->addType('ticket', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
