<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Property;
use App\Models\Review;
use App\Models\MaintenanceBlock;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Arr;

class DashboardService
{
    // Allocation: nightly_prorate is default
    public function revenueByDateRange(string $start, string $end, array $propertyIds = [], string $allocation = 'nightly_prorate')
    {
        $start = Carbon::parse($start)->startOfDay();
        $end = Carbon::parse($end)->endOfDay();

        // For performance, expand reservations into nights on-the-fly (small datasets) or use pre-aggregated table.
        $query = Reservation::query()->where(function($q) use ($start, $end) {
            // reservation that overlaps the date window by nights
            $q->whereDate('check_in','<=', $end->toDateString())
              ->whereDate('check_out','>', $start->toDateString());
        });

        if (!empty($propertyIds)) {
            $query->whereIn('property_id', $propertyIds);
        }

        $reservations = $query->get();

        $daily = [];
        foreach ($reservations as $res) {
            $checkIn = Carbon::parse($res->check_in);
            $checkOut = Carbon::parse($res->check_out);
            $nights = max(1, $checkIn->diffInDays($checkOut));
            $nightlyRate = $res->reservation_revenue / $nights;

            for ($i = 0; $i < $nights; $i++) {
                $nightDate = $checkIn->copy()->addDays($i);
                if ($nightDate->betweenIncluded($start, $end)) {
                    $d = $nightDate->toDateString();
                    $daily[$d]['revenue'] = ($daily[$d]['revenue'] ?? 0) + $nightlyRate;
                    $daily[$d]['stays'] = ($daily[$d]['stays'] ?? 0) + 1;
                    $daily[$d]['by_property'][$res->property_id] = ($daily[$d]['by_property'][$res->property_id] ?? 0) + $nightlyRate;
                }
            }
        }

        // transform to series
        $period = new \DatePeriod($start->toDateTime(), new \DateInterval('P1D'), $end->addDay()->toDateTime());
        $series = [];
        foreach ($period as $day) {
            $d = $day->format('Y-m-d');
            $series[] = [
                'date' => $d,
                'revenue' => round($daily[$d]['revenue'] ?? 0, 2),
                'stays' => $daily[$d]['stays'] ?? 0
            ];
        }

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'allocation' => $allocation,
            'series' => $series
        ];
    }

    public function revenueByProperty(string $start, string $end, array $propertyIds = [])
    {
        $res = $this->revenueByDateRange($start, $end, $propertyIds);
        $byProperty = [];
        foreach ($res['series'] as $row) {
            // naive: get per-property breakdown by re-calculating per-night across reservations
        }

        // Simpler approach: re-run reservations and sum per property
        $startD = Carbon::parse($start)->startOfDay();
        $endD = Carbon::parse($end)->endOfDay();

        $query = Reservation::query()->whereDate('check_in','<=', $endD->toDateString())
            ->whereDate('check_out','>', $startD->toDateString());

        if (!empty($propertyIds)) $query->whereIn('property_id', $propertyIds);
        $reservations = $query->get();

        $acc = [];
        foreach ($reservations as $resv) {
            $checkIn = Carbon::parse($resv->check_in);
            $nights = max(1, $checkIn->diffInDays(Carbon::parse($resv->check_out)));
            $nightlyRate = $resv->reservation_revenue / $nights;
            for ($i = 0; $i < $nights; $i++) {
                $nightDate = $checkIn->copy()->addDays($i);
                if ($nightDate->betweenIncluded($startD, $endD)) {
                    $acc[$resv->property_id]['revenue'] = ($acc[$resv->property_id]['revenue'] ?? 0) + $nightlyRate;
                    $acc[$resv->property_id]['stays'] = ($acc[$resv->property_id]['stays'] ?? 0) + 1;
                    $acc[$resv->property_id]['property_name'] = $resv->property_name;
                }
            }
        }

        $list = [];
        foreach ($acc as $pid => $v) {
            $list[] = [
                'property_id' => $pid,
                'property_name' => $v['property_name'] ?? Property::find($pid)->property_name ?? null,
                'revenue' => round($v['revenue'], 2),
                'stays' => $v['stays'] ?? 0
            ];
        }
        usort($list, fn($a,$b) => $b['revenue'] <=> $a['revenue']);

        return [
            'start' => $startD->toDateString(),
            'end' => $endD->toDateString(),
            'by_property' => $list
        ];
    }

    public function reviewsOverTime(string $start, string $end, array $propertyIds = [])
    {
        $start = Carbon::parse($start)->startOfMonth();
        $end = Carbon::parse($end)->endOfMonth();

        $query = Review::query()->whereBetween('review_date', [$start->toDateString(), $end->toDateString()]);
        if (!empty($propertyIds)) $query->whereIn('property_id', $propertyIds);

        $months = [];
        $reviews = $query->get();
        foreach ($reviews as $r) {
            $m = Carbon::parse($r->review_date)->format('Y-m');
            $months[$m]['sum'] = ($months[$m]['sum'] ?? 0) + $r->rating;
            $months[$m]['count'] = ($months[$m]['count'] ?? 0) + 1;
        }

        ksort($months);
        $series = [];
        foreach ($months as $month => $v) {
            $series[] = [
                'month' => $month,
                'avg_rating' => round($v['sum'] / $v['count'], 2),
                'count' => $v['count']
            ];
        }

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'series' => $series
        ];
    }

    public function leadTimeStats(string $start, string $end, array $propertyIds = [])
    {
        $startD = Carbon::parse($start)->startOfDay();
        $endD = Carbon::parse($end)->endOfDay();

        $query = Reservation::query()->whereDate('check_in','>=', $startD->toDateString())
            ->whereDate('check_in','<=', $endD->toDateString());

        if (!empty($propertyIds)) $query->whereIn('property_id', $propertyIds);

        $reservations = $query->get();

        $leadDays = [];
        $byProperty = [];

        foreach ($reservations as $r) {
            $lead = Carbon::parse($r->check_in)->startOfDay()->diffInDays(Carbon::parse($r->reservation_date)->startOfDay());
            $leadDays[] = $lead;
            $byProperty[$r->property_id][] = $lead;
        }

        sort($leadDays);

        return [
            'overall' => [
                'count' => count($leadDays),
                'median' => $this->percentile($leadDays, 50),
                'p90' => $this->percentile($leadDays, 90)
            ],
            'by_property' => collect($byProperty)->map(function($arr, $pid) {
                return [
                    'property_id' => $pid,
                    'median' => $this->percentile($arr, 50),
                    'p90' => $this->percentile($arr, 90),
                    'count' => count($arr)
                ];
            })->values()->all()
        ];
    }

    public function maintenanceLostIncome(string $start, string $end, array $propertyIds = [])
    {
        $startD = Carbon::parse($start)->startOfDay();
        $endD = Carbon::parse($end)->endOfDay();

        $blocks = MaintenanceBlock::query()
            ->where(function($q) use ($startD, $endD) {
                $q->whereBetween('start_date', [$startD->toDateString(), $endD->toDateString()])
                  ->orWhereBetween('end_date', [$startD->toDateString(), $endD->toDateString()])
                  ->orWhere(function($q2) use ($startD, $endD) {
                      $q2->where('start_date','<',$startD->toDateString())->where('end_date','>',$endD->toDateString());
                  });
            });

        if (!empty($propertyIds)) $blocks->whereIn('property_id', $propertyIds);
        $blocks = $blocks->get();

        // precompute expected_rev_per_day per property (mean nightly rate prior 365 days)
        $expectations = $this->computeExpectedRevPerDay(array_unique($blocks->pluck('property_id')->toArray()), $startD);

        $rows = [];
        $totalLost = 0;
        foreach ($blocks as $b) {
            $blockStart = Carbon::parse($b->start_date);
            $blockEnd = Carbon::parse($b->end_date);
            $overlapStart = $blockStart->greaterThan($startD) ? $blockStart : $startD;
            $overlapEnd = $blockEnd->lessThan($endD) ? $blockEnd : $endD;
            $overlapDays = max(0, $overlapStart->diffInDays($overlapEnd) + 1);

            $exp = $expectations[$b->property_id] ?? $expectations['portfolio'];
            $lost = $exp * $overlapDays;
            $totalLost += $lost;

            $rows[] = [
                'property_id' => $b->property_id,
                'property_name' => $b->property_name,
                'start_date' => $b->start_date,
                'end_date' => $b->end_date,
                'overlap_days' => $overlapDays,
                'expected_rev_per_day' => round($exp, 2),
                'lost_income' => round($lost, 2)
            ];
        }

        // aggregate by property
        $agg = [];
        foreach ($rows as $r) {
            $pid = $r['property_id'];
            $agg[$pid]['property_id'] = $pid;
            $agg[$pid]['property_name'] = $r['property_name'];
            $agg[$pid]['overlap_days'] = ($agg[$pid]['overlap_days'] ?? 0) + $r['overlap_days'];
            $agg[$pid]['lost_income'] = ($agg[$pid]['lost_income'] ?? 0) + $r['lost_income'];
            $agg[$pid]['expected_rev_per_day'] = $r['expected_rev_per_day'];
        }

        $byProperty = array_values($agg);

        return [
            'start' => $startD->toDateString(),
            'end' => $endD->toDateString(),
            'total_lost_income' => round($totalLost, 2),
            'by_property' => $byProperty,
            'model' => 'expected_rev_per_day from prior 365 days; fallback: property or portfolio average'
        ];
    }

    protected function computeExpectedRevPerDay(array $propertyIds, Carbon $referenceDate)
    {
        $ret = [];
        $portfolioRates = [];
        foreach ($propertyIds as $pid) {
            if (!$pid) continue;
            $startWindow = $referenceDate->copy()->subDays(365);
            $reservations = Reservation::where('property_id', $pid)
                ->whereDate('check_in', '>=', $startWindow->toDateString())
                ->whereDate('check_in', '<', $referenceDate->toDateString())
                ->get();

            $nightlyRates = [];
            foreach ($reservations as $r) {
                $checkIn = Carbon::parse($r->check_in);
                $checkOut = Carbon::parse($r->check_out);
                $nights = max(1, $checkIn->diffInDays($checkOut));
                $nightly = $r->reservation_revenue / $nights;
                for ($i=0;$i<$nights;$i++) {
                    $nightlyRates[] = $nightly;
                }
            }

            if (count($nightlyRates) >= 30) {
                $avg = array_sum($nightlyRates) / count($nightlyRates);
                $ret[$pid] = $avg;
                $portfolioRates[] = $avg;
            } else {
                // mark to fallback
                $ret[$pid] = null;
            }
        }

        // portfolio fallback
        $portfolioAvg = count($portfolioRates) ? array_sum($portfolioRates)/count($portfolioRates) : 0;
        foreach ($propertyIds as $pid) {
            if (empty($ret[$pid])) {
                // property-level fallback: use recent property average (all-time)
                $allRes = Reservation::where('property_id', $pid)->get();
                $allNightly = [];
                foreach ($allRes as $r) {
                    $checkIn = Carbon::parse($r->check_in);
                    $checkOut = Carbon::parse($r->check_out);
                    $nights = max(1, $checkIn->diffInDays($checkOut));
                    $nightly = $r->reservation_revenue / $nights;
                    for ($i=0;$i<$nights;$i++) $allNightly[] = $nightly;
                }
                if (count($allNightly) >= 10) {
                    $ret[$pid] = array_sum($allNightly)/count($allNightly);
                } else {
                    $ret[$pid] = $portfolioAvg;
                }
            }
        }

        // include portfolio fallback key
        $ret['portfolio'] = $portfolioAvg;
        return $ret;
    }

    protected function percentile(array $values, $percentile)
    {
        if (empty($values)) return null;
        sort($values);
        $k = (count($values)-1) * ($percentile/100);
        $f = floor($k);
        $c = ceil($k);
        if ($f == $c) {
            return $values[$k];
        }
        return $values[$f] + ($k - $f) * ($values[$c] - $values[$f]);
    }
}