<?php

declare(strict_types=1);

namespace OCA\Hrm\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * @extends QBMapper<Country>
 */
class CountryMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'hr_country', Country::class);
	}

	public function find(int $id): Country {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_country')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		return $this->findEntity($qb);
	}

	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_country')
			->orderBy('name', 'ASC');
		return $this->findEntities($qb);
	}

	public function findAllActive(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('hr_country')
			->where($qb->expr()->eq('isactive', $qb->createNamedParameter(true, IQueryBuilder::PARAM_BOOL)))
			->orderBy('name', 'ASC');
		return $this->findEntities($qb);
	}
}
