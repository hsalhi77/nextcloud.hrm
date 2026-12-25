<?php

declare(strict_types=1);

namespace OCA\Hrm\AppInfo;

use OCA\Hrm\Service\AppSetupService;
use OCA\Hrm\Service\PermissionService;
use OCA\Hrm\Setup\AppSetup;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'hrm';
	public const HR_ADMIN_GROUP = 'HRM Admin';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		// Services are auto-wired by Nextcloud; no manual registration required for v1.
	}

	public function boot(IBootContext $context): void {
		// No runtime hooks required for v1.
	}
}
