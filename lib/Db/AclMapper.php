<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Acl>
 */
class AclMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_acl', Acl::class);
	}

	public function find(int $id): Acl {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_acl')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_acl')
			->orderBy('created', 'DESC');
		return $this->findEntities($qb);
	}

	public function findByObject(string $type, int $id): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_acl')
			->where($qb->expr()->eq('object_type', $qb->createNamedParameter($type, IQueryBuilder::PARAM_STR)))
			->andWhere($qb->expr()->eq('object_id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntities($qb);
	}
}
