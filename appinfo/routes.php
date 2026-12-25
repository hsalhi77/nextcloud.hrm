<?php
return [
	'routes' => [
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],

		['name' => 'company#getAll', 'url' => '/company/getall', 'verb' => 'POST'],
		['name' => 'company#show', 'url' => '/company/show', 'verb' => 'POST'],
		['name' => 'company#create', 'url' => '/company/create', 'verb' => 'POST'],
		['name' => 'company#update', 'url' => '/company/update', 'verb' => 'POST'],
		['name' => 'company#delete', 'url' => '/company/delete', 'verb' => 'POST'],

		['name' => 'city#getAll', 'url' => '/city/getall', 'verb' => 'POST'],
		['name' => 'city#show', 'url' => '/city/show', 'verb' => 'POST'],
		['name' => 'city#create', 'url' => '/city/create', 'verb' => 'POST'],
		['name' => 'city#update', 'url' => '/city/update', 'verb' => 'POST'],
		['name' => 'city#delete', 'url' => '/city/delete', 'verb' => 'POST'],

		['name' => 'country#getAll', 'url' => '/country/getall', 'verb' => 'POST'],
		['name' => 'country#show', 'url' => '/country/show', 'verb' => 'POST'],
		['name' => 'country#create', 'url' => '/country/create', 'verb' => 'POST'],
		['name' => 'country#update', 'url' => '/country/update', 'verb' => 'POST'],
		['name' => 'country#populate', 'url' => '/country/populate', 'verb' => 'POST'],
		['name' => 'country#delete', 'url' => '/country/delete', 'verb' => 'POST'],

		['name' => 'authority#getAll', 'url' => '/authority/getall', 'verb' => 'POST'],
		['name' => 'authority#show', 'url' => '/authority/show', 'verb' => 'POST'],
		['name' => 'authority#create', 'url' => '/authority/create', 'verb' => 'POST'],
		['name' => 'authority#update', 'url' => '/authority/update', 'verb' => 'POST'],
		['name' => 'authority#delete', 'url' => '/authority/delete', 'verb' => 'POST'],
		['name' => 'authority#getByCity', 'url' => '/authority/getByCity', 'verb' => 'POST'],

		['name' => 'department#getAll', 'url' => '/department/getall', 'verb' => 'POST'],
		['name' => 'department#show', 'url' => '/department/show', 'verb' => 'POST'],
		['name' => 'department#create', 'url' => '/department/create', 'verb' => 'POST'],
		['name' => 'department#update', 'url' => '/department/update', 'verb' => 'POST'],
		['name' => 'department#delete', 'url' => '/department/delete', 'verb' => 'POST'],

		['name' => 'employee#getAll', 'url' => '/employee/getall', 'verb' => 'POST'],
		['name' => 'employee#show', 'url' => '/employee/show', 'verb' => 'POST'],
		['name' => 'employee#create', 'url' => '/employee/create', 'verb' => 'POST'],
		['name' => 'employee#update', 'url' => '/employee/update', 'verb' => 'POST'],
		['name' => 'employee#delete', 'url' => '/employee/delete', 'verb' => 'POST'],

		['name' => 'document#getAll', 'url' => '/document/getall', 'verb' => 'POST'],
		['name' => 'document#show', 'url' => '/document/show', 'verb' => 'POST'],
		['name' => 'document#create', 'url' => '/document/create', 'verb' => 'POST'],
		['name' => 'document#update', 'url' => '/document/update', 'verb' => 'POST'],
		['name' => 'document#delete', 'url' => '/document/delete', 'verb' => 'POST'],

		['name' => 'leave#getAll', 'url' => '/leave/getall', 'verb' => 'POST'],
		['name' => 'leave#show', 'url' => '/leave/show', 'verb' => 'POST'],
		['name' => 'leave#create', 'url' => '/leave/create', 'verb' => 'POST'],
		['name' => 'leave#update', 'url' => '/leave/update', 'verb' => 'POST'],
		['name' => 'leave#delete', 'url' => '/leave/delete', 'verb' => 'POST'],

		['name' => 'transfer#getAll', 'url' => '/transfer/getall', 'verb' => 'POST'],
		['name' => 'transfer#show', 'url' => '/transfer/show', 'verb' => 'POST'],
		['name' => 'transfer#create', 'url' => '/transfer/create', 'verb' => 'POST'],
		['name' => 'transfer#update', 'url' => '/transfer/update', 'verb' => 'POST'],
		['name' => 'transfer#delete', 'url' => '/transfer/delete', 'verb' => 'POST'],

		['name' => 'salary#getAll', 'url' => '/salary/getall', 'verb' => 'POST'],
		['name' => 'salary#show', 'url' => '/salary/show', 'verb' => 'POST'],
		['name' => 'salary#create', 'url' => '/salary/create', 'verb' => 'POST'],
		['name' => 'salary#update', 'url' => '/salary/update', 'verb' => 'POST'],
		['name' => 'salary#delete', 'url' => '/salary/delete', 'verb' => 'POST'],

		['name' => 'attachment#list', 'url' => '/attachment/list', 'verb' => 'POST'],
		['name' => 'attachment#upload', 'url' => '/attachment/upload', 'verb' => 'POST'],
		['name' => 'attachment#delete', 'url' => '/attachment/delete', 'verb' => 'POST'],
		['name' => 'attachment#file', 'url' => '/attachment/{id}/file', 'verb' => 'GET'],
	],
];
