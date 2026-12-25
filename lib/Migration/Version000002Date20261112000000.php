<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Add license, city and authority fields to oc_hr_companies.
 */
class Version000002Date20261112000000 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_companies')) {
			$table = $schema->getTable('hr_companies');

			if (!$table->hasColumn('license_number')) {
				$table->addColumn('license_number', Types::STRING, ['length' => 100, 'notnull' => false]);
			}

			if (!$table->hasColumn('oc_hr_city_id')) {
				$table->addColumn('oc_hr_city_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
				$table->addForeignKeyConstraint(
					$schema->getTable('hr_city'),
					['oc_hr_city_id'],
					['id'],
					[],
					'hr_companies_city_fk'
				);
			}

			if (!$table->hasColumn('oc_hr_authoritylov_id')) {
				$table->addColumn('oc_hr_authoritylov_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
				$table->addForeignKeyConstraint(
					$schema->getTable('hr_authoritylov'),
					['oc_hr_authoritylov_id'],
					['id'],
					[],
					'hr_companies_authority_fk'
				);
			}
		}

		return $schema;
	}
}
