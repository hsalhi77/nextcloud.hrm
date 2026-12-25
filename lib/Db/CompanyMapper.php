<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Company>
 */
class CompanyMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_companies', Company::class);
	}

	public function find(int $id): Company {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_companies')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_companies')
			->orderBy('gid', 'ASC');
		return $this->findEntities($qb);
	}

	public function findAllActive(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_companies')
			->where($qb->expr()->eq('isactive', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)))
			->andWhere($qb->expr()->isNull('deleted'))
			->orderBy('gid', 'ASC');
		return $this->findEntities($qb);
	}

	public function findByGid(string $gid): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_companies')
			->where($qb->expr()->eq('gid', $qb->createNamedParameter($gid, IQueryBuilder::PARAM_STR)));
		return $this->findEntities($qb);
	}

	public function findByCircleId(string $circleId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_companies')
			->where($qb->expr()->eq('cm_team_id', $qb->createNamedParameter($circleId, IQueryBuilder::PARAM_STR)));
		return $this->findEntities($qb);
	}
}
