<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DashboardService;
use App\Models\Property;

class DashboardController extends Controller
{
    protected DashboardService $svc;

    public function __construct(DashboardService $svc)
    {
        $this->svc = $svc;
    }

    public function index()
    {
        $properties = Property::orderBy('property_name')->get(['property_id','property_name']);
        return view('dashboard', compact('properties'));
    }

    public function overview(Request $r)
    {
        $start = $r->query('start_date', now()->subMonths(3)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        $revenue = $this->svc->revenueByDateRange($start, $end, $propertyIds);
        $byProperty = $this->svc->revenueByProperty($start, $end, $propertyIds);
        $lead = $this->svc->leadTimeStats($start, $end, $propertyIds);

        return response()->json([
            'revenue_series' => $revenue['series'],
            'revenue_by_property' => $byProperty['by_property'],
            'lead_time' => $lead
        ]);
    }

    public function revenueOverTime(Request $r)
    {
        $start = $r->query('start_date', now()->subMonths(3)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        return response()->json($this->svc->revenueByDateRange($start, $end, $propertyIds));
    }

    public function revenueByProperty(Request $r)
    {
        $start = $r->query('start_date', now()->subMonths(3)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        return response()->json($this->svc->revenueByProperty($start, $end, $propertyIds));
    }

    public function lostIncome(Request $r)
    {
        $start = $r->query('start_date', now()->subMonths(3)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        return response()->json($this->svc->maintenanceLostIncome($start, $end, $propertyIds));
    }

    public function reviewsOverTime(Request $r)
    {
        $start = $r->query('start_date', now()->subYears(1)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        return response()->json($this->svc->reviewsOverTime($start, $end, $propertyIds));
    }

    public function leadTime(Request $r)
    {
        $start = $r->query('start_date', now()->subMonths(3)->toDateString());
        $end = $r->query('end_date', now()->toDateString());
        $propertyIds = $r->query('properties', []);
        return response()->json($this->svc->leadTimeStats($start, $end, $propertyIds));
    }
}