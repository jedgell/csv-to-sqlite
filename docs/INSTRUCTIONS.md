# csv-to-sqlite

## Introduction

This package was designed to do one thing: "make CSV files queryable." It began
with a simple enough question from a new PHP programmer "Is there a way to do,
what in SQL would be a LEFT JOIN on the array representing one CSV file to
another array representing a second file?" The easy answer was "No.". That was
on a Friday morning. Before closing, I'd come up with a script for automating
the import of CSV files into an in-memory SQLite DB and returning that database
as a PDO object for querying. This is an outgrowth of that original script.

## System setup
Make sure that you have a large amount of RAM dedicated to PHP if you have very
large CSV files. I'm aware of the file_get_contents() versus the readline 
approach to opening files. The file_get_contents function was faster for
prototyping and there are plans to [correct the issue][issue6]. For instructions
on increasing PHP's allocated memory, [see this post][domem]

## Basics

See a working example in [simple.php][example1]

Include the file `src/AttoUtils/CSVtoSQLite/ParserImporter.php` in your script,
if you're not using composer to manage it.

Create a configuration array like so:

    $configuration = array(
      'database' => array(
        'type' => 'file',
        'file_path' => '/full/path/to/database/directory',
        'file_name' => 'database_name.sqlite3',
      ),
      'files' => array(
        '/full/path/to/your/file.csv' => array(),
      ),
    );

Note that, even though it's empty, each file name must point to an array.

Pass the array to a new instance of ParserImporter:

    $parsed_and_imported = new ParserImporter($config);

Grab your PDO connection:

    $database = $parsed_and_imported->sqlite->database;

Query it 'til you drop!

## Column types

All CSV columns default to TEXT. Set `column_types` in the options for each
file, using the final column names after header overrides and normalization:

    $configuration['files']['/full/path/to/Cars.csv'] = array(
      'column_types' => array(
        'cylinders' => 'INTEGER',
        'zero_to_sixty' => 'REAL',
      ),
    );

Supported types are TEXT, INTEGER, REAL, NUMERIC and BLOB (case insensitive).
Unknown columns and unsupported types are rejected. SQLite applies type
affinity on insert. Leave identifiers such as postal codes as TEXT to retain
leading zeros.

## Quirks

Upon completing the processing of each file, the script will output the
processed file in a subdirectory of the directory in which the original file
is found. For example, given an original file at `/home/myuser/Docs/file.csv`,
upon completion of processing, the output file (which is the actual file used
to do the import) will be located at `/home/myuser/Docs/processed/file.csv`.



[domem]:https://www.drupal.org/node/207036
[example1]:./examples/simple.php
[issue6]:https://github.com/jedgell/csv-to-sqlite/issues/6
