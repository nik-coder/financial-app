<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\MaintenanceBlock;
use Carbon\Carbon;

class ImportDataset extends Command
{
    protected $signature = 'dataset:import {--file= : Path to JSON dataset}';
    protected $description = 'Import dataset JSON into database tables';

    public function handle()
    {
        $file = $this->option('file') ?? config('app.dataset_path') ?? env('DATASET_PATH', storage_path('app/dataset.json'));
        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return 1;
        }

        $this->info("Reading dataset from {$file}");
        $json = json_decode(file_get_contents($file), true);
        if (!$json) {
            $this->error("Invalid JSON");
            return 1;
        }

        DB::transaction(function () use ($json) {
            // properties
            if (!empty($json['properties'])) {
                foreach ($json['properties'] as $p) {
                    Property::updateOrCreate(
                        ['property_id' => $p['property_id']],
                        [
                            'property_name' => $p['property_name'] ?? null,
                            'reviews_count' => $p['reviews_count'] ?? null,
                            'average_review_score' => $p['average_review_score'] ?? null
                        ]
                    );
                }
            }

            // reservations
            if (!empty($json['reservations'])) {
                $this->info('Importing reservations...');
                $chunks = array_chunk($json['reservations'], 500);
                foreach ($chunks as $chunk) {
                    $rows = [];
                    foreach ($chunk as $r) {
                        $reservationDate = isset($r['reservation_date']) ? Carbon::parse($r['reservation_date'])->toDateTimeString() : null;
                        $checkIn = isset($r['check_in']) ? Carbon::parse($r['check_in'])->toDateString() : null;
                        $checkOut = isset($r['check_out']) ? Carbon::parse($r['check_out'])->toDateString() : null;
                        $rows[] = [
                            'reservation_id' => $r['reservation_id'],
                            'property_id' => $r['property_id'],
                            'property_name' => $r['property_name'] ?? null,
                            'guest_name' => $r['guest_name'] ?? null,
                            'reservation_date' => $reservationDate,
                            'check_in' => $checkIn,
                            'check_out' => $checkOut,
                            'reservation_revenue' => $r['reservation_revenue'] ?? 0,
                            'created_at' => now(),
                            'updated_at' => now()
                        ];
                    }
                    Reservation::upsert($rows, ['reservation_id'], array_keys($rows[0]));
                }
            }

            // reviews
            if (!empty($json['reviews'])) {
                $this->info('Importing reviews...');
                $chunks = array_chunk($json['reviews'], 500);
                foreach ($chunks as $chunk) {
                    $rows = [];
                    foreach ($chunk as $r) {
                        $rows[] = [
                            'review_id' => $r['review_id'],
                            'property_id' => $r['property_id'],
                            'property_name' => $r['property_name'] ?? null,
                            'review_date' => isset($r['review_date']) ? Carbon::parse($r['review_date'])->toDateString() : null,
                            'rating' => $r['rating'] ?? null,
                            'created_at' => now(),
                            'updated_at' => now()
                        ];
                    }
                    Review::upsert($rows, ['review_id'], array_keys($rows[0]));
                }
            }

            // maintenance_blocks
            if (!empty($json['maintenance_blocks'])) {
                $this->info('Importing maintenance blocks...');
                $chunks = array_chunk($json['maintenance_blocks'], 200);
                foreach ($chunks as $chunk) {
                    $rows = [];
                    foreach ($chunk as $r) {
                        $start = isset($r['start_date']) ? Carbon::parse($r['start_date'])->toDateString() : null;
                        $end = isset($r['end_date']) ? Carbon::parse($r['end_date'])->toDateString() : null;
                        $blocked = isset($r['blocked_days']) ? intval($r['blocked_days']) : null;
                        $rows[] = [
                            'maintenance_id' => $r['maintenance_id'],
                            'property_id' => $r['property_id'],
                            'property_name' => $r['property_name'] ?? null,
                            'start_date' => $start,
                            'end_date' => $end,
                            'blocked_days' => $blocked,
                            'created_at' => now(),
                            'updated_at' => now()
                        ];
                    }
                    MaintenanceBlock::upsert($rows, ['maintenance_id'], array_keys($rows[0]));
                }
            }
        });

        $this->info('Import complete.');
        return 0;
    }
}