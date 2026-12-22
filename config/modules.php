<?php

return [

    /*
    | Used for a module that has no explicit switch in the settings file.
    | Real installs keep this off; the test suite turns it on.
    */
    'default_enabled' => (bool) env('MODULES_DEFAULT_ENABLED', false),

];
