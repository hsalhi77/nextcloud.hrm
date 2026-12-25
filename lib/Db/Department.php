<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getOcHrCompaniesId()
 * @method void setOcHrCompaniesId(int $ocHrCompaniesId)
 * @method string getTitle()
 * @method void setTitle(string $title)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Department extends Entity {
	protected int $ocHrCompaniesId = 0;
	protected string $title = '';
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('ocHrCompaniesId', 'integer');
		$this->addType('title', 'string');
		$this->addType('isactive', 'boolean');
	}
}
