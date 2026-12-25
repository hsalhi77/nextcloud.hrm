<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Allow documents to belong to a company as well as an employee:
 * - hr_document.oc_hr_employee_id becomes nullable
 * - new nullable hr_document.oc_hr_company_id FK -> hr_companies
 */
class Version000010Date20261119000000 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if ($schema->hasTable('hr_document')) {
			$table = $schema->getTable('hr_document');

			if ($table->hasColumn('oc_hr_employee_id')) {
				$table->getColumn('oc_hr_employee_id')->setNotnull(false);
			}

			if (!$table->hasColumn('oc_hr_company_id')) {
				$table->addColumn('oc_hr_company_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);

				if ($schema->hasTable('hr_companies')) {
					$table->addForeignKeyConstraint(
						$schema->getTable('hr_companies'),
						['oc_hr_company_id'],
						['id'],
						[],
						'hr_doc_company_fk'
					);
				}
			}
		}

		return $schema;
	}
}
