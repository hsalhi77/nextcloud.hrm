<?php
/**
 * @copyright Copyright (c) 2026
 * @license AGPL-3.0-or-later
 */

style('hrm', 'hrm');
// Cache-buster: browsers must fetch the fresh bundle after each build
$jsFile = \OC::$server->get(\OCP\IURLGenerator::class)->linkTo('hrm', 'js/hrm.js');
$jsPath = __DIR__ . '/../js/hrm.js';
$mtime = is_file($jsPath) ? filemtime($jsPath) : '1';
emit_script_tag($jsFile . '?v=' . $mtime);
?>
<div id="app"></div>
