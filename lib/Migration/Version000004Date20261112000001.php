<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Add audit/soft-delete columns to LOV tables.
 */
class Version000004Date20261112000001 extends SimpleMigrationStep {

	private const TABLES = ['hr_city', 'hr_authoritylov', 'hr_country'];

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		foreach (self::TABLES as $tableName) {
			if (!$schema->hasTable($tableName)) {
				continue;
			}

			$table = $schema->getTable($tableName);

			if (!$table->hasColumn('created')) {
				$table->addColumn('created', Types::DATETIME, ['notnull' => false]);
			}

			if (!$table->hasColumn('updated')) {
				$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			}

			if (!$table->hasColumn('deleted')) {
				$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			}
		}

		return $schema;
	}
}
