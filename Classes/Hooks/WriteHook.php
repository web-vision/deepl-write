<?php

declare(strict_types=1);

namespace WebVision\DeeplWrite\Hooks;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use WebVision\DeeplWrite\Domain\Enum\RephraseToneDeepL;
use WebVision\DeeplWrite\Domain\Enum\RephraseWritingStyleDeepL;
use WebVision\DeeplWrite\FieldType\FieldTypeRegistry;
use WebVision\DeeplWrite\Service\DeeplService;
use WebVision\DeeplWrite\Service\LanguageService;

#[Autoconfigure(public: true)]
final class WriteHook
{
    public function __construct(
        private readonly DeeplService $deeplService,
        private readonly LanguageService $languageService,
        private readonly SiteFinder $siteFinder,
    ) {
    }

    /**
     * @param string $id
     * @param mixed $value
     * @param int $pasteUpdate
     */
    public function processCmdmap(
        string $command,
        string $table,
        $id,
        $value,
        bool &$commandIsProcessed,
        DataHandler $dataHandler,
        $pasteUpdate
    ): void {
        if ($command !== 'deeplwrite') {
            return;
        }

        $recordId = $dataHandler->localize($table, (int)$id, $value);
        // localization went wrong
        if (!MathUtility::canBeInterpretedAsInteger($recordId)) {
            return;
        }

        $originalRecord = BackendUtility::getRecord($table, (int)$id);
        if ($originalRecord === null) {
            return;
        }
        $translatedRecord = BackendUtility::getRecord($table, (int)$recordId);
        if ($translatedRecord === null) {
            return;
        }

        $this->processRecordFieldsAndUpdate(
            $table,
            $translatedRecord,
            $originalRecord,
            $value
        );

        $commandIsProcessed = true;
    }

    /**
     * @param array<string, mixed> $translatedRecord
     * @param array<string, mixed> $originalRecord
     */
    private function processRecordFieldsAndUpdate(string $table, array $translatedRecord, array $originalRecord, int|string $languageId): void
    {
        $pid = ($table === 'pages') ? $originalRecord['uid'] : $originalRecord['pid'];
        $site = $this->siteFinder->getSiteByPageId($pid);
        $updateFields = [];

        $language = $this->languageService->getTargetLanguageForRephrasing($site, (int)$languageId);
        if ($language === null) {
            return;
        }

        $tca = $GLOBALS['TCA'][$table]['columns'];

        $detectedType = null;
        $typeField = $GLOBALS['TCA'][$table]['ctrl']['type'] ?? null;
        if ($typeField !== null) {
            $detectedType = $translatedRecord[$typeField] ?? null;
        }

        foreach ($translatedRecord as $field => $value) {
            if (!isset($tca[$field])) {
                continue;
            }
            if (($tca[$field]['l10n_mode'] ?? '') !== 'prefixLangTitle') {
                continue;
            }
            if ($value === null) {
                continue;
            }

            $processingClass = FieldTypeRegistry::getFieldProcessingTypeByRenderType(
                $tca[$field]['config'],
                $table,
                $field,
                (string)$detectedType
            );
            $processValues = $processingClass->getTextForProcessing($value);

            $rephrasedText = [];
            foreach ($processValues as $key => $text) {
                // @todo: this is a complete mess, should load configuration before and not here
                $rephrasedText[$key] = $this->deeplService->rephraseText(
                    $text,
                    $language,
                    RephraseWritingStyleDeepL::tryFrom($site->getLanguageById((int)$languageId)->toArray()['deeplWriteWritingStyle'] ?? ''),
                    RephraseToneDeepL::tryFrom($site->getLanguageById((int)$languageId)->toArray()['deeplWriteTone'] ?? ''),
                );
            }

            $rephrasedValue = $processingClass->getValueForDatabase($rephrasedText);

            $updateFields[$field] = $rephrasedValue;
        }

        if ($updateFields !== []) {
            $data = [
                $table => [
                    $translatedRecord['uid'] => $updateFields,
                ],
            ];

            $internalDataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $internalDataHandler->start($data, []);
            $internalDataHandler->process_datamap();
            if ($internalDataHandler->errorLog !== []) {
                // @todo handle errors while translation update
            }
        }
    }
}
