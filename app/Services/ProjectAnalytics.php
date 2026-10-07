<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class ProjectAnalytics
{
    public function summarize(Builder $query): array
    {
        $result = ['total' => 0, 'week' => 0, 'month' => 0, 'first_review_hours' => null, 'decision_hours' => null, 'sectors' => [], 'support_types' => [], 'rounds' => [], 'round_statuses' => [], 'countries' => [], 'cities' => [], 'referrals' => []];
        $reviewTotal = $reviewCount = $decisionTotal = $decisionCount = 0;
        foreach ((clone $query)->with(['events' => fn ($q) => $q->whereIn('event', ['review_completed', 'workflow_updated'])])->lazyById(200) as $record) {
            $result['total']++;
            if ($record->submitted_at?->gte(now()->startOfWeek())) {
                $result['week']++;
            }
            if ($record->submitted_at?->gte(now()->startOfMonth())) {
                $result['month']++;
            }
            foreach (['sectors' => 'sector', 'rounds' => 'round_id', 'countries' => 'country', 'cities' => 'city', 'referrals' => 'referral_source'] as $group => $field) {
                if (filled($record->$field)) {
                    $result[$group][(string) $record->$field] = ($result[$group][(string) $record->$field] ?? 0) + 1;
                }
            }
            foreach ($record->requested_support ?? [] as $type) {
                $result['support_types'][$type] = ($result['support_types'][$type] ?? 0) + 1;
            }
            if ($record->round_id) {
                $state = $record->status === 'archived' ? ($record->previous_status ?? 'archived') : $record->status;
                $result['round_statuses'][$record->round_id][$state] = ($result['round_statuses'][$record->round_id][$state] ?? 0) + 1;
            }
            $first = $record->events->filter(fn ($event) => $event->event === 'review_completed' || (($event->metadata['after']['status'] ?? null) === 'under_review'))->sortBy('created_at')->first();
            if ($first && $record->submitted_at) {
                $reviewTotal += max(0, $record->submitted_at->diffInSeconds($first->created_at));
                $reviewCount++;
            }
            if ($record->decision_at && $record->submitted_at) {
                $decisionTotal += max(0, $record->submitted_at->diffInSeconds($record->decision_at));
                $decisionCount++;
            }
        }
        $result['first_review_hours'] = $reviewCount ? round($reviewTotal / $reviewCount / 3600, 2) : null;
        $result['decision_hours'] = $decisionCount ? round($decisionTotal / $decisionCount / 3600, 2) : null;
        foreach (['sectors', 'support_types', 'rounds', 'countries', 'cities', 'referrals'] as $group) {
            arsort($result[$group]);
        }

        return $result;
    }
}
