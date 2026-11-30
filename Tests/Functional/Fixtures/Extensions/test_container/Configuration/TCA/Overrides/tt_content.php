<?php

declare(strict_types=1);

use B13\Container\Tca\ContainerConfiguration;
use B13\Container\Tca\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') or die();

(static function (): void {
    GeneralUtility::makeInstance(Registry::class)->configureContainer(
        new ContainerConfiguration(
            'test_container_2cols',
            'Two columns',
            'Container with two columns',
            [
                [
                    [
                        'name' => 'left',
                        'colPos' => 200,
                    ],
                    [
                        'name' => 'right',
                        'colPos' => 201,
                    ],
                ],
            ]
        )
    );
})();
