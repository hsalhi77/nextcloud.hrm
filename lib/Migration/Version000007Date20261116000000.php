<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Replace hr_companies.city (varchar) with oc_hr_city_id FK to hr_city.
 *
 * Step 1 (this migration): add the FK column and copy values.
 * Step 2 (Version000008): drop the old city column.
 */
class Version000007Date20261116000000 extends SimpleMigrationStep {

	public function __construct(
		private IDBConnection $connection,
	) {
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_companies')) {
			$table = $schema->getTable('hr_companies');

			if (!$table->hasColumn('oc_hr_city_id')) {
				$table->addColumn('oc_hr_city_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);

				if ($schema->hasTable('hr_city')) {
					$table->addForeignKeyConstraint(
						$schema->getTable('hr_city'),
						['oc_hr_city_id'],
						['id'],
						[],
						'hr_companies_city_fk'
					);
				}
			}
		}

		return $schema;
	}

	public function postSchemaChange(IOutput $output, \Closure $schemaClosure, array $options): void {
		// Copy city titles into the new FK column where a matching city exists.
		// On fresh installs the legacy `city` column never existed — skip.
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if (!$schema->hasTable('hr_companies') || !$schema->getTable('hr_companies')->hasColumn('city')) {
			return;
		}

		$this->connection->executeStatement(
			'UPDATE `*PREFIX*hr_companies` c
			JOIN `*PREFIX*hr_city` ct ON c.`city` = ct.`title`
			SET c.`oc_hr_city_id` = ct.`id`
			WHERE c.`oc_hr_city_id` IS NULL'
		);
	}
}
