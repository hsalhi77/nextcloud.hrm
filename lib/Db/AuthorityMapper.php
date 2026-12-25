<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Authority>
 */
class AuthorityMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_authoritylov', Authority::class);
	}

	public function find(int $id): Authority {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_authoritylov')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_authoritylov')
			->orderBy('title', 'ASC');
		return $this->findEntities($qb);
	}

	public function findByCity(int $cityId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_authoritylov')
			->where($qb->expr()->eq('oc_hr_city_id', $qb->createNamedParameter($cityId, IQueryBuilder::PARAM_INT)))
			->orderBy('title', 'ASC');
		return $this->findEntities($qb);
	}

	public function findAllActive(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_authoritylov')
			->where($qb->expr()->eq('isactive', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)))
			->orderBy('title', 'ASC');
		return $this->findEntities($qb);
	}
}
