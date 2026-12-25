<?php

declare(strict_types=1);

namespace OCA\Hrm\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Initial HRM schema migration.
 */
class Version000001Date20261110000000 extends SimpleMigrationStep {

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		// --- LOV tables ---

		if (!$schema->hasTable('hr_country')) {
			$table = $schema->createTable('hr_country');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('name', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
		}

		if (!$schema->hasTable('hr_city')) {
			$table = $schema->createTable('hr_city');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_country_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('title', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('title_ar', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addForeignKeyConstraint($schema->getTable('hr_country'), ['oc_hr_country_id'], ['id'], [], 'hr_city_country_fk');
		}

		if (!$schema->hasTable('hr_authoritylov')) {
			$table = $schema->createTable('hr_authoritylov');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_city_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('title', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('title_ar', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('type', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addForeignKeyConstraint($schema->getTable('hr_city'), ['oc_hr_city_id'], ['id'], [], 'hr_auth_city_fk');
		}

		// --- Company & department tables ---

		if (!$schema->hasTable('hr_companies')) {
			$table = $schema->createTable('hr_companies');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('gid', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('cm_team_id', Types::STRING, ['length' => 31, 'notnull' => true]);
			$table->addColumn('description', Types::TEXT, ['notnull' => false]);
			$table->addColumn('group_folder_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['cm_team_id'], 'hr_companies_team_idx');
			$table->addForeignKeyConstraint($schema->getTable('circles_circle'), ['cm_team_id'], ['unique_id'], [], 'hr_companies_circle_fk');
		}

		if (!$schema->hasTable('hr_departments')) {
			$table = $schema->createTable('hr_departments');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_companies_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('title', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_companies_id'], 'hr_dept_company_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_companies'), ['oc_hr_companies_id'], ['id'], [], 'hr_dept_company_fk');
		}

		// --- Employee & sub-entity tables ---

		if (!$schema->hasTable('hr_employee')) {
			$table = $schema->createTable('hr_employee');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_companies_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_country_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('created_by', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('uid', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('title', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('position', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('department_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('induction_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('birthdate', Types::DATE, ['notnull' => false]);
			$table->addColumn('gender', Types::STRING, ['length' => 16, 'notnull' => false]);
			$table->addColumn('civil_status', Types::STRING, ['length' => 16, 'notnull' => false]);
			$table->addColumn('religion', Types::STRING, ['length' => 32, 'notnull' => false]);
			$table->addColumn('mother_language', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('other_language', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('local_address', Types::TEXT, ['notnull' => false]);
			$table->addColumn('contact_no', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('home_town_address', Types::TEXT, ['notnull' => false]);
			$table->addColumn('accommodation', Types::STRING, ['length' => 32, 'notnull' => false]);
			$table->addColumn('ticket', Types::STRING, ['length' => 16, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_companies_id'], 'hr_emp_company_idx');
			$table->addIndex(['oc_hr_country_id'], 'hr_emp_country_idx');
			$table->addIndex(['department_id'], 'hr_emp_dept_idx');
			$table->addIndex(['uid'], 'hr_emp_uid_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_companies'), ['oc_hr_companies_id'], ['id'], [], 'hr_emp_company_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_country'), ['oc_hr_country_id'], ['id'], [], 'hr_emp_country_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_departments'), ['department_id'], ['id'], [], 'hr_emp_dept_fk');
			$table->addForeignKeyConstraint($schema->getTable('users'), ['created_by'], ['uid'], [], 'hr_emp_created_by_fk');
			$table->addForeignKeyConstraint($schema->getTable('users'), ['uid'], ['uid'], [], 'hr_emp_uid_fk');
		}

		if (!$schema->hasTable('hr_attachment')) {
			$table = $schema->createTable('hr_attachment');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('object_type', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('object_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('tag', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('file_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('file_path', Types::STRING, ['length' => 2000, 'notnull' => false]);
			$table->addColumn('file_name', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('mime_type', Types::STRING, ['length' => 128, 'notnull' => false]);
			$table->addColumn('size', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('created_by', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['object_type', 'object_id'], 'hr_attachment_object_idx');
			$table->addForeignKeyConstraint($schema->getTable('users'), ['created_by'], ['uid'], [], 'hr_attachment_created_by_fk');
		}

		if (!$schema->hasTable('hr_document')) {
			$table = $schema->createTable('hr_document');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_employee_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('oc_hr_company_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('type', Types::STRING, ['length' => 32, 'notnull' => true]);
			$table->addColumn('details', Types::TEXT, ['notnull' => false]);
			$table->addColumn('issue_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('expiry_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('remarks', Types::TEXT, ['notnull' => false]);
			$table->addColumn('attachment_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_employee_id'], 'hr_doc_employee_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_employee'), ['oc_hr_employee_id'], ['id'], [], 'hr_doc_employee_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_companies'), ['oc_hr_company_id'], ['id'], [], 'hr_doc_company_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_attachment'), ['attachment_id'], ['id'], [], 'hr_doc_attachment_fk');
		}

		if (!$schema->hasTable('hr_leave')) {
			$table = $schema->createTable('hr_leave');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_employee_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('destination', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('from_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('to_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('number_of_days', Types::FLOAT, ['notnull' => false]);
			$table->addColumn('ticket', Types::STRING, ['length' => 16, 'notnull' => false]);
			$table->addColumn('btw', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_employee_id'], 'hr_leave_employee_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_employee'), ['oc_hr_employee_id'], ['id'], [], 'hr_leave_employee_fk');
		}

		if (!$schema->hasTable('hr_transfers')) {
			$table = $schema->createTable('hr_transfers');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_employee_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('from_hr_departments_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('to_hr_departments_id', Types::INTEGER, ['notnull' => false, 'unsigned' => true]);
			$table->addColumn('designation', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('effective_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('leave_salary', Types::BOOLEAN, ['notnull' => true, 'default' => false]);
			$table->addColumn('amount', Types::DECIMAL, ['precision' => 15, 'scale' => 2, 'notnull' => false]);
			$table->addColumn('due_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_employee_id'], 'hr_trans_employee_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_employee'), ['oc_hr_employee_id'], ['id'], [], 'hr_trans_employee_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_departments'), ['from_hr_departments_id'], ['id'], [], 'hr_trans_from_dept_fk');
			$table->addForeignKeyConstraint($schema->getTable('hr_departments'), ['to_hr_departments_id'], ['id'], [], 'hr_trans_to_dept_fk');
		}

		if (!$schema->hasTable('hr_salary')) {
			$table = $schema->createTable('hr_salary');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('oc_hr_employee_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('type', Types::STRING, ['length' => 32, 'notnull' => true]);
			$table->addColumn('specific', Types::STRING, ['length' => 255, 'notnull' => false]);
			$table->addColumn('amount', Types::DECIMAL, ['precision' => 15, 'scale' => 2, 'notnull' => false]);
			$table->addColumn('effective_date', Types::DATE, ['notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['oc_hr_employee_id'], 'hr_salary_employee_idx');
			$table->addForeignKeyConstraint($schema->getTable('hr_employee'), ['oc_hr_employee_id'], ['id'], [], 'hr_salary_employee_fk');
		}

		if (!$schema->hasTable('hr_acl')) {
			$table = $schema->createTable('hr_acl');
			$table->addColumn('id', Types::INTEGER, ['autoincrement' => true, 'notnull' => true, 'unsigned' => true]);
			$table->addColumn('object_type', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('object_id', Types::INTEGER, ['notnull' => true, 'unsigned' => true]);
			$table->addColumn('permission_type', Types::STRING, ['length' => 64, 'notnull' => true]);
			$table->addColumn('permission_actor', Types::STRING, ['length' => 255, 'notnull' => true]);
			$table->addColumn('permission_mask', Types::STRING, ['length' => 64, 'notnull' => false]);
			$table->addColumn('created', Types::DATETIME, ['notnull' => true]);
			$table->addColumn('updated', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('deleted', Types::DATETIME, ['notnull' => false]);
			$table->addColumn('isactive', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['object_type', 'object_id'], 'hr_acl_object_idx');
		}

		return $schema;
	}
}
