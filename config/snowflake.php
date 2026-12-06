<?php

return [
    'datacenter_id' => (int) env('SNOWFLAKE_DATACENTER_ID', 0),
    'worker_id' => (int) env('SNOWFLAKE_WORKER_ID', 0),
];
