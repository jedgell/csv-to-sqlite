<?php
use AttoUtils\CSVtoSQLite\ParserImporter;

require dirname(__DIR__) . '/vendor/autoload.php';

function check($condition, $message) {
  if (!$condition) {
    throw new RuntimeException($message);
  }
}

$dir = sys_get_temp_dir() . '/csv-types-' . uniqid();
mkdir($dir);
$typed = $dir . '/typed.csv';
$plain = $dir . '/plain.csv';
$data = implode(PHP_EOL, array('Code,Unit Price,Quantity', '007,10.5,12', '003,2.5,2'));
file_put_contents($typed, $data);
file_put_contents($plain, $data);
$config = array(
  'database' => array('type' => 'memory'),
  'files' => array(
    $typed => array(
      'override_headers' => array('Quantity' => 'item_count'),
      'column_types' => array('unit_price' => 'real', 'item_count' => 'INTEGER'),
    ),
    $plain => array(),
  ),
);

$importer = new ParserImporter($config);
$db = $importer->sqlite->database;
$row = $db->query('SELECT code, typeof(unit_price), typeof(item_count) FROM typed_csv ORDER BY unit_price')->fetch(PDO::FETCH_NUM);
check($row === array('003', 'real', 'integer'), 'Expected numeric sorting and a text identifier');
check($db->query('SELECT typeof(unit_price) FROM plain_csv')->fetchColumn() === 'text', 'Expected a TEXT default');

foreach (array('REAL', array('missing' => 'REAL'), array('unit_price' => 'REAL NOT NULL')) as $bad) {
  $config['files'][$typed]['column_types'] = $bad;
  try {
    new ParserImporter($config);
    throw new RuntimeException('Expected an invalid option');
  } catch (AttoUtils\CSVtoSQLite\Exception $e) {
    check($e->getCode() === 104, 'Unexpected configuration error');
  }
}

unlink($typed);
unlink($plain);
unlink($dir . '/processed/typed.csv');
unlink($dir . '/processed/plain.csv');
rmdir($dir . '/processed');
rmdir($dir);
