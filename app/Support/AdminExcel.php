<?php
namespace App\Support;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Common\Entity\Row;
class AdminExcel
{
 public static function download($query, array $columns, string $name) {
  return self::rows(function () use ($query,$columns) {
   foreach ($query->orderBy('id')->lazy(500) as $record) {
    $row=[];
    foreach ($columns as $column) $row[]=in_array($column,['price','subtotal','discount','total','shipping_cost','admin_fee','recognized_total','paid_amount','change_amount'],true) ? (float)data_get($record,$column) : data_get($record,$column);
    yield $row;
   }
  },$columns,$name);
 }
 public static function rows(callable $rows, array $headers, string $name) {
  return response()->streamDownload(function () use ($rows,$headers) {
   $file=tempnam(sys_get_temp_dir(),'admin-xlsx-');
   $writer=new Writer();
   try {
    $writer->openToFile($file);
    $writer->addRow(Row::fromValues($headers));
    foreach ($rows() as $values) {
     // Values are literal cells, never formula cells; preserve leading zeroes.
      $cells=array_map(function ($v) {
      if ($v instanceof \DateTimeInterface) $v=$v->format('Y-m-d H:i:s');
      return is_string($v) ? new \OpenSpout\Common\Entity\Cell\StringCell($v, null) : \OpenSpout\Common\Entity\Cell::fromValue($v);
     },$values);
     $writer->addRow(new Row($cells));
    }
    $writer->close();
    readfile($file);
   } finally { if (is_file($file)) unlink($file); }
  },$name.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
 }
}
