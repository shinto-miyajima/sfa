<span @class(['px-2 py-1 badge',
    'bg-secondary' => $daily->state == 0,
    'bg-danger' => $daily->state == 1 || $daily->state == 3,
    'bg-success' => $daily->state == 2,
    ])>
    {{ $daily->state_name }}
</span>