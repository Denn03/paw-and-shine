@props(['date' => null, 'from' => null, 'to' => null, 'defaultFrom' => null, 'defaultTo' => null])

<x-field name="date" label="Date" type="date" :value="$date" />
<x-field name="from" label="From" type="date" :value="$from" :data-default-value="$defaultFrom" />
<x-field name="to" label="To" type="date" :value="$to" :data-default-value="$defaultTo" />
