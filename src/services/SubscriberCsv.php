<?php

namespace local\newsletterplugin\services;

use Craft;
use local\newsletterplugin\errors\ImportException;
use local\newsletterplugin\models\ImportResult;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\Plugin;
use yii\base\Component;

/**
 * Turns subscribers into the rows of a CSV file, and the rows of a file into subscribers.
 * For an export, Craft itself writes the file.
 */
class SubscriberCsv extends Component
{
    /** Each row is saved while the person waits, so a bigger file could run into the server's time limit. */
    public const MAX_IMPORT_ROWS = 2000;

    /** The details an import reads. The names of their columns are the labels in Subscriber. */
    private const IMPORT_ATTRIBUTES = ['email', 'firstName', 'lastName', 'phone', 'status'];

    /**
     * The first row of the file, in the same order as the values in getRows().
     *
     * @return string[]
     */
    public function getHeadings(): array
    {
        return [
            Craft::t('newsletter-plugin', 'Email'),
            Craft::t('newsletter-plugin', 'First name'),
            Craft::t('newsletter-plugin', 'Last name'),
            Craft::t('newsletter-plugin', 'Phone'),
            Craft::t('newsletter-plugin', 'Status'),
            Craft::t('newsletter-plugin', 'Lists'),
            Craft::t('newsletter-plugin', 'Added'),
        ];
    }

    /**
     * One row for every subscriber that matches the filter, newest first.
     *
     * @return array<int, string[]>
     */
    public function getRows(SubscriberFilter $filter): array
    {
        $plugin = Plugin::getInstance();
        $listNames = $plugin->getLists()->getListNamesBySubscriber();

        return array_map(fn(Subscriber $subscriber) => [
            $subscriber->email,
            // Craft would write null as the word "null".
            $subscriber->firstName ?? '',
            $subscriber->lastName ?? '',
            $subscriber->phone ?? '',
            // The saved value, not its translated name, so it is the same in every language.
            $subscriber->status,
            implode(', ', $listNames[$subscriber->id] ?? []),
            $subscriber->dateCreated->format('Y-m-d'),
        ], $plugin->getSubscribers()->getSubscribers(filter: $filter));
    }

    /**
     * Saves everyone in a CSV file. A row with a problem is reported, and the others are still saved.
     *
     * @param int[] $listIds Lists to put everyone on
     * @param bool $updateExisting false skips people who are already subscribers
     * @throws ImportException if the file can't be used. Nothing is saved then.
     */
    public function import(string $path, array $listIds, bool $updateExisting): ImportResult
    {
        $service = Plugin::getInstance()->getSubscribers();
        $result = new ImportResult();

        // Not one big transaction, because it would block other code that saves subscribers.
        // If the server stops halfway, the same file can be imported again without duplicates.
        foreach ($this->readFile($path) as $rowNumber => $details) {
            $subscriber = $service->getSubscriberByEmail($details['email']);
            $isNew = $subscriber === null;

            if (!$isNew && !$updateExisting) {
                $result->skipped++;
                continue;
            }

            $subscriber ??= new Subscriber();
            $this->fillSubscriber($subscriber, $details);
            $subscriber->listIds = array_unique([...$subscriber->listIds ?? [], ...$listIds]);

            if (!$service->saveSubscriber($subscriber)) {
                $result->problems[] = [
                    'row' => $rowNumber,
                    'email' => $details['email'],
                    'message' => implode(' ', $subscriber->getErrorSummary(true)),
                ];
            } elseif ($isNew) {
                $result->added++;
            } else {
                $result->updated++;
            }
        }

        return $result;
    }

    private function fillSubscriber(Subscriber $subscriber, array $details): void
    {
        $isNew = $subscriber->id === null;

        foreach ($details as $attribute => $value) {
            // An empty cell changes nothing, so a file without phone numbers can't delete the saved ones.
            if ($value === '') {
                continue;
            }

            if ($attribute === 'status') {
                $value = mb_strtolower($value);

                // Someone who unsubscribed must not get campaigns again because of an old file.
                if (!$isNew && $value === Subscriber::STATUS_SUBSCRIBED) {
                    continue;
                }
            }

            $subscriber->$attribute = $value;
        }
    }

    /**
     * Reads the whole file before anything is saved, so a file that can't be used changes nothing.
     *
     * @return array<int, array<string, string>> The details of each person, by row number
     * @throws ImportException
     */
    private function readFile(string $path): array
    {
        $file = fopen($path, 'rb');
        $columns = null;
        $people = [];

        // Excel and Craft start a UTF-8 file with three invisible bytes, the byte order mark.
        if (fread($file, 3) !== "\xEF\xBB\xBF") {
            rewind($file);
        }

        // The empty escape character is the CSV standard. PHP's own default is a backslash.
        for ($rowNumber = 1; ($row = fgetcsv($file, null, ',', '"', '')) !== false; $rowNumber++) {
            if (!mb_check_encoding($row, 'UTF-8')) {
                throw new ImportException(Craft::t('newsletter-plugin', 'The file has characters that can’t be read. In Excel, save it as “CSV UTF-8” and try again.'));
            }

            if ($columns === null) {
                $columns = $this->findColumns($row);
                continue;
            }

            // Spreadsheets often leave empty rows at the end.
            if (trim(implode('', $row)) === '') {
                continue;
            }

            if (count($people) === self::MAX_IMPORT_ROWS) {
                throw new ImportException(Craft::t('newsletter-plugin', 'The file has more than {max, number} rows. Split it into smaller files.', [
                    'max' => self::MAX_IMPORT_ROWS,
                ]));
            }

            foreach ($columns as $attribute => $position) {
                // Trimming also removes the tab that Craft's export puts before values such as "+91 555 0100".
                $people[$rowNumber][$attribute] = trim($row[$position] ?? '');
            }
        }

        fclose($file);

        if (!$people) {
            throw new ImportException(Craft::t('newsletter-plugin', 'The file has no subscribers in it.'));
        }

        return $people;
    }

    /**
     * Finds the columns by their names, so their order doesn't matter.
     *
     * @param array<int, string|null> $headings
     * @return array<string, int> The position of each column that the file has
     * @throws ImportException if there is no email column
     */
    private function findColumns(array $headings): array
    {
        $headings = array_map(fn(?string $heading) => mb_strtolower(trim($heading ?? '')), $headings);
        $subscriber = new Subscriber();
        $columns = [];

        foreach (self::IMPORT_ATTRIBUTES as $attribute) {
            $position = array_search(mb_strtolower($subscriber->getAttributeLabel($attribute)), $headings, true);

            if ($position !== false) {
                $columns[$attribute] = $position;
            }
        }

        if (!isset($columns['email'])) {
            throw new ImportException(Craft::t('newsletter-plugin', 'The first row must have a column named “{name}”.', [
                'name' => $subscriber->getAttributeLabel('email'),
            ]));
        }

        return $columns;
    }
}
