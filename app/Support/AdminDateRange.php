<?php
namespace App\Support;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
class AdminDateRange
{
 public static function validate(Request $request): array {
  return $request->validate([
   'date_from'=>['nullable','date_format:Y-m-d'],
   'date_to'=>array_filter(['nullable','date_format:Y-m-d',$request->filled('date_from') ? 'after_or_equal:date_from' : null]),
  ]);
 }
 public static function apply($query, Request $request, string $column='created_at') {
  $data=self::validate($request);
  if (!empty($data['date_from'])) $query->where($column,'>=',Carbon::parse($data['date_from'])->startOfDay());
  if (!empty($data['date_to'])) $query->where($column,'<',Carbon::parse($data['date_to'])->addDay()->startOfDay());
  return $query;
 }
}
