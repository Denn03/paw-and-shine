<?php

namespace App\Http\Requests;

class DateFilters
{
    public const RULES = [
        'date' => ['nullable', 'date_format:Y-m-d', 'prohibits:from,to'],
        'from' => ['required_with:to', 'nullable', 'date_format:Y-m-d'],
        'to' => ['required_with:from', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
    ];

    public const MESSAGES = [
        'date.date_format' => 'Choose a valid date.',
        'date.prohibits' => 'Use Date for one day or From and To for a date range.',
        'from.required_with' => 'Choose the start date for the range.',
        'to.required_with' => 'Choose the end date for the range.',
        'from.date_format' => 'Choose a valid start date.',
        'to.date_format' => 'Choose a valid end date.',
        'to.after_or_equal' => 'The end date must be on or after the start date.',
    ];
}
