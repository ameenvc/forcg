<?php

return [
    'h5p_hosts' => array_values(array_filter(array_map('trim', explode(',', env('LEARNING_H5P_HOSTS', ''))))),
];
