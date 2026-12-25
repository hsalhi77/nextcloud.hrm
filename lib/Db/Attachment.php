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
 * @method string|null getTag()
 * @method void setTag(?string $tag)
 * @method int|null getFileId()
 * @method void setFileId(?int $fileId)
 * @method string|null getFilePath()
 * @method void setFilePath(?string $filePath)
 * @method string|null getFileName()
 * @method void setFileName(?string $fileName)
 * @method string|null getMimeType()
 * @method void setMimeType(?string $mimeType)
 * @method int|null getSize()
 * @method void setSize(?int $size)
 * @method string|null getCreatedBy()
 * @method void setCreatedBy(?string $createdBy)
 * @method \DateTime|null getCreated()
 * @method void setCreated(\DateTime $created)
 * @method \DateTime|null getUpdated()
 * @method void setUpdated(?\DateTime $updated)
 * @method \DateTime|null getDeleted()
 * @method void setDeleted(?\DateTime $deleted)
 * @method bool getIsactive()
 * @method void setIsactive(bool $isactive)
 */
class Attachment extends Entity {
	protected string $objectType = '';
	protected int $objectId = 0;
	protected ?string $tag = null;
	protected ?int $fileId = null;
	protected ?string $filePath = null;
	protected ?string $fileName = null;
	protected ?string $mimeType = null;
	protected ?int $size = null;
	protected ?string $createdBy = null;
	protected ?\DateTime $created = null;
	protected ?\DateTime $updated = null;
	protected ?\DateTime $deleted = null;
	protected bool $isactive = true;

	public function __construct() {
		$this->addType('objectType', 'string');
		$this->addType('objectId', 'integer');
		$this->addType('tag', 'string');
		$this->addType('fileId', 'integer');
		$this->addType('filePath', 'string');
		$this->addType('fileName', 'string');
		$this->addType('mimeType', 'string');
		$this->addType('size', 'integer');
		$this->addType('createdBy', 'string');
		$this->addType('created', 'datetime');
		$this->addType('updated', 'datetime');
		$this->addType('deleted', 'datetime');
		$this->addType('isactive', 'boolean');
		$this->setCreated(new \DateTime());
	}
}
