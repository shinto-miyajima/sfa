<span @class(['p-2 badge ms-sm-3 px-md-4',
    'bg-secondary' => $daily->state == 0,
    'bg-danger' => $daily->state == 1 || $daily->state == 3,
    'bg-success' => $daily->state == 2,
    ])>
    {{ $daily->state_name }}
</span>