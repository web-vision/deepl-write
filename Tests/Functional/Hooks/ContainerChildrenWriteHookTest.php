<?php

declare(strict_types=1);

namespace WebVision\DeeplWrite\Tests\Functional\Hooks;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WebVision\DeeplWrite\Tests\Functional\Helper\AbstractDeepLTestCase;

final class ContainerChildrenWriteHookTest extends AbstractDeepLTestCase
{
    protected array $testExtensionsToLoad = [
        'b13/container',
        'web-vision/deeplcom-deepl-php',
        'web-vision/deepl-base',
        'web-vision/deepl-write',
        __DIR__ . '/../Fixtures/Extensions/test_container',
    ];

    protected array $configurationToUseInTestInstance = [
        'EXTENSIONS' => [
            'deepl_write' => [
                'apiKey' => 'mock_server',
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/page_with_nested_container.csv');
        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
        $this->get(SiteWriter::class)->write('main', [
            'rootPageId' => 1,
            'base' => '/',
            'languages' => [
                [
                    'languageId' => 0,
                    'title' => 'English',
                    'base' => '/',
                    'locale' => 'en_US.UTF-8',
                ],
                [
                    'languageId' => 1,
                    'title' => 'Deutsch (Einfache Sprache)',
                    'base' => '/de-simple/',
                    'locale' => 'de_DE.UTF-8',
                    'deeplWriteLanguage' => 'DE',
                    'deeplWriteWritingStyle' => 'simple',
                ],
            ],
        ]);
    }

    #[Test]
    public function deeplWriteOnContainerLocalizesChildrenAndNestedContainers(): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], [
            'tt_content' => [
                1 => [
                    'deeplwrite' => 1,
                ],
            ],
        ]);
        $dataHandler->process_cmdmap();

        static::assertSame([], $dataHandler->errorLog);
        $this->assertCSVDataSet(__DIR__ . '/Fixtures/Result/nested_container_localized.csv');
    }
}
