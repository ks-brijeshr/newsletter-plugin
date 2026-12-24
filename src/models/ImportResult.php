<?php

namespace local\newsletterplugin\models;

/**
 * What happened to the rows of an imported CSV file.
 */
final class ImportResult
{
    /** New subscribers. */
    public int $added = 0;

    /** People who were already subscribers and got the details from the file. */
    public int $updated = 0;

    /** People who were already subscribers and were left as they are. */
    public int $skipped = 0;

    /**
     * Rows that couldn't be saved. "row" is the number shown in a spreadsheet.
     *
     * @var array<int, array{row: int, email: string, message: string}>
     */
    public array $problems = [];
}
