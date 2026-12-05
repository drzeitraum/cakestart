<?php
declare(strict_types=1);

use CakeStart\Controller\Component\ActionComponent;

require getcwd() . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/src/Controller/Component/ActionComponent.php';

// Validate request data without a database connection.
$component = (new ReflectionClass(ActionComponent::class))->newInstanceWithoutConstructor();
$validate = new ReflectionMethod(ActionComponent::class, 'validateOrder');

$valid = [
    [[1], 0, [[1], 0]],
    [['3', '1', '2'], '0', [[3, 1, 2], 0]],
    [[3, '1'], '20', [[3, 1], 20]],
    [[1], '2147483647', [[1], 2147483647]],
];
foreach ($valid as [$sorts, $offset, $expected]) {
    if ($validate->invoke($component, $sorts, $offset) !== $expected) {
        throw new RuntimeException('Valid sort data rejected.');
    }
}

$invalid = [
    [[], 0], [null, 0], ['1,2', 0], [true, 0],
    [[2 => 1], 0], [['id' => 1], 0], [[1, '1'], 0],
    [[0], 0], [[-1], 0], [['-1'], 0], [[1.5], 0], [[true], 0],
    [[null], 0], [[[1]], 0], [['1e2'], 0], [['1.0'], 0],
    [[' 1'], 0], [['01'], 0], [['1 OR 1=1'], 0],
    [['999999999999999999999999'], 0],
    [[1], -1], [[1], '-1'], [[1], 'abc'], [[1], '1e2'],
    [[1], 0.5], [[1], false], [[1], []], [[1], null],
    [[1], '2147483648'], [[1, 2], '2147483647'],
];
foreach ($invalid as $i => [$sorts, $offset]) {
    if ($validate->invoke($component, $sorts, $offset) !== null) {
        throw new RuntimeException('Invalid sort data accepted: case ' . ($i + 1));
    }
}

echo 'Action priority validation smoke test passed (' . (count($valid) + count($invalid)) . " cases).\n";
